<?php
// Rôle du fichier : app/Http/Controllers/Auth/EmailVerificationPromptController.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

// Rôle de la classe : EmailVerificationPromptController — encapsuler uniquement les responsabilités propres à ce domaine.
class EmailVerificationPromptController extends Controller
{
    /**
     * Display the email verification prompt.
     */
    // Rôle de la méthode : __invoke — effectue le traitement métier propre à __invoke.
    public function __invoke(Request $request): RedirectResponse|Response
    {
        return $request->user()->hasVerifiedEmail()
                    ? redirect()->intended(route('dashboard', absolute: false))
                    : Inertia::render('Auth/VerifyEmail', ['status' => session('status')]);
    }
}
