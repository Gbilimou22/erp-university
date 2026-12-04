<?php
// Migration : Crée course units table.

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
        // Crée la table course_units et ses contraintes.
        Schema::create('course_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('faculty_id')->constrained()->cascadeOnDelete();
            $table->string('name'); // ex: UE Informatique fondamentale
            $table->string('code')->unique();
            $table->integer('credits');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    // Annule ces modifications lorsque toutes les dépendances le permettent.
    public function down(): void
    {
        // Supprime la table course_units lors du retour arrière.
        Schema::dropIfExists('course_units');
    }
};
