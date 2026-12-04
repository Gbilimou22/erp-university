<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

/** Fournit l’écran d’inscription publique lorsqu’il est activé dans le parcours d’authentification. */
class RegisteredUserController extends Controller
{
    /**
     * Retourne la page d’inscription d’un compte.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Register');
    }

}
