<?php
// Rôle du fichier : app/Models/TeachingSession.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Rôle de la classe : TeachingSession — encapsuler uniquement les responsabilités propres à ce domaine.
class TeachingSession extends Model
{
    protected $fillable = [
        'subject_teacher_assignment_id',
        'recorded_by',
        'delivered_on',
        'hours',
        'topic',
    ];

    // Rôle de la méthode : casts — effectue le traitement métier propre à casts.
    protected function casts(): array
    {
        return [
            'delivered_on' => 'date',
            'hours' => 'decimal:2',
        ];
    }

    // Rôle de la méthode : assignment — associe les entités concernées après vérification de leur compatibilité.
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(SubjectTeacherAssignment::class, 'subject_teacher_assignment_id');
    }

    // Rôle de la méthode : recorder — effectue le traitement métier propre à recorder.
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
