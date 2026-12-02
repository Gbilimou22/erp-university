<?php
// Rôle du fichier : app/Http/Middleware/RequirePasswordChange.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Rôle de la classe : RequirePasswordChange — encapsuler uniquement les responsabilités propres à ce domaine.
class RequirePasswordChange
{
    // Rôle de la méthode : handle — constitue le point d’entrée du traitement automatisé.
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->must_change_password && !$request->routeIs('first-login.password.*')) {
            return redirect()->route('first-login.password.edit');
        }

        return $next($request);
    }
}
