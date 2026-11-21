<?php
// FICHIER MAINTENABLE : app/Models/Campus.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// SECTION FRANCAISE : classe Campus — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class Campus extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'address',
    ];

    /**
     * Un campus héberge plusieurs facultés.
     */
    // SECTION FRANCAISE : methode faculties — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function faculties(): HasMany
    {
        return $this->hasMany(Faculty::class);
    }

    // SECTION FRANCAISE : methode rooms — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }
}
