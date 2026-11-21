<?php
// FICHIER MAINTENABLE : database/migrations/2026_10_24_000001_add_class_id_to_timetable_entries_table.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('timetable_entries', function (Blueprint $table) {
            $table->foreignUuid('class_id')->nullable()->after('subject_teacher_assignment_id')->constrained('classes')->nullOnDelete();
            $table->index(['class_id', 'weekday']);
        });
    }

    public function down(): void
    {
        Schema::table('timetable_entries', function (Blueprint $table) {
            $table->dropIndex(['class_id', 'weekday']);
            $table->dropConstrainedForeignId('class_id');
        });
    }
};
