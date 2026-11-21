<?php
// FICHIER MAINTENABLE : database/migrations/2026_10_23_211300_add_missing_columns_to_timetable_entries_table.php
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
// Ajout des colonnes si elles n'existent pas
if (!Schema::hasColumn('timetable_entries', 'subject_id')) {
$table->foreignId('subject_id')->nullable()->constrained('subjects')->cascadeOnDelete();
}
if (!Schema::hasColumn('timetable_entries', 'teacher_id')) {
$table->foreignId('teacher_id')->nullable()->constrained('users')->cascadeOnDelete();
}
if (!Schema::hasColumn('timetable_entries', 'academic_year_id')) {
$table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->cascadeOnDelete();
}
if (!Schema::hasColumn('timetable_entries', 'weekday')) {
$table->tinyInteger('weekday')->default(1); // 1 = Lundi, etc.
}
if (!Schema::hasColumn('timetable_entries', 'type')) {
$table->string('type', 20)->default('CM'); // CM, TD, TP, Exam
}
});
}

// SECTION FRANCAISE : methode down — execute la logique metier puis controle, retourne ou persiste le resultat.
public function down(): void
{
// SECTION FRANCAISE : migration de schema — ajuste une structure PostgreSQL avec une strategie reversible.
Schema::table('timetable_entries', function (Blueprint $table) {
$table->dropForeign(['subject_id']);
$table->dropForeign(['teacher_id']);
$table->dropForeign(['academic_year_id']);
$table->dropColumn(['subject_id', 'teacher_id', 'academic_year_id', 'weekday', 'type']);
});
}
};
