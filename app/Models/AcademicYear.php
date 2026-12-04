<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/** Représente une année universitaire et relie son calendrier aux inscriptions, aux notes et aux cursus. */
class AcademicYear extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'start_date',
        'end_date',
        'is_current',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'is_current' => 'boolean',
    ];

    /**
     * Expose une relation un-à-plusieurs entre ce modèle et Enrollment.
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /**
     * Expose une relation indirecte un-à-plusieurs entre ce modèle et Grade.
     */
    public function grades(): HasManyThrough
    {
        return $this->hasManyThrough(Grade::class, Enrollment::class, 'academic_year_id', 'enrollment_id', 'id', 'id');
    }

    /**
     * Expose une relation un-à-plusieurs entre ce modèle et Curriculum.
     */
    public function curricula(): HasMany
    {
        return $this->hasMany(Curriculum::class);
    }
}
