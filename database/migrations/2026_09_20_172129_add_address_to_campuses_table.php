<?php
// FICHIER MAINTENABLE : database/migrations/2026_09_20_172129_add_address_to_campuses_table.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('campuses', 'address')) {
            Schema::table('campuses', function (Blueprint $table) {
                $table->string('address')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('campuses', 'address')) {
            Schema::table('campuses', function (Blueprint $table) {
                $table->dropColumn('address');
            });
        }
    }
};
