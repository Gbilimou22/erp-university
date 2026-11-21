<?php
// FICHIER MAINTENABLE : database/migrations/2026_11_18_000001_create_scolarite_admission_and_document_tables.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // SECTION FRANCAISE : methode up — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function up(): void
    {
        // SECTION FRANCAISE : migration de schema — ajuste une structure PostgreSQL avec une strategie reversible.
        Schema::table('students', function (Blueprint $table) {
            if (!Schema::hasColumn('students', 'birth_place')) $table->string('birth_place')->nullable();
            if (!Schema::hasColumn('students', 'nationality')) $table->string('nationality')->nullable();
            if (!Schema::hasColumn('students', 'address')) $table->text('address')->nullable();
            if (!Schema::hasColumn('students', 'photo_path')) $table->string('photo_path')->nullable();
        });

        // SECTION FRANCAISE : migration de schema — ajuste une structure PostgreSQL avec une strategie reversible.
        Schema::table('enrollments', function (Blueprint $table) {
            if (!Schema::hasColumn('enrollments', 'administrative_status')) $table->string('administrative_status')->default('pending');
            if (!Schema::hasColumn('enrollments', 'pedagogical_status')) $table->string('pedagogical_status')->default('pending');
        });

        // SECTION FRANCAISE : migration de schema — ajuste une structure PostgreSQL avec une strategie reversible.
        Schema::create('admissions', function (Blueprint $table) {
            $table->id();
            $table->string('candidate_first_name');
            $table->string('candidate_last_name');
            $table->string('email');
            $table->string('phone')->nullable();
            $table->date('birth_date')->nullable();
            $table->string('birth_place')->nullable();
            $table->uuid('desired_program_id')->nullable();
            $table->string('desired_level')->nullable();
            $table->string('status')->default('pending');
            $table->string('decision')->nullable();
            $table->text('decision_reason')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->foreignId('student_id')->nullable()->constrained('students')->nullOnDelete();
            $table->timestamps();

            $table->foreign('desired_program_id')->references('id')->on('programs')->nullOnDelete();
        });

        // SECTION FRANCAISE : migration de schema — ajuste une structure PostgreSQL avec une strategie reversible.
        Schema::create('admission_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_id')->constrained()->cascadeOnDelete();
            $table->string('document_type');
            $table->string('storage_path');
            $table->string('original_name');
            $table->string('checksum')->nullable();
            $table->boolean('is_required')->default(true);
            $table->string('verification_status')->default('pending');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });

        // SECTION FRANCAISE : migration de schema — ajuste une structure PostgreSQL avec une strategie reversible.
        Schema::create('student_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('document_type');
            $table->string('title');
            $table->string('storage_path');
            $table->string('original_name');
            $table->string('verification_status')->default('pending');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });

        // SECTION FRANCAISE : migration de schema — ajuste une structure PostgreSQL avec une strategie reversible.
        Schema::create('disciplinary_sanctions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('sanction_type');
            $table->text('reason');
            $table->string('authority');
            $table->date('imposed_at');
            $table->date('effective_until')->nullable();
            $table->string('document_path')->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        // SECTION FRANCAISE : migration de schema — ajuste une structure PostgreSQL avec une strategie reversible.
        Schema::create('student_certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('certificate_type');
            $table->string('reference_number')->unique();
            $table->string('document_path');
            $table->date('issued_at');
            $table->foreignId('issued_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    // SECTION FRANCAISE : methode down — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function down(): void
    {
        Schema::dropIfExists('student_certificates');
        Schema::dropIfExists('disciplinary_sanctions');
        Schema::dropIfExists('student_documents');
        Schema::dropIfExists('admission_documents');
        Schema::dropIfExists('admissions');
        // SECTION FRANCAISE : migration de schema — ajuste une structure PostgreSQL avec une strategie reversible.
        Schema::table('enrollments', function (Blueprint $table) {
            $table->dropColumn(['administrative_status', 'pedagogical_status']);
        });
        // SECTION FRANCAISE : migration de schema — ajuste une structure PostgreSQL avec une strategie reversible.
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn(['birth_place', 'nationality', 'address', 'photo_path']);
        });
    }
};
