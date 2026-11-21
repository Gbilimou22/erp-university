<?php
// Rôle du fichier : app/Models/Room.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Rôle de la classe : Room — encapsuler uniquement les responsabilités propres à ce domaine.
class Room extends Model
{
    protected $fillable = ['campus_id', 'code', 'name', 'capacity', 'type', 'is_active'];

    // Rôle de la méthode : casts — effectue le traitement métier propre à casts.
    protected function casts(): array
    {
        return ['capacity' => 'integer', 'is_active' => 'boolean'];
    }

    // Rôle de la méthode : campus — effectue le traitement métier propre à campus.
    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    // Rôle de la méthode : timetableEntries — effectue le traitement métier propre à timetableEntries.
    public function timetableEntries(): HasMany
    {
        return $this->hasMany(TimetableEntry::class);
    }
}
