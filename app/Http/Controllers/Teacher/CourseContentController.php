<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\CourseAnnouncement;
use App\Models\CourseResource;
use App\Models\SubjectTeacherAssignment;
use App\Services\CourseEnrollmentResolver;
use App\Services\WorkflowNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

class CourseContentController extends Controller
{
    public function teacherIndex(Request $request, CourseEnrollmentResolver $resolver): Response
    {
        $assignments = SubjectTeacherAssignment::query()
            ->with(['subject:id,course_unit_id,code,name', 'timetableEntries.classGroup:id,code,name'])
            ->where('teacher_id', $request->user()->id)
            ->whereHas('academicYear', fn ($query) => $query->where('is_current', true))
            ->orderBy('subject_id')
            ->get()
            ->map(fn (SubjectTeacherAssignment $assignment) => [
                'id' => $assignment->id,
                'subject' => $assignment->subject?->only(['code', 'name']),
                'groups' => $resolver->classGroupsForAssignment($assignment)
                    ->map(fn ($group) => $group->only(['id', 'code', 'name']))->values(),
            ]);

        $assignmentIds = $assignments->pluck('id');

        return Inertia::render('Teacher/CourseContent/Index', [
            'assignments' => $assignments,
            'resources' => CourseResource::query()
                ->with(['assignment.subject:id,code,name', 'classGroup:id,code,name'])
                ->whereIn('subject_teacher_assignment_id', $assignmentIds)
                ->latest()->get()
                ->map(fn (CourseResource $resource) => [
                    'id' => $resource->id,
                    'title' => $resource->title,
                    'type' => $resource->type,
                    'url' => $resource->url,
                    'subject' => $resource->assignment?->subject?->only(['code', 'name']),
                    'group' => $resource->classGroup?->only(['code', 'name']),
                ]),
            'announcements' => CourseAnnouncement::query()
                ->with(['assignment.subject:id,code,name', 'classGroup:id,code,name'])
                ->whereIn('subject_teacher_assignment_id', $assignmentIds)
                ->latest('published_at')->get()
                ->map(fn (CourseAnnouncement $announcement) => [
                    'id' => $announcement->id,
                    'title' => $announcement->title,
                    'body' => $announcement->body,
                    'published_at' => $announcement->published_at->toIso8601String(),
                    'subject' => $announcement->assignment?->subject?->only(['code', 'name']),
                    'group' => $announcement->classGroup?->only(['code', 'name']),
                ]),
        ]);
    }

    public function storeResource(
        Request $request,
        CourseEnrollmentResolver $resolver,
        WorkflowNotifier $notifier,
    ): RedirectResponse {
        $assignment = $this->teacherAssignment($request, (int) $request->input('assignment_id'));
        $data = $request->validate([
            'assignment_id' => ['required', 'integer'],
            'class_id' => ['nullable', 'uuid'],
            'title' => ['required', 'string', 'max:160'],
            'file' => ['nullable', 'file', 'mimes:pdf', 'max:20480'],
            'url' => ['nullable', 'url', 'max:2048'],
        ]);
        if (($request->file('file') === null) === (trim((string) ($data['url'] ?? '')) === '')) {
            throw ValidationException::withMessages([
                'file' => 'Ajoutez soit un document PDF, soit un lien, mais pas les deux.',
            ]);
        }

        $classId = $data['class_id'] ?? null;
        if ($classId !== null) {
            $resolver->classIsEligible($assignment, $classId) || abort(404);
        }
        $file = $request->file('file');
        if ($file === null && ! in_array(parse_url($data['url'], PHP_URL_SCHEME), ['http', 'https'], true)) {
            throw ValidationException::withMessages(['url' => 'Le lien doit utiliser HTTP ou HTTPS.']);
        }
        $filePath = $file?->store('course-resources', 'local');
        if ($file !== null && $filePath === false) {
            throw new RuntimeException('Le support PDF n’a pas pu être enregistré sur le disque privé.');
        }

        CourseResource::query()->create([
            'subject_teacher_assignment_id' => $assignment->id,
            'class_id' => $classId,
            'created_by' => $request->user()->id,
            'title' => trim($data['title']),
            'type' => $file !== null ? 'pdf' : 'link',
            'file_path' => $filePath,
            'url' => $file === null ? $data['url'] : null,
        ]);
        $studentUsers = $resolver->forAssignment($assignment, $classId)
            ->get()
            ->map(fn ($enrollment) => $enrollment->student?->user);
        $notifier->toUsers(
            $studentUsers,
            'course.resource_published',
            'Nouvelle ressource de cours',
            'Une nouvelle ressource est disponible dans votre espace de cours.',
            route('student.courses.index'),
        );

        return back()->with('success', 'Ressource ajoutée à l’espace du cours.');
    }

    public function storeAnnouncement(
        Request $request,
        CourseEnrollmentResolver $resolver,
        WorkflowNotifier $notifier,
    ): RedirectResponse {
        $assignment = $this->teacherAssignment($request, (int) $request->input('assignment_id'));
        $data = $request->validate([
            'assignment_id' => ['required', 'integer'],
            'class_id' => ['nullable', 'uuid'],
            'title' => ['required', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:10000'],
        ]);
        $classId = $data['class_id'] ?? null;
        if ($classId !== null) {
            $resolver->classIsEligible($assignment, $classId) || abort(404);
        }

        CourseAnnouncement::query()->create([
            'subject_teacher_assignment_id' => $assignment->id,
            'class_id' => $classId,
            'created_by' => $request->user()->id,
            'title' => trim($data['title']),
            'body' => trim($data['body']),
            'published_at' => now(),
        ]);
        $studentUsers = $resolver->forAssignment($assignment, $classId)
            ->get()
            ->map(fn ($enrollment) => $enrollment->student?->user);
        $notifier->toUsers(
            $studentUsers,
            'course.announcement_published',
            'Nouvelle annonce de cours',
            'Une nouvelle annonce est disponible dans votre espace de cours.',
            route('student.courses.index'),
        );

        return back()->with('success', 'Annonce publiée auprès des étudiants concernés.');
    }

    public function destroyResource(Request $request, CourseResource $resource): RedirectResponse
    {
        $this->teacherAssignment($request, (int) $resource->subject_teacher_assignment_id);
        abort_unless($resource->created_by === $request->user()->id, 404);
        if ($resource->file_path !== null) {
            Storage::disk('local')->delete($resource->file_path);
        }
        $resource->delete();

        return back()->with('success', 'Ressource supprimée.');
    }

    public function destroyAnnouncement(Request $request, CourseAnnouncement $announcement): RedirectResponse
    {
        $this->teacherAssignment($request, (int) $announcement->subject_teacher_assignment_id);
        abort_unless($announcement->created_by === $request->user()->id, 404);
        $announcement->delete();

        return back()->with('success', 'Annonce supprimée.');
    }

    private function teacherAssignment(Request $request, int $assignmentId): SubjectTeacherAssignment
    {
        return SubjectTeacherAssignment::query()
            ->with('subject')
            ->whereKey($assignmentId)
            ->where('teacher_id', $request->user()->id)
            ->whereHas('academicYear', fn ($query) => $query->where('is_current', true))
            ->firstOrFail();
    }
}
