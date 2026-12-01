<?php
// Rôle du fichier : app/Http/Controllers/Auth/PasswordResetLinkController.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Inertia\Inertia;
use Inertia\Response;

// Rôle de la classe : PasswordResetLinkController — encapsuler uniquement les responsabilités propres à ce domaine.
class PasswordResetLinkController extends Controller
{
    // Rôle de la méthode : create — autorise la création d’une ressource selon les rôles et permissions.
    public function create(Request $request): Response
    {
        return Inertia::render('Auth/ForgotPassword', [
            'status' => session('status'),
        ]);
    }

    public function store(Request $request): \Illuminate\Http\RedirectResponse
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        Password::sendResetLink($validated);

        return back()->with('status', 'Si un compte est associé à cette adresse, un lien de réinitialisation lui a été envoyé.');
    }
}
