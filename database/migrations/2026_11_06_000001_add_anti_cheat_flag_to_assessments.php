<?php
// Rôle du fichier : database/migrations/2026_11_06_000001_add_anti_cheat_flag_to_assessments.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Rôle de la méthode : up — applique les modifications du schéma prévues par cette migration.
    public function up(): void
    {
        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::table('assessments', function (Blueprint $table) {
            $table->boolean('anti_cheat_enabled')->default(false)->after('duration_minutes');
        });
    }

    // Rôle de la méthode : down — annule cette migration lorsque les dépendances permettent un retour sûr.
    public function down(): void
    {
        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::table('assessments', function (Blueprint $table) {
            $table->dropColumn('anti_cheat_enabled');
        });
    }
};
