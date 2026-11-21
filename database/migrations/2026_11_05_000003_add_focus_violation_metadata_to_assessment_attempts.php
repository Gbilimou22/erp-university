<?php
// FICHIER MAINTENABLE : database/migrations/2026_11_05_000003_add_focus_violation_metadata_to_assessment_attempts.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessment_attempts', function (Blueprint $table) {
            $table->string('submission_reason', 30)->default('student');
            $table->unsignedSmallInteger('focus_violations')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('assessment_attempts', function (Blueprint $table) {
            $table->dropColumn(['submission_reason', 'focus_violations']);
        });
    }
};
