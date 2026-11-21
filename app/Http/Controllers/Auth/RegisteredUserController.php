<?php
// FICHIER MAINTENABLE : app/Http/Controllers/Auth/RegisteredUserController.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

// SECTION FRANCAISE : classe RegisteredUserController — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    // SECTION FRANCAISE : methode create — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function create(): Response
    {
        return Inertia::render('Auth/Register');
    }

}
