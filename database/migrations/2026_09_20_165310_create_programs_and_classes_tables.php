<?php
// Migration : Crée programs and classes tables.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Applique les modifications du schéma définies par cette migration.
    public function up(): void
    {
        // Filières / Programmes
        if (!Schema::hasTable('programs')) {
            // Crée la table programs et ses contraintes.
            Schema::create('programs', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignId('department_id')->constrained()->cascadeOnDelete();
                $table->string('code', 20);
                $table->string('name', 150);
                $table->enum('degree_level', ['LICENCE', 'MASTER', 'DOCTORAT', 'DUT']);
                $table->integer('duration_years')->default(3);
                $table->timestamps();
            });
        }

        // Classes / Niveaux
        if (!Schema::hasTable('classes')) {
            // Crée la table classes et ses contraintes.
            Schema::create('classes', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('program_id')->constrained('programs')->onDelete('cascade');
                $table->string('code', 20);
                $table->string('name', 100);
                $table->integer('level');
                $table->timestamps();
            });
        }
    }

    // Annule ces modifications lorsque toutes les dépendances le permettent.
    public function down(): void
    {
        // Supprime la table classes lors du retour arrière.
        Schema::dropIfExists('classes');
        // Supprime la table programs lors du retour arrière.
        Schema::dropIfExists('programs');
    }
};
