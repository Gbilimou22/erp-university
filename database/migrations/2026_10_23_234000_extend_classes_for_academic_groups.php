<?php
// Rôle du fichier : database/migrations/2026_10_23_234000_extend_classes_for_academic_groups.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Rôle de la méthode : up — applique les modifications du schéma prévues par cette migration.
    public function up(): void
    {
        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::table('classes', function (Blueprint $table) {
            $table->foreignId('academic_year_id')->nullable()->after('program_id')->constrained()->restrictOnDelete();
            $table->string('level_code', 10)->nullable()->after('level');
            $table->unsignedSmallInteger('capacity')->default(60)->after('level_code');
            $table->unique(['program_id', 'academic_year_id', 'level_code', 'code'], 'classes_program_year_level_code_unique');
        });

        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::table('enrollments', function (Blueprint $table) {
            $table->foreignUuid('class_id')->nullable()->after('program_id')->constrained('classes')->nullOnDelete();
        });
    }

    // Rôle de la méthode : down — annule cette migration lorsque les dépendances permettent un retour sûr.
    public function down(): void
    {
        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::table('enrollments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('class_id');
        });

        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::table('classes', function (Blueprint $table) {
            $table->dropUnique('classes_program_year_level_code_unique');
            $table->dropConstrainedForeignId('academic_year_id');
            $table->dropColumn(['level_code', 'capacity']);
        });
    }
};
