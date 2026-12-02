<?php
// Rôle du fichier : app/Http/Controllers/Admin/AcademicYearController.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\AuditEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

// Rôle de la classe : AcademicYearController — encapsuler uniquement les responsabilités propres à ce domaine.
class AcademicYearController extends Controller
{
    /**
     * Liste des années académiques.
     */
    // Rôle de la méthode : index — charge les données nécessaires à la vue avec les filtres et la pagination attendus.
    public function index(): Response
    {
        return Inertia::render('Admin/AcademicYears/Index', [
            'academicYears' => AcademicYear::orderBy('start_date', 'desc')->get(),
        ]);
    }

    /**
     * Enregistrer une nouvelle année académique.
     */
    // Rôle de la méthode : store — valide puis enregistre une nouvelle ressource.
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'       => 'required|string|max:100|unique:academic_years,name',
            'code'       => 'required|string|max:50|unique:academic_years,code',
            'start_date' => 'required|date',
            'end_date'   => 'required|date|after:start_date',
            'is_current' => 'boolean',
        ]);

        DB::transaction(function () use ($validated) {
            // Si cette année est définie comme courante, désactiver les autres
            if (!empty($validated['is_current']) && $validated['is_current'] === true) {
                AcademicYear::query()->update(['is_current' => false]);
            }

            $academicYear = AcademicYear::create($validated);

            AuditEvent::create([
                'actor_id' => request()->user()?->id,
                'action' => 'academic_year.created',
                'auditable_type' => AcademicYear::class,
                'auditable_id' => $academicYear->id,
                'after' => $academicYear->only(['name', 'code', 'start_date', 'end_date', 'is_current']),
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);
        });

        return redirect()->back()->with('success', 'Année universitaire créée avec succès !');
    }

    /**
     * Définir une année comme l'année courante/active.
     */
    // Rôle de la méthode : setCurrent — effectue le traitement métier propre à setCurrent.
    public function setCurrent(AcademicYear $academicYear): RedirectResponse
    {
        DB::transaction(function () use ($academicYear) {
            $previousCurrentYear = AcademicYear::where('is_current', true)->value('id');

            // Reinitialiser toutes les années
            AcademicYear::query()->update(['is_current' => false]);

            // Activer la sélectionnée
            $academicYear->update(['is_current' => true]);

            AuditEvent::create([
                'actor_id' => request()->user()?->id,
                'action' => 'academic_year.set_current',
                'auditable_type' => AcademicYear::class,
                'auditable_id' => $academicYear->id,
                'before' => ['current_academic_year_id' => $previousCurrentYear],
                'after' => ['current_academic_year_id' => $academicYear->id],
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);
        });

        return redirect()->back()->with('success', "L'année {$academicYear->name} est désormais l'année universitaire courante.");
    }

    // Rôle de la méthode : destroy — archive ou supprime la ressource selon les protections métier.
    public function destroy(AcademicYear $academicYear): RedirectResponse
    {
        if ($academicYear->enrollments()->exists() || $academicYear->grades()->exists() || $academicYear->curricula()->exists()) {
            return redirect()->back()->withErrors([
                'academic_year' => 'Cette année est déjà utilisée par des inscriptions, des notes ou des maquettes pédagogiques et ne peut pas être supprimée.',
            ]);
        }

        DB::transaction(function () use ($academicYear) {
            $before = $academicYear->only(['name', 'code', 'start_date', 'end_date', 'is_current']);
            $academicYear->delete();

            AuditEvent::create([
                'actor_id' => request()->user()?->id,
                'action' => 'academic_year.deleted',
                'auditable_type' => AcademicYear::class,
                'auditable_id' => $academicYear->id,
                'before' => $before,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);
        });

        return redirect()->back()->with('success', 'Année académique supprimée.');
    }
}
