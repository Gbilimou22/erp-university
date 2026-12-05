<?php

namespace App\Services;

use App\Models\ClassGroup;
use App\Models\Program;
use App\Models\Room;
use App\Models\SubjectTeacherAssignment;
use App\Models\TimetableEntry;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class TimetableConflictChecker
{
    public function assertClassCompatible(SubjectTeacherAssignment $assignment, ?ClassGroup $classGroup): void
    {
        if ($classGroup === null) {
            return;
        }

        $assignment->loadMissing('subject.courseUnit');
        $classGroup->loadMissing('program.department');
        if ((int) $classGroup->academic_year_id !== (int) $assignment->academic_year_id
            || (int) $classGroup->program->department->faculty_id !== (int) $assignment->subject->courseUnit->faculty_id
            || ! $this->levelMatchesProgram($classGroup->level_code, $classGroup->program)
            || ! $classGroup->program->curricula()
                ->where('academic_year_id', $assignment->academic_year_id)
                ->whereHas('semesters.courseUnits', fn (Builder $units) => $units->whereKey($assignment->subject->courseUnit->id))
                ->exists()) {
            throw ValidationException::withMessages([
                'class_id' => 'Le groupe doit correspondre à l’année et à la filière de l’affectation.',
            ]);
        }
    }

    public function assertNoConflicts(
        SubjectTeacherAssignment $assignment,
        ?ClassGroup $classGroup,
        int $roomId,
        int $weekday,
        string $startTime,
        string $endTime,
    ): void {
        $teacher = User::query()->whereKey($assignment->teacher_id)->lockForUpdate()->firstOrFail();
        if (! $teacher->is_active) {
            throw ValidationException::withMessages([
                'subject_teacher_assignment_id' => 'Cet enseignant est désactivé.',
            ]);
        }
        $room = Room::query()->whereKey($roomId)->lockForUpdate()->firstOrFail();
        if (! $room->is_active) {
            throw ValidationException::withMessages([
                'room_id' => 'Cette salle est désactivée.',
            ]);
        }

        $overlappingEntries = TimetableEntry::query()
            ->where('weekday', $weekday)
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime);

        if ((clone $overlappingEntries)->where('room_id', $roomId)->exists()) {
            throw ValidationException::withMessages([
                'room_id' => 'Cette salle est déjà réservée sur tout ou partie de ce créneau.',
            ]);
        }

        $teacherAssignmentIds = SubjectTeacherAssignment::query()
            ->where('teacher_id', $assignment->teacher_id)
            ->pluck('id');
        if ((clone $overlappingEntries)->whereIn('subject_teacher_assignment_id', $teacherAssignmentIds)->exists()) {
            throw ValidationException::withMessages([
                'subject_teacher_assignment_id' => 'Cet enseignant a déjà un cours sur tout ou partie de ce créneau.',
            ]);
        }

        $assignment->loadMissing('subject.courseUnit');
        $matchingGroupIds = ClassGroup::query()
            ->where('academic_year_id', $assignment->academic_year_id)
            ->whereHas('program.curricula', fn (Builder $curricula) => $curricula
                ->where('academic_year_id', $assignment->academic_year_id)
                ->whereHas('semesters.courseUnits', fn (Builder $units) => $units->whereKey($assignment->subject->courseUnit->id)))
            ->pluck('id');

        $groupConflict = (clone $overlappingEntries)
            ->where(function ($query) use ($classGroup, $matchingGroupIds) {
                if ($classGroup !== null) {
                    $query->whereNull('class_id')->orWhere('class_id', $classGroup->id);
                } else {
                    $query->whereNull('class_id')->orWhereIn('class_id', $matchingGroupIds);
                }
            })
            ->exists();

        if ($groupConflict) {
            throw ValidationException::withMessages([
                'class_id' => 'Ce groupe a déjà un cours sur tout ou partie de ce créneau.',
            ]);
        }
    }

    private function levelMatchesProgram(string $levelCode, Program $program): bool
    {
        $prefix = match ($program->degree_level) {
            'LICENCE', 'DUT' => 'L',
            'MASTER' => 'M',
            'DOCTORAT' => 'D',
            default => '',
        };

        return $prefix !== ''
            && str_starts_with($levelCode, $prefix)
            && (int) substr($levelCode, 1) <= $program->duration_years;
    }
}
