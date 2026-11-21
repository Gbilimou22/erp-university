<?php
// Rôle du fichier : routes/api.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\StudentController;

// MIDDLEWARE : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel.
Route::middleware(['auth:sanctum', 'active', 'role:admin'])->group(function () {
    // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'api.students.index'.
    Route::get('/students', [StudentController::class, 'index'])->name('api.students.index');
    // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'api.students.show'.
    Route::get('/students/{student}', [StudentController::class, 'show'])->name('api.students.show');
});

// GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel.
Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware(['auth:sanctum', 'active']);
