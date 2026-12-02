<?php
// Rôle du fichier : app/Console/Commands/ResetAssessmentData.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

// Rôle de la classe : ResetAssessmentData — encapsuler uniquement les responsabilités propres à ce domaine.
class ResetAssessmentData extends Command
{
    protected $signature = 'assessments:reset {--force : Skip the confirmation prompt} {--dry-run : Show the rows that would be deleted without changing data}';

    protected $description = 'Delete assessment data and its attributable assessment grades.';

    // Rôle de la méthode : handle — constitue le point d’entrée du traitement automatisé.
    public function handle(): int
    {
        $gradeIds = $this->attributableGradeIds();
        $counts = $this->recordCounts($gradeIds->count());

        $this->table(['Assessment data', 'Rows'], [
            ['Assessments', $counts['assessments']],
            ['Questions', $counts['assessment_questions']],
            ['Options', $counts['assessment_options']],
            ['Attempts', $counts['assessment_attempts']],
            ['Answers', $counts['assessment_answers']],
            ['Attributable assessment grades', $counts['grades']],
        ]);

        if ($this->option('dry-run')) {
            $this->info('Dry run complete. No assessment rows were deleted.');

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm('This will permanently delete all assessment data. Do you wish to continue?')) {
            $this->info('Assessment reset cancelled.');

            return self::FAILURE;
        }

        $deleted = DB::transaction(function (): array {
            $gradeIds = $this->attributableGradeIds();
            $deleted = $this->recordCounts($gradeIds->count());

            DB::table('assessment_answers')->delete();
            DB::table('assessment_options')->delete();
            DB::table('assessment_attempts')->delete();
            DB::table('assessment_questions')->delete();
            DB::table('assessments')->delete();

            $deleted['grades'] = $gradeIds->isEmpty()
                ? 0
                : DB::table('grades')->whereIn('id', $gradeIds)->delete();

            return $deleted;
        });

        $this->info(sprintf(
            'Deleted %d assessment(s), %d question(s), %d option(s), %d attempt(s), %d answer(s), and %d attributable grade(s).',
            $deleted['assessments'],
            $deleted['assessment_questions'],
            $deleted['assessment_options'],
            $deleted['assessment_attempts'],
            $deleted['assessment_answers'],
            $deleted['grades'],
        ));

        return self::SUCCESS;
    }

    /**
     * Find only grade rows whose full assessment-write key is backed by an attempt.
     *
     * @return Collection<int, int>
     */
    // Rôle de la méthode : attributableGradeIds — effectue le traitement métier propre à attributableGradeIds.
    private function attributableGradeIds(): Collection
    {
        return DB::table('grades')
            ->whereNotNull('assessment_id')
            ->whereExists(function ($query) {
                $query->selectRaw('1')
                    ->from('assessments')
                    ->whereColumn('assessments.id', 'grades.assessment_id');
            })
            ->whereExists(function ($query) {
                $query->selectRaw('1')
                    ->from('assessment_attempts')
                    ->whereColumn('assessment_attempts.assessment_id', 'grades.assessment_id')
                    ->whereColumn('assessment_attempts.enrollment_id', 'grades.enrollment_id');
            })
            ->distinct()
            ->pluck('grades.id');
    }

    /**
     * @return array<string, int>
     */
    // Rôle de la méthode : recordCounts — effectue le traitement métier propre à recordCounts.
    private function recordCounts(int $gradeCount): array
    {
        return [
            'assessments' => DB::table('assessments')->count(),
            'assessment_questions' => DB::table('assessment_questions')->count(),
            'assessment_options' => DB::table('assessment_options')->count(),
            'assessment_attempts' => DB::table('assessment_attempts')->count(),
            'assessment_answers' => DB::table('assessment_answers')->count(),
            'grades' => $gradeCount,
        ];
    }
}
