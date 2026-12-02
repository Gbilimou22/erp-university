<?php
// Rôle du fichier : database/migrations/2026_11_05_000002_create_assessments_tables.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Rôle de la méthode : up — applique les modifications du schéma prévues par cette migration.
    public function up(): void
    {
        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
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

        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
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

        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::create('assessment_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained('assessment_questions')->cascadeOnDelete();
            $table->text('option_text');
            $table->boolean('is_correct')->default(false);
            $table->unsignedSmallInteger('position');
            $table->timestamps();
            $table->unique(['question_id', 'position']);
        });

        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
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

        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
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

    // Rôle de la méthode : down — annule cette migration lorsque les dépendances permettent un retour sûr.
    public function down(): void
    {
        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::dropIfExists('assessment_answers');
        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::dropIfExists('assessment_attempts');
        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::dropIfExists('assessment_options');
        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::dropIfExists('assessment_questions');
        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::dropIfExists('assessments');
    }
};
