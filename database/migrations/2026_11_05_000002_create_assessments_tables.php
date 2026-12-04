<?php
// Migration : Crée assessments tables.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Applique les modifications du schéma définies par cette migration.
    public function up(): void
    {
        // Crée la table assessments et ses contraintes.
        Schema::create('assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('subject_id')->constrained()->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->string('title', 150);
            $table->text('instructions')->nullable();
            $table->string('type', 20);
            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at');
            $table->unsignedSmallInteger('duration_minutes')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->timestampTz('launched_at')->nullable();
            $table->timestamps();
            $table->index(['academic_year_id', 'subject_id', 'status']);
        });

        // Crée la table assessment_questions et ses contraintes.
        Schema::create('assessment_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained()->cascadeOnDelete();
            $table->text('question_text');
            $table->string('type', 20);
            $table->decimal('points', 6, 2)->default(1);
            $table->unsignedSmallInteger('position');
            $table->timestamps();
            $table->unique(['assessment_id', 'position']);
        });

        // Crée la table assessment_options et ses contraintes.
        Schema::create('assessment_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained('assessment_questions')->cascadeOnDelete();
            $table->text('option_text');
            $table->boolean('is_correct')->default(false);
            $table->unsignedSmallInteger('position');
            $table->timestamps();
            $table->unique(['question_id', 'position']);
        });

        // Crée la table assessment_attempts et ses contraintes.
        Schema::create('assessment_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('enrollment_id')->constrained()->restrictOnDelete();
            $table->timestampTz('started_at');
            $table->timestampTz('submitted_at')->nullable();
            $table->decimal('score', 5, 2)->nullable();
            $table->string('status', 20)->default('in_progress');
            $table->timestamps();
            $table->unique(['assessment_id', 'enrollment_id']);
        });

        // Crée la table assessment_answers et ses contraintes.
        Schema::create('assessment_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attempt_id')->constrained('assessment_attempts')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('assessment_questions')->cascadeOnDelete();
            $table->foreignId('option_id')->nullable()->constrained('assessment_options')->nullOnDelete();
            $table->text('answer_text')->nullable();
            $table->timestamps();
            $table->unique(['attempt_id', 'question_id']);
        });
    }

    // Annule ces modifications lorsque toutes les dépendances le permettent.
    public function down(): void
    {
        // Supprime la table assessment_answers lors du retour arrière.
        Schema::dropIfExists('assessment_answers');
        // Supprime la table assessment_attempts lors du retour arrière.
        Schema::dropIfExists('assessment_attempts');
        // Supprime la table assessment_options lors du retour arrière.
        Schema::dropIfExists('assessment_options');
        // Supprime la table assessment_questions lors du retour arrière.
        Schema::dropIfExists('assessment_questions');
        // Supprime la table assessments lors du retour arrière.
        Schema::dropIfExists('assessments');
    }
};
