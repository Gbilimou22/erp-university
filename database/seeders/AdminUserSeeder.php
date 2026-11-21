<?php
// FICHIER MAINTENABLE : database/seeders/AdminUserSeeder.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

// SECTION FRANCAISE : classe AdminUserSeeder — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class AdminUserSeeder extends Seeder
{
    // SECTION FRANCAISE : methode run — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@university.edu'],
            [
                'name' => 'Super Admin',
                'password' => Hash::make('Admin123456!'),
                'role' => 'admin',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
    }
}
