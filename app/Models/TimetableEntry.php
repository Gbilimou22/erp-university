<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Décrit un créneau d’emploi du temps et les groupes, matière, enseignant et salle concernés. */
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

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et SubjectTeacherAssignment.
     */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(SubjectTeacherAssignment::class, 'subject_teacher_assignment_id');
    }

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et ClassGroup.
     */
    public function classGroup(): BelongsTo
    {
        return $this->belongsTo(ClassGroup::class, 'class_id');
    }

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et Subject.
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et User.
     */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et Room.
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et Program.
     */
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }
}
