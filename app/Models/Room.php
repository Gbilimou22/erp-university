<?php
// FICHIER MAINTENABLE : app/Models/Room.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// SECTION FRANCAISE : classe Room — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class Room extends Model
{
    protected $fillable = ['campus_id', 'code', 'name', 'capacity', 'type', 'is_active'];

    // SECTION FRANCAISE : methode casts — execute la logique metier puis controle, retourne ou persiste le resultat.
    protected function casts(): array
    {
        return ['capacity' => 'integer', 'is_active' => 'boolean'];
    }

    // SECTION FRANCAISE : methode campus — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    // SECTION FRANCAISE : methode timetableEntries — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function timetableEntries(): HasMany
    {
        return $this->hasMany(TimetableEntry::class);
    }
}
