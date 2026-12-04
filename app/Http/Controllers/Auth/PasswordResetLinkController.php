<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Inertia\Inertia;
use Inertia\Response;

/** Affiche le formulaire et envoie un lien de réinitialisation de mot de passe. */
class PasswordResetLinkController extends Controller
{
    /**
     * Affiche le formulaire de demande d’un lien de réinitialisation et le statut éventuel de l’envoi.
     */
    public function create(Request $request): Response
    {
        return Inertia::render('Auth/ForgotPassword', [
            'status' => session('status'),
        ]);
    }

    /**
     * Normalise et valide l’adresse, puis envoie un lien de réinitialisation sans révéler si le compte existe.
     */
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
