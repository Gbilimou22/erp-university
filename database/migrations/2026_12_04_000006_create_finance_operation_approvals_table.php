<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('finance_operation_approvals', function (Blueprint $table): void {
            $table->id();
            $table->string('operation_type', 40);
            $table->string('status', 20)->default('pending');
            $table->string('target_type')->nullable();
            $table->unsignedBigInteger('target_id')->nullable();
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('reason', 500)->nullable();
            $table->json('payload');
            $table->char('payload_hash', 64);
            $table->text('decision_note')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('executed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['target_type', 'target_id', 'operation_type']);
            $table->index(['requested_by', 'status']);
        });

        $permission = DB::table('permissions')->where('name', 'finance.approve')->first();
        $permissionId = $permission?->id ?? DB::table('permissions')->insertGetId([
            'name' => 'finance.approve',
            'label' => 'Approuver les opérations financières',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $financeRoleId = DB::table('roles')->where('name', 'finance')->value('id');

        if ($financeRoleId !== null) {
            DB::table('role_permission')->updateOrInsert([
                'role_id' => $financeRoleId,
                'permission_id' => $permissionId,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('finance_operation_approvals');

        $permissionId = DB::table('permissions')->where('name', 'finance.approve')->value('id');
        if ($permissionId !== null) {
            DB::table('role_permission')->where('permission_id', $permissionId)->delete();
            DB::table('permissions')->where('id', $permissionId)->delete();
        }
    }
};
