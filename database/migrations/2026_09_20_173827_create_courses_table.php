<?php
// FICHIER MAINTENABLE : database/migrations/2026_09_20_173827_create_courses_table.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // SECTION FRANCAISE : methode up — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function up(): void
    {
        // SECTION FRANCAISE : migration de schema — ajuste une structure PostgreSQL avec une strategie reversible.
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

            // Contrainte d'unicité : un code de cours doit être unique au sein d'un même département
            $table->unique(['department_id', 'code']);
        });
    }

    // SECTION FRANCAISE : methode down — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function down(): void
    {
        Schema::dropIfExists('courses');
    }
};
