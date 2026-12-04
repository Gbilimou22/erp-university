<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_requests', function (Blueprint $table) {
            $table->id();
            $table->uuid('idempotency_key')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('request_scope', 100);
            $table->char('request_hash', 64);
            $table->json('result')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'request_scope']);
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('payment_request_id')
                ->nullable()
                ->after('student_fee_id')
                ->constrained('payment_requests')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('payment_request_id');
        });

        Schema::dropIfExists('payment_requests');
    }
};
