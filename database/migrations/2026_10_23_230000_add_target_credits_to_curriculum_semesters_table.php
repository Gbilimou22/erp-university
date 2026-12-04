<?php
// Migration : Ajoute target credits to curriculum semesters table.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Applique les modifications du schéma définies par cette migration.
    public function up(): void
    {
        // Étend ou adapte la table curriculum_semesters.
        Schema::table('curriculum_semesters', function (Blueprint $table) {
            $table->unsignedSmallInteger('target_credits')->nullable()->after('position');
        });
    }

    // Annule ces modifications lorsque toutes les dépendances le permettent.
    public function down(): void
    {
        // Étend ou adapte la table curriculum_semesters.
        Schema::table('curriculum_semesters', function (Blueprint $table) {
            $table->dropColumn('target_credits');
        });
    }
};
