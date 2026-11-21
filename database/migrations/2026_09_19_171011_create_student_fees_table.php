<?php
// Rôle du fichier : database/migrations/2026_09_19_171011_create_student_fees_table.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    // Rôle de la méthode : up — applique les modifications du schéma prévues par cette migration.
    public function up(): void
    {
        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::create('student_fees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_id')->constrained()->cascadeOnDelete();
            $table->string('title'); // ex: Frais de scolarité Semestre 1
            $table->decimal('amount', 12, 2);
            $table->date('due_date');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    // Rôle de la méthode : down — annule cette migration lorsque les dépendances permettent un retour sûr.
    public function down(): void
    {
        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::dropIfExists('student_fees');
    }
};
