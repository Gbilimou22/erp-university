<?php
// Migration : Étend classes for academic groups.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Applique les modifications du schéma définies par cette migration.
    public function up(): void
    {
        // Étend ou adapte la table classes.
        Schema::table('classes', function (Blueprint $table) {
            $table->foreignId('academic_year_id')->nullable()->after('program_id')->constrained()->restrictOnDelete();
            $table->string('level_code', 10)->nullable()->after('level');
            $table->unsignedSmallInteger('capacity')->default(60)->after('level_code');
            $table->unique(['program_id', 'academic_year_id', 'level_code', 'code'], 'classes_program_year_level_code_unique');
        });

        // Étend ou adapte la table enrollments.
        Schema::table('enrollments', function (Blueprint $table) {
            $table->foreignUuid('class_id')->nullable()->after('program_id')->constrained('classes')->nullOnDelete();
        });
    }

    // Annule ces modifications lorsque toutes les dépendances le permettent.
    public function down(): void
    {
        // Étend ou adapte la table enrollments.
        Schema::table('enrollments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('class_id');
        });

        // Étend ou adapte la table classes.
        Schema::table('classes', function (Blueprint $table) {
            $table->dropUnique('classes_program_year_level_code_unique');
            $table->dropConstrainedForeignId('academic_year_id');
            $table->dropColumn(['level_code', 'capacity']);
        });
    }
};
