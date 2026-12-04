<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Représente une unité de cours pédagogique rattachée à une faculté et utilisée dans les cursus. */
class CourseUnit extends Model
{
    use HasFactory;

    protected $fillable = [
        'faculty_id',
        'code',
        'name',
        'credits',
    ];

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et Faculty.
     */
    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class);
    }

    /**
     * Expose une relation un-à-plusieurs entre ce modèle et Subject.
     */
    public function subjects(): HasMany
    {
        return $this->hasMany(Subject::class);
    }

    /**
     * Expose une relation plusieurs-à-plusieurs entre ce modèle et CurriculumSemester.
     */
    public function curriculumSemesters(): BelongsToMany
    {
        return $this->belongsToMany(CurriculumSemester::class, 'curriculum_course_units')
            ->withPivot('is_required')->withTimestamps();
    }
}
