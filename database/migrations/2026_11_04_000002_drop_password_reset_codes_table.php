<?php
// Migration : Supprime password reset codes table.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Applique les modifications du schéma définies par cette migration.
    public function up(): void
    {
        // Supprime la table password_reset_codes lors du retour arrière.
        Schema::dropIfExists('password_reset_codes');
    }

    // Annule ces modifications lorsque toutes les dépendances le permettent.
    public function down(): void
    {
        // The obsolete email-code flow is intentionally not restored.
    }
};
