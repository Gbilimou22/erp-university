<?php
// FICHIER MAINTENABLE : app/Http/Controllers/Student/GroupController.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

// SECTION FRANCAISE : classe GroupController — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class GroupController extends Controller
{
    // SECTION FRANCAISE : methode show — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function show(): Response
    {
        $student = request()->user()?->student;
        $enrollment = $student?->enrollments()
            ->with(['program:id,code,name,degree_level', 'academicYear:id,name', 'classGroup:id,program_id,academic_year_id,level_code,code,name,capacity'])
            ->latest('id')
            ->first();

        return Inertia::render('Student/Group', [
            'studentName' => $student ? trim($student->first_name.' '.$student->last_name) : null,
            'enrollment' => $enrollment ? [
                'level' => $enrollment->level,
                'program' => $enrollment->program?->only(['code', 'name', 'degree_level']),
                'academicYear' => $enrollment->academicYear?->only(['name']),
                'group' => $enrollment->classGroup?->only(['code', 'name', 'level_code', 'capacity']),
            ] : null,
        ]);
    }
}
