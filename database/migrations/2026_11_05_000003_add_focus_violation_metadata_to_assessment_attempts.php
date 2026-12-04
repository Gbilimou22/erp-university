<?php
// Migration : Ajoute focus violation metadata to assessment attempts.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Applique les modifications du schéma définies par cette migration.
    public function up(): void
    {
        // Étend ou adapte la table assessment_attempts.
        Schema::table('assessment_attempts', function (Blueprint $table) {
            $table->string('submission_reason', 30)->default('student');
            $table->unsignedSmallInteger('focus_violations')->default(0);
        });
    }

    // Annule ces modifications lorsque toutes les dépendances le permettent.
    public function down(): void
    {
        // Étend ou adapte la table assessment_attempts.
        Schema::table('assessment_attempts', function (Blueprint $table) {
            $table->dropColumn(['submission_reason', 'focus_violations']);
        });
    }
};
