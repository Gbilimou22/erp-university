<?php
// Rôle du fichier : app/Models/Role.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

// Rôle de la classe : Role — encapsuler uniquement les responsabilités propres à ce domaine.
class Role extends Model
{
    protected $fillable = ['name', 'label'];

    // Rôle de la méthode : users — effectue le traitement métier propre à users.
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'role_user');
    }

    // Rôle de la méthode : permissions — effectue le traitement métier propre à permissions.
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_permission');
    }
}
