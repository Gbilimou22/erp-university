<?php
// Migration : Crée subjects table.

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
        // Crée la table subjects et ses contraintes.
        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_unit_id')->constrained()->cascadeOnDelete();
            $table->string('name'); // ex: Base de données PostgreSQL
            $table->string('code')->unique();
            $table->decimal('coefficient', 4, 2)->default(1.00);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    // Annule ces modifications lorsque toutes les dépendances le permettent.
    public function down(): void
    {
        // Supprime la table subjects lors du retour arrière.
        Schema::dropIfExists('subjects');
    }
};
