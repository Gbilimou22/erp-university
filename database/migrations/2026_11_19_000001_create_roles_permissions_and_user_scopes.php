<?php
// Migration : Crée roles permissions and user scopes.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Applique les modifications du schéma définies par cette migration.
    public function up(): void
    {
        // Crée la table roles et ses contraintes.
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('label');
            $table->timestamps();
        });

        // Crée la table permissions et ses contraintes.
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('label');
            $table->timestamps();
        });

        // Crée la table role_permission et ses contraintes.
        Schema::create('role_permission', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $table->primary(['role_id', 'permission_id']);
        });

        // Crée la table role_user et ses contraintes.
        Schema::create('role_user', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['role_id', 'user_id']);
        });

        // Crée la table user_scope_assignments et ses contraintes.
        Schema::create('user_scope_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('scope_type');
            $table->unsignedBigInteger('scope_id');
            $table->timestamps();
            $table->unique(['user_id', 'scope_type', 'scope_id']);
            $table->index(['scope_type', 'scope_id']);
        });
    }

    // Annule ces modifications lorsque toutes les dépendances le permettent.
    public function down(): void
    {
        // Supprime la table user_scope_assignments lors du retour arrière.
        Schema::dropIfExists('user_scope_assignments');
        // Supprime la table role_user lors du retour arrière.
        Schema::dropIfExists('role_user');
        // Supprime la table role_permission lors du retour arrière.
        Schema::dropIfExists('role_permission');
        // Supprime la table permissions lors du retour arrière.
        Schema::dropIfExists('permissions');
        // Supprime la table roles lors du retour arrière.
        Schema::dropIfExists('roles');
    }
};
