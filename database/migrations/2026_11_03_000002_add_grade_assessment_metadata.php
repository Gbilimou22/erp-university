<?php
// Rôle du fichier : database/migrations/2026_11_03_000002_add_grade_assessment_metadata.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Rôle de la méthode : up — applique les modifications du schéma prévues par cette migration.
    public function up(): void
    {
        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::table('grades', function (Blueprint $table) {
            $table->string('assessment_label', 100)->nullable();
            $table->foreignId('entered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unique(
                ['enrollment_id', 'subject_id', 'type', 'assessment_label'],
                'grades_assessment_unique'
            );
        });
    }

    // Rôle de la méthode : down — annule cette migration lorsque les dépendances permettent un retour sûr.
    public function down(): void
    {
        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::table('grades', function (Blueprint $table) {
            $table->dropUnique('grades_assessment_unique');
            $table->dropConstrainedForeignId('entered_by');
            $table->dropColumn('assessment_label');
        });
    }
};
