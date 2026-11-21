<?php
// FICHIER MAINTENABLE : app/Http/Controllers/Api/StudentController.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Student;
use Illuminate\Http\JsonResponse;

class StudentController extends Controller
{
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

    public function show(Student $student): JsonResponse
    {
        $this->authorize('view', $student);

        return response()->json([
            'data' => $student->load(['user', 'department.faculty', 'enrollments.academicYear']),
        ]);
    }
}
