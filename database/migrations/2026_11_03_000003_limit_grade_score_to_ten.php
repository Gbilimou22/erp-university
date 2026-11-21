<?php
// Rôle du fichier : database/migrations/2026_11_03_000003_limit_grade_score_to_ten.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // Rôle de la méthode : up — applique les modifications du schéma prévues par cette migration.
    public function up(): void
    {
        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        DB::statement('ALTER TABLE grades ADD CONSTRAINT grades_score_range_check CHECK (score >= 0 AND score <= 10)');
    }

    // Rôle de la méthode : down — annule cette migration lorsque les dépendances permettent un retour sûr.
    public function down(): void
    {
        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        DB::statement('ALTER TABLE grades DROP CONSTRAINT grades_score_range_check');
    }
};
