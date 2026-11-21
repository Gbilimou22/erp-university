<?php
// Rôle du fichier : app/Http/Controllers/Controller.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

// Rôle de la classe : Controller — encapsuler uniquement les responsabilités propres à ce domaine.
abstract class Controller
{
    use AuthorizesRequests;
}
