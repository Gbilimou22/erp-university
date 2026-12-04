<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Représente un campus et les facultés et salles qui lui sont rattachées. */
class Campus extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'address',
    ];

    /**
     * Expose une relation un-à-plusieurs entre ce modèle et Faculty.
     */
    public function faculties(): HasMany
    {
        return $this->hasMany(Faculty::class);
    }

    /**
     * Expose une relation un-à-plusieurs entre ce modèle et Room.
     */
    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }
}
