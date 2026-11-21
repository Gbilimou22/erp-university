<?php
// FICHIER MAINTENABLE : database/migrations/2026_09_25_190001_create_rooms_and_timetable_entries_tables.php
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
        // SECTION FRANCAISE : migration de schema — ajuste une structure PostgreSQL avec une strategie reversible.
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campus_id')->constrained()->restrictOnDelete();
            $table->string('code', 30);
            $table->string('name', 150);
            $table->unsignedInteger('capacity')->default(1);
            $table->string('type', 30)->default('classroom');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['campus_id', 'code']);
        });

        // SECTION FRANCAISE : migration de schema — ajuste une structure PostgreSQL avec une strategie reversible.
        Schema::create('timetable_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subject_teacher_assignment_id')->constrained('subject_teacher_assignments')->restrictOnDelete();
            $table->foreignId('room_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('weekday'); // ISO-8601: 1 lundi - 7 dimanche
            $table->time('start_time');
            $table->time('end_time');
            $table->timestamps();
            $table->index(['weekday', 'start_time', 'end_time']);
            $table->index(['room_id', 'weekday']);
        });
    }

    // SECTION FRANCAISE : methode down — execute la logique metier puis controle, retourne ou persiste le resultat.
    public function down(): void
    {
        Schema::dropIfExists('timetable_entries');
        Schema::dropIfExists('rooms');
    }
};
