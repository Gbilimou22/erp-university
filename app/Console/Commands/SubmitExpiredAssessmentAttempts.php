<?php
// FICHIER MAINTENABLE : app/Console/Commands/SubmitExpiredAssessmentAttempts.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Console\Commands;

use App\Models\Assessment;
use App\Models\AssessmentAttempt;
use App\Services\AssessmentSubmissionService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

// SECTION FRANCAISE : classe SubmitExpiredAssessmentAttempts — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class SubmitExpiredAssessmentAttempts extends Command
{
    protected $signature = 'assessments:submit-expired';

    protected $description = 'Soumet automatiquement les copies dont le délai est écoulé.';

    // SECTION FRANCAISE : methode handle — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function handle(AssessmentSubmissionService $submission): int
    {
        $submitted = 0;
        AssessmentAttempt::query()
            ->with('assessment')
            ->where('status', 'in_progress')
            ->chunkById(100, function ($attempts) use ($submission, &$submitted) {
                foreach ($attempts as $attempt) {
                    $assessment = $attempt->assessment;
                    if (! $assessment instanceof Assessment || now()->lte($submission->deadlineFor($attempt, $assessment))) {
                        continue;
                    }

                    try {
                        $submission->submit($attempt, $assessment, $submission->savedAnswers($attempt), 'timeout');
                        $submitted++;
                    } catch (Throwable $exception) {
                        $attempt->refresh();
                        if ($attempt->status === 'in_progress') {
                            Log::warning('Expired assessment submission failed.', [
                                'attempt_id' => $attempt->id,
                                'assessment_id' => $assessment->id,
                                'exception' => $exception::class,
                            ]);
                        }
                    }
                }
            });

        Assessment::query()->where('status', 'launched')->where('ends_at', '<=', now())->update(['status' => 'closed']);
        $this->info("{$submitted} copie(s) soumise(s) automatiquement.");

        return self::SUCCESS;
    }
}
