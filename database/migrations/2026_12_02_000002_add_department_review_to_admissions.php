<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Étend ou adapte la table admissions.
        Schema::table('admissions', function (Blueprint $table) {
            $table->string('department_review_status')->default('pending');
            $table->text('department_review_reason')->nullable();
            $table->foreignId('department_reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('department_reviewed_at')->nullable();
        });

        DB::table('admissions')
            ->whereIn('status', ['admitted', 'rejected'])
            ->update(['department_review_status' => 'grandfathered']);

        $timestamp = now();
        DB::table('permissions')->insertOrIgnore([
            ['name' => 'admissions.review', 'label' => 'admissions.review', 'created_at' => $timestamp, 'updated_at' => $timestamp],
        ]);

        $departmentHeadRoleId = DB::table('roles')->where('name', 'department_head')->value('id');
        $departmentHeadPermissionIds = DB::table('permissions')
            ->whereIn('name', ['admissions.view', 'admissions.review'])
            ->pluck('id')
            ->map(fn ($id) => ['role_id' => $departmentHeadRoleId, 'permission_id' => $id])
            ->all();

        if ($departmentHeadRoleId && $departmentHeadPermissionIds !== []) {
            DB::table('role_permission')->insertOrIgnore($departmentHeadPermissionIds);
        }
    }

    public function down(): void
    {
        $departmentHeadRoleId = DB::table('roles')->where('name', 'department_head')->value('id');
        if ($departmentHeadRoleId) {
            DB::table('role_permission')
                ->where('role_id', $departmentHeadRoleId)
                ->whereIn('permission_id', DB::table('permissions')->whereIn('name', ['admissions.view', 'admissions.review'])->select('id'))
                ->delete();
        }
        DB::table('permissions')->where('name', 'admissions.review')->delete();

        // Étend ou adapte la table admissions.
        Schema::table('admissions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('department_reviewed_by');
            $table->dropColumn([
                'department_review_status',
                'department_review_reason',
                'department_reviewed_at',
            ]);
        });
    }
};
