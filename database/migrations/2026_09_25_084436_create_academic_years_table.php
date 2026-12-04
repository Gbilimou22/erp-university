<?php
// Migration : Crée academic years table.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Applique les modifications du schéma définies par cette migration.
    public function up(): void
    {
        // The initial migration already creates this table with a bigint key.
        // Add the optional code field here so existing installations can migrate too.
        if (!Schema::hasColumn('academic_years', 'code')) {
            // Étend ou adapte la table academic_years.
            Schema::table('academic_years', function (Blueprint $table) {
                $table->string('code')->nullable()->unique();
            });
        }
    }

    // Annule ces modifications lorsque toutes les dépendances le permettent.
    public function down(): void
    {
        if (Schema::hasColumn('academic_years', 'code')) {
            // Étend ou adapte la table academic_years.
            Schema::table('academic_years', function (Blueprint $table) {
                $table->dropUnique(['code']);
                $table->dropColumn('code');
            });
        }
    }
};
