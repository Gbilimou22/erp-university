<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('teaching_evaluation_participations', 'student_id')) {
            Schema::table('teaching_evaluation_participations', function (Blueprint $table) {
                $table->foreignId('student_id')->nullable()->constrained()->restrictOnDelete();
            });

            DB::table('teaching_evaluation_participations as participation')
                ->join('enrollments', 'enrollments.id', '=', 'participation.enrollment_id')
                ->select('participation.id', 'enrollments.student_id')
                ->orderBy('participation.id')
                ->get()
                ->each(fn ($row) => DB::table('teaching_evaluation_participations')
                    ->where('id', $row->id)->update(['student_id' => $row->student_id]));

            Schema::table('teaching_evaluation_participations', function (Blueprint $table) {
                $table->dropUnique('teaching_evaluation_participant_unique');
                $table->foreignId('student_id')->nullable(false)->change();
                $table->unique(
                    ['teaching_evaluation_campaign_id', 'subject_teacher_assignment_id', 'student_id'],
                    'teaching_evaluation_participant_unique'
                );
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('teaching_evaluation_participations', 'student_id')) {
            Schema::table('teaching_evaluation_participations', function (Blueprint $table) {
                $table->dropUnique('teaching_evaluation_participant_unique');
                $table->dropConstrainedForeignId('student_id');
                $table->unique(
                    ['teaching_evaluation_campaign_id', 'subject_teacher_assignment_id', 'enrollment_id'],
                    'teaching_evaluation_participant_unique'
                );
            });
        }
    }
};
