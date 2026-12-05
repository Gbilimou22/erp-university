<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\CourseAnnouncement;
use App\Models\CourseResource;
use App\Models\SubjectTeacherAssignment;
use App\Services\CourseEnrollmentResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CourseController extends Controller
{
    public function index(Request $request, CourseEnrollmentResolver $resolver): Response
    {
        $student = $request->user()->student()->firstOrFail();
        $yearIds = $student->enrollments()->where('status', 'active')->select('academic_year_id')->distinct();
        $assignments = SubjectTeacherAssignment::query()
            ->with(['subject:id,course_unit_id,code,name'])
            ->whereIn('academic_year_id', $yearIds)
            ->orderBy('subject_id')->get();
        $eligibleAssignmentIds = $assignments->filter(fn (SubjectTeacherAssignment $assignment) => $resolver
            ->forAssignment($assignment)->where('student_id', $student->id)->exists())->pluck('id');

        $classIds = $student->enrollments()->where('status', 'active')->pluck('class_id');
        $resources = CourseResource::query()
            ->with(['assignment.subject:id,code,name', 'classGroup:id,code,name'])
            ->whereIn('subject_teacher_assignment_id', $eligibleAssignmentIds)
            ->where(function ($query) use ($classIds) {
                $query->whereNull('class_id')->orWhereIn('class_id', $classIds);
            })
            ->latest()->get()
            ->map(fn (CourseResource $resource) => [
                'id' => $resource->id,
                'title' => $resource->title,
                'type' => $resource->type,
                'url' => $resource->type === 'link' ? $resource->url : route('student.courses.resources.download', $resource),
                'subject' => $resource->assignment?->subject?->only(['code', 'name']),
                'group' => $resource->classGroup?->only(['code', 'name']),
            ]);
        $announcements = CourseAnnouncement::query()
            ->with(['assignment.subject:id,code,name', 'classGroup:id,code,name'])
            ->whereIn('subject_teacher_assignment_id', $eligibleAssignmentIds)
            ->where(function ($query) use ($classIds) {
                $query->whereNull('class_id')->orWhereIn('class_id', $classIds);
            })
            ->where('published_at', '<=', now())
            ->latest('published_at')->get()
            ->map(fn (CourseAnnouncement $announcement) => [
                'id' => $announcement->id,
                'title' => $announcement->title,
                'body' => $announcement->body,
                'published_at' => $announcement->published_at->toIso8601String(),
                'subject' => $announcement->assignment?->subject?->only(['code', 'name']),
                'group' => $announcement->classGroup?->only(['code', 'name']),
            ]);

        return Inertia::render('Student/Courses/Index', [
            'resources' => $resources,
            'announcements' => $announcements,
        ]);
    }

    public function download(Request $request, CourseResource $resource, CourseEnrollmentResolver $resolver): StreamedResponse
    {
        abort_unless($resource->type === 'pdf' && $resource->file_path !== null, 404);
        $student = $request->user()->student()->firstOrFail();
        $assignment = $resource->assignment()->with('subject')->firstOrFail();
        abort_unless(
            $resolver->forAssignment($assignment, $resource->class_id)
                ->where('student_id', $student->id)->exists(),
            404,
        );

        return Storage::disk('local')->download($resource->file_path, basename($resource->file_path));
    }
}
