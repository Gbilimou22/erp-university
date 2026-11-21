<?php
// FICHIER MAINTENABLE : database/migrations/2026_09_26_000002_add_program_id_to_enrollments_table.php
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
        if (!Schema::hasColumn('enrollments', 'program_id')) {
            // SECTION FRANCAISE : migration de schema — ajuste une structure PostgreSQL avec une strategie reversible.
            Schema::table('enrollments', function (Blueprint $table) {
                $table->foreignUuid('program_id')->nullable()->constrained('programs')->restrictOnDelete();
            });
        }
    }

    // SECTION FRANCAISE : methode down — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function down(): void
    {
        if (Schema::hasColumn('enrollments', 'program_id')) {
            // SECTION FRANCAISE : migration de schema — ajuste une structure PostgreSQL avec une strategie reversible.
            Schema::table('enrollments', function (Blueprint $table) {
                $table->dropConstrainedForeignId('program_id');
            });
        }
    }
};
