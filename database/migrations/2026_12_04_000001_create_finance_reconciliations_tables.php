<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('finance_reconciliations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('performed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('statement_filename', 255);
            $table->char('statement_sha256', 64);
            $table->date('period_start');
            $table->date('period_end');
            $table->unsignedInteger('statement_rows');
            $table->unsignedInteger('matched_rows')->default(0);
            $table->unsignedInteger('amount_mismatch_rows')->default(0);
            $table->unsignedInteger('unknown_reference_rows')->default(0);
            $table->unsignedInteger('duplicate_reference_rows')->default(0);
            $table->unsignedInteger('reversed_payment_rows')->default(0);
            $table->unsignedInteger('date_mismatch_rows')->default(0);
            $table->unsignedInteger('missing_in_statement_rows')->default(0);
            $table->decimal('statement_total', 14, 2)->default(0);
            $table->decimal('system_total', 14, 2)->default(0);
            $table->timestamps();

            $table->index(['period_start', 'period_end']);
        });

        Schema::create('finance_reconciliation_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('finance_reconciliation_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('line_number')->nullable();
            $table->string('reference_number', 150);
            $table->date('statement_date')->nullable();
            $table->date('system_date')->nullable();
            $table->decimal('statement_amount', 14, 2)->nullable();
            $table->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('system_amount', 14, 2)->nullable();
            $table->string('status', 32);
            $table->timestamps();

            $table->index(['finance_reconciliation_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('finance_reconciliation_lines');
        Schema::dropIfExists('finance_reconciliations');
    }
};
