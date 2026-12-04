<?php
// Migration : Ajoute must change password to users table.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Applique les modifications du schéma définies par cette migration.
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'must_change_password')) {
            // Étend ou adapte la table users.
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('must_change_password')->default(false);
            });
        }
    }

    // Annule ces modifications lorsque toutes les dépendances le permettent.
    public function down(): void
    {
        if (Schema::hasColumn('users', 'must_change_password')) {
            // Étend ou adapte la table users.
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('must_change_password');
            });
        }
    }
};
