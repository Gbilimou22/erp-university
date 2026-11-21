<?php
// FICHIER MAINTENABLE : database/migrations/2026_09_20_165310_create_programs_and_classes_tables.php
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
        // Filières / Programmes
        if (!Schema::hasTable('programs')) {
            // SECTION FRANCAISE : migration de schema — ajuste une structure PostgreSQL avec une strategie reversible.
            Schema::create('programs', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignId('department_id')->constrained()->cascadeOnDelete();
                $table->string('code', 20);
                $table->string('name', 150);
                $table->enum('degree_level', ['LICENCE', 'MASTER', 'DOCTORAT', 'DUT']);
                $table->integer('duration_years')->default(3);
                $table->timestamps();
            });
        }

        // Classes / Niveaux
        if (!Schema::hasTable('classes')) {
            // SECTION FRANCAISE : migration de schema — ajuste une structure PostgreSQL avec une strategie reversible.
            Schema::create('classes', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('program_id')->constrained('programs')->onDelete('cascade');
                $table->string('code', 20);
                $table->string('name', 100);
                $table->integer('level');
                $table->timestamps();
            });
        }
    }

    // SECTION FRANCAISE : methode down — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function down(): void
    {
        Schema::dropIfExists('classes');
        Schema::dropIfExists('programs');
    }
};
