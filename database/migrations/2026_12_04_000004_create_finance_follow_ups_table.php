<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('finance_follow_ups', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_fee_id')->constrained()->restrictOnDelete();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->string('channel', 24);
            $table->string('outcome', 32);
            $table->text('notes')->nullable();
            $table->timestamp('contacted_at');
            $table->date('next_follow_up_at')->nullable();
            $table->timestamps();

            $table->index(['student_fee_id', 'contacted_at']);
            $table->index('next_follow_up_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('finance_follow_ups');
    }
};
