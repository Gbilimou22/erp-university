<?php

// Migration : Ajoute full payment discount to department fee schedules.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Étend ou adapte la table department_fee_schedules.
        Schema::table('department_fee_schedules', function (Blueprint $table) {
            $table->string('full_payment_discount_type', 16)->default('percentage')->after('tuition_installment_3_due_date');
            $table->decimal('full_payment_discount_value', 12, 2)->default(0)->after('full_payment_discount_type');
        });
    }

    public function down(): void
    {
        // Étend ou adapte la table department_fee_schedules.
        Schema::table('department_fee_schedules', function (Blueprint $table) {
            $table->dropColumn(['full_payment_discount_type', 'full_payment_discount_value']);
        });
    }
};
