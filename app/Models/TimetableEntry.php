<?php
// Rôle du fichier : app/Models/TimetableEntry.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Rôle de la classe : TimetableEntry — encapsuler uniquement les responsabilités propres à ce domaine.
class TimetableEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'subject_teacher_assignment_id',
        'class_id',
        'program_id',
        'subject_id',
        'teacher_id',
        'room_id',
        'level',
        'academic_year_id',
        'weekday', // ou day_of_week selon votre migration
        'start_time',
        'end_time',
        'type',
    ];

    // Rôle de la méthode : assignment — associe les entités concernées après vérification de leur compatibilité.
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(SubjectTeacherAssignment::class, 'subject_teacher_assignment_id');
    }

    // Rôle de la méthode : classGroup — effectue le traitement métier propre à classGroup.
    public function classGroup(): BelongsTo
    {
        return $this->belongsTo(ClassGroup::class, 'class_id');
    }

    // Rôle de la méthode : subject — effectue le traitement métier propre à subject.
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    // Rôle de la méthode : teacher — effectue le traitement métier propre à teacher.
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    // Rôle de la méthode : room — effectue le traitement métier propre à room.
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    // Rôle de la méthode : program — effectue le traitement métier propre à program.
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }
}
