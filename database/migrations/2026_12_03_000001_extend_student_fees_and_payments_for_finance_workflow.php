<?php

// Migration : Étend student fees and payments for finance workflow.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Étend ou adapte la table student_fees.
        Schema::table('student_fees', function (Blueprint $table) {
            $table->decimal('discount_amount', 12, 2)->default(0)->after('amount');
            $table->string('discount_type', 32)->nullable()->after('discount_amount');
            $table->string('discount_reason', 500)->nullable()->after('discount_type');
            $table->foreignId('discount_applied_by')->nullable()->after('discount_reason')->constrained('users')->nullOnDelete();
            $table->timestamp('discount_applied_at')->nullable()->after('discount_applied_by');
        });

        // Étend ou adapte la table payments.
        Schema::table('payments', function (Blueprint $table) {
            $table->string('receipt_number', 64)->nullable()->unique()->after('reference_number');
            $table->foreignId('recorded_by')->nullable()->after('paid_at')->constrained('users')->nullOnDelete();
            $table->string('status', 24)->default('confirmed')->after('recorded_by');
            $table->timestamp('cancelled_at')->nullable()->after('status');
            $table->foreignId('cancelled_by')->nullable()->after('cancelled_at')->constrained('users')->nullOnDelete();
            $table->string('cancellation_reason', 500)->nullable()->after('cancelled_by');
            $table->timestamp('refunded_at')->nullable()->after('cancellation_reason');
            $table->foreignId('refunded_by')->nullable()->after('refunded_at')->constrained('users')->nullOnDelete();
            $table->string('refund_reason', 500)->nullable()->after('refunded_by');
            $table->string('refund_reference', 100)->nullable()->after('refund_reason');
        });

        DB::table('payments')
            ->whereNull('receipt_number')
            ->orderBy('id')
            ->select(['id', 'paid_at'])
            ->get()
            ->each(function (object $row): void {
                $year = $row->paid_at ? substr((string) $row->paid_at, 0, 4) : now()->format('Y');
                DB::table('payments')
                    ->where('id', $row->id)
                    ->update(['receipt_number' => sprintf('REC-%s-%06d', $year, $row->id)]);
            });
    }

    public function down(): void
    {
        // Étend ou adapte la table payments.
        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('refunded_by');
            $table->dropConstrainedForeignId('cancelled_by');
            $table->dropConstrainedForeignId('recorded_by');
            $table->dropUnique(['receipt_number']);
            $table->dropColumn([
                'receipt_number',
                'status',
                'cancelled_at',
                'cancellation_reason',
                'refunded_at',
                'refund_reason',
                'refund_reference',
            ]);
        });

        // Étend ou adapte la table student_fees.
        Schema::table('student_fees', function (Blueprint $table) {
            $table->dropConstrainedForeignId('discount_applied_by');
            $table->dropColumn([
                'discount_amount',
                'discount_type',
                'discount_reason',
                'discount_applied_at',
            ]);
        });
    }
};
