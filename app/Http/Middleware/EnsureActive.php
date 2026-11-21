<?php
// FICHIER MAINTENABLE : app/Http/Middleware/EnsureActive.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// SECTION FRANCAISE : classe EnsureActive — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class EnsureActive
{
    // SECTION FRANCAISE : methode handle — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->is_active, 403);

        return $next($request);
    }
}
