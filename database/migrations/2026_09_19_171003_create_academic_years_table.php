<?php
// Migration : Crée academic years table.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    // Applique les modifications du schéma définies par cette migration.
    public function up(): void
    {
        // Crée la table academic_years et ses contraintes.
        Schema::create('academic_years', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // ex: 2025-2026
            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('is_current')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    // Annule ces modifications lorsque toutes les dépendances le permettent.
    public function down(): void
    {
        // Supprime la table academic_years lors du retour arrière.
        Schema::dropIfExists('academic_years');
    }
};
