<?php
// Rôle du fichier : database/migrations/2026_09_20_173827_create_courses_table.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Rôle de la méthode : up — applique les modifications du schéma prévues par cette migration.
    public function up(): void
    {
        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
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

    // Rôle de la méthode : down — annule cette migration lorsque les dépendances permettent un retour sûr.
    public function down(): void
    {
        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::dropIfExists('courses');
    }
};
