<?php
// Migration : crée le lien entre un compte parent/tuteur et un étudiant, avec droits et consentement.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Applique les modifications du schéma définies par cette migration.
    public function up(): void
    {
        Schema::create('student_guardians', function (Blueprint $table) {
            $table->id();

            // Les suppressions sont refusées : le lien et son consentement doivent rester traçables.
            $table->foreignId('guardian_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->string('relationship', 30); // father, mother, legal_guardian, other

            // Droits accordés : tous désactivés tant que personne ne les active explicitement.
            $table->boolean('can_view_grades')->default(false);
            $table->boolean('can_view_payments')->default(false);
            $table->boolean('can_view_documents')->default(false);

            // Consentement : qui l'a donné ('student' ou 'guardian'), quand, enregistré par quel agent.
            $table->string('consent_given_by', 20)->nullable();
            $table->timestamp('consent_recorded_at')->nullable();
            $table->foreignId('consent_recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('consent_reference')->nullable(); // référence du formulaire signé

            // Révocation : on garde l'historique au lieu de supprimer la ligne.
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            $table->unique(['guardian_user_id', 'student_id']);
            $table->index('student_id');
        });
    }

    // Annule ces modifications lorsque toutes les dépendances le permettent.
    public function down(): void
    {
        Schema::dropIfExists('student_guardians');
    }
};

