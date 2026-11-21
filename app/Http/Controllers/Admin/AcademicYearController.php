<?php
// FICHIER MAINTENABLE : app/Http/Controllers/Admin/AcademicYearController.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\AuditEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

// SECTION FRANCAISE : classe AcademicYearController — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class AcademicYearController extends Controller
{
    /**
     * Liste des années académiques.
     */
    // SECTION FRANCAISE : methode index — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function index(): Response
    {
        return Inertia::render('Admin/AcademicYears/Index', [
            'academicYears' => AcademicYear::orderBy('start_date', 'desc')->get(),
        ]);
    }

    /**
     * Enregistrer une nouvelle année académique.
     */
    // SECTION FRANCAISE : methode store — execute la logique metier puis controle, retourne ou persiste le resultat.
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
    // SECTION FRANCAISE : methode setCurrent — execute la logique metier puis controle, retourne ou persiste le resultat.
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

    // SECTION FRANCAISE : methode destroy — execute la logique metier puis controle, retourne ou persiste le resultat.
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
