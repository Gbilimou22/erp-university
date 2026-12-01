<?php
// Rôle du fichier : conserver à l’admission les champs exigés par la fiche étudiant, pour ne perdre aucune donnée à la conversion.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admissions', function (Blueprint $table) {
            $table->string('gender', 1)->nullable();   // M ou F, comme students.gender
            $table->string('nationality')->nullable();
            $table->text('address')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('admissions', function (Blueprint $table) {
            $table->dropColumn(['gender', 'nationality', 'address']);
        });
    }
};
