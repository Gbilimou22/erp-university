<?php
// Rôle du fichier : database/migrations/2026_09_26_000002_add_program_id_to_enrollments_table.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Rôle de la méthode : up — applique les modifications du schéma prévues par cette migration.
    public function up(): void
    {
        if (!Schema::hasColumn('enrollments', 'program_id')) {
            // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
            Schema::table('enrollments', function (Blueprint $table) {
                $table->foreignUuid('program_id')->nullable()->constrained('programs')->restrictOnDelete();
            });
        }
    }

    // Rôle de la méthode : down — annule cette migration lorsque les dépendances permettent un retour sûr.
    public function down(): void
    {
        if (Schema::hasColumn('enrollments', 'program_id')) {
            // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
            Schema::table('enrollments', function (Blueprint $table) {
                $table->dropConstrainedForeignId('program_id');
            });
        }
    }
};
