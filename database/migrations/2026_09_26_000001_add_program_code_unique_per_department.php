<?php
// Migration : Ajoute program code unique per department.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Applique les modifications du schéma définies par cette migration.
    public function up(): void
    {
        // Étend ou adapte la table programs.
        Schema::table('programs', function (Blueprint $table) {
            $table->unique(['department_id', 'code']);
        });
    }

    // Annule ces modifications lorsque toutes les dépendances le permettent.
    public function down(): void
    {
        // Étend ou adapte la table programs.
        Schema::table('programs', function (Blueprint $table) {
            $table->dropUnique(['department_id', 'code']);
        });
    }
};
