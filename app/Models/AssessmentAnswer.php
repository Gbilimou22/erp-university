<?php
// Rôle du fichier : app/Models/AssessmentAnswer.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Rôle de la classe : AssessmentAnswer — encapsuler uniquement les responsabilités propres à ce domaine.
class AssessmentAnswer extends Model
{
    protected $fillable = ['attempt_id', 'question_id', 'option_id', 'answer_text'];
    // Rôle de la méthode : attempt — effectue le traitement métier propre à attempt.
    public function attempt(): BelongsTo { return $this->belongsTo(AssessmentAttempt::class, 'attempt_id'); }
    // Rôle de la méthode : question — effectue le traitement métier propre à question.
    public function question(): BelongsTo { return $this->belongsTo(AssessmentQuestion::class); }
    // Rôle de la méthode : option — effectue le traitement métier propre à option.
    public function option(): BelongsTo { return $this->belongsTo(AssessmentOption::class); }
}
