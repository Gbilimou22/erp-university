<?php
// Rôle du fichier : database/migrations/2026_09_25_084436_create_academic_years_table.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Rôle de la méthode : up — applique les modifications du schéma prévues par cette migration.
    public function up(): void
    {
        // The initial migration already creates this table with a bigint key.
        // Add the optional code field here so existing installations can migrate too.
        if (!Schema::hasColumn('academic_years', 'code')) {
            // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
            Schema::table('academic_years', function (Blueprint $table) {
                $table->string('code')->nullable()->unique();
            });
        }
    }

    // Rôle de la méthode : down — annule cette migration lorsque les dépendances permettent un retour sûr.
    public function down(): void
    {
        if (Schema::hasColumn('academic_years', 'code')) {
            // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
            Schema::table('academic_years', function (Blueprint $table) {
                $table->dropUnique(['code']);
                $table->dropColumn('code');
            });
        }
    }
};
