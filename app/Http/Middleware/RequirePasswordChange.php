<?php
// FICHIER MAINTENABLE : app/Http/Middleware/RequirePasswordChange.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// SECTION FRANCAISE : classe RequirePasswordChange — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class RequirePasswordChange
{
    // SECTION FRANCAISE : methode handle — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->must_change_password && !$request->routeIs('first-login.password.*')) {
            return redirect()->route('first-login.password.edit');
        }

        return $next($request);
    }
}
