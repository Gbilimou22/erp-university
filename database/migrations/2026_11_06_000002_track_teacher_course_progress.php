<?php
// Migration : Suit teacher course progress.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Applique les modifications du schéma définies par cette migration.
    public function up(): void
    {
        // Étend ou adapte la table subject_teacher_assignments.
        Schema::table('subject_teacher_assignments', function (Blueprint $table) {
            $table->decimal('planned_hours', 7, 2)->nullable()->after('academic_year_id');
        });

        // Crée la table teaching_sessions et ses contraintes.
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

    // Annule ces modifications lorsque toutes les dépendances le permettent.
    public function down(): void
    {
        // Supprime la table teaching_sessions lors du retour arrière.
        Schema::dropIfExists('teaching_sessions');

        // Étend ou adapte la table subject_teacher_assignments.
        Schema::table('subject_teacher_assignments', function (Blueprint $table) {
            $table->dropColumn('planned_hours');
        });
    }
};
