<?php
// Rôle du fichier : database/migrations/2026_11_05_000003_add_focus_violation_metadata_to_assessment_attempts.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Rôle de la méthode : up — applique les modifications du schéma prévues par cette migration.
    public function up(): void
    {
        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::table('assessment_attempts', function (Blueprint $table) {
            $table->string('submission_reason', 30)->default('student');
            $table->unsignedSmallInteger('focus_violations')->default(0);
        });
    }

    // Rôle de la méthode : down — annule cette migration lorsque les dépendances permettent un retour sûr.
    public function down(): void
    {
        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::table('assessment_attempts', function (Blueprint $table) {
            $table->dropColumn(['submission_reason', 'focus_violations']);
        });
    }
};
