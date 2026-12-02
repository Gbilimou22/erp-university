<?php
// Rôle du fichier : database/migrations/2026_09_20_165310_create_programs_and_classes_tables.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Rôle de la méthode : up — applique les modifications du schéma prévues par cette migration.
    public function up(): void
    {
        // Filières / Programmes
        if (!Schema::hasTable('programs')) {
            // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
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
            // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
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

    // Rôle de la méthode : down — annule cette migration lorsque les dépendances permettent un retour sûr.
    public function down(): void
    {
        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::dropIfExists('classes');
        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::dropIfExists('programs');
    }
};
