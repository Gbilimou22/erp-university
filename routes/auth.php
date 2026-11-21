<?php
// FICHIER MAINTENABLE : routes/auth.php
// Rôle : implémenter une partie du backend ERP University avec une logique claire et vérifiable.
// Maintenance : respecter les règles métier, les validations, les autorisations et les tests associés.

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\VerifyEmailController;
use Illuminate\Support\Facades\Route;

// SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
Route::middleware('guest')->group(function () {
    // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
    Route::get('register', [RegisteredUserController::class, 'create'])
        ->name('register');

    // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
    Route::get('login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');

    // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
    Route::post('login', [AuthenticatedSessionController::class, 'store']);

    // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])
        ->name('password.request');

});

// SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
Route::middleware('auth')->group(function () {
    // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
    Route::get('verify-email', EmailVerificationPromptController::class)
        ->name('verification.notice');

    // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
    Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
    Route::post('email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
    Route::get('confirm-password', [ConfirmablePasswordController::class, 'show'])
        ->name('password.confirm');

    // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
    Route::post('confirm-password', [ConfirmablePasswordController::class, 'store']);

    // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
    Route::put('password', [PasswordController::class, 'update'])->name('password.update');

    // SECTION FRANCAISE : declaration de route — relie une URL, ses autorisations et son action backend.
    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});
