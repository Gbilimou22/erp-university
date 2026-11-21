<?php
// FICHIER MAINTENABLE : app/Http/Controllers/Auth/AuthenticatedSessionController.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

// SECTION FRANCAISE : classe AuthenticatedSessionController — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    // SECTION FRANCAISE : methode create — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function create(Request $request): Response
    {
        return Inertia::render('Auth/Login', [
            'canResetPassword' => Route::has('password.request'),
            'status' => session('status'),
            'role' => $request->query('role', 'student'), // Récupère le rôle sélectionné depuis le portail
        ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    // SECTION FRANCAISE : methode store — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $user = Auth::user();

        // Redirection conditionnelle selon le rôle de l'utilisateur
        return match ($user->role) {
            'admin'   => redirect()->intended(route('admin.dashboard')),
            'teacher' => redirect()->intended(route('teacher.dashboard')),
            'student' => redirect()->intended(route('student.dashboard')),
            'parent'  => redirect()->intended(route('parent.dashboard')),
            default   => redirect()->intended(route('dashboard')),
        };
    }

    /**
     * Destroy an authenticated session.
     */
    // SECTION FRANCAISE : methode destroy — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
