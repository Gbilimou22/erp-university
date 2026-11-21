<?php
// FICHIER MAINTENABLE : app/Http/Controllers/Student/GradeController.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Grade;
use Inertia\Inertia;
use Inertia\Response;

// SECTION FRANCAISE : classe GradeController — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class GradeController extends Controller
{
    // SECTION FRANCAISE : methode index — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function index(): Response
    {
        $student = request()->user()->student()->first();
        $grades = $student
            ? Grade::query()
                ->with(['subject:id,code,name', 'enrollment.academicYear:id,name'])
                ->where('status', 'published')
                ->whereHas('enrollment', fn ($query) => $query->where('student_id', $student->id))
                ->orderByDesc('published_at')
                ->get(['id', 'enrollment_id', 'subject_id', 'score', 'type', 'assessment_label', 'published_at'])
            : collect();

        return Inertia::render('Student/Grades/Index', ['grades' => $grades]);
    }
}
