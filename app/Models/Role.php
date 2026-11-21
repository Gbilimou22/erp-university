<?php
// FICHIER MAINTENABLE : app/Models/Role.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

// SECTION FRANCAISE : classe Role — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class Role extends Model
{
    protected $fillable = ['name', 'label'];

    // SECTION FRANCAISE : methode users — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'role_user');
    }

    // SECTION FRANCAISE : methode permissions — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_permission');
    }
}
