<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Refuse les requêtes des comptes désactivés avant de poursuivre le traitement. */
class EnsureActive
{
    /**
     * Empêche un compte désactivé d’accéder aux routes protégées.
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->is_active, 403);

        return $next($request);
    }
}
