<?php
// FICHIER MAINTENABLE : database/migrations/2026_09_26_000000_add_user_id_to_students_table.php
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
        if (!Schema::hasColumn('students', 'user_id')) {
            // SECTION FRANCAISE : migration de schema — ajuste une structure PostgreSQL avec une strategie reversible.
            Schema::table('students', function (Blueprint $table) {
                $table->foreignId('user_id')->nullable()->unique()->after('id')->constrained()->nullOnDelete();
            });
        }
    }

    // SECTION FRANCAISE : methode down — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function down(): void
    {
        if (Schema::hasColumn('students', 'user_id')) {
            // SECTION FRANCAISE : migration de schema — ajuste une structure PostgreSQL avec une strategie reversible.
            Schema::table('students', function (Blueprint $table) {
                $table->dropUnique(['user_id']);
                $table->dropConstrainedForeignId('user_id');
            });
        }
    }
};
