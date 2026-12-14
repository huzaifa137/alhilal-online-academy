<?php

namespace App\Console\Commands;

use App\Models\Academic\ClassBundlePayment;
use App\Models\Academic\ClassEnrollment;
use App\Models\Academic\ClassModel;
use App\Models\Academic\Exam;
use App\Models\Academic\Lesson;
use App\Models\Academic\LessonPayment;
use App\Models\Academic\MaterialPayment;
use App\Models\Academic\Subject;
use App\Models\Academic\SubjectMaterial;
use App\Models\Academic\Topic;
use App\Models\PaymentTransaction;
use App\Models\User;
use App\Support\ContentStorage;
use Database\Seeders\PrimaryBundleDemoSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Removes what PrimaryBundleDemoSeeder put into P003 / P004, and nothing else.
 *
 *   php artisan demo:remove-primary-bundle            # preview, changes nothing
 *   php artisan demo:remove-primary-bundle --force    # do it
 *
 * A demo lesson or PDF is only deleted when it is still exactly demo content.
 * If someone else has paid for it, or a teacher added files or quizzes to it,
 * it is hidden from students instead, so no payment record or upload is lost.
 */
class RemovePrimaryBundleDemo extends Command
{
    protected $signature = 'demo:remove-primary-bundle
        {--force : Apply the changes (without this it only shows what would happen)}
        {--empty-classes : Also delete P003 / P004 if nothing at all is left in them}';

    protected $description = 'Remove the demo lessons, PDFs and enrolments created by PrimaryBundleDemoSeeder';

    /** Transaction states that mean money has moved, or may still move. */
    private const LIVE_PAYMENTS = ['pending', 'processing', 'completed'];

    private bool $apply = false;

    /** @var string[] */
    private array $files = [];

    private int $changes = 0;

    public function handle(): int
    {
        $this->apply = (bool) $this->option('force');
        $demoId = (int) User::where('email', PrimaryBundleDemoSeeder::STUDENT_EMAIL)->value('id');

        $this->line($this->apply ? '<info>Removing demo data…</info>' : '<comment>PREVIEW ONLY: nothing will be changed.</comment>');

        // In preview the same steps run and are then rolled back, so the
        // preview always shows exactly what --force will do.
        DB::beginTransaction();

        try {
            foreach (PrimaryBundleDemoSeeder::CLASSES as $def) {
                $class = ClassModel::where('code', $def['code'])->first();
                if (!$class) {
                    continue;
                }

                $this->newLine();
                $this->line("<options=bold>{$class->name} ({$class->code})</>");

                $this->removeLessons($class, $def, $demoId);
                $this->removeMaterial($class, $def, $demoId);
                $this->removeEnrolment($class, $demoId);
                $this->reportBundleBuyers($class, $demoId);

                if ($this->option('empty-classes')) {
                    $this->removeClassIfEmpty($class, $demoId);
                }
            }

            $this->removeDemoSubject();

            $this->apply ? DB::commit() : DB::rollBack();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        // Files go last, only once the database changes are safely saved.
        if ($this->apply) {
            foreach ($this->files as $path) {
                Storage::disk(ContentStorage::DISK)->delete($path);
            }
        }

        $this->newLine();
        if ($this->changes === 0) {
            $this->info('No demo data left to remove.');
        } elseif ($this->apply) {
            $this->info('Done.');
        } else {
            $this->comment('Back up your database, then run again with --force to apply.');
        }

        return self::SUCCESS;
    }

    private function removeLessons(ClassModel $class, array $def, int $demoId): void
    {
        $topics = Topic::where('class_id', $class->id)->where('title', $def['topic']['title'])->get();

        foreach ($topics as $topic) {
            foreach ($def['lessons'] as [$title, , $notes]) {
                $lessons = Lesson::where('topic_id', $topic->id)->where('language', 'en')->where('title', $title)->get();

                foreach ($lessons as $lesson) {
                    if ($lesson->lesson_type !== 'text' || trim((string) $lesson->notes) !== $notes) {
                        $this->warn("  Kept (edited since seeding, please check it yourself): {$title}");
                        continue;
                    }

                    $reasons = [];
                    if (LessonPayment::where('lesson_id', $lesson->id)->where('student_id', '!=', $demoId)->exists()
                        || $this->hasLivePayment('lesson', $lesson->id, $demoId)) {
                        $reasons[] = 'a student has paid or started paying for it';
                    }
                    if ($lesson->resources()->exists()) {
                        $reasons[] = 'files were uploaded to it';
                    }
                    if (Exam::where('lesson_id', $lesson->id)->exists()) {
                        $reasons[] = 'it has a quiz';
                    }

                    if ($reasons) {
                        if ($lesson->status !== 'archived') {
                            $lesson->update(['status' => 'archived']);
                            $this->changes++;
                        }
                        $this->warn("  Hidden, not deleted ({$this->join($reasons)}): {$title}");
                    } else {
                        $lesson->delete();
                        $this->changes++;
                        $this->line("  Delete lesson: {$title}");
                    }
                }
            }

            // Only drop the demo topic once nothing of anyone's is left in it.
            if (!Lesson::where('topic_id', $topic->id)->exists() && !Exam::where('topic_id', $topic->id)->exists()) {
                $topic->delete();
                $this->changes++;
                $this->line("  Delete empty topic: {$def['topic']['title']}");
            }
        }
    }

    private function removeMaterial(ClassModel $class, array $def, int $demoId): void
    {
        $title = $def['material']['title'];
        $demoFile = 'demo-' . strtolower($def['code']) . '.pdf';

        foreach (SubjectMaterial::where('class_id', $class->id)->where('title', $title)->get() as $material) {
            if (basename((string) $material->file_path) !== $demoFile) {
                $this->warn("  Kept (a real file replaced the demo PDF): {$title}");
                continue;
            }

            if (MaterialPayment::where('subject_material_id', $material->id)->where('student_id', '!=', $demoId)->exists()
                || $this->hasLivePayment('material', $material->id, $demoId)) {
                if ($material->status !== 'inactive') {
                    $material->update(['status' => 'inactive']);
                    $this->changes++;
                }
                $this->warn("  Hidden, not deleted (a student has paid or started paying for it): {$title}");
                continue;
            }

            $this->files[] = $material->file_path;
            $material->delete();
            $this->changes++;
            $this->line("  Delete PDF: {$title}");
        }
    }

    /** The seeder enrolled the demo student for free; undo that once the class holds nothing for them. */
    private function removeEnrolment(ClassModel $class, int $demoId): void
    {
        $hasContent = Lesson::whereHas('topic', fn ($q) => $q->where('class_id', $class->id))->where('status', 'published')->exists()
            || SubjectMaterial::where('class_id', $class->id)->where('status', 'active')->exists();

        if (!$demoId || $hasContent) {
            return;
        }

        $removed = ClassEnrollment::where('class_id', $class->id)
            ->where('student_id', $demoId)
            ->where('amount_paid', 0)
            ->delete();

        if ($removed) {
            $this->changes++;
            $this->line('  Remove the demo student\'s enrolment');
        }
    }

    /** A real student who bought the whole class may have paid for demo lessons: you decide on refunds. */
    private function reportBundleBuyers(ClassModel $class, int $demoId): void
    {
        $buyers = ClassBundlePayment::with('student')
            ->where('class_id', $class->id)
            ->where('student_id', '!=', $demoId)
            ->get();

        foreach ($buyers as $payment) {
            $who = $payment->student->email ?? "student #{$payment->student_id}";
            $this->warn("  CHECK: {$who} paid UGX " . number_format($payment->amount_paid) . ' for this whole class (record kept).');
        }
    }

    private function removeClassIfEmpty(ClassModel $class, int $demoId): void
    {
        $inUse = Topic::where('class_id', $class->id)->exists()
            || SubjectMaterial::where('class_id', $class->id)->exists()
            || Exam::where('class_id', $class->id)->exists()
            || ClassBundlePayment::where('class_id', $class->id)->exists()
            || ClassEnrollment::where('class_id', $class->id)->where('student_id', '!=', $demoId)->exists()
            || DB::table('certificates')->where('class_id', $class->id)->exists()
            || PaymentTransaction::whereIn('payment_type', ['class', 'bundle'])->where('payable_id', $class->id)->exists();

        if ($inUse) {
            $this->line('  Class kept: it still has content, students or payment records.');
            return;
        }

        $class->delete();
        $this->changes++;
        $this->line('  Delete the now empty class');
    }

    /** The seeder only creates its own subject (FIQ-DEMO) when no Fiqh subject existed. */
    private function removeDemoSubject(): void
    {
        $subject = Subject::where('code', 'FIQ-DEMO')->first();
        if (!$subject) {
            return;
        }

        foreach (['topics', 'subject_materials', 'exams', 'class_subjects'] as $table) {
            if (Schema::hasTable($table) && DB::table($table)->where('subject_id', $subject->id)->exists()) {
                return;
            }
        }

        $subject->delete();
        $this->changes++;
        $this->newLine();
        $this->line('Delete the unused demo subject (FIQ-DEMO)');
    }

    private function hasLivePayment(string $type, int $id, int $demoId): bool
    {
        return PaymentTransaction::where('payment_type', $type)
            ->where('payable_id', $id)
            ->where('student_id', '!=', $demoId)
            ->whereIn('status', self::LIVE_PAYMENTS)
            ->exists();
    }

    private function join(array $reasons): string
    {
        return implode('; ', $reasons);
    }
}
