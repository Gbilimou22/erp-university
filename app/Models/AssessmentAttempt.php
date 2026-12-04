<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Représente la tentative d’un étudiant, ses réponses, son échéance et son résultat. */
class AssessmentAttempt extends Model
{
    protected $fillable = ['assessment_id', 'enrollment_id', 'started_at', 'submitted_at', 'score', 'status', 'submission_reason', 'focus_violations'];
    /**
     * Déclare les conversions de types Eloquent configurées pour les attributs de ce modèle.
     */
    protected function casts(): array { return ['started_at' => 'datetime', 'submitted_at' => 'datetime', 'score' => 'decimal:2']; }
    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et Assessment.
     */
    public function assessment(): BelongsTo { return $this->belongsTo(Assessment::class); }
    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et Enrollment.
     */
    public function enrollment(): BelongsTo { return $this->belongsTo(Enrollment::class); }
    /**
     * Expose une relation un-à-plusieurs entre ce modèle et AssessmentAnswer.
     */
    public function answers(): HasMany { return $this->hasMany(AssessmentAnswer::class, 'attempt_id'); }
}
