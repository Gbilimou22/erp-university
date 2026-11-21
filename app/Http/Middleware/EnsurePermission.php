<?php
// FICHIER MAINTENABLE : app/Http/Middleware/EnsurePermission.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// SECTION FRANCAISE : classe EnsurePermission — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class EnsurePermission
{
    // SECTION FRANCAISE : methode handle — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        abort_unless($user, 403);

        foreach ($permissions as $permission) {
            if ($user->hasPermission($permission)) {
                return $next($request);
            }
        }

        abort(403);
    }
}
