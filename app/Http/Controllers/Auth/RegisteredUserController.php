<?php
// Rôle du fichier : app/Http/Controllers/Auth/RegisteredUserController.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

// Rôle de la classe : RegisteredUserController — encapsuler uniquement les responsabilités propres à ce domaine.
class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    // Rôle de la méthode : create — autorise la création d’une ressource selon les rôles et permissions.
    public function create(): Response
    {
        return Inertia::render('Auth/Register');
    }

}
