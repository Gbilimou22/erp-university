<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Définit une question, sa pondération et les choix associés à une évaluation. */
class AssessmentQuestion extends Model
{
    protected $fillable = ['assessment_id', 'question_text', 'type', 'points', 'position'];
    /**
     * Déclare les conversions de types Eloquent configurées pour les attributs de ce modèle.
     */
    protected function casts(): array { return ['points' => 'decimal:2']; }
    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et Assessment.
     */
    public function assessment(): BelongsTo { return $this->belongsTo(Assessment::class); }
    /**
     * Expose une relation un-à-plusieurs entre ce modèle et AssessmentOption.
     */
    public function options(): HasMany { return $this->hasMany(AssessmentOption::class, 'question_id')->orderBy('position'); }
}
