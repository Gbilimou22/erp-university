<?php

namespace Tests\Feature\Database;

use App\Models\AcademicYear;
use App\Models\Campus;
use App\Models\CourseUnit;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Program;
use Database\Seeders\ClearSyntheticErpDatasetSeeder;
use Database\Seeders\SyntheticAcademicStructureSeeder;
use Database\Seeders\SyntheticErpDatasetSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SyntheticErpDatasetSeederTest extends TestCase
{
    use RefreshDatabase;

    // Vérifie que seeder creates exactly one thousand related records and is repeatable.
    public function test_seeder_creates_exactly_one_thousand_related_records_and_is_repeatable(): void
    {
        $campus = Campus::create(['code' => 'TEST-CAMP', 'name' => 'Campus de test']);
        $faculty = Faculty::create(['campus_id' => $campus->id, 'code' => 'TEST-FAC', 'name' => 'Faculté de test']);
        $department = Department::create(['faculty_id' => $faculty->id, 'code' => 'TEST-DEP', 'name' => 'Département de test']);
        AcademicYear::create([
            'name' => '2026-2027',
            'code' => 'TEST-AY-2026',
            'start_date' => '2026-09-01',
            'end_date' => '2027-07-31',
            'is_current' => true,
        ]);
        Program::create([
            'department_id' => $department->id,
            'code' => 'TEST-PROG',
            'name' => 'Licence de test',
            'degree_level' => 'LICENCE',
            'duration_years' => 3,
        ]);
        CourseUnit::create([
            'faculty_id' => $faculty->id,
            'code' => 'TEST-UE-01',
            'name' => 'Unité de test',
            'credits' => 6,
        ]);

        $seeder = new SyntheticErpDatasetSeeder;
        $seeder->run();
        $this->assertSame(1000, $this->syntheticRecordCount());

        $structureSeeder = new SyntheticAcademicStructureSeeder;
        $structureSeeder->run();
        $this->assertSame(1000, $this->syntheticRecordCount());
        $this->assertAcademicDistribution();

        $structureSeeder->run();
        $seeder->run();
        $this->assertSame(1000, $this->syntheticRecordCount());
        $this->assertAcademicDistribution();

        $cleanupSeeder = new ClearSyntheticErpDatasetSeeder;
        $cleanupSeeder->run();
        $this->assertSame(0, $this->syntheticRecordCount());
        $this->assertSame(1, DB::table('faculties')->count());
        $this->assertSame(1, DB::table('departments')->count());
        $this->assertSame(1, DB::table('programs')->count());
        $this->assertSame(1, DB::table('course_units')->count());
    }

    // Fournit le traitement interne utilisé par ce scénario.
    private function assertAcademicDistribution(): void
    {
        $this->assertSame(20, DB::table('faculties')->where('code', 'like', 'S26-FAC-%')->count());
        $this->assertSame(20, DB::table('departments')->where('code', 'like', 'S26-DEP-%')->count());
        $this->assertSame(20, DB::table('programs')->where('code', 'like', 'S26-FIL-%')->count());
        $this->assertSame(20, DB::table('course_units')->where('code', 'like', 'S26-UE-%')->count());
        $this->assertSame(21, DB::table('programs')->count());

        $studentsPerProgram = DB::table('enrollments')
            ->join('students', 'students.id', '=', 'enrollments.student_id')
            ->where('students.registration_number', 'like', 'SYNTH-ERP-2026-%')
            ->selectRaw('count(*) as total')
            ->groupBy('enrollments.program_id')
            ->pluck('total')
            ->map(fn ($total) => (int) $total);
        $this->assertCount(21, $studentsPerProgram);
        $this->assertSame(9, $studentsPerProgram->min());
        $this->assertSame(10, $studentsPerProgram->max());

        $admissionsPerProgram = DB::table('admissions')
            ->where('email', 'like', 'synthetic-erp-2026-admission-%@university.test')
            ->selectRaw('count(*) as total')
            ->groupBy('desired_program_id')
            ->pluck('total')
            ->map(fn ($total) => (int) $total);
        $this->assertCount(21, $admissionsPerProgram);
        $this->assertSame(4, $admissionsPerProgram->min());
        $this->assertSame(5, $admissionsPerProgram->max());

        $subjectsPerFaculty = DB::table('subjects')
            ->join('course_units', 'course_units.id', '=', 'subjects.course_unit_id')
            ->where('subjects.code', 'like', 'SYNTH-ERP-2026-SUB-%')
            ->selectRaw('count(*) as total')
            ->groupBy('course_units.faculty_id')
            ->pluck('total')
            ->map(fn ($total) => (int) $total);
        $this->assertCount(21, $subjectsPerFaculty);
        $this->assertSame(2, $subjectsPerFaculty->min());
        $this->assertSame(3, $subjectsPerFaculty->max());

        $invalidEnrollments = DB::table('enrollments')
            ->join('students', 'students.id', '=', 'enrollments.student_id')
            ->join('programs', 'programs.id', '=', 'enrollments.program_id')
            ->join('departments', 'departments.id', '=', 'programs.department_id')
            ->where('students.registration_number', 'like', 'SYNTH-ERP-2026-%')
            ->where(function ($query): void {
                $query->whereColumn('students.department_id', '!=', 'programs.department_id')
                    ->orWhereColumn('enrollments.faculty_id', '!=', 'departments.faculty_id');
            })
            ->count();
        $this->assertSame(0, $invalidEnrollments);

        $invalidSubjects = DB::table('subjects')
            ->join('course_units', 'course_units.id', '=', 'subjects.course_unit_id')
            ->join('departments', 'departments.id', '=', 'subjects.department_id')
            ->where('subjects.code', 'like', 'SYNTH-ERP-2026-SUB-%')
            ->whereColumn('course_units.faculty_id', '!=', 'departments.faculty_id')
            ->count();
        $this->assertSame(0, $invalidSubjects);
    }

    // Fournit le traitement interne utilisé par ce scénario.
    private function syntheticRecordCount(): int
    {
        $studentIds = DB::table('students')
            ->where('registration_number', 'like', 'SYNTH-ERP-2026-%')
            ->select('id');
        $subjectIds = DB::table('subjects')
            ->where('code', 'like', 'SYNTH-ERP-2026-SUB-%')
            ->select('id');
        $teacherIds = DB::table('users')
            ->where('email', 'like', 'synthetic-erp-2026-teacher-%@university.test')
            ->select('id');

        return DB::table('users')->where('email', 'like', 'synthetic-erp-2026-%@university.test')->count()
            + DB::table('students')->whereIn('id', $studentIds)->count()
            + DB::table('enrollments')->whereIn('student_id', $studentIds)->count()
            + DB::table('admissions')->where('email', 'like', 'synthetic-erp-2026-admission-%@university.test')->count()
            + DB::table('subjects')->whereIn('id', $subjectIds)->count()
            + DB::table('subject_teacher_assignments')->whereIn('subject_id', $subjectIds)->whereIn('teacher_id', $teacherIds)->count()
            + DB::table('student_fees')
                ->where('title', 'Frais synthétiques SYNTH-ERP 2026 - Échéance 1')
                ->whereIn('enrollment_id', DB::table('enrollments')->whereIn('student_id', $studentIds)->select('id'))
                ->count();
    }
}
