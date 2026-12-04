<?php
// Migration : Crée payments table.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    // Applique les modifications du schéma définies par cette migration.
    public function up(): void
    {
        // Crée la table payments et ses contraintes.
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_fee_id')->constrained()->cascadeOnDelete();
            $table->string('reference_number')->unique();
            $table->decimal('amount', 12, 2);
            $table->string('payment_method'); // ex: Cash, Orange Money, Virement
            $table->timestamp('paid_at');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    // Annule ces modifications lorsque toutes les dépendances le permettent.
    public function down(): void
    {
        // Supprime la table payments lors du retour arrière.
        Schema::dropIfExists('payments');
    }
};
