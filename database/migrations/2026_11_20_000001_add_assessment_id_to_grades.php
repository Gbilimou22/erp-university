<?php
// Migration : Ajoute assessment id to grades.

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
            $table->foreignId('assessment_id')->nullable()->after('subject_id')->constrained('assessments')->nullOnDelete();
        });
    }

    // Annule ces modifications lorsque toutes les dépendances le permettent.
    public function down(): void
    {
        // Étend ou adapte la table grades.
        Schema::table('grades', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assessment_id');
        });
    }
};
