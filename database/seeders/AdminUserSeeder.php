<?php
// Rôle du fichier : database/seeders/AdminUserSeeder.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

// Rôle de la classe : AdminUserSeeder — encapsuler uniquement les responsabilités propres à ce domaine.
class AdminUserSeeder extends Seeder
{
    // Rôle de la méthode : run — effectue le traitement métier propre à run.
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
