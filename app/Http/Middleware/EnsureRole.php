<?php
// FICHIER MAINTENABLE : app/Http/Middleware/EnsureRole.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// SECTION FRANCAISE : classe EnsureRole — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class EnsureRole
{
    // SECTION FRANCAISE : methode handle — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        abort_unless($user, 403);

        $allowedRoles = array_map('strtolower', $roles);
        $allowed = false;

        foreach ($allowedRoles as $allowedRole) {
            if ($user->hasRole($allowedRole)) {
                $allowed = true;
                break;
            }
        }

        abort_unless($allowed, 403);

        return $next($request);
    }
}
