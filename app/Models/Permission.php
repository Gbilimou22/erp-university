<?php
// Rôle du fichier : app/Models/Permission.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

// Rôle de la classe : Permission — encapsuler uniquement les responsabilités propres à ce domaine.
class Permission extends Model
{
    protected $fillable = ['name', 'label'];

    // Rôle de la méthode : roles — effectue le traitement métier propre à roles.
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_permission');
    }
}
