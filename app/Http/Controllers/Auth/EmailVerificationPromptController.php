<?php
// FICHIER MAINTENABLE : app/Http/Controllers/Auth/EmailVerificationPromptController.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

// SECTION FRANCAISE : classe EmailVerificationPromptController — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class EmailVerificationPromptController extends Controller
{
    /**
     * Display the email verification prompt.
     */
    // SECTION FRANCAISE : methode __invoke — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function __invoke(Request $request): RedirectResponse|Response
    {
        return $request->user()->hasVerifiedEmail()
                    ? redirect()->intended(route('dashboard', absolute: false))
                    : Inertia::render('Auth/VerifyEmail', ['status' => session('status')]);
    }
}
