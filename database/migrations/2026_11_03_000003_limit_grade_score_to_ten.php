<?php
// Migration : Limite grade score to ten.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // Applique les modifications du schéma définies par cette migration.
    public function up(): void
    {
        DB::statement('ALTER TABLE grades ADD CONSTRAINT grades_score_range_check CHECK (score >= 0 AND score <= 10)');
    }

    // Annule ces modifications lorsque toutes les dépendances le permettent.
    public function down(): void
    {
        DB::statement('ALTER TABLE grades DROP CONSTRAINT grades_score_range_check');
    }
};
