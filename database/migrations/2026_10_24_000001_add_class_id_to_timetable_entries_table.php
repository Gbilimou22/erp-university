<?php
// Migration : Ajoute class id to timetable entries table.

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
            $table->foreignUuid('class_id')->nullable()->after('subject_teacher_assignment_id')->constrained('classes')->nullOnDelete();
            $table->index(['class_id', 'weekday']);
        });
    }

    // Annule ces modifications lorsque toutes les dépendances le permettent.
    public function down(): void
    {
        // Étend ou adapte la table timetable_entries.
        Schema::table('timetable_entries', function (Blueprint $table) {
            $table->dropIndex(['class_id', 'weekday']);
            $table->dropConstrainedForeignId('class_id');
        });
    }
};
