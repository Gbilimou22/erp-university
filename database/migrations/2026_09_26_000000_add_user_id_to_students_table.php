<?php
// Migration : Ajoute user id to students table.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Applique les modifications du schéma définies par cette migration.
    public function up(): void
    {
        if (!Schema::hasColumn('students', 'user_id')) {
            // Étend ou adapte la table students.
            Schema::table('students', function (Blueprint $table) {
                $table->foreignId('user_id')->nullable()->unique()->after('id')->constrained()->nullOnDelete();
            });
        }
    }

    // Annule ces modifications lorsque toutes les dépendances le permettent.
    public function down(): void
    {
        if (Schema::hasColumn('students', 'user_id')) {
            // Étend ou adapte la table students.
            Schema::table('students', function (Blueprint $table) {
                $table->dropUnique(['user_id']);
                $table->dropConstrainedForeignId('user_id');
            });
        }
    }
};
