<?php
// Rôle du fichier : database/migrations/2026_11_07_000001_create_platform_settings_and_department_fee_schedules.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Rôle de la méthode : up — applique les modifications du schéma prévues par cette migration.
    public function up(): void
    {
        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::create('platform_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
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

    // Rôle de la méthode : down — annule cette migration lorsque les dépendances permettent un retour sûr.
    public function down(): void
    {
        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::dropIfExists('department_fee_schedules');
        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::dropIfExists('platform_settings');
    }
};
