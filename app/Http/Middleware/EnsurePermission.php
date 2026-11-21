<?php
// Rôle du fichier : app/Http/Middleware/EnsurePermission.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Rôle de la classe : EnsurePermission — encapsuler uniquement les responsabilités propres à ce domaine.
class EnsurePermission
{
    // Rôle de la méthode : handle — constitue le point d’entrée du traitement automatisé.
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
