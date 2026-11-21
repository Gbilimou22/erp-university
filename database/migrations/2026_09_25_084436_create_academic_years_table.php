<?php
// FICHIER MAINTENABLE : database/migrations/2026_09_25_084436_create_academic_years_table.php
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
        // The initial migration already creates this table with a bigint key.
        // Add the optional code field here so existing installations can migrate too.
        if (!Schema::hasColumn('academic_years', 'code')) {
            // SECTION FRANCAISE : migration de schema — ajuste une structure PostgreSQL avec une strategie reversible.
            Schema::table('academic_years', function (Blueprint $table) {
                $table->string('code')->nullable()->unique();
            });
        }
    }

    // SECTION FRANCAISE : methode down — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function down(): void
    {
        if (Schema::hasColumn('academic_years', 'code')) {
            // SECTION FRANCAISE : migration de schema — ajuste une structure PostgreSQL avec une strategie reversible.
            Schema::table('academic_years', function (Blueprint $table) {
                $table->dropUnique(['code']);
                $table->dropColumn('code');
            });
        }
    }
};
