<?php
// Rôle du fichier : database/migrations/2026_09_19_171004_create_students_table.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Rôle de la méthode : up — applique les modifications du schéma prévues par cette migration.
    public function up(): void
    {
        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::create('students', function (Blueprint $table) {
            $table->id();

            // Clé étrangère liée à la table users
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');

            // Clé étrangère vers le département
            $table->foreignId('department_id')->nullable()->constrained('departments')->onDelete('set null');

            $table->string('registration_number')->unique();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('email')->unique();
            $table->string('phone')->nullable();
            $table->enum('gender', ['M', 'F']);
            $table->date('birth_date');
            $table->string('status')->default('active');

            $table->timestamps();
        });
    }

    // Rôle de la méthode : down — annule cette migration lorsque les dépendances permettent un retour sûr.
    public function down(): void
    {
        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::dropIfExists('students');
    }
};
