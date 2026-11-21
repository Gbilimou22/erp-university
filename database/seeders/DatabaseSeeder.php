<?php
// Rôle du fichier : database/seeders/DatabaseSeeder.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use RuntimeException;

// Rôle de la classe : DatabaseSeeder — encapsuler uniquement les responsabilités propres à ce domaine.
class DatabaseSeeder extends Seeder
{
    // Rôle de la méthode : run — effectue le traitement métier propre à run.
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Le peuplement synthétique est réservé aux environnements local et testing.');
        }

        $this->call([
            AdminUserSeeder::class,
            RolePermissionSeeder::class,
            CoherentDemoDataSeeder::class,
        ]);
    }
}
