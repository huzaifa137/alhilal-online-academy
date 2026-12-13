<?php

namespace App\Services;

use App\Models\Academic\ClassBundlePayment;
use App\Models\Academic\ClassModel;
use App\Models\Academic\Lesson;
use App\Models\Academic\SubjectMaterial;
use App\Support\ContentLanguage;

/**
 * Prices and offers for "pay once for the whole class".
 *
 * Suggested price = sum of what the class's published lessons cost (and, for
 * the "with study materials" offer, its active PDFs too). A class can override
 * either price (classes.bundle_price / classes.bundle_price_with_materials);
 * an empty override simply means "use the suggestion".
 *
 * Everything here is per teaching language, because each language is its own
 * learning track (see ContentLanguage).
 */
class ClassBundleService
{
    /** Lowest amount the payment gateway accepts, in UGX. */
    public const MIN_AMOUNT = 500;

    /** Stored in place of a language when CONTENT_LANGUAGE_LOCK is off (one bundle covers every language). */
    public const ALL_LANGUAGES = 'all';

    /** The language a student's bundle belongs to right now. */
    public static function bundleLanguage(): string
    {
        return ContentLanguage::isLocked() ? ContentLanguage::current() : self::ALL_LANGUAGES;
    }

    /**
     * The sums of the individually priced items in one language.
     *
     * @return array{lessons_total:int, lesson_count:int, materials_total:int, material_count:int}
     */
    public function suggest(ClassModel $class, ?string $language): array
    {
        $language = $language === self::ALL_LANGUAGES ? null : $language;

        $lessons = Lesson::whereHas('topic', fn ($q) => $q->where('class_id', $class->id))
            ->where('status', 'published')
            ->inLanguage($language)
            ->pluck('lesson_amount');

        $materials = SubjectMaterial::where('class_id', $class->id)
            ->where('status', 'active')
            ->inLanguage($language)
            ->pluck('amount');

        $lessonPrices = $lessons->map(fn ($v) => $this->toInt($v))->filter(fn ($v) => $v > 0);
        $materialPrices = $materials->map(fn ($v) => $this->toInt($v))->filter(fn ($v) => $v > 0);

        return [
            'lessons_total' => (int) $lessonPrices->sum(),
            'lesson_count' => $lessonPrices->count(),
            'materials_total' => (int) $materialPrices->sum(),
            'material_count' => $materialPrices->count(),
        ];
    }

    /**
     * The prices a student would be charged right now, plus what is already
     * unlocked for them. Never trust prices sent from the browser; use this.
     *
     * @return array{
     *   language:?string, lessons_price:int, with_materials_price:int,
     *   lessons_total:int, materials_total:int, lesson_count:int, material_count:int,
     *   has_materials:bool, owns_lessons:bool, owns_materials:bool,
     *   lessons_offer:int, materials_upgrade:int, with_materials_offer:int,
     *   available:bool
     * }
     */
    public function quote(ClassModel $class, ?string $language, ?int $studentId = null): array
    {
        $s = $this->suggest($class, $language);

        $lessonsPrice = $class->bundle_price !== null
            ? (int) $class->bundle_price
            : $s['lessons_total'];

        $withMaterialsPrice = $class->bundle_price_with_materials !== null
            ? (int) $class->bundle_price_with_materials
            : $lessonsPrice + $s['materials_total'];

        // A "with materials" price below the lessons-only price makes no sense.
        $withMaterialsPrice = max($withMaterialsPrice, $lessonsPrice);

        $hasMaterials = $s['material_count'] > 0;

        $ownsLessons = $studentId
            ? ClassBundlePayment::covers($studentId, $class->id, $language ?: 'en')
            : false;
        $ownsMaterials = $studentId
            ? ClassBundlePayment::covers($studentId, $class->id, $language ?: 'en', true)
            : false;

        // What the student pays for each option from where they are now.
        $lessonsOffer = $ownsLessons ? 0 : $lessonsPrice;
        $withMaterialsOffer = $ownsMaterials ? 0 : ($ownsLessons ? $withMaterialsPrice - $lessonsPrice : $withMaterialsPrice);

        // "Add the study materials to a lessons-only bundle" costs the difference.
        $materialsUpgrade = $ownsLessons && !$ownsMaterials ? $withMaterialsOffer : 0;

        $lessonsOk = !$ownsLessons && $lessonsPrice >= self::MIN_AMOUNT && $s['lesson_count'] > 0;
        $withMaterialsOk = $hasMaterials && !$ownsMaterials && $withMaterialsOffer >= self::MIN_AMOUNT;

        return $s + [
            'language' => $language,
            'lessons_price' => $lessonsPrice,
            'with_materials_price' => $withMaterialsPrice,
            'has_materials' => $hasMaterials,
            'owns_lessons' => $ownsLessons,
            'owns_materials' => $ownsMaterials,
            'lessons_offer' => $lessonsOk ? $lessonsOffer : 0,
            'with_materials_offer' => $withMaterialsOk ? $withMaterialsOffer : 0,
            'materials_upgrade' => ($withMaterialsOk && $ownsLessons) ? $materialsUpgrade : 0,
            'available' => $lessonsOk || $withMaterialsOk,
        ];
    }

    /**
     * The exact amount to charge for one choice, or null when that choice is
     * not on offer (already owned, nothing priced, below the gateway minimum).
     */
    public function priceFor(array $quote, bool $withMaterials): ?int
    {
        $amount = $withMaterials ? $quote['with_materials_offer'] : $quote['lessons_offer'];

        return $amount >= self::MIN_AMOUNT ? $amount : null;
    }

    private function toInt($value): int
    {
        return (int) round((float) str_replace(',', '', (string) $value));
    }
}
