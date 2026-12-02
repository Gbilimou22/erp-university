<?php
// Rôle du fichier : app/Http/Controllers/Auth/PasswordController.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

// Rôle de la classe : PasswordController — encapsuler uniquement les responsabilités propres à ce domaine.
class PasswordController extends Controller
{
    /**
     * Update the user's password.
     */
    // Rôle de la méthode : update — autorise une modification selon le périmètre de la donnée.
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', Password::defaults(), 'confirmed'],
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back();
    }
}
