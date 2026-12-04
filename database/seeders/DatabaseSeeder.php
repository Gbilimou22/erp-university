<?php
// Rôle du fichier : DatabaseSeeder.php — configuration ou comportement maintenu.

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use RuntimeException;

// DatabaseSeeder encapsule les responsabilités propres à ce composant.
class DatabaseSeeder extends Seeder
{
    // Peuple les données requises ou les données de démonstration.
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
