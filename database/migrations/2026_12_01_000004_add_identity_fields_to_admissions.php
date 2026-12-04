<?php
// Migration : Ajoute identity fields to admissions.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Étend ou adapte la table admissions.
        Schema::table('admissions', function (Blueprint $table) {
            $table->string('gender', 1)->nullable();   // M ou F, comme students.gender
            $table->string('nationality')->nullable();
            $table->text('address')->nullable();
        });
    }

    public function down(): void
    {
        // Étend ou adapte la table admissions.
        Schema::table('admissions', function (Blueprint $table) {
            $table->dropColumn(['gender', 'nationality', 'address']);
        });
    }
};
