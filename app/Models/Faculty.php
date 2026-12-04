<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/** Représente une faculté et ses départements, unités de cours et inscriptions. */
class Faculty extends Model
{
    use HasFactory;

    protected $fillable = [
        'campus_id',
        'code',
        'name',
        'description',
    ];

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et Campus.
     */
    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    /**
     * Expose une relation un-à-plusieurs entre ce modèle et Department.
     */
    public function departments(): HasMany
    {
        return $this->hasMany(Department::class);
    }

    /**
     * Expose une relation un-à-plusieurs entre ce modèle et Enrollment.
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /**
     * Expose une relation indirecte un-à-plusieurs entre ce modèle et Student.
     */
    public function students(): HasManyThrough
    {
        return $this->hasManyThrough(Student::class, Enrollment::class, 'faculty_id', 'id', 'id', 'student_id');
    }

    /**
     * Expose une relation un-à-plusieurs entre ce modèle et CourseUnit.
     */
    public function courseUnits(): HasMany
    {
        return $this->hasMany(CourseUnit::class);
    }

    /**
     * Expose la relation un-à-plusieurs entre cette faculté et ses facultés associées.
     */
    public function faculties()
{
    return $this->hasMany(Faculty::class);
}
}
