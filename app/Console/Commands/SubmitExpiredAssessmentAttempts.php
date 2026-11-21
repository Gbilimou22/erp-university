<?php
// Rôle du fichier : app/Console/Commands/SubmitExpiredAssessmentAttempts.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Console\Commands;

use App\Models\Assessment;
use App\Models\AssessmentAttempt;
use App\Services\AssessmentSubmissionService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

// Rôle de la classe : SubmitExpiredAssessmentAttempts — encapsuler uniquement les responsabilités propres à ce domaine.
class SubmitExpiredAssessmentAttempts extends Command
{
    protected $signature = 'assessments:submit-expired';

    protected $description = 'Soumet automatiquement les copies dont le délai est écoulé.';

    // Rôle de la méthode : handle — constitue le point d’entrée du traitement automatisé.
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
