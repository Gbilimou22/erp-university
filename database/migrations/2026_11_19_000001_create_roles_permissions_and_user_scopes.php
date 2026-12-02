<?php
// Rôle du fichier : database/migrations/2026_11_19_000001_create_roles_permissions_and_user_scopes.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Rôle de la méthode : up — applique les modifications du schéma prévues par cette migration.
    public function up(): void
    {
        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('label');
            $table->timestamps();
        });

        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('label');
            $table->timestamps();
        });

        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::create('role_permission', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $table->primary(['role_id', 'permission_id']);
        });

        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::create('role_user', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['role_id', 'user_id']);
        });

        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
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

    // Rôle de la méthode : down — annule cette migration lorsque les dépendances permettent un retour sûr.
    public function down(): void
    {
        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::dropIfExists('user_scope_assignments');
        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::dropIfExists('role_user');
        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::dropIfExists('role_permission');
        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::dropIfExists('permissions');
        // Cette opération modifie le schéma PostgreSQL : elle doit être vérifiée sur une copie avant déploiement.
        Schema::dropIfExists('roles');
    }
};
