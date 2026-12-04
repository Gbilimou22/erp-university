<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ClearSyntheticErpDatasetSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('La suppression des données de test est réservée aux environnements local et testing.');
        }

        DB::transaction(function (): void {
            $userIds = DB::table('users')
                ->where('email', 'like', 'synthetic-erp-2026-%@university.test')
                ->pluck('id');
            $studentIds = DB::table('students')
                ->where('registration_number', 'like', 'SYNTH-ERP-2026-%')
                ->pluck('id');
            $enrollmentIds = DB::table('enrollments')
                ->whereIn('student_id', $studentIds)
                ->pluck('id');
            $feeIds = DB::table('student_fees')
                ->whereIn('enrollment_id', $enrollmentIds)
                ->pluck('id');
            $admissionIds = DB::table('admissions')
                ->where('email', 'like', 'synthetic-erp-2026-admission-%@university.test')
                ->pluck('id');
            $subjectIds = DB::table('subjects')
                ->where('code', 'like', 'SYNTH-ERP-2026-SUB-%')
                ->pluck('id');
            $assignmentIds = DB::table('subject_teacher_assignments')
                ->whereIn('subject_id', $subjectIds)
                ->orWhereIn('teacher_id', $userIds)
                ->pluck('id');
            $programIds = DB::table('programs')
                ->where('code', 'like', 'S26-FIL-%')
                ->pluck('id');
            $departmentIds = DB::table('departments')
                ->where('code', 'like', 'S26-DEP-%')
                ->pluck('id');
            $facultyIds = DB::table('faculties')
                ->where('code', 'like', 'S26-FAC-%')
                ->pluck('id');
            $courseUnitIds = DB::table('course_units')
                ->where('code', 'like', 'S26-UE-%')
                ->pluck('id');

            $blockedReferences = [
                DB::table('teaching_sessions')
                    ->whereIn('subject_teacher_assignment_id', $assignmentIds)
                    ->orWhereIn('recorded_by', $userIds)
                    ->exists(),
                DB::table('assessments')
                    ->whereIn('teacher_id', $userIds)
                    ->orWhereIn('subject_id', $subjectIds)
                    ->exists(),
                DB::table('assessment_attempts')->whereIn('enrollment_id', $enrollmentIds)->exists(),
                DB::table('student_status_events')
                    ->whereIn('student_id', $studentIds)
                    ->orWhereIn('enrollment_id', $enrollmentIds)
                    ->orWhereIn('actor_id', $userIds)
                    ->exists(),
                DB::table('disciplinary_sanctions')
                    ->whereIn('student_id', $studentIds)
                    ->orWhereIn('recorded_by', $userIds)
                    ->exists(),
                DB::table('student_certificates')
                    ->whereIn('student_id', $studentIds)
                    ->orWhereIn('issued_by', $userIds)
                    ->exists(),
                DB::table('timetable_entries')
                    ->whereIn('subject_teacher_assignment_id', $assignmentIds)
                    ->orWhereIn('program_id', $programIds)
                    ->orWhereIn('teacher_id', $userIds)
                    ->exists(),
                DB::table('curricula')->whereIn('program_id', $programIds)->exists(),
                DB::table('curriculum_course_units')->whereIn('course_unit_id', $courseUnitIds)->exists(),
                DB::table('classes')->whereIn('program_id', $programIds)->exists(),
                DB::table('department_fee_schedules')->whereIn('department_id', $departmentIds)->exists(),
                DB::table('user_scope_assignments')
                    ->where('scope_type', 'department')
                    ->whereIn('scope_id', $departmentIds)
                    ->exists(),
                DB::table('courses')->whereIn('department_id', $departmentIds)->exists(),
                DB::table('enrollments')
                    ->whereIn('faculty_id', $facultyIds)
                    ->whereNotIn('id', $enrollmentIds)
                    ->exists(),
                DB::table('admissions')
                    ->whereIn('desired_program_id', $programIds)
                    ->whereNotIn('id', $admissionIds)
                    ->exists(),
                DB::table('students')
                    ->whereIn('department_id', $departmentIds)
                    ->whereNotIn('id', $studentIds)
                    ->exists(),
                DB::table('subjects')
                    ->whereIn('course_unit_id', $courseUnitIds)
                    ->whereNotIn('id', $subjectIds)
                    ->exists(),
            ];

            if (in_array(true, $blockedReferences, true)) {
                throw new RuntimeException('Suppression annulée : des données académiques dépendantes doivent être vérifiées avant le nettoyage.');
            }

            DB::table('payments')->whereIn('student_fee_id', $feeIds)->delete();
            DB::table('student_fees')->whereIn('id', $feeIds)->delete();
            DB::table('grades')
                ->whereIn('enrollment_id', $enrollmentIds)
                ->orWhereIn('subject_id', $subjectIds)
                ->delete();
            DB::table('admissions')->whereIn('id', $admissionIds)->delete();
            DB::table('subject_teacher_assignments')->whereIn('id', $assignmentIds)->delete();
            DB::table('enrollments')->whereIn('id', $enrollmentIds)->delete();
            DB::table('students')->whereIn('id', $studentIds)->delete();
            DB::table('subjects')->whereIn('id', $subjectIds)->delete();
            DB::table('course_units')->whereIn('id', $courseUnitIds)->delete();
            DB::table('programs')->whereIn('id', $programIds)->delete();
            DB::table('departments')->whereIn('id', $departmentIds)->delete();
            DB::table('faculties')->whereIn('id', $facultyIds)->delete();
            DB::table('users')->whereIn('id', $userIds)->delete();
        });

        $this->command?->info('Les données synthétiques de test ont été supprimées; les autres données ont été conservées.');
    }
}
