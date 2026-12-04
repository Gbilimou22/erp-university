<?php

namespace Tests\Feature\Database;

use Database\Seeders\ClearSyntheticErpDatasetSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\SyntheticAcademicStructureSeeder;
use Database\Seeders\SyntheticErpDatasetSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FreshDatabaseSeedTest extends TestCase
{
    use RefreshDatabase;

    // Vérifie que default seeder builds a complete demo dataset from an empty database.
    public function test_default_seeder_builds_a_complete_demo_dataset_from_an_empty_database(): void
    {
        $seeder = new DatabaseSeeder;
        $seeder->run();

        $this->assertSame(1, DB::table('academic_years')->count());
        $this->assertSame(4, DB::table('campuses')->count());
        $this->assertSame(8, DB::table('faculties')->count());
        $this->assertSame(18, DB::table('departments')->count());
        $this->assertSame(18, DB::table('programs')->where('code', 'like', 'LIC-%')->count());
        $this->assertSame(120, DB::table('students')->where('registration_number', 'like', 'UNI-2026-%')->count());
        $this->assertSame(120, DB::table('enrollments')
            ->whereIn('student_id', DB::table('students')->select('id')->where('registration_number', 'like', 'UNI-2026-%'))
            ->count());

        $seeder->run();

        $this->assertSame(1, DB::table('academic_years')->count());
        $this->assertSame(4, DB::table('campuses')->count());
        $this->assertSame(8, DB::table('faculties')->count());
        $this->assertSame(18, DB::table('departments')->count());
        $this->assertSame(18, DB::table('programs')->where('code', 'like', 'LIC-%')->count());
        $this->assertSame(120, DB::table('students')->where('registration_number', 'like', 'UNI-2026-%')->count());
        $this->assertSame(120, DB::table('enrollments')
            ->whereIn('student_id', DB::table('students')->select('id')->where('registration_number', 'like', 'UNI-2026-%'))
            ->count());

        (new SyntheticErpDatasetSeeder)->run();
        (new SyntheticAcademicStructureSeeder)->run();

        $this->assertSame(200, DB::table('students')->where('registration_number', 'like', 'SYNTH-ERP-2026-%')->count());
        $this->assertSame(20, DB::table('faculties')->where('code', 'like', 'S26-FAC-%')->count());
        $this->assertSame(20, DB::table('departments')->where('code', 'like', 'S26-DEP-%')->count());
        $this->assertSame(20, DB::table('programs')->where('code', 'like', 'S26-FIL-%')->count());

        (new ClearSyntheticErpDatasetSeeder)->run();

        $this->assertSame(0, DB::table('students')->where('registration_number', 'like', 'SYNTH-ERP-2026-%')->count());
        $this->assertSame(0, DB::table('faculties')->where('code', 'like', 'S26-FAC-%')->count());
        $this->assertSame(120, DB::table('students')->where('registration_number', 'like', 'UNI-2026-%')->count());
        $this->assertSame(18, DB::table('programs')->where('code', 'like', 'LIC-%')->count());
    }
}
