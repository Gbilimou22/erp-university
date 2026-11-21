<?php
// FICHIER MAINTENABLE : routes/api.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\StudentController;

// SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
Route::middleware(['auth:sanctum', 'active', 'role:admin'])->group(function () {
    // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
    Route::get('/students', [StudentController::class, 'index'])->name('api.students.index');
    // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
    Route::get('/students/{student}', [StudentController::class, 'show'])->name('api.students.show');
});

// SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware(['auth:sanctum', 'active']);
