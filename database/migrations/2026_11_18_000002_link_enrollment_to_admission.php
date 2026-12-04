<?php
// Migration : Relie enrollment to admission.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Applique les modifications du schéma définies par cette migration.
    public function up(): void
    {
        // Étend ou adapte la table enrollments.
        Schema::table('enrollments', function (Blueprint $table) {
            $table->foreignId('admission_id')->nullable()->unique()->constrained('admissions')->nullOnDelete();
        });
    }

    // Annule ces modifications lorsque toutes les dépendances le permettent.
    public function down(): void
    {
        // Étend ou adapte la table enrollments.
        Schema::table('enrollments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('admission_id');
            $table->dropUnique(['admission_id']);
        });
    }
};
