<?php
// Rôle du fichier : database/migrations/2026_11_05_000003_add_department_scope_to_subjects_and_assessments.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Rôle de la méthode : up — applique les modifications du schéma prévues par cette migration.
    public function up(): void
    {
        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::table('subjects', function (Blueprint $table) {
            $table->foreignId('department_id')->nullable()->after('course_unit_id')->constrained()->nullOnDelete();
        });

        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::table('assessments', function (Blueprint $table) {
            $table->foreignId('department_id')->nullable()->after('subject_id')->constrained()->nullOnDelete();
            $table->index(['academic_year_id', 'department_id', 'status']);
        });
    }

    // Rôle de la méthode : down — annule cette migration lorsque les dépendances permettent un retour sûr.
    public function down(): void
    {
        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::table('assessments', function (Blueprint $table) {
            $table->dropIndex(['academic_year_id', 'department_id', 'status']);
            $table->dropConstrainedForeignId('department_id');
        });
        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::table('subjects', function (Blueprint $table) {
            $table->dropConstrainedForeignId('department_id');
        });
    }
};
