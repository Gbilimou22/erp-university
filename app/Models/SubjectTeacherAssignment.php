<?php
// Rôle du fichier : app/Models/SubjectTeacherAssignment.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Rôle de la classe : SubjectTeacherAssignment — encapsuler uniquement les responsabilités propres à ce domaine.
class SubjectTeacherAssignment extends Model
{
    protected $table = 'subject_teacher_assignments';
    protected $fillable = ['subject_id', 'teacher_id', 'academic_year_id', 'planned_hours'];

    // Rôle de la méthode : subject — effectue le traitement métier propre à subject.
    public function subject(): BelongsTo { return $this->belongsTo(Subject::class); }
    // Rôle de la méthode : teacher — effectue le traitement métier propre à teacher.
    public function teacher(): BelongsTo { return $this->belongsTo(User::class, 'teacher_id'); }
    // Rôle de la méthode : academicYear — effectue le traitement métier propre à academicYear.
    public function academicYear(): BelongsTo { return $this->belongsTo(AcademicYear::class); }
    // Rôle de la méthode : timetableEntries — effectue le traitement métier propre à timetableEntries.
    public function timetableEntries(): HasMany { return $this->hasMany(TimetableEntry::class); }
    // Rôle de la méthode : teachingSessions — effectue le traitement métier propre à teachingSessions.
    public function teachingSessions(): HasMany { return $this->hasMany(TeachingSession::class); }
}
