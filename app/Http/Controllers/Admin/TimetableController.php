<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Campus;
use App\Models\ClassGroup;
use App\Models\Room;
use App\Models\SubjectTeacherAssignment;
use App\Models\TimetableEntry;
use App\Services\CourseEnrollmentResolver;
use App\Services\TimetableConflictChecker;
use App\Services\WorkflowNotifier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Gère les salles et créneaux d’emploi du temps en vérifiant les conflits et la cohérence du programme. */
class TimetableController extends Controller
{
    /**
     * Prépare les vues de gestion des salles et des créneaux d’emploi du temps.
     */
    public function index(): Response
    {
        $assignments = SubjectTeacherAssignment::query()->with(['subject:id,course_unit_id,code,name', 'subject.courseUnit:id,faculty_id,code,name', 'teacher:id,name', 'academicYear:id,name,is_current'])
            ->whereHas('teacher', fn (Builder $query) => $query->where('is_active', true))
            ->orderByDesc('academic_year_id')->get();

        return Inertia::render('Admin/Teachers/Timetable', [
            'campuses' => Campus::query()->orderBy('name')->get(['id', 'name', 'code']),
            'rooms' => Room::query()->with('campus:id,name')->withCount('timetableEntries')->orderBy('name')->get(),
            'assignments' => $assignments,
            'groups' => ClassGroup::query()
                ->with([
                    'program:id,department_id,name,code',
                    'program.department:id,faculty_id',
                    'program.curricula:id,program_id,academic_year_id',
                    'program.curricula.semesters.courseUnits:id',
                ])
                ->orderBy('code')
                ->get(['id', 'program_id', 'academic_year_id', 'level_code', 'code', 'name']),
            'currentYearId' => $assignments->first(fn ($assignment) => $assignment->academicYear->is_current)?->academic_year_id
                ?? $assignments->first()?->academic_year_id,
        ]);
    }

    /**
     * Retourne les salles disponibles et leurs campus pour alimenter la gestion des horaires.
     */
    public function rooms(): Response
    {
        return Inertia::render('Admin/Teachers/Rooms', [
            'rooms' => Room::query()->with('campus:id,name')->withCount('timetableEntries')->orderBy('name')->paginate(20)->withQueryString(),
        ]);
    }

    /**
     * Retourne les créneaux d’emploi du temps avec les affectations, groupes et salles nécessaires à l’écran.
     */
    public function entries(): Response
    {
        $entries = TimetableEntry::query()->with([
            'assignment:id,subject_id,teacher_id,academic_year_id',
            'assignment.subject:id,course_unit_id,code,name',
            'assignment.subject.courseUnit:id,code,name',
            'assignment.teacher:id,name',
            'assignment.academicYear:id,name,is_current',
            'classGroup:id,code,name,level_code',
            'room:id,campus_id,code,name',
            'room.campus:id,name',
        ])->orderBy('weekday')->orderBy('start_time')->get();

        $currentEntry = $entries->first(fn ($entry) => $entry->assignment?->academicYear?->is_current);

        return Inertia::render('Admin/Teachers/Entries', [
            'entries' => $entries,
            'academicYears' => AcademicYear::query()->orderByDesc('start_date')->get(['id', 'name', 'is_current']),
            'currentYearId' => $currentEntry?->assignment?->academic_year_id
                ?? $entries->first()?->assignment?->academic_year_id,
        ]);
    }

    /**
     * Valide la requête puis crée les données métier associées à cette opération.
     */
    public function storeRoom(Request $request): RedirectResponse
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);
        $data = $request->validate([
            'campus_id' => ['required', 'exists:campuses,id'],
            'code' => ['required', 'string', 'max:30', 'alpha_dash'],
            'name' => ['required', 'string', 'max:150'],
            'capacity' => ['required', 'integer', 'min:1', 'max:10000'],
            'type' => ['required', Rule::in(['classroom', 'amphitheatre', 'laboratory', 'other'])],
        ]);
        $request->validate(['code' => [Rule::unique('rooms', 'code')->where('campus_id', $data['campus_id'])]]);
        Room::create($data);

        return redirect()->route('admin.timetable.rooms.index')->with('success', 'Salle créée.');
    }

    /**
     * Supprime ou désactive la ressource après contrôle des règles et dépendances métier.
     */
    public function destroyRoom(Room $room): RedirectResponse
    {
        if ($room->timetableEntries()->exists()) {
            return back()->withErrors(['room' => 'Cette salle contient des créneaux planifiés et ne peut pas être supprimée.']);
        }
        $room->delete();

        return back()->with('success', 'Salle supprimée.');
    }

    /**
     * Valide la requête puis crée les données métier associées à cette opération.
     */
    public function storeEntry(
        Request $request,
        CourseEnrollmentResolver $resolver,
        WorkflowNotifier $notifier,
    ): RedirectResponse {
        $data = $request->validate([
            'subject_teacher_assignment_id' => ['required', 'exists:subject_teacher_assignments,id'],
            'class_id' => ['nullable', 'exists:classes,id'],
            'room_id' => ['required', Rule::exists('rooms', 'id')->where('is_active', true)],
            'weekday' => ['required', 'integer', 'between:1,7'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ]);

        DB::transaction(function () use ($data) {
            $assignment = SubjectTeacherAssignment::query()->with('teacher')->findOrFail($data['subject_teacher_assignment_id']);
            $assignment->loadMissing('subject.courseUnit');
            if (! $assignment->teacher->is_active) {
                throw ValidationException::withMessages(['subject_teacher_assignment_id' => 'Cet enseignant est désactivé.']);
            }

            $classGroup = null;
            if (! empty($data['class_id'])) {
                $classGroup = ClassGroup::query()->findOrFail($data['class_id']);
            }

            $checker = app(TimetableConflictChecker::class);
            $checker->assertClassCompatible($assignment, $classGroup);
            $checker->assertNoConflicts(
                $assignment,
                $classGroup,
                (int) $data['room_id'],
                (int) $data['weekday'],
                $data['start_time'],
                $data['end_time'],
            );

            // Enregistrement direct avec la structure réelle de la table
            TimetableEntry::create([
                'subject_teacher_assignment_id' => $data['subject_teacher_assignment_id'],
                'class_id' => $classGroup?->id,
                'room_id' => $data['room_id'],
                'weekday' => $data['weekday'],
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
            ]);
        });

        $assignment = SubjectTeacherAssignment::query()
            ->with('teacher')
            ->findOrFail($data['subject_teacher_assignment_id']);
        $notifier->toUser(
            $assignment->teacher,
            'timetable.entry_added',
            'Créneau ajouté au planning',
            'Un nouveau créneau a été ajouté à votre emploi du temps.',
            route('teacher.timetable'),
        );
        $studentUsers = $resolver->forAssignment($assignment, $data['class_id'] ?? null)
            ->get()
            ->map(fn ($enrollment) => $enrollment->student?->user);
        $notifier->toUsers(
            $studentUsers,
            'timetable.entry_added',
            'Emploi du temps mis à jour',
            'Un créneau a été ajouté à votre emploi du temps.',
            route('student.timetable'),
        );

        return redirect()->route('admin.timetable.entries.index')->with('success', 'Créneau ajouté à l’emploi du temps.');
    }

    /**
     * Supprime ou désactive la ressource après contrôle des règles et dépendances métier.
     */
    public function destroyEntry(
        TimetableEntry $entry,
        CourseEnrollmentResolver $resolver,
        WorkflowNotifier $notifier,
    ): RedirectResponse {
        $entry->loadMissing('assignment.teacher');
        $assignment = $entry->assignment;
        $classId = $entry->class_id === null ? null : (string) $entry->class_id;
        $studentUsers = $assignment
            ? $resolver->forAssignment($assignment, $classId)->get()->map(fn ($enrollment) => $enrollment->student?->user)
            : collect();
        $entry->delete();
        $notifier->toUser(
            $assignment?->teacher,
            'timetable.entry_removed',
            'Créneau retiré du planning',
            'Un créneau a été retiré de votre emploi du temps.',
            route('teacher.timetable'),
        );
        $notifier->toUsers(
            $studentUsers,
            'timetable.entry_removed',
            'Emploi du temps mis à jour',
            'Un créneau a été retiré de votre emploi du temps.',
            route('student.timetable'),
        );

        return back()->with('success', 'Créneau supprimé.');
    }
}
