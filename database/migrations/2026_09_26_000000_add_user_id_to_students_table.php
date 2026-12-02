<?php
// Rôle du fichier : database/migrations/2026_09_26_000000_add_user_id_to_students_table.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Rôle de la méthode : up — applique les modifications du schéma prévues par cette migration.
    public function up(): void
    {
        if (!Schema::hasColumn('students', 'user_id')) {
            // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
            Schema::table('students', function (Blueprint $table) {
                $table->foreignId('user_id')->nullable()->unique()->after('id')->constrained()->nullOnDelete();
            });
        }
    }

    // Rôle de la méthode : down — annule cette migration lorsque les dépendances permettent un retour sûr.
    public function down(): void
    {
        if (Schema::hasColumn('students', 'user_id')) {
            // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
            Schema::table('students', function (Blueprint $table) {
                $table->dropUnique(['user_id']);
                $table->dropConstrainedForeignId('user_id');
            });
        }
    }
};
