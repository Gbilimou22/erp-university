<?php
// Migration : Ajoute program id to timetable entries table.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Applique les modifications du schéma définies par cette migration.
    public function up(): void
    {
        // Étend ou adapte la table timetable_entries.
        Schema::table('timetable_entries', function (Blueprint $table) {
            $table->foreignUuid('program_id')->nullable()->after('id')->constrained('programs')->nullOnDelete();
        });
    }

    // Annule ces modifications lorsque toutes les dépendances le permettent.
    public function down(): void
    {
        // Étend ou adapte la table timetable_entries.
        Schema::table('timetable_entries', function (Blueprint $table) {
            $table->dropForeign(['program_id']);
            $table->dropColumn('program_id');
        });
    }
};
