<?php
// FICHIER MAINTENABLE : app/Http/Controllers/Auth/FirstLoginPasswordController.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

// SECTION FRANCAISE : classe FirstLoginPasswordController — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class FirstLoginPasswordController extends Controller
{
    // SECTION FRANCAISE : methode edit — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function edit(Request $request): Response|RedirectResponse
    {
        if (!$request->user()->must_change_password) {
            return redirect()->route('dashboard');
        }

        return Inertia::render('Auth/FirstLoginPassword');
    }

    // SECTION FRANCAISE : methode update — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function update(Request $request): RedirectResponse
    {
        if (!$request->user()->must_change_password) {
            return redirect()->route('dashboard');
        }

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        if (Hash::check($validated['password'], $request->user()->password)) {
            throw ValidationException::withMessages([
                'password' => 'Choisissez un mot de passe différent du mot de passe temporaire.',
            ]);
        }

        $request->user()->forceFill([
            'password' => Hash::make($validated['password']),
            'must_change_password' => false,
        ])->save();

        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('success', 'Votre nouveau mot de passe est enregistré.');
    }
}
