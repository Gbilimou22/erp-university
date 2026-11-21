<?php
// FICHIER MAINTENABLE : app/Http/Controllers/Auth/PasswordController.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

// SECTION FRANCAISE : classe PasswordController — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class PasswordController extends Controller
{
    /**
     * Update the user's password.
     */
    // SECTION FRANCAISE : methode update — execute la logique metier puis controle, retourne ou persiste le resultat.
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
