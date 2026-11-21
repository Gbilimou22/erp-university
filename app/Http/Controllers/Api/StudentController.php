<?php
// FICHIER MAINTENABLE : app/Http/Controllers/Api/StudentController.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Student;
use Illuminate\Http\JsonResponse;

// SECTION FRANCAISE : classe StudentController — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class StudentController extends Controller
{
    // SECTION FRANCAISE : methode index — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function index(): JsonResponse
    {
        $this->authorize('viewAny', Student::class);

        return response()->json([
            'data' => Student::query()
                ->with(['department.faculty', 'enrollments.academicYear'])
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->paginate(20),
        ]);
    }

    // SECTION FRANCAISE : methode show — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function show(Student $student): JsonResponse
    {
        $this->authorize('view', $student);

        return response()->json([
            'data' => $student->load(['user', 'department.faculty', 'enrollments.academicYear']),
        ]);
    }
}
