<?php
// Rôle du fichier : routes/auth.php — séparer cette responsabilité Laravel facilite les contrôles, les tests et les évolutions.

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\VerifyEmailController;
use Illuminate\Support\Facades\Route;

// MIDDLEWARE : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel.
Route::middleware('guest')->group(function () {
    // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel.
    Route::get('register', [RegisteredUserController::class, 'create'])
        ->name('register');

    // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel.
    Route::get('login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');

    // POST : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel.
    Route::post('login', [AuthenticatedSessionController::class, 'store']);

    // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel.
    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])
        ->name('password.request');

    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('password.email');

    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])
        ->name('password.reset');

    Route::post('reset-password', [NewPasswordController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('password.store');

});

// MIDDLEWARE : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel.
Route::middleware('auth')->group(function () {
    // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel.
    Route::get('verify-email', EmailVerificationPromptController::class)
        ->name('verification.notice');

    // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel.
    Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    // POST : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel.
    Route::post('email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    // GET : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel.
    Route::get('confirm-password', [ConfirmablePasswordController::class, 'show'])
        ->name('password.confirm');

    // POST : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel.
    Route::post('confirm-password', [ConfirmablePasswordController::class, 'store']);

    // PUT : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel. Nom prévu : 'password.update'.
    Route::put('password', [PasswordController::class, 'update'])->name('password.update');

    // POST : cette déclaration relie une URL HTTP à son autorisation et à son traitement Laravel.
    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});
