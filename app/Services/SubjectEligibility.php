<?php
// FICHIER MAINTENABLE : app/Services/SubjectEligibility.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Services;

use App\Models\Curriculum;
use App\Models\Subject;

// SECTION FRANCAISE : classe SubjectEligibility — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class SubjectEligibility
{
    /** @return list<int|string> */
    // SECTION FRANCAISE : methode programIds — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function programIds(Subject $subject, int $academicYearId): array
    {
        if (! $subject->courseUnit) {
            return [];
        }

        return Curriculum::query()
            ->where('academic_year_id', $academicYearId)
            ->whereHas('program.department', function ($query) use ($subject) {
                $query->where('faculty_id', $subject->courseUnit->faculty_id);
                if ($subject->department_id) $query->whereKey($subject->department_id);
            })
            ->whereHas('semesters.courseUnits', fn ($query) => $query->where('course_units.id', $subject->course_unit_id))
            ->distinct()
            ->pluck('program_id')
            ->all();
    }
}
