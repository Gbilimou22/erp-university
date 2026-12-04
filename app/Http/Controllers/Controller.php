<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

/** Fournit aux contrôleurs applicatifs les comportements communs du socle Laravel. */
abstract class Controller
{
    use AuthorizesRequests;
}
