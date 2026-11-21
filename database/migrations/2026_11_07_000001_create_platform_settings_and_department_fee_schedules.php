<?php
// FICHIER MAINTENABLE : database/migrations/2026_11_07_000001_create_platform_settings_and_department_fee_schedules.php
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
        Schema::create('platform_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        // SECTION FRANCAISE : migration de schema — ajuste une structure PostgreSQL avec une strategie reversible.
        Schema::create('department_fee_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->decimal('registration_amount', 12, 2);
            $table->date('registration_due_date');
            $table->decimal('tuition_installment_1_amount', 12, 2);
            $table->date('tuition_installment_1_due_date');
            $table->decimal('tuition_installment_2_amount', 12, 2);
            $table->date('tuition_installment_2_due_date');
            $table->decimal('tuition_installment_3_amount', 12, 2);
            $table->date('tuition_installment_3_due_date');
            $table->timestamps();

            $table->unique(['department_id', 'academic_year_id']);
        });
    }

    // SECTION FRANCAISE : methode down — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function down(): void
    {
        Schema::dropIfExists('department_fee_schedules');
        Schema::dropIfExists('platform_settings');
    }
};
