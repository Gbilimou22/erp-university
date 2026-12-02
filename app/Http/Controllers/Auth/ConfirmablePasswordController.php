<?php
// Rôle du fichier : app/Http/Controllers/Auth/ConfirmablePasswordController.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

// Rôle de la classe : ConfirmablePasswordController — encapsuler uniquement les responsabilités propres à ce domaine.
class ConfirmablePasswordController extends Controller
{
    /**
     * Show the confirm password view.
     */
    // Rôle de la méthode : show — charge une ressource précise avec ses relations utiles.
    public function show(): Response
    {
        return Inertia::render('Auth/ConfirmPassword');
    }

    /**
     * Confirm the user's password.
     */
    // Rôle de la méthode : store — valide puis enregistre une nouvelle ressource.
    public function store(Request $request): RedirectResponse
    {
        if (! Auth::guard('web')->validate([
            'email' => $request->user()->email,
            'password' => $request->password,
        ])) {
            throw ValidationException::withMessages([
                'password' => __('auth.password'),
            ]);
        }

        $request->session()->put('auth.password_confirmed_at', time());

        return redirect()->intended(route('dashboard', absolute: false));
    }
}
