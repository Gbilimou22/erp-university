<?php

// Migration : Crée registration counters table.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Crée la table registration_counters et ses contraintes.
        Schema::create('registration_counters', function (Blueprint $table) {
            $table->string('scope')->primary();
            $table->unsignedBigInteger('last_value')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        // Supprime la table registration_counters lors du retour arrière.
        Schema::dropIfExists('registration_counters');
    }
};
