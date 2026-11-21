<?php
// FICHIER MAINTENABLE : app/Http/Controllers/Controller.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

// SECTION FRANCAISE : classe Controller — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
abstract class Controller
{
    use AuthorizesRequests;
}
