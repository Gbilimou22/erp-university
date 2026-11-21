<?php
// FICHIER MAINTENABLE : database/migrations/2026_11_06_000002_track_teacher_course_progress.php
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
        Schema::table('subject_teacher_assignments', function (Blueprint $table) {
            $table->decimal('planned_hours', 7, 2)->nullable()->after('academic_year_id');
        });

        // SECTION FRANCAISE : migration de schema — ajuste une structure PostgreSQL avec une strategie reversible.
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

    // SECTION FRANCAISE : methode down — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function down(): void
    {
        Schema::dropIfExists('teaching_sessions');

        // SECTION FRANCAISE : migration de schema — ajuste une structure PostgreSQL avec une strategie reversible.
        Schema::table('subject_teacher_assignments', function (Blueprint $table) {
            $table->dropColumn('planned_hours');
        });
    }
};
