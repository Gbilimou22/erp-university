<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Stocke la réponse donnée par un étudiant à une question pendant une tentative. */
class AssessmentAnswer extends Model
{
    protected $fillable = ['attempt_id', 'question_id', 'option_id', 'answer_text'];
    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et AssessmentAttempt.
     */
    public function attempt(): BelongsTo { return $this->belongsTo(AssessmentAttempt::class, 'attempt_id'); }
    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et AssessmentQuestion.
     */
    public function question(): BelongsTo { return $this->belongsTo(AssessmentQuestion::class); }
    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et AssessmentOption.
     */
    public function option(): BelongsTo { return $this->belongsTo(AssessmentOption::class); }
}
