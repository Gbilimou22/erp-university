<?php
// Rôle du fichier : app/Models/UserScopeAssignment.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Rôle de la classe : UserScopeAssignment — encapsuler uniquement les responsabilités propres à ce domaine.
class UserScopeAssignment extends Model
{
    protected $fillable = ['user_id', 'scope_type', 'scope_id'];

    // Rôle de la méthode : user — effectue le traitement métier propre à user.
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
