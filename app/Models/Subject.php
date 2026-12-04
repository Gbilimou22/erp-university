<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Représente une matière, son unité de cours, ses enseignants et ses notes. */
class Subject extends Model
{
    use HasFactory;

    protected $fillable = [
        'course_unit_id',
        'department_id',
        'code',
        'name',
        'coefficient',
        'hours_cm',
        'hours_td',
        'hours_tp',
    ];

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et CourseUnit.
     */
    public function courseUnit(): BelongsTo
    {
        return $this->belongsTo(CourseUnit::class);
    }

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et Department.
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * Expose une relation un-à-plusieurs entre ce modèle et Grade.
     */
    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }

    /**
     * Expose une relation plusieurs-à-plusieurs entre ce modèle et User.
     */
    public function teachers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'subject_teacher_assignments', 'subject_id', 'teacher_id')
            ->withPivot('academic_year_id')->withTimestamps();
    }

    /**
     * Expose une relation un-à-plusieurs entre ce modèle et SubjectTeacherAssignment.
     */
    public function teacherAssignments(): HasMany
    {
        return $this->hasMany(SubjectTeacherAssignment::class);
    }
}
