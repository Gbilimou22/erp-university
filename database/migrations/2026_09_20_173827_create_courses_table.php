<?php
// Migration : Crée courses table.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Applique les modifications du schéma définies par cette migration.
    public function up(): void
    {
        // Crée la table courses et ses contraintes.
        Schema::create('courses', function (Blueprint $table) {
            // Clé primaire (UUID ou id standard selon votre convention)
            $table->uuid('id')->primary(); // Si UUID
            // $table->id(); // Si ID auto-incrémenté classique

            // Clé étrangère vers la table departments
            $table->foreignId('department_id')->constrained()->cascadeOnDelete(); // Utilisez foreignId si vous êtes sur des IDs classiques

            $table->string('code', 20);
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->integer('credits')->default(1);
            $table->timestamps();

            $table->unique(['department_id', 'code']);
        });
    }

    // Annule ces modifications lorsque toutes les dépendances le permettent.
    public function down(): void
    {
        // Supprime la table courses lors du retour arrière.
        Schema::dropIfExists('courses');
    }
};
