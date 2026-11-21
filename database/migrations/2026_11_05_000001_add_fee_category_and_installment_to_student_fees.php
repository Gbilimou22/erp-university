<?php
// FICHIER MAINTENABLE : database/migrations/2026_11_05_000001_add_fee_category_and_installment_to_student_fees.php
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
        Schema::table('student_fees', function (Blueprint $table) {
            $table->string('fee_type')->default('other')->after('title');
            $table->unsignedTinyInteger('installment_number')->nullable()->after('fee_type');
        });
    }

    // SECTION FRANCAISE : methode down — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function down(): void
    {
        // SECTION FRANCAISE : migration de schema — ajuste une structure PostgreSQL avec une strategie reversible.
        Schema::table('student_fees', function (Blueprint $table) {
            $table->dropColumn(['fee_type', 'installment_number']);
        });
    }
};
