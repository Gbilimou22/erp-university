<?php
// Migration : Crée student status events table.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Nouvelle table : clé primaire UUID (convention cible). Les clés étrangères restent au type actuel
        // de students/enrollments/users et seront converties avec elles lors de la migration UUID.
        // Crée la table student_status_events et ses contraintes.
        Schema::create('student_status_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->foreignId('enrollment_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('event_type');            // status_change, program_change, level_change, transfer, ...
            $table->string('from_value')->nullable();
            $table->string('to_value')->nullable();
            $table->text('reason');
            $table->timestamp('effective_at');
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['student_id', 'effective_at']);
        });

        // Table en ajout seul : toute modification ou suppression est refusée par la base.
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION forbid_row_mutation() RETURNS trigger AS $$
BEGIN
    RAISE EXCEPTION 'La table % est en ajout seul', TG_TABLE_NAME;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER student_status_events_append_only
BEFORE UPDATE OR DELETE ON student_status_events
FOR EACH ROW EXECUTE FUNCTION forbid_row_mutation();
SQL);
    }

    public function down(): void
    {
        // Supprime la table student_status_events lors du retour arrière.
        Schema::dropIfExists('student_status_events');
        DB::unprepared('DROP FUNCTION IF EXISTS forbid_row_mutation()');
    }
};
