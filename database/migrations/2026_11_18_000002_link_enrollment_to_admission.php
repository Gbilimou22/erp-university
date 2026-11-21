<?php
// FICHIER MAINTENABLE : database/migrations/2026_11_18_000002_link_enrollment_to_admission.php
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
        Schema::table('enrollments', function (Blueprint $table) {
            $table->foreignId('admission_id')->nullable()->unique()->constrained('admissions')->nullOnDelete();
        });
    }

    // SECTION FRANCAISE : methode down — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function down(): void
    {
        // SECTION FRANCAISE : migration de schema — ajuste une structure PostgreSQL avec une strategie reversible.
        Schema::table('enrollments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('admission_id');
            $table->dropUnique(['admission_id']);
        });
    }
};
