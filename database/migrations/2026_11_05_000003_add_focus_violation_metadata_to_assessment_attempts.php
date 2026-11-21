<?php
// FICHIER MAINTENABLE : database/migrations/2026_11_05_000003_add_focus_violation_metadata_to_assessment_attempts.php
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
        Schema::table('assessment_attempts', function (Blueprint $table) {
            $table->string('submission_reason', 30)->default('student');
            $table->unsignedSmallInteger('focus_violations')->default(0);
        });
    }

    // SECTION FRANCAISE : methode down — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function down(): void
    {
        // SECTION FRANCAISE : migration de schema — ajuste une structure PostgreSQL avec une strategie reversible.
        Schema::table('assessment_attempts', function (Blueprint $table) {
            $table->dropColumn(['submission_reason', 'focus_violations']);
        });
    }
};
