<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Inertia\Inertia;
use Inertia\Response;

/** Valide le jeton de réinitialisation et enregistre un nouveau mot de passe. */
class NewPasswordController extends Controller
{
    /**
     * Affiche le formulaire avec le jeton reçu et l’adresse courriel fournie dans la requête.
     */
    public function create(Request $request, string $token): Response
    {
        $email = $request->query('email');

        return Inertia::render('Auth/ResetPassword', [
            'email' => is_string($email) ? $email : '',
            'token' => $token,
        ]);
    }

    /**
     * Réinitialise le mot de passe avec un jeton valide, confirme l’adresse et lève l’obligation de changement initial.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', PasswordRule::defaults(), 'confirmed'],
        ]);

        $status = Password::reset($validated, function (User $user, string $password) {
            $user->forceFill([
                'password' => $password,
                'email_verified_at' => $user->email_verified_at ?? now(),
                'must_change_password' => false,
                'remember_token' => Str::random(60),
            ])->save();
        });

        if ($status !== Password::PASSWORD_RESET) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Ce lien est invalide ou a expiré. Demandez un nouveau lien de réinitialisation.']);
        }

        return redirect()->route('login')->with('status', 'Votre adresse e-mail est vérifiée et votre mot de passe a été défini. Vous pouvez vous connecter.');
    }
}
