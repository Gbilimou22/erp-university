<?php
// Rôle du fichier : app/Models/AssessmentOption.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Rôle de la classe : AssessmentOption — encapsuler uniquement les responsabilités propres à ce domaine.
class AssessmentOption extends Model
{
    protected $fillable = ['question_id', 'option_text', 'is_correct', 'position'];
    // Rôle de la méthode : casts — effectue le traitement métier propre à casts.
    protected function casts(): array { return ['is_correct' => 'boolean']; }
    // Rôle de la méthode : question — effectue le traitement métier propre à question.
    public function question(): BelongsTo { return $this->belongsTo(AssessmentQuestion::class, 'question_id'); }
}
