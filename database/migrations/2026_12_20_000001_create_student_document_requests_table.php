<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_document_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->string('request_type', 120);
            $table->string('status', 20)->default('pending');
            $table->text('decision_note')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->foreignId('student_certificate_id')->nullable()->constrained('student_certificates')->restrictOnDelete();
            $table->timestamps();
            $table->index(['student_id', 'status', 'created_at'], 'student_doc_requests_student_status_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_document_requests');
    }
};
