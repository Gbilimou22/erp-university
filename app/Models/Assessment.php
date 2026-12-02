<?php
// Rôle du fichier : app/Models/Assessment.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Rôle de la classe : Assessment — encapsuler uniquement les responsabilités propres à ce domaine.
class Assessment extends Model
{
    protected $fillable = [
        'teacher_id', 'subject_id', 'department_id', 'academic_year_id', 'title', 'instructions',
        'type', 'starts_at', 'ends_at', 'duration_minutes', 'anti_cheat_enabled', 'status', 'launched_at',
    ];

    // Rôle de la méthode : casts — effectue le traitement métier propre à casts.
    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'launched_at' => 'datetime', 'anti_cheat_enabled' => 'boolean'];
    }

    // Rôle de la méthode : teacher — effectue le traitement métier propre à teacher.
    public function teacher(): BelongsTo { return $this->belongsTo(User::class, 'teacher_id'); }
    // Rôle de la méthode : subject — effectue le traitement métier propre à subject.
    public function subject(): BelongsTo { return $this->belongsTo(Subject::class); }
    // Rôle de la méthode : department — effectue le traitement métier propre à department.
    public function department(): BelongsTo { return $this->belongsTo(Department::class); }
    // Rôle de la méthode : academicYear — effectue le traitement métier propre à academicYear.
    public function academicYear(): BelongsTo { return $this->belongsTo(AcademicYear::class); }
    // Rôle de la méthode : questions — effectue le traitement métier propre à questions.
    public function questions(): HasMany { return $this->hasMany(AssessmentQuestion::class)->orderBy('position'); }
    // Rôle de la méthode : attempts — effectue le traitement métier propre à attempts.
    public function attempts(): HasMany { return $this->hasMany(AssessmentAttempt::class); }
}
