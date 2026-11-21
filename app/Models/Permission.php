<?php
// FICHIER MAINTENABLE : app/Models/Permission.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

// SECTION FRANCAISE : classe Permission — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class Permission extends Model
{
    protected $fillable = ['name', 'label'];

    // SECTION FRANCAISE : methode roles — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_permission');
    }
}
