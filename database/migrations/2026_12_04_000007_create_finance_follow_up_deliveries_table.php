<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_fees', function (Blueprint $table): void {
            $table->timestamp('follow_ups_paused_at')->nullable();
        });

        Schema::create('finance_follow_up_deliveries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_fee_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('reminder_number');
            $table->string('status', 16)->default('pending');
            $table->unsignedSmallInteger('attempt_count')->default(0);
            $table->timestamp('attempted_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->string('error_code', 64)->nullable();
            $table->timestamps();

            $table->unique(['student_fee_id', 'reminder_number']);
            $table->index(['status', 'attempted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('finance_follow_up_deliveries');

        Schema::table('student_fees', function (Blueprint $table): void {
            $table->dropColumn('follow_ups_paused_at');
        });
    }
};
