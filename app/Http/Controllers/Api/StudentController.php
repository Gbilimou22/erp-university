<?php
// Rôle du fichier : app/Http/Controllers/Api/StudentController.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Student;
use Illuminate\Http\JsonResponse;

// Rôle de la classe : StudentController — encapsuler uniquement les responsabilités propres à ce domaine.
class StudentController extends Controller
{
    // Rôle de la méthode : index — charge les données nécessaires à la vue avec les filtres et la pagination attendus.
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

    // Rôle de la méthode : show — charge une ressource précise avec ses relations utiles.
    public function show(Student $student): JsonResponse
    {
        $this->authorize('view', $student);

        return response()->json([
            'data' => $student->load(['user', 'department.faculty', 'enrollments.academicYear']),
        ]);
    }
}
