<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\InvitationController;
use App\Http\Controllers\Admin\PackageController;
use App\Http\Controllers\Admin\TemplateCategoryController;
use App\Http\Controllers\Admin\TemplateController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'active', 'role:super_admin,admin'])
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::patch('/users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');

        Route::resource('template-categories', TemplateCategoryController::class)->except(['show']);
        Route::resource('templates', TemplateController::class)->except(['show']);
        Route::get('/templates/{template}/preview', [TemplateController::class, 'preview'])->name('templates.preview');

        Route::resource('packages', PackageController::class)->except(['show']);

        Route::get('/invitations/{invitation}/preview', [InvitationController::class, 'preview'])->name('invitations.preview');
        Route::post('/invitations/{invitation}/suspend', [InvitationController::class, 'suspend'])->name('invitations.suspend');
        Route::post('/invitations/{invitation}/expire', [InvitationController::class, 'expire'])->name('invitations.expire');
    });
