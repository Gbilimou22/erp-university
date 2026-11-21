<?php
// Rôle du fichier : app/Models/AssessmentQuestion.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Rôle de la classe : AssessmentQuestion — encapsuler uniquement les responsabilités propres à ce domaine.
class AssessmentQuestion extends Model
{
    protected $fillable = ['assessment_id', 'question_text', 'type', 'points', 'position'];
    // Rôle de la méthode : casts — effectue le traitement métier propre à casts.
    protected function casts(): array { return ['points' => 'decimal:2']; }
    // Rôle de la méthode : assessment — effectue le traitement métier propre à assessment.
    public function assessment(): BelongsTo { return $this->belongsTo(Assessment::class); }
    // Rôle de la méthode : options — effectue le traitement métier propre à options.
    public function options(): HasMany { return $this->hasMany(AssessmentOption::class, 'question_id')->orderBy('position'); }
}
