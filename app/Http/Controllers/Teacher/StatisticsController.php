<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Grade;
use App\Models\SubjectTeacherAssignment;
use App\Services\CourseEnrollmentResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class StatisticsController extends Controller
{
    public function index(Request $request, CourseEnrollmentResolver $resolver): Response
    {
        $year = AcademicYear::query()->where('is_current', true)->first();
        $subjects = $year
            ? SubjectTeacherAssignment::query()
                ->with(['subject:id,course_unit_id,code,name'])
                ->withSum('teachingSessions as completed_hours', 'hours')
                ->where('teacher_id', $request->user()->id)
                ->where('academic_year_id', $year->id)
                ->get()
                ->map(function (SubjectTeacherAssignment $assignment) use ($resolver, $year) {
                    $enrollmentIds = $resolver->forAssignment($assignment)->pluck('id');
                    $average = Grade::query()
                        ->where('subject_id', $assignment->subject_id)
                        ->where('status', 'published')
                        ->whereHas('enrollment', fn ($query) => $query
                            ->where('academic_year_id', $year->id)
                            ->whereIn('id', $enrollmentIds))
                        ->avg('score');
                    $attendance = DB::table('teaching_attendance_records')
                        ->join('teaching_attendance_sessions', 'teaching_attendance_sessions.id', '=', 'teaching_attendance_records.teaching_attendance_session_id')
                        ->join('timetable_entries', 'timetable_entries.id', '=', 'teaching_attendance_sessions.timetable_entry_id')
                        ->where('timetable_entries.subject_teacher_assignment_id', $assignment->id)
                        ->whereNotNull('teaching_attendance_sessions.closed_at')
                        ->selectRaw('COUNT(*) as total, SUM(CASE WHEN status IN (?, ?) THEN 1 ELSE 0 END) as attended', ['present', 'late'])
                        ->first();

                    return [
                        'assignment_id' => $assignment->id,
                        'subject' => $assignment->subject?->only(['code', 'name']),
                        'planned_hours' => (float) ($assignment->planned_hours ?? 0),
                        'completed_hours' => (float) ($assignment->completed_hours ?? 0),
                        'active_students' => $enrollmentIds->count(),
                        'published_grade_average' => $average === null ? null : round((float) $average, 2),
                        'closed_attendance_records' => (int) ($attendance->total ?? 0),
                        'attendance_rate' => (int) ($attendance->total ?? 0) > 0
                            ? round(((int) $attendance->attended / (int) $attendance->total) * 100, 1)
                            : null,
                    ];
                })
            : collect();

        return Inertia::render('Teacher/Statistics/Index', [
            'academicYear' => $year?->only(['id', 'name']),
            'subjects' => $subjects,
        ]);
    }
}
