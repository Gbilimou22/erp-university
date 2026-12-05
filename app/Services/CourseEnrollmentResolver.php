<?php

namespace App\Services;

use App\Models\ClassGroup;
use App\Models\Enrollment;
use App\Models\SubjectTeacherAssignment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class CourseEnrollmentResolver
{
    public function forAssignment(SubjectTeacherAssignment $assignment, ?string $classId = null): Builder
    {
        $assignment->loadMissing('subject');
        $query = Enrollment::query()
            ->with(['student.user:id,is_active'])
            ->where('academic_year_id', $assignment->academic_year_id)
            ->where('status', 'active')
            ->whereHas('student.user', fn (Builder $users) => $users->where('is_active', true));

        if ($classId !== null) {
            abort_unless($this->classIsEligible($assignment, $classId), 404);

            return $query->where('class_id', $classId);
        }

        $entries = $assignment->timetableEntries;
        $entryClassIds = $entries->whereNotNull('class_id')->pluck('class_id');
        $hasSharedEntry = $entries->contains(fn ($entry) => $entry->class_id === null);

        if ($entryClassIds->isNotEmpty() && ! $hasSharedEntry) {
            return $query->whereIn('class_id', $entryClassIds);
        }

        return $query->whereHas('program.curricula', fn (Builder $curricula) => $curricula
            ->where('academic_year_id', $assignment->academic_year_id)
            ->whereHas('semesters.courseUnits', fn (Builder $units) => $units->whereKey($assignment->subject->course_unit_id)));
    }

    public function classIsEligible(SubjectTeacherAssignment $assignment, string $classId): bool
    {
        if (! $this->classMatchesAssignmentCurriculum($assignment, $classId)) {
            return false;
        }

        $entries = $assignment->timetableEntries;
        $scheduledClassIds = $entries->whereNotNull('class_id')->pluck('class_id');
        $hasSharedEntry = $entries->contains(fn ($entry) => $entry->class_id === null);

        return $scheduledClassIds->isEmpty()
            || $hasSharedEntry
            || $scheduledClassIds->contains(fn ($scheduledId) => (string) $scheduledId === $classId);
    }

    public function classGroupsForAssignment(SubjectTeacherAssignment $assignment, bool $includeUnscheduledGroups = false): Collection
    {
        $assignment->loadMissing('subject', 'timetableEntries');
        $query = ClassGroup::query()
            ->where('academic_year_id', $assignment->academic_year_id)
            ->whereHas('program.curricula', fn (Builder $curricula) => $curricula
                ->where('academic_year_id', $assignment->academic_year_id)
                ->whereHas('semesters.courseUnits', fn (Builder $units) => $units->whereKey($assignment->subject->course_unit_id)));

        if (! $includeUnscheduledGroups) {
            $entries = $assignment->timetableEntries;
            $scheduledClassIds = $entries->whereNotNull('class_id')->pluck('class_id');
            $hasSharedEntry = $entries->contains(fn ($entry) => $entry->class_id === null);
            if ($scheduledClassIds->isNotEmpty() && ! $hasSharedEntry) {
                $query->whereIn('id', $scheduledClassIds);
            }
        }

        return $query->orderBy('code')->get(['id', 'code', 'name']);
    }

    public function classMatchesAssignmentCurriculum(SubjectTeacherAssignment $assignment, string $classId): bool
    {
        $assignment->loadMissing('subject');

        return ClassGroup::query()
            ->whereKey($classId)
            ->where('academic_year_id', $assignment->academic_year_id)
            ->whereHas('program.curricula', fn (Builder $curricula) => $curricula
                ->where('academic_year_id', $assignment->academic_year_id)
                ->whereHas('semesters.courseUnits', fn (Builder $units) => $units->whereKey($assignment->subject->course_unit_id)))
            ->exists();
    }
}
