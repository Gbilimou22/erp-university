<?php
// Rôle du fichier : app/Models/AssessmentAttempt.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Rôle de la classe : AssessmentAttempt — encapsuler uniquement les responsabilités propres à ce domaine.
class AssessmentAttempt extends Model
{
    protected $fillable = ['assessment_id', 'enrollment_id', 'started_at', 'submitted_at', 'score', 'status', 'submission_reason', 'focus_violations'];
    // Rôle de la méthode : casts — effectue le traitement métier propre à casts.
    protected function casts(): array { return ['started_at' => 'datetime', 'submitted_at' => 'datetime', 'score' => 'decimal:2']; }
    // Rôle de la méthode : assessment — effectue le traitement métier propre à assessment.
    public function assessment(): BelongsTo { return $this->belongsTo(Assessment::class); }
    // Rôle de la méthode : enrollment — effectue le traitement métier propre à enrollment.
    public function enrollment(): BelongsTo { return $this->belongsTo(Enrollment::class); }
    // Rôle de la méthode : answers — effectue le traitement métier propre à answers.
    public function answers(): HasMany { return $this->hasMany(AssessmentAnswer::class, 'attempt_id'); }
}
