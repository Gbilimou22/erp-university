<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Représente une salle d’un campus et ses réservations dans l’emploi du temps. */
class Room extends Model
{
    protected $fillable = ['campus_id', 'code', 'name', 'capacity', 'type', 'is_active'];

    /**
     * Déclare les conversions de types Eloquent configurées pour les attributs de ce modèle.
     */
    protected function casts(): array
    {
        return ['capacity' => 'integer', 'is_active' => 'boolean'];
    }

    /**
     * Expose une relation plusieurs-vers-un entre ce modèle et Campus.
     */
    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    /**
     * Expose une relation un-à-plusieurs entre ce modèle et TimetableEntry.
     */
    public function timetableEntries(): HasMany
    {
        return $this->hasMany(TimetableEntry::class);
    }
}
