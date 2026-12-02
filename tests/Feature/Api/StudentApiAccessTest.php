<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentApiAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_list_students_through_the_api(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);
        $token = $admin->createToken('api-access-test')->plainTextToken;

        $this->withToken($token)
            ->getJson(route('api.students.index'))
            ->assertOk()
            ->assertJsonStructure(['data' => ['data']]);
    }

    public function test_non_admin_cannot_list_students_through_the_api(): void
    {
        $student = User::factory()->create([
            'role' => 'student',
            'is_active' => true,
        ]);
        $token = $student->createToken('api-access-test')->plainTextToken;

        $this->withToken($token)
            ->getJson(route('api.students.index'))
            ->assertForbidden();
    }
}
