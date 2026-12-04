<?php
// Migration : Ajoute address to campuses table.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Applique les modifications du schéma définies par cette migration.
    public function up(): void
    {
        if (!Schema::hasColumn('campuses', 'address')) {
            // Étend ou adapte la table campuses.
            Schema::table('campuses', function (Blueprint $table) {
                $table->string('address')->nullable();
            });
        }
    }

    // Annule ces modifications lorsque toutes les dépendances le permettent.
    public function down(): void
    {
        if (Schema::hasColumn('campuses', 'address')) {
            // Étend ou adapte la table campuses.
            Schema::table('campuses', function (Blueprint $table) {
                $table->dropColumn('address');
            });
        }
    }
};
