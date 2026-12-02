<?php
// Rôle du fichier : app/Models/Campus.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Rôle de la classe : Campus — encapsuler uniquement les responsabilités propres à ce domaine.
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
    // Rôle de la méthode : faculties — effectue le traitement métier propre à faculties.
    public function faculties(): HasMany
    {
        return $this->hasMany(Faculty::class);
    }

    // Rôle de la méthode : rooms — effectue le traitement métier propre à rooms.
    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }
}
