<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teacher_timetable_proposals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subject_teacher_assignment_id')->constrained()->restrictOnDelete();
            $table->foreignId('teacher_id')->constrained('users')->restrictOnDelete();
            $table->foreignUuid('class_id')->nullable()->constrained('classes')->nullOnDelete();
            $table->foreignId('room_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('weekday');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('status', 20)->default('pending');
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_reason')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });

        Schema::create('teaching_attendance_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('timetable_entry_id')->constrained()->restrictOnDelete();
            $table->date('session_date');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->unique(['timetable_entry_id', 'session_date']);
            $table->index(['session_date', 'closed_at']);
        });

        Schema::create('teaching_attendance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teaching_attendance_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('enrollment_id')->constrained()->restrictOnDelete();
            $table->string('status', 20);
            $table->text('justification')->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('corrected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('correction_reason')->nullable();
            $table->timestamps();
            $table->unique(['teaching_attendance_session_id', 'enrollment_id'], 'attendance_session_enrollment_unique');
        });

        Schema::create('course_resources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subject_teacher_assignment_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('class_id')->nullable()->constrained('classes')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('title', 160);
            $table->string('type', 10);
            $table->string('file_path')->nullable();
            $table->text('url')->nullable();
            $table->timestamps();
            $table->index(['subject_teacher_assignment_id', 'created_at']);
        });

        Schema::create('course_announcements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subject_teacher_assignment_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('class_id')->nullable()->constrained('classes')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('title', 160);
            $table->text('body');
            $table->timestamp('published_at');
            $table->timestamps();
            $table->index(['subject_teacher_assignment_id', 'published_at']);
        });

        Schema::create('teaching_evaluation_campaigns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('title', 160);
            $table->timestamp('opens_at');
            $table->timestamp('closes_at');
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->index(['academic_year_id', 'opens_at', 'closes_at']);
        });

        Schema::create('teaching_evaluation_campaign_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teaching_evaluation_campaign_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_teacher_assignment_id')->constrained()->restrictOnDelete();
            $table->unique(['teaching_evaluation_campaign_id', 'subject_teacher_assignment_id'], 'teaching_campaign_assignment_unique');
        });

        Schema::create('teaching_evaluation_participations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teaching_evaluation_campaign_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_teacher_assignment_id')->constrained()->restrictOnDelete();
            $table->foreignId('enrollment_id')->constrained()->restrictOnDelete();
            $table->timestamp('submitted_at');
            $table->unique(
                ['teaching_evaluation_campaign_id', 'subject_teacher_assignment_id', 'enrollment_id'],
                'teaching_evaluation_participant_unique'
            );
        });

        Schema::create('teaching_evaluation_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teaching_evaluation_campaign_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_teacher_assignment_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->index(['teaching_evaluation_campaign_id', 'subject_teacher_assignment_id', 'rating'], 'teaching_evaluation_aggregate_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teaching_evaluation_responses');
        Schema::dropIfExists('teaching_evaluation_participations');
        Schema::dropIfExists('teaching_evaluation_campaign_assignments');
        Schema::dropIfExists('teaching_evaluation_campaigns');
        Schema::dropIfExists('course_announcements');
        Schema::dropIfExists('course_resources');
        Schema::dropIfExists('teaching_attendance_records');
        Schema::dropIfExists('teaching_attendance_sessions');
        Schema::dropIfExists('teacher_timetable_proposals');
    }
};
