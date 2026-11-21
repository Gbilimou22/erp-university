<?php
// FICHIER MAINTENABLE : database/migrations/2026_10_23_230000_add_target_credits_to_curriculum_semesters_table.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('curriculum_semesters', function (Blueprint $table) {
            $table->unsignedSmallInteger('target_credits')->nullable()->after('position');
        });
    }

    public function down(): void
    {
        Schema::table('curriculum_semesters', function (Blueprint $table) {
            $table->dropColumn('target_credits');
        });
    }
};
