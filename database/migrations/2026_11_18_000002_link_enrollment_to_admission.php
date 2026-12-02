<?php
// Rôle du fichier : database/migrations/2026_11_18_000002_link_enrollment_to_admission.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Rôle de la méthode : up — applique les modifications du schéma prévues par cette migration.
    public function up(): void
    {
        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::table('enrollments', function (Blueprint $table) {
            $table->foreignId('admission_id')->nullable()->unique()->constrained('admissions')->nullOnDelete();
        });
    }

    // Rôle de la méthode : down — annule cette migration lorsque les dépendances permettent un retour sûr.
    public function down(): void
    {
        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::table('enrollments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('admission_id');
            $table->dropUnique(['admission_id']);
        });
    }
};
