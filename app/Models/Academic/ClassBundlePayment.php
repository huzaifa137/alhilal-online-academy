<?php

namespace App\Models\Academic;

use App\Models\PaymentTransaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * "Paid once for the whole class" — one row per student + class + language.
 * See the migration for what a row unlocks.
 */
class ClassBundlePayment extends Model
{
    protected $fillable = [
        'class_id',
        'student_id',
        'language',
        'includes_materials',
        'amount_paid',
        'payment_transaction_id',
        'paid_at',
    ];

    protected $casts = [
        'includes_materials' => 'boolean',
        'paid_at' => 'datetime',
    ];

    /** @var array<int, array<string, bool>> per-request cache: student => ["class|lang" => includes_materials] */
    protected static array $cache = [];

    protected static function booted(): void
    {
        static::saved(fn () => static::$cache = []);
        static::deleted(fn () => static::$cache = []);
    }

    public function class(): BelongsTo
    {
        return $this->belongsTo(ClassModel::class, 'class_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function paymentTransaction(): BelongsTo
    {
        return $this->belongsTo(PaymentTransaction::class);
    }

    /**
     * Has this student paid for the whole class (in this language)?
     * With $needMaterials = true, only a bundle that included the study
     * materials counts. One query per student per request, however many
     * lessons the page checks.
     */
    public static function covers(?int $studentId, ?int $classId, ?string $language, bool $needMaterials = false): bool
    {
        if (!$studentId || !$classId) {
            return false;
        }

        if (!isset(static::$cache[$studentId])) {
            static::$cache[$studentId] = static::where('student_id', $studentId)
                ->get(['class_id', 'language', 'includes_materials'])
                ->mapWithKeys(fn ($row) => [$row->class_id . '|' . $row->language => (bool) $row->includes_materials])
                ->all();
        }

        // A bundle bought while the language lock was off ("all") covers every language.
        foreach ([$classId . '|' . ($language ?: 'en'), $classId . '|all'] as $key) {
            if (array_key_exists($key, static::$cache[$studentId]) && (!$needMaterials || static::$cache[$studentId][$key])) {
                return true;
            }
        }

        return false;
    }

    /**
     * Record (or upgrade) a student's whole-class payment. Paying again with
     * materials on top of an earlier lessons-only bundle upgrades the same row.
     */
    public static function record(
        int $studentId,
        int $classId,
        ?string $language,
        bool $withMaterials,
        int $amount,
        ?int $transactionId = null
    ): self {
        $row = static::firstOrNew([
            'class_id' => $classId,
            'student_id' => $studentId,
            'language' => $language ?: 'en',
        ]);

        $row->includes_materials = $withMaterials || (bool) $row->includes_materials;
        $row->amount_paid = (int) $row->amount_paid + $amount;
        $row->payment_transaction_id = $transactionId ?? $row->payment_transaction_id;
        $row->paid_at = now();
        $row->save();

        return $row;
    }
}
