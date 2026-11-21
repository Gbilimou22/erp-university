<?php
// FICHIER MAINTENABLE : database/migrations/2026_11_04_000002_drop_password_reset_codes_table.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('password_reset_codes');
    }

    public function down(): void
    {
        // The obsolete email-code flow is intentionally not restored.
    }
};
