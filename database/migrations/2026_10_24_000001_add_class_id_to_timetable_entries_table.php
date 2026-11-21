<?php
// FICHIER MAINTENABLE : database/migrations/2026_10_24_000001_add_class_id_to_timetable_entries_table.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // SECTION FRANCAISE : methode up — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function up(): void
    {
        // SECTION FRANCAISE : migration de schema — ajuste une structure PostgreSQL avec une strategie reversible.
        Schema::table('timetable_entries', function (Blueprint $table) {
            $table->foreignUuid('class_id')->nullable()->after('subject_teacher_assignment_id')->constrained('classes')->nullOnDelete();
            $table->index(['class_id', 'weekday']);
        });
    }

    // SECTION FRANCAISE : methode down — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function down(): void
    {
        // SECTION FRANCAISE : migration de schema — ajuste une structure PostgreSQL avec une strategie reversible.
        Schema::table('timetable_entries', function (Blueprint $table) {
            $table->dropIndex(['class_id', 'weekday']);
            $table->dropConstrainedForeignId('class_id');
        });
    }
};
