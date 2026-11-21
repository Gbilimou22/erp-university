<?php
// FICHIER MAINTENABLE : app/Http/Controllers/Auth/VerifyEmailController.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;

// SECTION FRANCAISE : classe VerifyEmailController — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class VerifyEmailController extends Controller
{
    /**
     * Mark the authenticated user's email address as verified.
     */
    // SECTION FRANCAISE : methode __invoke — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function __invoke(EmailVerificationRequest $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended(route('dashboard', absolute: false).'?verified=1');
        }

        if ($request->user()->markEmailAsVerified()) {
            event(new Verified($request->user()));
        }

        return redirect()->intended(route('dashboard', absolute: false).'?verified=1');
    }
}
