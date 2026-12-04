<?php
// Rôle du fichier : console.php — configuration ou comportement maintenu.

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Expose une commande de démonstration dans Artisan.
Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Soumet automatiquement les évaluations expirées sans chevauchement d’exécution.
Schedule::command('assessments:submit-expired')
    ->everyMinute()
    ->withoutOverlapping();
