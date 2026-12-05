<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('teaching_evaluation_responses', 'submitted_at')) {
            Schema::table('teaching_evaluation_responses', function (Blueprint $table) {
                $table->dropColumn('submitted_at');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('teaching_evaluation_responses', 'submitted_at')) {
            Schema::table('teaching_evaluation_responses', function (Blueprint $table) {
                $table->timestamp('submitted_at')->nullable();
            });
        }
    }
};
