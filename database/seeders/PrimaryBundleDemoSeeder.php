<?php

namespace Database\Seeders;

use App\Models\Academic\AcademicYear;
use App\Models\Academic\ClassBundlePayment;
use App\Models\Academic\ClassEnrollment;
use App\Models\Academic\ClassModel;
use App\Models\Academic\Lesson;
use App\Models\Academic\LessonPayment;
use App\Models\Academic\Level;
use App\Models\Academic\MaterialPayment;
use App\Models\Academic\Subject;
use App\Models\Academic\SubjectMaterial;
use App\Models\Academic\Topic;
use App\Models\User;
use App\Support\ContentStorage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Demo data for "pay once for the whole class":
 *
 *   php artisan db:seed --class=PrimaryBundleDemoSeeder
 *
 * For P3 - Primary Three and P4 - Primary Four it makes sure:
 *   - the class exists (an existing one with code P003 / P004 is reused as is);
 *   - it has 5 published lessons, each with a price;
 *   - it has 1 priced study-material PDF;
 *
 * and for the demo student (student@mailinator.com) it:
 *   - enrols them in both classes;
 *   - marks lesson 1 of each class as paid, so lessons 2-5 stay LOCKED;
 *   - clears any earlier payment of theirs for the other 4 lessons, the PDF
 *     and the whole-class bundle, so the demo always starts the same way.
 *
 * Safe to run again: classes, lessons and PDFs are never duplicated.
 * Prices are in UGX; change them in CLASSES below.
 *
 * These lessons are FAKE and priced: never leave them where real students can
 * pay. Remove them with:  php artisan demo:remove-primary-bundle
 */
class PrimaryBundleDemoSeeder extends Seeder
{
    public const STUDENT_EMAIL = 'student@mailinator.com';

    public const CLASSES = [
        [
            'code' => 'P003',
            'name' => 'P3 - Primary Three',
            'topic' => ['title' => 'Prayer (Salah)', 'title_arabic' => 'الصلاة'],
            'lesson_price' => 1000,
            'material' => ['title' => 'Fiqh Notes - Primary Three (PDF)', 'price' => 2000],
            'lessons' => [
                ['Wudu: The Steps of Ablution', 'الوضوء', 'Wudu is the washing we do before prayer. We start with the name of Allah, wash the hands, rinse the mouth and nose, wash the face, the arms up to the elbows, wipe the head and wash the feet.'],
                ['The Five Daily Prayers', 'الصلوات الخمس', 'Muslims pray five times every day: Fajr, Dhuhr, Asr, Maghrib and Isha. Each prayer has its own time and a set number of rakahs.'],
                ['Conditions of Prayer', 'شروط الصلاة', 'Before we pray we must be clean, covered properly, facing the Qibla, and the time of the prayer must have come.'],
                ['Pillars of Prayer', 'أركان الصلاة', 'The pillars are the parts that cannot be left out: standing, saying the opening takbir, reciting Al-Fatiha, bowing, prostrating and sitting at the end.'],
                ['Manners of Prayer', 'آداب الصلاة', 'We pray calmly, without hurrying or playing, with our attention on Allah, and we arrive early so that we can join the congregation.'],
            ],
        ],
        [
            'code' => 'P004',
            'name' => 'P4 - Primary Four',
            'topic' => ['title' => 'Fasting and Eid', 'title_arabic' => 'الصيام والعيد'],
            'lesson_price' => 1500,
            'material' => ['title' => 'Fiqh Notes - Primary Four (PDF)', 'price' => 2500],
            'lessons' => [
                ['The Meaning and Virtue of Fasting', 'فضل الصيام', 'Fasting means staying away from food, drink and bad deeds from dawn until sunset, for the sake of Allah. It teaches patience and thankfulness.'],
                ['Things That Break the Fast', 'مفطرات الصيام', 'Eating or drinking on purpose breaks the fast. Eating by mistake does not, because Allah has forgiven forgetfulness.'],
                ['Sunnah Acts of Ramadan', 'سنن رمضان', 'It is Sunnah to eat suhoor before dawn, to break the fast quickly at sunset with dates or water, and to pray Taraweeh at night.'],
                ['Zakat al-Fitr', 'زكاة الفطر', 'Zakat al-Fitr is a small gift of food given to the poor before the Eid prayer, so that everyone can enjoy the day of Eid.'],
                ['The Two Eid Prayers', 'صلاة العيدين', 'Muslims celebrate two Eids each year: Eid al-Fitr after Ramadan and Eid al-Adha. We wear our best clothes and pray together in the morning.'],
            ],
        ],
    ];

    public function run(): void
    {
        // Defaults to "no", so a stray or scripted run cannot put fake paid lessons on the site.
        if (!$this->command->confirm('This adds FAKE lessons with real prices to P3 and P4. Students could pay for them. Continue?', false)) {
            $this->command->warn('Nothing was seeded.');
            return;
        }

        $teacher = User::where('user_role', 2)->orderBy('id')->first();

        if (!$teacher) {
            $this->command->error('No teacher account found (user_role = 2), so lessons cannot be created. Create a teacher first, then run this seeder again.');
            return;
        }

        $subject = $this->subject();
        $student = User::where('email', self::STUDENT_EMAIL)->first();

        if (!$student) {
            $this->command->warn('Student ' . self::STUDENT_EMAIL . ' not found: the classes and lessons will be created, but nobody will be enrolled.');
        }

        $summary = [];

        foreach (self::CLASSES as $def) {
            $class = $this->classFor($def, $teacher);
            $topic = Topic::updateOrCreate(
                ['class_id' => $class->id, 'subject_id' => $subject->id, 'title' => $def['topic']['title']],
                [
                    'title_arabic' => $def['topic']['title_arabic'],
                    'order_no' => (int) Topic::where('class_id', $class->id)->max('order_no') + 1,
                    'status' => 'published',
                ]
            );

            $lessons = [];
            foreach ($def['lessons'] as $i => [$title, $arabic, $notes]) {
                $lessons[] = Lesson::updateOrCreate(
                    ['topic_id' => $topic->id, 'language' => 'en', 'title' => $title],
                    [
                        'teacher_id' => $teacher->id,
                        'title_arabic' => $arabic,
                        'description' => $title,
                        'notes' => $notes,
                        'lesson_type' => 'text',
                        'duration' => 10,
                        'lesson_order' => $i + 1,
                        'status' => 'published',
                        'published_at' => now(),
                        'lesson_amount' => (string) $def['lesson_price'],
                    ]
                );
            }

            $material = $this->material($class, $subject, $teacher, $def['material']);

            $unlocked = $locked = 0;
            if ($student) {
                $this->enrol($student, $class);
                $this->resetPayments($student, $class, $lessons, $material);

                // Lesson 1 is paid for; lessons 2-5 stay locked.
                LessonPayment::create([
                    'lesson_id' => $lessons[0]->id,
                    'student_id' => $student->id,
                    'amount_paid' => (string) $def['lesson_price'],
                    'paid_at' => now(),
                ]);
                $unlocked = 1;
                $locked = count($lessons) - 1;
            }

            $sum = $def['lesson_price'] * count($lessons);
            $summary[] = [
                $class->name,
                count($lessons) . ' lessons @ UGX ' . number_format($def['lesson_price']),
                'UGX ' . number_format($sum),
                'UGX ' . number_format($sum + $def['material']['price']),
                $student ? "{$unlocked} unlocked, {$locked} locked" : 'not enrolled',
            ];
        }

        $this->command->info('Ready. Log in as ' . self::STUDENT_EMAIL . ' and open "My Lessons".');
        $this->command->table(
            ['Class', 'Lessons', 'Whole class (lessons)', 'Whole class + PDF', 'For the student'],
            $summary
        );
    }

    /** Reuse the class with this code, or create it (P3 / P4 normally already exist). */
    private function classFor(array $def, User $teacher): ClassModel
    {
        $existing = ClassModel::where('code', $def['code'])->first();

        if ($existing) {
            if ($existing->status !== 'active') {
                $existing->update(['status' => 'active']);
            }
            return $existing;
        }

        $year = AcademicYear::where('is_current', 1)->first() ?? AcademicYear::first();
        $level = Level::whereIn('code', [$def['code'], 'P' . substr($def['code'], -1), 'PRI-L1'])->first()
            ?? Level::where('status', 'active')->orderBy('sort_order')->first();

        if (!$year || !$level) {
            throw new \RuntimeException('Create an academic year and a level first (run AcademicYearSeeder and LevelSeeder), then run this seeder again.');
        }

        return ClassModel::create([
            'level_id' => $level->id,
            'academic_year_id' => $year->id,
            'name' => $def['name'],
            'code' => $def['code'],
            'class_teacher_id' => $teacher->id,
            'capacity' => 100,
            'description' => $def['name'],
            'status' => 'active',
        ]);
    }

    private function subject(): Subject
    {
        return Subject::where('status', 'active')->where('name', 'like', 'Fiqh%')->orderBy('id')->first()
            ?? Subject::create([
                'name' => 'Fiqh',
                'name_arabic' => 'الفقه',
                'code' => 'FIQ-DEMO',
                'status' => 'active',
            ]);
    }

    private function material(ClassModel $class, Subject $subject, User $teacher, array $def): SubjectMaterial
    {
        $material = SubjectMaterial::firstOrNew([
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'language' => 'en',
            'title' => $def['title'],
        ]);

        // Create the sample PDF once (private "protected" disk, like real uploads).
        if (!$material->exists || !Storage::disk(ContentStorage::DISK)->exists((string) $material->file_path)) {
            $path = "materials/{$class->id}/{$subject->id}/demo-" . strtolower($class->code) . '.pdf';
            $pdf = $this->samplePdf($def['title']);
            Storage::disk(ContentStorage::DISK)->put($path, $pdf);
            $material->file_path = $path;
            $material->file_size = strlen($pdf);
        }

        $material->fill([
            'teacher_id' => $teacher->id,
            'description' => 'Sample study notes for ' . $class->name . '.',
            'type' => 'pdf',
            'amount' => $def['price'],
            'sort_order' => 0,
            'status' => 'active',
        ])->save();

        return $material;
    }

    private function enrol(User $student, ClassModel $class): void
    {
        ClassEnrollment::updateOrCreate(
            ['class_id' => $class->id, 'student_id' => $student->id],
            [
                'enrollment_date' => now()->toDateString(),
                'status' => 'active',
                'payment_status' => 'paid',
                'amount_paid' => 0,
            ]
        );
    }

    /** Start the demo from a clean slate for this student in this class. */
    private function resetPayments(User $student, ClassModel $class, array $lessons, SubjectMaterial $material): void
    {
        LessonPayment::where('student_id', $student->id)
            ->whereIn('lesson_id', collect($lessons)->pluck('id'))
            ->delete();

        MaterialPayment::where('student_id', $student->id)
            ->where('subject_material_id', $material->id)
            ->delete();

        ClassBundlePayment::where('student_id', $student->id)
            ->where('class_id', $class->id)
            ->delete();
    }

    /** A tiny valid one-page PDF, so the demo PDF opens in any viewer. */
    private function samplePdf(string $title): string
    {
        $text = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $title . ' - sample study notes');
        $stream = "BT /F1 18 Tf 60 760 Td ({$text}) Tj ET";

        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length ' . strlen($stream) . " >>\nstream\n{$stream}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $i => $body) {
            $offsets[] = strlen($pdf);
            $pdf .= ($i + 1) . " 0 obj\n{$body}\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }
        $pdf .= 'trailer << /Size ' . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";

        return $pdf;
    }
}
