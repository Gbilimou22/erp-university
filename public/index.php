<?php
// Point d’entrée HTTP : charge Laravel et traite la requête courante.

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Vérifie le mode maintenance avant le démarrage.
// Contr?le m?tier ou technique : poursuivre uniquement si toutes les conditions sont satisfaites.
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Charge les dépendances installées par Composer.
require __DIR__.'/../vendor/autoload.php';

// Initialise Laravel et transmet la requête HTTP.
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
