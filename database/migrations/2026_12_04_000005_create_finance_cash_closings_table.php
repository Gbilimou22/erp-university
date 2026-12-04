<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('finance_cash_closings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cashier_id')->constrained('users')->restrictOnDelete();
            $table->date('business_date');
            $table->decimal('cash_collected', 12, 2)->default(0);
            $table->decimal('cash_refunded', 12, 2)->default(0);
            $table->decimal('expected_cash', 12, 2)->default(0);
            $table->decimal('counted_cash', 12, 2);
            $table->decimal('variance', 12, 2);
            $table->unsignedInteger('payment_count')->default(0);
            $table->unsignedInteger('refund_count')->default(0);
            $table->text('notes')->nullable();
            $table->timestamp('closed_at');
            $table->timestamps();

            $table->unique(['cashier_id', 'business_date']);
            $table->index('business_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('finance_cash_closings');
    }
};
