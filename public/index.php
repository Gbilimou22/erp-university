<?php
// Rôle du fichier : public/index.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.
// ROLE DU FICHIER : public/index.php ? s?pare clairement les responsabilit?s de ce code Laravel pour la maintenance en ?quipe.
// MAINTENANCE : conserver les validations, les autorisations, les transactions et les tests associ?s ? cette logique.

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Determine if the application is in maintenance mode...
// Contr?le m?tier ou technique : poursuivre uniquement si toutes les conditions sont satisfaites.
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
