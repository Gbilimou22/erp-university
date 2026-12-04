<?php
// Migration : Ajoute department scope to subjects and assessments.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Applique les modifications du schéma définies par cette migration.
    public function up(): void
    {
        // Étend ou adapte la table subjects.
        Schema::table('subjects', function (Blueprint $table) {
            $table->foreignId('department_id')->nullable()->after('course_unit_id')->constrained()->nullOnDelete();
        });

        // Étend ou adapte la table assessments.
        Schema::table('assessments', function (Blueprint $table) {
            $table->foreignId('department_id')->nullable()->after('subject_id')->constrained()->nullOnDelete();
            $table->index(['academic_year_id', 'department_id', 'status']);
        });
    }

    // Annule ces modifications lorsque toutes les dépendances le permettent.
    public function down(): void
    {
        // Étend ou adapte la table assessments.
        Schema::table('assessments', function (Blueprint $table) {
            $table->dropIndex(['academic_year_id', 'department_id', 'status']);
            $table->dropConstrainedForeignId('department_id');
        });
        // Étend ou adapte la table subjects.
        Schema::table('subjects', function (Blueprint $table) {
            $table->dropConstrainedForeignId('department_id');
        });
    }
};
