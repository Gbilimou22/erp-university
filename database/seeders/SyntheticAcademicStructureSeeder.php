<?php

namespace Database\Seeders;

use App\Models\Admission;
use App\Models\Campus;
use App\Models\CourseUnit;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Faculty;
use App\Models\Program;
use App\Models\Student;
use App\Models\Subject;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SyntheticAcademicStructureSeeder extends Seeder
{
    private const STRUCTURES = [
        ['Sciences et technologies', 'Mathématiques appliquées', 'Licence Mathématiques appliquées'],
        ['Médecine et santé', 'Sciences infirmières', 'Licence Sciences infirmières'],
        ['Droit et sciences politiques', 'Droit privé', 'Licence Droit privé'],
        ['Économie et gestion', 'Comptabilité et finance', 'Licence Comptabilité et finance'],
        ['Lettres et sciences humaines', 'Lettres modernes', 'Licence Lettres modernes'],
        ['Agronomie et environnement', 'Sciences agronomiques', 'Licence Sciences agronomiques'],
        ['Sciences de l’éducation', 'Pédagogie', 'Licence Sciences de l’éducation'],
        ['Arts et communication', 'Communication', 'Licence Communication'],
        ['Génie et infrastructures', 'Génie civil', 'Licence Génie civil'],
        ['Sciences pharmaceutiques', 'Pharmacie', 'Licence Pharmacie'],
        ['Sciences de la vie', 'Biologie', 'Licence Biologie'],
        ['Sciences physiques et chimiques', 'Chimie', 'Licence Chimie'],
        ['Langues et traduction', 'Langues étrangères', 'Licence Langues étrangères'],
        ['Sciences sociales', 'Sociologie', 'Licence Sociologie'],
        ['Tourisme et hôtellerie', 'Tourisme et hôtellerie', 'Licence Tourisme et hôtellerie'],
        ['Sciences de l’information', 'Sciences de l’information', 'Licence Sciences de l’information'],
        ['Architecture et urbanisme', 'Architecture', 'Licence Architecture'],
        ['Transports et logistique', 'Logistique', 'Licence Logistique'],
        ['Eau et énergie', 'Énergies renouvelables', 'Licence Énergies renouvelables'],
        ['Administration publique', 'Administration publique', 'Licence Administration publique'],
    ];

    private const FACULTY_CODE_PREFIX = 'S26-FAC-';

    private const DEPARTMENT_CODE_PREFIX = 'S26-DEP-';

    private const PROGRAM_CODE_PREFIX = 'S26-FIL-';

    private const COURSE_UNIT_CODE_PREFIX = 'S26-UE-';

    private const STUDENT_PREFIX = 'SYNTH-ERP-2026-';

    private const ADMISSION_PREFIX = 'synthetic-erp-2026-admission-';

    private const SUBJECT_CODE_PREFIX = 'SYNTH-ERP-2026-SUB-';

    private const TOTAL_SYNTHETIC_RECORDS = 1000;

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Les structures synthétiques sont réservées aux environnements local et testing.');
        }

        $campus = Campus::query()->orderBy('id')->first();
        $basePrograms = Program::query()
            ->where('code', 'not like', self::PROGRAM_CODE_PREFIX.'%')
            ->with('department.faculty')
            ->get();

        if (! $campus || $basePrograms->isEmpty() || ! $basePrograms->first()->department?->faculty) {
            throw new RuntimeException('Un campus et au moins une filière existante doivent être présents avant l’extension synthétique.');
        }

        $distribution = [];

        DB::transaction(function () use ($campus, $basePrograms, &$distribution): void {
            $programs = collect([$basePrograms->first()]);
            $facultyCourseUnits = [
                $basePrograms->first()->department->faculty_id => CourseUnit::query()
                    ->where('faculty_id', $basePrograms->first()->department->faculty_id)
                    ->orderBy('id')
                    ->first(),
            ];

            if (! $facultyCourseUnits[$basePrograms->first()->department->faculty_id]) {
                throw new RuntimeException('La faculté existante ne possède aucune unité d’enseignement.');
            }

            foreach (self::STRUCTURES as $index => [$facultyName, $departmentName, $programName]) {
                $number = $index + 1;
                $suffix = sprintf('%03d', $number);
                $faculty = Faculty::query()->firstOrCreate(
                    ['code' => self::FACULTY_CODE_PREFIX.$suffix],
                    ['campus_id' => $campus->id, 'name' => 'Faculté '.$facultyName],
                );
                $department = Department::query()->firstOrCreate(
                    ['code' => self::DEPARTMENT_CODE_PREFIX.$suffix],
                    ['faculty_id' => $faculty->id, 'name' => 'Département '.$departmentName],
                );
                $program = Program::query()->firstOrCreate(
                    ['department_id' => $department->id, 'code' => self::PROGRAM_CODE_PREFIX.$suffix],
                    [
                        'name' => $programName,
                        'degree_level' => 'LICENCE',
                        'duration_years' => 3,
                    ],
                );
                $program->load('department');
                $courseUnit = CourseUnit::query()->firstOrCreate(
                    ['code' => self::COURSE_UNIT_CODE_PREFIX.$suffix],
                    [
                        'faculty_id' => $faculty->id,
                        'name' => 'UE fondamentale - '.$facultyName,
                        'credits' => 6,
                    ],
                );

                if ($department->faculty_id !== $faculty->id
                    || $program->department_id !== $department->id
                    || $courseUnit->faculty_id !== $faculty->id) {
                    throw new RuntimeException("La structure synthétique {$suffix} ne respecte pas ses relations académiques.");
                }

                $programs->push($program);
                $facultyCourseUnits[$faculty->id] = $courseUnit;
            }

            $this->assertSyntheticStructureCount();

            $students = Student::query()
                ->where('registration_number', 'like', self::STUDENT_PREFIX.'%')
                ->orderBy('registration_number')
                ->get();
            $enrollments = Enrollment::query()
                ->whereIn('student_id', $students->pluck('id'))
                ->get()
                ->keyBy('student_id');
            $admissions = Admission::query()
                ->where('email', 'like', self::ADMISSION_PREFIX.'%@university.test')
                ->orderBy('email')
                ->get();
            $subjects = Subject::query()
                ->where('code', 'like', self::SUBJECT_CODE_PREFIX.'%')
                ->orderBy('code')
                ->get();

            if ($students->count() !== 200 || $enrollments->count() !== 200
                || $admissions->count() !== 100 || $subjects->count() !== 50) {
                throw new RuntimeException('Les 1 000 enregistrements synthétiques attendus doivent exister avant leur répartition.');
            }

            foreach ($students as $index => $student) {
                $program = $programs[$index % $programs->count()];
                $enrollment = $enrollments->get($student->id);

                if (! $enrollment) {
                    throw new RuntimeException("L’étudiant synthétique {$student->registration_number} n’a aucune inscription.");
                }

                DB::table('students')
                    ->where('id', $student->id)
                    ->update(['department_id' => $program->department_id, 'updated_at' => now()]);
                DB::table('enrollments')
                    ->where('id', $enrollment->id)
                    ->update([
                        'faculty_id' => $program->department->faculty_id,
                        'program_id' => $program->id,
                        'class_id' => null,
                        'updated_at' => now(),
                    ]);
            }

            foreach ($admissions as $index => $admission) {
                $program = $programs[$index % $programs->count()];
                DB::table('admissions')
                    ->where('id', $admission->id)
                    ->update(['desired_program_id' => $program->id, 'updated_at' => now()]);
            }

            foreach ($subjects as $index => $subject) {
                $program = $programs[$index % $programs->count()];
                $facultyId = $program->department->faculty_id;
                $courseUnit = $facultyCourseUnits[$facultyId];

                DB::table('subjects')
                    ->where('id', $subject->id)
                    ->update([
                        'department_id' => $program->department_id,
                        'course_unit_id' => $courseUnit->id,
                        'updated_at' => now(),
                    ]);
            }

            if ($this->syntheticRecordCount() !== self::TOTAL_SYNTHETIC_RECORDS) {
                throw new RuntimeException('La répartition a modifié le total attendu de 1 000 enregistrements synthétiques.');
            }

            $distribution = [
                'faculties' => count(self::STRUCTURES),
                'departments' => count(self::STRUCTURES),
                'programs' => count(self::STRUCTURES),
                'students' => $students->count(),
                'admissions' => $admissions->count(),
                'subjects' => $subjects->count(),
                'total' => $this->syntheticRecordCount(),
            ];
        });

        $this->command?->info(sprintf(
            'Structure synthétique en place : %d facultés, %d départements et %d filières. Les %d enregistrements sont répartis sur %d filières.',
            $distribution['faculties'],
            $distribution['departments'],
            $distribution['programs'],
            $distribution['total'],
            count(self::STRUCTURES) + 1,
        ));
    }

    private function assertSyntheticStructureCount(): void
    {
        $counts = [
            Faculty::query()->where('code', 'like', self::FACULTY_CODE_PREFIX.'%')->count(),
            Department::query()->where('code', 'like', self::DEPARTMENT_CODE_PREFIX.'%')->count(),
            Program::query()->where('code', 'like', self::PROGRAM_CODE_PREFIX.'%')->count(),
            CourseUnit::query()->where('code', 'like', self::COURSE_UNIT_CODE_PREFIX.'%')->count(),
        ];

        if ($counts !== array_fill(0, 4, count(self::STRUCTURES))) {
            throw new RuntimeException('Le nombre de structures académiques synthétiques ne correspond pas aux 20 attendues.');
        }
    }

    private function syntheticRecordCount(): int
    {
        $studentIds = DB::table('students')
            ->where('registration_number', 'like', self::STUDENT_PREFIX.'%')
            ->select('id');
        $subjectIds = DB::table('subjects')
            ->where('code', 'like', self::SUBJECT_CODE_PREFIX.'%')
            ->select('id');
        $teacherIds = DB::table('users')
            ->where('email', 'like', 'synthetic-erp-2026-teacher-%@university.test')
            ->select('id');

        return DB::table('users')->where('email', 'like', 'synthetic-erp-2026-%@university.test')->count()
            + DB::table('students')->whereIn('id', $studentIds)->count()
            + DB::table('enrollments')->whereIn('student_id', $studentIds)->count()
            + DB::table('admissions')->where('email', 'like', self::ADMISSION_PREFIX.'%@university.test')->count()
            + DB::table('subjects')->whereIn('id', $subjectIds)->count()
            + DB::table('subject_teacher_assignments')
                ->whereIn('subject_id', $subjectIds)
                ->whereIn('teacher_id', $teacherIds)
                ->count()
            + DB::table('student_fees')
                ->where('title', 'Frais synthétiques SYNTH-ERP 2026 - Échéance 1')
                ->whereIn('enrollment_id', DB::table('enrollments')->whereIn('student_id', $studentIds)->select('id'))
                ->count();
    }
}
