<?php
// Rôle du fichier : app/Http/Controllers/Auth/EmailVerificationNotificationController.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

// Rôle de la classe : EmailVerificationNotificationController — encapsuler uniquement les responsabilités propres à ce domaine.
class EmailVerificationNotificationController extends Controller
{
    /**
     * Send a new email verification notification.
     */
    // Rôle de la méthode : store — valide puis enregistre une nouvelle ressource.
    public function store(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended(route('dashboard', absolute: false));
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', 'verification-link-sent');
    }
}
