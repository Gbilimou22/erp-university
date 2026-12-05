<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserScopeAssignment;
use App\Notifications\GradesPublishedNotification;
use App\Notifications\WorkflowNotification;
use App\Services\WorkflowNotifier;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WorkflowNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_permission_notifications_respect_department_scope_and_exclude_the_actor(): void
    {
        Notification::fake();

        $actor = User::factory()->create(['role' => 'department_head', 'is_active' => true]);
        $reviewer = User::factory()->create(['role' => 'department_head', 'is_active' => true]);
        $otherDepartmentReviewer = User::factory()->create(['role' => 'department_head', 'is_active' => true]);
        $this->seed(RolePermissionSeeder::class);

        UserScopeAssignment::create([
            'user_id' => $actor->id,
            'scope_type' => 'department',
            'scope_id' => 101,
        ]);
        UserScopeAssignment::create([
            'user_id' => $reviewer->id,
            'scope_type' => 'department',
            'scope_id' => 101,
        ]);
        UserScopeAssignment::create([
            'user_id' => $otherDepartmentReviewer->id,
            'scope_type' => 'department',
            'scope_id' => 202,
        ]);

        app(WorkflowNotifier::class)->toPermission(
            'admissions.review',
            'admissions.received',
            'Nouvelle candidature à examiner',
            'Une candidature attend une revue.',
            '/admin/admissions',
            101,
            $actor->id,
        );

        Notification::assertSentTo(
            $reviewer,
            WorkflowNotification::class,
            fn (WorkflowNotification $notification) => $notification->toArray($reviewer) === [
                'kind' => 'admissions.received',
                'title' => 'Nouvelle candidature à examiner',
                'message' => 'Une candidature attend une revue.',
                'url' => '/admin/admissions',
            ],
        );
        Notification::assertNotSentTo($actor, WorkflowNotification::class);
        Notification::assertNotSentTo($otherDepartmentReviewer, WorkflowNotification::class);
    }

    public function test_teacher_workflow_alerts_use_the_centre_without_duplicating_grade_alerts(): void
    {
        $teacher = User::factory()->create([
            'role' => 'teacher',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $teacher->notify(new WorkflowNotification(
            'timetable.proposal_approved',
            'Proposition approuvée',
            'Votre proposition a été approuvée.',
            route('teacher.timetable-proposals.index'),
        ));
        $teacher->notify(new GradesPublishedNotification(1, 'Mathématiques', '2026-2027', 'cc', null, 2));

        $this->actingAs($teacher)->get(route('teacher.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('notifications.unread_count', 1)
                ->where('notifications.items.0.title', 'Proposition approuvée')
                ->where('teacherNotifications.0.title', 'Notes publiées'));
    }
}
