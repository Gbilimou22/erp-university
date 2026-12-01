<?php

// Rôle du fichier : compteurs de matricule par portée (ex. année), verrouillables en concurrence.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registration_counters', function (Blueprint $table) {
            $table->string('scope')->primary();
            $table->unsignedBigInteger('last_value')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registration_counters');
    }
};
