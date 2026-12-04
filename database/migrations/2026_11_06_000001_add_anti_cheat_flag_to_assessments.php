<?php
// Migration : Ajoute anti cheat flag to assessments.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Applique les modifications du schéma définies par cette migration.
    public function up(): void
    {
        // Étend ou adapte la table assessments.
        Schema::table('assessments', function (Blueprint $table) {
            $table->boolean('anti_cheat_enabled')->default(false)->after('duration_minutes');
        });
    }

    // Annule ces modifications lorsque toutes les dépendances le permettent.
    public function down(): void
    {
        // Étend ou adapte la table assessments.
        Schema::table('assessments', function (Blueprint $table) {
            $table->dropColumn('anti_cheat_enabled');
        });
    }
};
