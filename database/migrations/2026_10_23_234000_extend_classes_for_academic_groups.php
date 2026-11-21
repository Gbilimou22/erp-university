<?php
// FICHIER MAINTENABLE : database/migrations/2026_10_23_234000_extend_classes_for_academic_groups.php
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
        Schema::table('classes', function (Blueprint $table) {
            $table->foreignId('academic_year_id')->nullable()->after('program_id')->constrained()->restrictOnDelete();
            $table->string('level_code', 10)->nullable()->after('level');
            $table->unsignedSmallInteger('capacity')->default(60)->after('level_code');
            $table->unique(['program_id', 'academic_year_id', 'level_code', 'code'], 'classes_program_year_level_code_unique');
        });

        // SECTION FRANCAISE : migration de schema — ajuste une structure PostgreSQL avec une strategie reversible.
        Schema::table('enrollments', function (Blueprint $table) {
            $table->foreignUuid('class_id')->nullable()->after('program_id')->constrained('classes')->nullOnDelete();
        });
    }

    // SECTION FRANCAISE : methode down — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function down(): void
    {
        // SECTION FRANCAISE : migration de schema — ajuste une structure PostgreSQL avec une strategie reversible.
        Schema::table('enrollments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('class_id');
        });

        // SECTION FRANCAISE : migration de schema — ajuste une structure PostgreSQL avec une strategie reversible.
        Schema::table('classes', function (Blueprint $table) {
            $table->dropUnique('classes_program_year_level_code_unique');
            $table->dropConstrainedForeignId('academic_year_id');
            $table->dropColumn(['level_code', 'capacity']);
        });
    }
};
