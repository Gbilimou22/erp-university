<?php
// Migration : Ajoute grade assessment metadata.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Applique les modifications du schéma définies par cette migration.
    public function up(): void
    {
        // Étend ou adapte la table grades.
        Schema::table('grades', function (Blueprint $table) {
            $table->string('assessment_label', 100)->nullable();
            $table->foreignId('entered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unique(
                ['enrollment_id', 'subject_id', 'type', 'assessment_label'],
                'grades_assessment_unique'
            );
        });
    }

    // Annule ces modifications lorsque toutes les dépendances le permettent.
    public function down(): void
    {
        // Étend ou adapte la table grades.
        Schema::table('grades', function (Blueprint $table) {
            $table->dropUnique('grades_assessment_unique');
            $table->dropConstrainedForeignId('entered_by');
            $table->dropColumn('assessment_label');
        });
    }
};
