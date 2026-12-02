<?php
// Rôle du fichier : database/migrations/2026_11_06_000002_track_teacher_course_progress.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Rôle de la méthode : up — applique les modifications du schéma prévues par cette migration.
    public function up(): void
    {
        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::table('subject_teacher_assignments', function (Blueprint $table) {
            $table->decimal('planned_hours', 7, 2)->nullable()->after('academic_year_id');
        });

        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::create('teaching_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subject_teacher_assignment_id')->constrained()->restrictOnDelete();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->date('delivered_on');
            $table->decimal('hours', 4, 2);
            $table->string('topic', 200);
            $table->timestamps();
            $table->index(['subject_teacher_assignment_id', 'delivered_on']);
        });
    }

    // Rôle de la méthode : down — annule cette migration lorsque les dépendances permettent un retour sûr.
    public function down(): void
    {
        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::dropIfExists('teaching_sessions');

        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::table('subject_teacher_assignments', function (Blueprint $table) {
            $table->dropColumn('planned_hours');
        });
    }
};
