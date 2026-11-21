<?php
// FICHIER MAINTENABLE : database/migrations/2026_11_03_000002_add_grade_assessment_metadata.php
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
        Schema::table('grades', function (Blueprint $table) {
            $table->string('assessment_label', 100)->nullable();
            $table->foreignId('entered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unique(
                ['enrollment_id', 'subject_id', 'type', 'assessment_label'],
                'grades_assessment_unique'
            );
        });
    }

    // SECTION FRANCAISE : methode down — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function down(): void
    {
        // SECTION FRANCAISE : migration de schema — ajuste une structure PostgreSQL avec une strategie reversible.
        Schema::table('grades', function (Blueprint $table) {
            $table->dropUnique('grades_assessment_unique');
            $table->dropConstrainedForeignId('entered_by');
            $table->dropColumn('assessment_label');
        });
    }
};
