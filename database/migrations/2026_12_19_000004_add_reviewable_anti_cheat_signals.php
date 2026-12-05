<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessment_attempts', function (Blueprint $table) {
            $table->timestampTz('anti_cheat_notice_accepted_at')->nullable();
            $table->timestampTz('anti_cheat_exempted_at')->nullable();
            $table->foreignId('anti_cheat_exempted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('anti_cheat_exemption_reason')->nullable();
            $table->timestampTz('anti_cheat_reviewed_at')->nullable();
            $table->foreignId('anti_cheat_reviewed_by')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::create('assessment_attempt_violations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attempt_id')->constrained('assessment_attempts')->cascadeOnDelete();
            $table->string('signal', 30);
            $table->timestampsTz();
            $table->index(['attempt_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_attempt_violations');

        Schema::table('assessment_attempts', function (Blueprint $table) {
            $table->dropForeign(['anti_cheat_exempted_by']);
            $table->dropForeign(['anti_cheat_reviewed_by']);
            $table->dropColumn([
                'anti_cheat_notice_accepted_at',
                'anti_cheat_exempted_at',
                'anti_cheat_exempted_by',
                'anti_cheat_exemption_reason',
                'anti_cheat_reviewed_at',
                'anti_cheat_reviewed_by',
            ]);
        });
    }
};
