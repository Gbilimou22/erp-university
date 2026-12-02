<?php
// Rôle du fichier : database/migrations/2026_10_24_000001_add_class_id_to_timetable_entries_table.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Rôle de la méthode : up — applique les modifications du schéma prévues par cette migration.
    public function up(): void
    {
        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::table('timetable_entries', function (Blueprint $table) {
            $table->foreignUuid('class_id')->nullable()->after('subject_teacher_assignment_id')->constrained('classes')->nullOnDelete();
            $table->index(['class_id', 'weekday']);
        });
    }

    // Rôle de la méthode : down — annule cette migration lorsque les dépendances permettent un retour sûr.
    public function down(): void
    {
        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::table('timetable_entries', function (Blueprint $table) {
            $table->dropIndex(['class_id', 'weekday']);
            $table->dropConstrainedForeignId('class_id');
        });
    }
};
