<?php
// FICHIER MAINTENABLE : app/Http/Controllers/PortalController.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use Inertia\Inertia;
use Inertia\Response;
use App\Models\Student;
use App\Models\Faculty;
use App\Models\AcademicYear;

// SECTION FRANCAISE : classe PortalController — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class PortalController extends Controller
{
    /**
     * Affiche le Portail d'Accueil Central de l'Université.
     */
    // SECTION FRANCAISE : methode index — execute la logique metier puis controle, retourne ou persiste le resultat.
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


