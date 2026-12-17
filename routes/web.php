<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\ProfileController;
use App\Http\Controllers\PaymentWebhookController;
use App\Http\Controllers\Public\InteractionController as PublicInteractionController;
use App\Http\Controllers\Public\InvitationController as PublicInvitationController;
use App\Http\Controllers\Public\LandingController;
use App\Services\InvitationService;
use Illuminate\Support\Facades\Route;

Route::get('/', [LandingController::class, 'index'])->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:login');

    Route::get('/forgot-password', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])
        ->middleware('throttle:password-reset')
        ->name('password.email');

    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
});

// Endpoint webhook payment gateway (tanpa auth/CSRF, diamankan dengan signature).
Route::post('/payments/webhook/{provider}', [PaymentWebhookController::class, 'handle'])
    ->where('provider', '[A-Za-z0-9_-]+')
    ->middleware('throttle:payment-webhook')
    ->name('payments.webhook');

// Endpoint interaksi publik undangan (RSVP & guestbook) dengan rate limiting.
Route::post('/{slug}/rsvp', [PublicInteractionController::class, 'storeRsvp'])
    ->where('slug', InvitationService::publicSlugRoutePattern())
    ->middleware('throttle:rsvp-submit')
    ->name('public.invitation.rsvp.store');

Route::post('/{slug}/guestbook', [PublicInteractionController::class, 'storeGuestbook'])
    ->where('slug', InvitationService::publicSlugRoutePattern())
    ->middleware('throttle:guestbook-submit')
    ->name('public.invitation.guestbook.store');

// Route catch-all undangan publik WAJIB didaftarkan paling akhir.
// Constraint regex menolak reserved slug agar route eksplisit lain tidak tertimpa.
Route::get('/{slug}', [PublicInvitationController::class, 'show'])
    ->where('slug', InvitationService::publicSlugRoutePattern())
    ->name('public.invitation.show');
