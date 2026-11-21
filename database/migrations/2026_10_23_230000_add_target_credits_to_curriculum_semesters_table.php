<?php
// Rôle du fichier : database/migrations/2026_10_23_230000_add_target_credits_to_curriculum_semesters_table.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Rôle de la méthode : up — applique les modifications du schéma prévues par cette migration.
    public function up(): void
    {
        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::table('curriculum_semesters', function (Blueprint $table) {
            $table->unsignedSmallInteger('target_credits')->nullable()->after('position');
        });
    }

    // Rôle de la méthode : down — annule cette migration lorsque les dépendances permettent un retour sûr.
    public function down(): void
    {
        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::table('curriculum_semesters', function (Blueprint $table) {
            $table->dropColumn('target_credits');
        });
    }
};
