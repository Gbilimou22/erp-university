<?php

namespace App\Console\Commands;

use App\Models\AssessmentAttempt;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Supprime les détails des signaux 30 jours après la publication définitive de la note. */
class PurgeAssessmentAntiCheatSignals extends Command
{
    protected $signature = 'assessments:purge-anticheat-signals';

    protected $description = 'Purge les signalements anti-triche arrivés à échéance de conservation.';

    public function handle(): int
    {
        $cutoff = now()->subDays(30);
        $purged = 0;

        DB::table('assessment_attempts as attempts')
            ->join('grades', function ($join) {
                $join->on('grades.assessment_id', '=', 'attempts.assessment_id')
                    ->on('grades.enrollment_id', '=', 'attempts.enrollment_id');
            })
            ->where('grades.status', 'published')
            ->whereNotNull('grades.published_at')
            ->where('grades.published_at', '<=', $cutoff)
            ->where('attempts.focus_violations', '>', 0)
            ->select('attempts.id')
            ->distinct()
            ->orderBy('attempts.id')
            ->chunkById(100, function ($attempts) use (&$purged) {
                $attemptIds = $attempts->pluck('id')->all();
                if ($attemptIds === []) {
                    return;
                }

                DB::transaction(function () use ($attemptIds, &$purged) {
                    DB::table('assessment_attempt_violations')->whereIn('attempt_id', $attemptIds)->delete();
                    AssessmentAttempt::query()->whereIn('id', $attemptIds)->update([
                        'focus_violations' => 0,
                        'anti_cheat_reviewed_at' => null,
                        'anti_cheat_reviewed_by' => null,
                    ]);
                    DB::table('assessment_attempts')
                        ->whereIn('id', $attemptIds)
                        ->where('submission_reason', 'anti_cheat_limit')
                        ->update(['submission_reason' => 'student']);
                    $purged += count($attemptIds);
                });
            }, 'attempts.id', 'id');

        $this->info("{$purged} signalement(s) purgé(s).");

        return self::SUCCESS;
    }
}
