<?php
// Rôle du fichier : database/migrations/2026_09_20_172129_add_address_to_campuses_table.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Rôle de la méthode : up — applique les modifications du schéma prévues par cette migration.
    public function up(): void
    {
        if (!Schema::hasColumn('campuses', 'address')) {
            // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
            Schema::table('campuses', function (Blueprint $table) {
                $table->string('address')->nullable();
            });
        }
    }

    // Rôle de la méthode : down — annule cette migration lorsque les dépendances permettent un retour sûr.
    public function down(): void
    {
        if (Schema::hasColumn('campuses', 'address')) {
            // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
            Schema::table('campuses', function (Blueprint $table) {
                $table->dropColumn('address');
            });
        }
    }
};
