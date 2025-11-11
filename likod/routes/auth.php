<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\EmailVerificationCodeController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\LoginVerificationController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [RegisteredUserController::class, 'store'])
    ->middleware('guest')
    ->name('register');

Route::post('/login', [AuthenticatedSessionController::class, 'store'])
    ->middleware('guest')
    ->name('login');

Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
    ->middleware('guest')
    ->name('password.email');

Route::post('/reset-password', [NewPasswordController::class, 'store'])
    ->middleware('guest')
    ->name('password.store');


Route::post('/email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
    ->middleware(['auth', 'throttle:6,1'])
    ->name('verification.send');

Route::post('/email/verify-code', [EmailVerificationCodeController::class, 'verify'])
    ->middleware(['auth', 'throttle:6,1'])
    ->name('verification.verify.code');

Route::post('/email/resend-code', [EmailVerificationCodeController::class, 'resend'])
    ->middleware(['auth', 'throttle:3,1'])
    ->name('verification.resend.code');

Route::post('/login-verification', [LoginVerificationController::class, 'verify'])
    ->middleware(['guest', 'throttle:6,1'])
    ->name('login.verification.verify');

Route::post('/login-verification/resend', [LoginVerificationController::class, 'resend'])
    ->middleware(['guest', 'throttle:3,1'])
    ->name('login.verification.resend');

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

