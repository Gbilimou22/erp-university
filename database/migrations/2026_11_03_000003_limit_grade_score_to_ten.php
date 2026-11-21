<?php
// FICHIER MAINTENABLE : database/migrations/2026_11_03_000003_limit_grade_score_to_ten.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // SECTION FRANCAISE : methode up — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function up(): void
    {
        DB::statement('ALTER TABLE grades ADD CONSTRAINT grades_score_range_check CHECK (score >= 0 AND score <= 10)');
    }

    // SECTION FRANCAISE : methode down — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function down(): void
    {
        DB::statement('ALTER TABLE grades DROP CONSTRAINT grades_score_range_check');
    }
};
