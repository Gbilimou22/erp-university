<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Admission;
use App\Models\ClassGroup;
use App\Models\CourseUnit;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Program;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\Subject;
use App\Models\SubjectTeacherAssignment;
use App\Models\User;
use Faker\Factory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class SyntheticErpDatasetSeeder extends Seeder
{
    private const STUDENTS = 200;

    private const TEACHERS = 50;

    private const ADMISSIONS = 100;

    private const SUBJECTS = 50;

    private const ASSIGNMENTS = 100;

    private const FEES = 100;

    private const TOTAL_RECORDS = 1000;

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Le jeu de données synthétiques est réservé aux environnements local et testing.');
        }

        $academicYear = AcademicYear::query()
            ->where('is_current', true)
            ->first() ?? AcademicYear::query()->orderByDesc('start_date')->first();
        $programs = Program::query()->with('department')->orderBy('code')->get();

        if (! $academicYear || $programs->isEmpty()) {
            throw new RuntimeException('Une année universitaire et au moins une filière doivent exister avant le peuplement.');
        }

        $facultyIds = $programs->pluck('department.faculty_id')->unique()->values();
        $courseUnits = CourseUnit::query()
            ->whereIn('faculty_id', $facultyIds)
            ->orderBy('id')
            ->get();
        $departments = Department::query()
            ->whereIn('faculty_id', $facultyIds)
            ->orderBy('id')
            ->get()
            ->groupBy('faculty_id');

        if ($courseUnits->isEmpty()) {
            throw new RuntimeException('Aucune unité d’enseignement ne correspond aux facultés des filières existantes.');
        }

        $classGroups = ClassGroup::query()
            ->whereIn('program_id', $programs->pluck('id'))
            ->where('academic_year_id', $academicYear->id)
            ->get()
            ->keyBy(fn (ClassGroup $classGroup) => $classGroup->program_id.'-'.$classGroup->level);
        $faker = Factory::create('fr_FR');
        $faker->seed(20261202);
        $created = [
            'users' => 0,
            'students' => 0,
            'enrollments' => 0,
            'admissions' => 0,
            'subjects' => 0,
            'subject_teacher_assignments' => 0,
            'student_fees' => 0,
        ];
        $actualCounts = [];

        DB::transaction(function () use ($academicYear, $programs, $courseUnits, $departments, $classGroups, $faker, &$created, &$actualCounts): void {
            $teachers = [];
            for ($number = 1; $number <= self::TEACHERS; $number++) {
                $email = sprintf('synthetic-erp-2026-teacher-%03d@university.test', $number);
                $teacher = User::query()->firstOrCreate(['email' => $email], [
                    'name' => sprintf('%s %s', $faker->firstName(), $faker->lastName()),
                    'password' => Str::random(48),
                    'role' => 'teacher',
                    'is_active' => true,
                    'must_change_password' => true,
                    'email_verified_at' => now(),
                ]);
                $created['users'] += (int) $teacher->wasRecentlyCreated;
                $teachers[] = $teacher;
            }

            $subjects = [];
            for ($number = 1; $number <= self::SUBJECTS; $number++) {
                $courseUnit = $courseUnits[($number - 1) % $courseUnits->count()];
                $department = $departments->get($courseUnit->faculty_id)?->first();

                if (! $department) {
                    throw new RuntimeException("Aucun département n’est associé à la faculté {$courseUnit->faculty_id}.");
                }

                $subject = Subject::query()->firstOrCreate(
                    ['code' => sprintf('SYNTH-ERP-2026-SUB-%03d', $number)],
                    [
                        'course_unit_id' => $courseUnit->id,
                        'department_id' => $department->id,
                        'name' => sprintf('Matière de test %03d', $number),
                        'coefficient' => 1,
                    ],
                );
                $created['subjects'] += (int) $subject->wasRecentlyCreated;
                $subjects[] = $subject;
            }

            $studentEnrollments = [];
            for ($number = 1; $number <= self::STUDENTS; $number++) {
                $program = $programs[($number - 1) % $programs->count()];
                $level = (($number - 1) % max(1, $program->duration_years)) + 1;
                $firstName = $faker->firstName();
                $lastName = $faker->lastName();
                $email = sprintf('synthetic-erp-2026-student-%04d@university.test', $number);
                $user = User::query()->firstOrCreate(['email' => $email], [
                    'name' => $firstName.' '.$lastName,
                    'password' => Str::random(48),
                    'role' => 'student',
                    'is_active' => true,
                    'must_change_password' => true,
                    'email_verified_at' => now(),
                ]);
                $created['users'] += (int) $user->wasRecentlyCreated;

                $student = Student::query()->firstOrCreate(
                    ['registration_number' => sprintf('SYNTH-ERP-2026-%04d', $number)],
                    [
                        'user_id' => $user->id,
                        'department_id' => $program->department_id,
                        'first_name' => $firstName,
                        'last_name' => $lastName,
                        'email' => $email,
                        'phone' => sprintf('+224 620%06d', $number),
                        'gender' => $number % 2 === 0 ? 'F' : 'M',
                        'birth_date' => $faker->dateTimeBetween('-25 years', '-18 years')->format('Y-m-d'),
                        'birth_place' => $faker->city(),
                        'nationality' => 'Guinéenne',
                        'address' => $faker->streetAddress(),
                        'status' => 'active',
                    ],
                );
                $created['students'] += (int) $student->wasRecentlyCreated;

                $classGroup = $classGroups->get($program->id.'-'.$level);
                $enrollment = Enrollment::query()->firstOrCreate(
                    [
                        'student_id' => $student->id,
                        'academic_year_id' => $academicYear->id,
                    ],
                    [
                        'faculty_id' => $program->department->faculty_id,
                        'program_id' => $program->id,
                        'class_id' => $classGroup?->id,
                        'level' => $classGroup?->level_code ?? 'L'.$level,
                        'status' => 'active',
                    ],
                );
                $created['enrollments'] += (int) $enrollment->wasRecentlyCreated;
                $studentEnrollments[] = $enrollment;
            }

            for ($number = 1; $number <= self::ADMISSIONS; $number++) {
                $program = $programs[($number - 1) % $programs->count()];
                $admission = Admission::query()->firstOrCreate(
                    ['email' => sprintf('synthetic-erp-2026-admission-%03d@university.test', $number)],
                    [
                        'candidate_first_name' => $faker->firstName(),
                        'candidate_last_name' => $faker->lastName(),
                        'phone' => sprintf('+224 621%06d', $number),
                        'birth_date' => $faker->dateTimeBetween('-25 years', '-17 years')->format('Y-m-d'),
                        'birth_place' => $faker->city(),
                        'desired_program_id' => $program->id,
                        'desired_level' => 'L1',
                        'status' => $number % 3 === 0 ? 'processing' : 'pending',
                        'department_review_status' => 'pending',
                    ],
                );
                $created['admissions'] += (int) $admission->wasRecentlyCreated;
            }

            foreach ($subjects as $index => $subject) {
                foreach ([$index % self::TEACHERS, ($index + 25) % self::TEACHERS] as $teacherIndex) {
                    $assignment = SubjectTeacherAssignment::query()->firstOrCreate([
                        'subject_id' => $subject->id,
                        'teacher_id' => $teachers[$teacherIndex]->id,
                        'academic_year_id' => $academicYear->id,
                    ]);
                    $created['subject_teacher_assignments'] += (int) $assignment->wasRecentlyCreated;
                }
            }

            for ($number = 1; $number <= self::FEES; $number++) {
                $enrollment = $studentEnrollments[$number - 1];
                $fee = StudentFee::query()->firstOrCreate(
                    [
                        'enrollment_id' => $enrollment->id,
                        'title' => 'Frais synthétiques SYNTH-ERP 2026 - Échéance 1',
                    ],
                    [
                        'fee_type' => 'tuition',
                        'installment_number' => 1,
                        'amount' => 150000,
                        'due_date' => now()->addDays(30 + ($number % 60))->toDateString(),
                    ],
                );
                $created['student_fees'] += (int) $fee->wasRecentlyCreated;
            }
            $actualCounts = $this->syntheticCounts();
            if (array_sum($actualCounts) !== self::TOTAL_RECORDS) {
                throw new RuntimeException('Le jeu synthétique n’a pas atteint exactement 1 000 enregistrements métiers.');
            }
        });

        $this->command?->info(sprintf(
            'Jeu synthétique local prêt : %d enregistrements métiers (%d créés pendant cette exécution).',
            array_sum($actualCounts),
            array_sum($created),
        ));
        $this->command?->table(['Table', 'Total synthétique'], collect($actualCounts)
            ->map(fn (int $count, string $table) => [$table, $count])
            ->values()
            ->all());
    }

    private function syntheticCounts(): array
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

        return [
            'users' => DB::table('users')->where('email', 'like', 'synthetic-erp-2026-%@university.test')->count(),
            'students' => DB::table('students')->whereIn('id', $studentIds)->count(),
            'enrollments' => DB::table('enrollments')->whereIn('student_id', $studentIds)->count(),
            'admissions' => DB::table('admissions')->where('email', 'like', 'synthetic-erp-2026-admission-%@university.test')->count(),
            'subjects' => DB::table('subjects')->whereIn('id', $subjectIds)->count(),
            'subject_teacher_assignments' => DB::table('subject_teacher_assignments')
                ->whereIn('subject_id', $subjectIds)
                ->whereIn('teacher_id', $teacherIds)
                ->count(),
            'student_fees' => DB::table('student_fees')
                ->where('title', 'Frais synthétiques SYNTH-ERP 2026 - Échéance 1')
                ->whereIn('enrollment_id', DB::table('enrollments')->whereIn('student_id', $studentIds)->select('id'))
                ->count(),
        ];
    }
}
