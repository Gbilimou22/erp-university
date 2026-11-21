<?php
// Rôle du fichier : database/migrations/2026_11_05_000001_add_fee_category_and_installment_to_student_fees.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Rôle de la méthode : up — applique les modifications du schéma prévues par cette migration.
    public function up(): void
    {
        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::table('student_fees', function (Blueprint $table) {
            $table->string('fee_type')->default('other')->after('title');
            $table->unsignedTinyInteger('installment_number')->nullable()->after('fee_type');
        });
    }

    // Rôle de la méthode : down — annule cette migration lorsque les dépendances permettent un retour sûr.
    public function down(): void
    {
        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::table('student_fees', function (Blueprint $table) {
            $table->dropColumn(['fee_type', 'installment_number']);
        });
    }
};
