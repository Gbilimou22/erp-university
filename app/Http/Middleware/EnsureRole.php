<?php
// Rôle du fichier : app/Http/Middleware/EnsureRole.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Rôle de la classe : EnsureRole — encapsuler uniquement les responsabilités propres à ce domaine.
class EnsureRole
{
    // Rôle de la méthode : handle — constitue le point d’entrée du traitement automatisé.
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
