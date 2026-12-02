<?php
// Rôle du fichier : app/Http/Controllers/Auth/AuthenticatedSessionController.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

// Rôle de la classe : AuthenticatedSessionController — encapsuler uniquement les responsabilités propres à ce domaine.
class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    // Rôle de la méthode : create — autorise la création d’une ressource selon les rôles et permissions.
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
    // Rôle de la méthode : store — valide puis enregistre une nouvelle ressource.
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
    // Rôle de la méthode : destroy — archive ou supprime la ressource selon les protections métier.
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
