<?php
// Rôle du fichier : AdminUserSeeder.php — configuration ou comportement maintenu.

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

// AdminUserSeeder encapsule les responsabilités propres à ce composant.
class AdminUserSeeder extends Seeder
{
    // Peuple les données requises ou les données de démonstration.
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
