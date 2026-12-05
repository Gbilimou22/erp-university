<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_document_requests', function (Blueprint $table) {
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->index(['assigned_to', 'status'], 'student_doc_requests_assignee_status_idx');
        });
    }

    public function down(): void
    {
        Schema::table('student_document_requests', function (Blueprint $table) {
            $table->dropIndex('student_doc_requests_assignee_status_idx');
            $table->dropConstrainedForeignId('assigned_to');
        });
    }
};
