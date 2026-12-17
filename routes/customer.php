<?php

use App\Http\Controllers\Customer\AnalyticsController;
use App\Http\Controllers\Customer\DashboardController;
use App\Http\Controllers\Customer\GuestController;
use App\Http\Controllers\Customer\InvitationController;
use App\Http\Controllers\Customer\InvitationEditorController;
use App\Http\Controllers\Customer\InvitationResponseController;
use App\Http\Controllers\Customer\OrderController;
use App\Http\Controllers\Customer\SubscriptionController;
use Illuminate\Support\Facades\Route;

Route::prefix('dashboard')
    ->name('customer.')
    ->middleware(['auth', 'active', 'role:customer'])
    ->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
        Route::get('/templates', [InvitationController::class, 'templates'])->name('templates.index');

        Route::prefix('/orders')->name('orders.')->group(function () {
            Route::get('/', [OrderController::class, 'index'])->name('index');
            Route::get('/create', [OrderController::class, 'create'])->name('create');
            Route::post('/', [OrderController::class, 'store'])->name('store');
            Route::get('/{order}', [OrderController::class, 'show'])->name('show');
            Route::post('/{order}/cancel', [OrderController::class, 'cancel'])->name('cancel');
            Route::post('/{order}/payments', [OrderController::class, 'storePayment'])->name('payments.store');
            Route::get('/{order}/payments/{payment}/proof', [OrderController::class, 'proof'])->name('payments.proof');
        });

        Route::prefix('/subscriptions')->name('subscriptions.')->group(function () {
            Route::get('/', [SubscriptionController::class, 'index'])->name('index');
            Route::get('/{subscription}', [SubscriptionController::class, 'show'])->name('show');
        });

        Route::resource('invitations', InvitationController::class);
        Route::get('/invitations/{invitation}/analytics', [AnalyticsController::class, 'show'])
            ->name('invitations.analytics');
        Route::get('/invitations/{invitation}/preview', [InvitationController::class, 'preview'])->name('invitations.preview');
        Route::post('/invitations/{invitation}/publish', [InvitationController::class, 'publish'])->name('invitations.publish');
        Route::post('/invitations/{invitation}/unpublish', [InvitationController::class, 'unpublish'])->name('invitations.unpublish');

        Route::prefix('/invitations/{invitation}/guests')->name('invitations.guests.')->group(function () {
            Route::get('/', [GuestController::class, 'index'])->name('index');
            Route::post('/', [GuestController::class, 'store'])->name('store');
            Route::get('/export', [GuestController::class, 'export'])->name('export');
            Route::post('/import', [GuestController::class, 'import'])->name('import');
            Route::get('/{guest}/edit', [GuestController::class, 'edit'])->name('edit');
            Route::put('/{guest}', [GuestController::class, 'update'])->name('update');
            Route::delete('/{guest}', [GuestController::class, 'destroy'])->name('destroy');
            Route::get('/{guest}/qr', [GuestController::class, 'qr'])->name('qr');
        });

        Route::prefix('/invitations/{invitation}/responses')->name('invitations.responses.')->group(function () {
            Route::get('/', [InvitationResponseController::class, 'index'])->name('index');
            Route::post('/comments/{comment}/approve', [InvitationResponseController::class, 'approveComment'])
                ->name('comments.approve');
            Route::post('/comments/{comment}/reject', [InvitationResponseController::class, 'rejectComment'])
                ->name('comments.reject');
        });

        Route::prefix('/invitations/{invitation}/editor')->name('invitations.editor')->group(function () {
            Route::get('/', [InvitationEditorController::class, 'index']);
            Route::put('/couple', [InvitationEditorController::class, 'updateCouple'])->name('.couple');
            Route::post('/events', [InvitationEditorController::class, 'storeEvent'])->name('.events.store');
            Route::delete('/events/{event}', [InvitationEditorController::class, 'destroyEvent'])->name('.events.destroy');
            Route::post('/stories', [InvitationEditorController::class, 'storeStory'])->name('.stories.store');
            Route::delete('/stories/{story}', [InvitationEditorController::class, 'destroyStory'])->name('.stories.destroy');
            Route::post('/gallery', [InvitationEditorController::class, 'storeGallery'])->name('.gallery.store');
            Route::delete('/gallery/{gallery}', [InvitationEditorController::class, 'destroyGallery'])->name('.gallery.destroy');
            Route::post('/music', [InvitationEditorController::class, 'saveMusic'])->name('.music.save');
            Route::post('/accounts', [InvitationEditorController::class, 'storeAccount'])->name('.accounts.store');
            Route::delete('/accounts/{account}', [InvitationEditorController::class, 'destroyAccount'])->name('.accounts.destroy');
            Route::put('/settings', [InvitationEditorController::class, 'updateSettings'])->name('.settings');
        });
    });
