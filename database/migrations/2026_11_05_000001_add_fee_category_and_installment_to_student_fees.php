<?php
// Migration : Ajoute fee category and installment to student fees.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Applique les modifications du schéma définies par cette migration.
    public function up(): void
    {
        // Étend ou adapte la table student_fees.
        Schema::table('student_fees', function (Blueprint $table) {
            $table->string('fee_type')->default('other')->after('title');
            $table->unsignedTinyInteger('installment_number')->nullable()->after('fee_type');
        });
    }

    // Annule ces modifications lorsque toutes les dépendances le permettent.
    public function down(): void
    {
        // Étend ou adapte la table student_fees.
        Schema::table('student_fees', function (Blueprint $table) {
            $table->dropColumn(['fee_type', 'installment_number']);
        });
    }
};
