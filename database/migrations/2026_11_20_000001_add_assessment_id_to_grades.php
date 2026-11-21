<?php
// FICHIER MAINTENABLE : database/migrations/2026_11_20_000001_add_assessment_id_to_grades.php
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
            $table->foreignId('assessment_id')->nullable()->after('subject_id')->constrained('assessments')->nullOnDelete();
        });
    }

    // SECTION FRANCAISE : methode down — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function down(): void
    {
        // SECTION FRANCAISE : migration de schema — ajuste une structure PostgreSQL avec une strategie reversible.
        Schema::table('grades', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assessment_id');
        });
    }
};
