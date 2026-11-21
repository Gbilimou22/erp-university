<?php
// Rôle du fichier : app/Models/Grade.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Rôle de la classe : Grade — encapsuler uniquement les responsabilités propres à ce domaine.
class Grade extends Model
{
    use HasFactory;

    protected $fillable = [
        'enrollment_id',
        'subject_id',
        'score',
        'type',
        'assessment_label',
        'assessment_id',
        'entered_by',
        'status',
        'published_by',
        'published_at',
    ];

    protected $casts = [
        'score' => 'decimal:2',
        'published_at' => 'datetime',
    ];

    // Rôle de la méthode : enrollment — effectue le traitement métier propre à enrollment.
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    // Rôle de la méthode : subject — effectue le traitement métier propre à subject.
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    // Rôle de la méthode : assessment — effectue le traitement métier propre à assessment.
    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    // Rôle de la méthode : enteredBy — effectue le traitement métier propre à enteredBy.
    public function enteredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'entered_by');
    }

    // Rôle de la méthode : publishedBy — effectue le traitement métier propre à publishedBy.
    public function publishedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }
}
