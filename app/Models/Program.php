<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Représente un programme d’études rattaché à un département et à ses cursus. */
class Program extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'department_id',
        'code',
        'name',
        'degree_level',
        'duration_years',
    ];

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et Department.
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * Expose une relation un-à-plusieurs entre ce modèle et Curriculum.
     */
    public function curricula(): HasMany
    {
        return $this->hasMany(Curriculum::class);
    }
}
