<?php
// Rôle du fichier : database/migrations/2026_11_21_000001_separate_manual_and_assessment_grades.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // Rôle de la méthode : up — applique les modifications du schéma prévues par cette migration.
    public function up(): void
    {
        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        DB::statement('ALTER TABLE grades DROP CONSTRAINT IF EXISTS grades_assessment_unique');

        $onlineDuplicates = DB::table('grades')
            ->selectRaw('enrollment_id, assessment_id, COUNT(*) as duplicate_count')
            ->whereNotNull('assessment_id')
            ->groupBy(['enrollment_id', 'assessment_id'])
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($onlineDuplicates) {
            throw new RuntimeException('Des notes en ligne sont dupliquées pour une même inscription et une même évaluation.');
        }

        $manualDuplicates = DB::table('grades')
            ->selectRaw('enrollment_id, subject_id, type, assessment_label, COUNT(*) as duplicate_count')
            ->whereNull('assessment_id')
            ->groupBy(['enrollment_id', 'subject_id', 'type', 'assessment_label'])
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($manualDuplicates) {
            throw new RuntimeException('Des notes manuelles en doublon empêchent la création des contraintes de manière sûre.');
        }

        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        DB::statement('CREATE UNIQUE INDEX grades_assessment_unique_per_attempt ON grades (enrollment_id, assessment_id) WHERE assessment_id IS NOT NULL');
        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        DB::statement('CREATE UNIQUE INDEX grades_manual_unique ON grades (enrollment_id, subject_id, type, assessment_label) WHERE assessment_id IS NULL');
    }

    // Rôle de la méthode : down — annule cette migration lorsque les dépendances permettent un retour sûr.
    public function down(): void
    {
        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        DB::statement('DROP INDEX IF EXISTS grades_manual_unique');
        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        DB::statement('DROP INDEX IF EXISTS grades_assessment_unique_per_attempt');
    }
};
