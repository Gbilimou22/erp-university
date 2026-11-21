<?php
// FICHIER MAINTENABLE : app/Http/Controllers/Teacher/TeachingProgressController.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\SubjectTeacherAssignment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

// SECTION FRANCAISE : classe TeachingProgressController — centralise les responsabilites, les relations et le traitement de cette partie du ERP.
class TeachingProgressController extends Controller
{
    // SECTION FRANCAISE : methode storeSession — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function storeSession(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'assignment_id' => ['required', 'integer'],
            'planned_hours' => ['nullable', 'numeric', 'min:1', 'max:5000'],
            'delivered_on' => ['required', 'date', 'before_or_equal:today'],
            'hours' => ['required', 'numeric', 'min:0.25', 'max:12'],
            'topic' => ['required', 'string', 'max:200'],
        ]);

        $year = AcademicYear::query()->where('is_current', true)->firstOrFail();
        $assignment = SubjectTeacherAssignment::query()
            ->whereKey($data['assignment_id'])
            ->where('teacher_id', $request->user()->id)
            ->where('academic_year_id', $year->id)
            ->firstOrFail();

        $completedHours = (float) $assignment->teachingSessions()->sum('hours');
        $plannedHours = array_key_exists('planned_hours', $data) && $data['planned_hours'] !== null
            ? (float) $data['planned_hours']
            : ($assignment->planned_hours === null ? null : (float) $assignment->planned_hours);

        if ($plannedHours === null) {
            throw ValidationException::withMessages([
                'planned_hours' => 'Indiquez le volume horaire total prévu pour cette matière.',
            ]);
        }

        if ($plannedHours < $completedHours + (float) $data['hours']) {
            throw ValidationException::withMessages([
                'planned_hours' => 'Le volume prévu doit couvrir les heures déjà dispensées et la séance enregistrée.',
            ]);
        }

        $assignment->update(['planned_hours' => $plannedHours]);
        $assignment->teachingSessions()->create([
            'recorded_by' => $request->user()->id,
            'delivered_on' => $data['delivered_on'],
            'hours' => $data['hours'],
            'topic' => $data['topic'],
        ]);

        return back()->with('success', 'Séance enregistrée. La progression du cours a été mise à jour.');
    }
}
