<?php


namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

/** Gère l’affichage de connexion, l’authentification et la fermeture de session. */
class AuthenticatedSessionController extends Controller
{
    /**
     * Affiche le formulaire de connexion et transmet l’état du portail ainsi que le rôle présélectionné.
     */
    public function create(Request $request): Response
    {
        return Inertia::render('Auth/Login', [
            'canResetPassword' => Route::has('password.request'),
            'status' => session('status'),
            'role' => $request->query('role', 'student'), // Récupère le rôle sélectionné depuis le portail
        ]);
    }

    /**
     * Authentifie le compte, régénère sa session et redirige selon son rôle et ses obligations de sécurité.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $user = Auth::user();

        // Redirection conditionnelle selon le rôle de l'utilisateur
        return match ($user->role) {
            'admin' => redirect()->intended(route('admin.dashboard')),
            'registrar' => redirect()->intended(route('admin.dashboard')),
            'teacher' => redirect()->intended(route('teacher.dashboard')),
            'student' => redirect()->intended(route('student.dashboard')),
            'parent' => redirect()->intended(route('parent.dashboard')),
            default => redirect()->intended(route('dashboard')),
        };
    }

    /**
     * Ferme la session, invalide son jeton et renouvelle le jeton CSRF.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
