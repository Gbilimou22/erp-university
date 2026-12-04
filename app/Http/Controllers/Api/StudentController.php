<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Student;
use Illuminate\Http\JsonResponse;

/** Expose la liste et les détails des étudiants en JSON après vérification des droits d’accès. */
class StudentController extends Controller
{
    /**
     * Retourne la liste des étudiants autorisés au format JSON.
     */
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

    /**
     * Retourne le dossier étudiant demandé au format JSON après contrôle d’accès.
     */
    public function show(Student $student): JsonResponse
    {
        $this->authorize('view', $student);

        return response()->json([
            'data' => $student->load(['user', 'department.faculty', 'enrollments.academicYear']),
        ]);
    }
}
