<?php
// FICHIER MAINTENABLE : app/Http/Controllers/Auth/EmailVerificationNotificationController.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

// SECTION FRANCAISE : classe EmailVerificationNotificationController — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class EmailVerificationNotificationController extends Controller
{
    /**
     * Send a new email verification notification.
     */
    // SECTION FRANCAISE : methode store — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function store(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended(route('dashboard', absolute: false));
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', 'verification-link-sent');
    }
}
