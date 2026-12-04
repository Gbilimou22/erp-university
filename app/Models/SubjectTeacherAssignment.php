<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Relie un enseignant à une matière pour une année et porte ses séances et horaires. */
class SubjectTeacherAssignment extends Model
{
    protected $table = 'subject_teacher_assignments';
    protected $fillable = ['subject_id', 'teacher_id', 'academic_year_id', 'planned_hours'];

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et Subject.
     */
    public function subject(): BelongsTo { return $this->belongsTo(Subject::class); }
    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et User.
     */
    public function teacher(): BelongsTo { return $this->belongsTo(User::class, 'teacher_id'); }
    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et AcademicYear.
     */
    public function academicYear(): BelongsTo { return $this->belongsTo(AcademicYear::class); }
    /**
     * Expose une relation un-à-plusieurs entre ce modèle et TimetableEntry.
     */
    public function timetableEntries(): HasMany { return $this->hasMany(TimetableEntry::class); }
    /**
     * Expose une relation un-à-plusieurs entre ce modèle et TeachingSession.
     */
    public function teachingSessions(): HasMany { return $this->hasMany(TeachingSession::class); }
}
