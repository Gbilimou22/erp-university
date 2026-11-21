<?php
// FICHIER MAINTENABLE : database/migrations/2026_11_21_000001_separate_manual_and_assessment_grades.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // SECTION FRANCAISE : methode up — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function up(): void
    {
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

        DB::statement('CREATE UNIQUE INDEX grades_assessment_unique_per_attempt ON grades (enrollment_id, assessment_id) WHERE assessment_id IS NOT NULL');
        DB::statement('CREATE UNIQUE INDEX grades_manual_unique ON grades (enrollment_id, subject_id, type, assessment_label) WHERE assessment_id IS NULL');
    }

    // SECTION FRANCAISE : methode down — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS grades_manual_unique');
        DB::statement('DROP INDEX IF EXISTS grades_assessment_unique_per_attempt');
    }
};
