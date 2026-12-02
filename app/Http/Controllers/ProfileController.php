<?php
// Rôle du fichier : app/Http/Controllers/ProfileController.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

// Rôle de la classe : ProfileController — encapsuler uniquement les responsabilités propres à ce domaine.
class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    // Rôle de la méthode : edit — prépare une ressource existante pour sa modification.
    public function edit(Request $request): Response
    {
        return Inertia::render('Profile/Edit', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => session('status'),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    // Rôle de la méthode : update — autorise une modification selon le périmètre de la donnée.
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit');
    }

    /**
     * Delete the user's account.
     */
    // Rôle de la méthode : destroy — archive ou supprime la ressource selon les protections métier.
    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();
        if ($user->student()->exists()) {
            throw ValidationException::withMessages([
                'account' => 'Ce compte est lié à un dossier étudiant et ne peut pas être supprimé. Contactez l’administration pour demander sa désactivation.',
            ]);
        }

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
