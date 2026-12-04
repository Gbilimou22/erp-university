<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Décrit un choix proposé pour une question à choix et indique s’il est correct. */
class AssessmentOption extends Model
{
    protected $fillable = ['question_id', 'option_text', 'is_correct', 'position'];
    /**
     * Déclare les conversions de types Eloquent configurées pour les attributs de ce modèle.
     */
    protected function casts(): array { return ['is_correct' => 'boolean']; }
    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et AssessmentQuestion.
     */
    public function question(): BelongsTo { return $this->belongsTo(AssessmentQuestion::class, 'question_id'); }
}
