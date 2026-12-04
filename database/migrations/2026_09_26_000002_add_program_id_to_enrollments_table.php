<?php
// Migration : Ajoute program id to enrollments table.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Applique les modifications du schéma définies par cette migration.
    public function up(): void
    {
        if (!Schema::hasColumn('enrollments', 'program_id')) {
            // Étend ou adapte la table enrollments.
            Schema::table('enrollments', function (Blueprint $table) {
                $table->foreignUuid('program_id')->nullable()->constrained('programs')->restrictOnDelete();
            });
        }
    }

    // Annule ces modifications lorsque toutes les dépendances le permettent.
    public function down(): void
    {
        if (Schema::hasColumn('enrollments', 'program_id')) {
            // Étend ou adapte la table enrollments.
            Schema::table('enrollments', function (Blueprint $table) {
                $table->dropConstrainedForeignId('program_id');
            });
        }
    }
};
