<?php
// FICHIER MAINTENABLE : database/migrations/2026_09_20_172129_add_address_to_campuses_table.php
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
        if (!Schema::hasColumn('campuses', 'address')) {
            // SECTION FRANCAISE : migration de schema — ajuste une structure PostgreSQL avec une strategie reversible.
            Schema::table('campuses', function (Blueprint $table) {
                $table->string('address')->nullable();
            });
        }
    }

    // SECTION FRANCAISE : methode down — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function down(): void
    {
        if (Schema::hasColumn('campuses', 'address')) {
            // SECTION FRANCAISE : migration de schema — ajuste une structure PostgreSQL avec une strategie reversible.
            Schema::table('campuses', function (Blueprint $table) {
                $table->dropColumn('address');
            });
        }
    }
};
