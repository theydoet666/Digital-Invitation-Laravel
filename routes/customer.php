<?php

use App\Http\Controllers\Customer\DashboardController;
use App\Http\Controllers\Customer\InvitationController;
use App\Http\Controllers\Customer\InvitationEditorController;
use Illuminate\Support\Facades\Route;

Route::prefix('dashboard')
    ->name('customer.')
    ->middleware(['auth', 'active', 'role:customer'])
    ->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/templates', [InvitationController::class, 'templates'])->name('templates.index');

        Route::resource('invitations', InvitationController::class);
        Route::get('/invitations/{invitation}/preview', [InvitationController::class, 'preview'])->name('invitations.preview');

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
