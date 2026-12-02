<?php
// Rôle du fichier : app/Http/Middleware/EnsureActive.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Rôle de la classe : EnsureActive — encapsuler uniquement les responsabilités propres à ce domaine.
class EnsureActive
{
    // Rôle de la méthode : handle — constitue le point d’entrée du traitement automatisé.
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->is_active, 403);

        return $next($request);
    }
}
