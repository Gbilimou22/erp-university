<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Représente un groupe de classe associé à un programme et à une année universitaire. */
class ClassGroup extends Model
{
    use HasUuids;

    protected $table = 'classes';

    protected $fillable = [
        'program_id',
        'academic_year_id',
        'code',
        'name',
        'level',
        'level_code',
        'capacity',
    ];

    /**
     * Déclare les conversions de types Eloquent configurées pour les attributs de ce modèle.
     */
    protected function casts(): array
    {
        return ['level' => 'integer', 'capacity' => 'integer'];
    }

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et Program.
     */
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et AcademicYear.
     */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /**
     * Expose une relation un-à-plusieurs entre ce modèle et Enrollment.
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class, 'class_id');
    }
}
