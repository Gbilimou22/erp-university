<?php
// FICHIER MAINTENABLE : database/seeders/DatabaseSeeder.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use RuntimeException;

// SECTION FRANCAISE : classe DatabaseSeeder — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class DatabaseSeeder extends Seeder
{
    // SECTION FRANCAISE : methode run — execute la logique metier puis controle, retourne ou persiste le resultat.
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
