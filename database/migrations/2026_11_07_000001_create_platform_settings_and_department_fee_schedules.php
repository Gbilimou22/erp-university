<?php
// Migration : Crée platform settings and department fee schedules.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Applique les modifications du schéma définies par cette migration.
    public function up(): void
    {
        // Crée la table platform_settings et ses contraintes.
        Schema::create('platform_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        // Crée la table department_fee_schedules et ses contraintes.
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

    // Annule ces modifications lorsque toutes les dépendances le permettent.
    public function down(): void
    {
        // Supprime la table department_fee_schedules lors du retour arrière.
        Schema::dropIfExists('department_fee_schedules');
        // Supprime la table platform_settings lors du retour arrière.
        Schema::dropIfExists('platform_settings');
    }
};
