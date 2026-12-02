<?php
// Rôle du fichier : app/Http/Controllers/PortalController.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use Inertia\Inertia;
use Inertia\Response;
use App\Models\Student;
use App\Models\Faculty;
use App\Models\AcademicYear;

// Rôle de la classe : PortalController — encapsuler uniquement les responsabilités propres à ce domaine.
class PortalController extends Controller
{
    /**
     * Affiche le Portail d'Accueil Central de l'Université.
     */
    // Rôle de la méthode : index — charge les données nécessaires à la vue avec les filtres et la pagination attendus.
    public function index(): Response
    {
        // Métriques rapides pour le portail public
        $stats = [
            'total_students' => Student::count(),
            'total_faculties' => Faculty::count(),
            'academic_year'   => AcademicYear::where('is_current', true)->value('name') ?? '2026-2027',
        ];

        return Inertia::render('Portal/Index', [
            'stats' => $stats
        ]);
    }
}


