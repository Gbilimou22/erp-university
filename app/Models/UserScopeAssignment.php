<?php
// FICHIER MAINTENABLE : app/Models/UserScopeAssignment.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// SECTION FRANCAISE : classe UserScopeAssignment — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class UserScopeAssignment extends Model
{
    protected $fillable = ['user_id', 'scope_type', 'scope_id'];

    // SECTION FRANCAISE : methode user — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
