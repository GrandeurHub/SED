<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ContractController;
use App\Http\Controllers\ContractPositionController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectSettingsController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

    Route::get('/', HomeController::class)->name('home');
    Route::view('/about', 'about')->name('about');

    // Profile photos
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/position', [ProfileController::class, 'updatePosition'])
        ->middleware('role:super_admin,admin')
        ->name('profile.position');
    Route::get('/avatars/{user}', [ProfileController::class, 'avatar'])->withTrashed()->name('avatars.show');

    // Projects
    Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::get('/projects/{code}', [ProjectController::class, 'show'])->name('projects.show');
    Route::get('/projects/{code}/{category}', [ProjectController::class, 'files'])->name('projects.files');
    Route::post('/projects/{code}/{category}/files', [ProjectController::class, 'store'])
        ->middleware('role:super_admin,admin')
        ->name('projects.files.store');

    // Contracts
    Route::get('/contracts', fn () => redirect()->route('contracts.index', 'contract'));
    Route::get('/contracts/{type}', [ContractController::class, 'index'])->name('contracts.index');
    Route::post('/contracts/{type}/download', [ContractController::class, 'download'])->name('contracts.download');
    Route::post('/contracts/{type}', [ContractController::class, 'store'])
        ->middleware('role:super_admin,admin')
        ->name('contracts.store');

    // Files (preview / download for everyone, delete for super administrators)
    Route::get('/documents/{document}/preview', [DocumentController::class, 'preview'])->name('documents.preview');
    Route::get('/documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download');
    Route::post('/documents/{document}/restore', [DocumentController::class, 'restore'])
        ->withTrashed()
        ->middleware('role:super_admin,admin')
        ->name('documents.restore');
    Route::delete('/documents/{document}', [DocumentController::class, 'destroy'])
        ->middleware('role:super_admin')
        ->name('documents.destroy');

    // Inventory
    Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
    Route::get('/inventory/print', [InventoryController::class, 'print'])->name('inventory.print');
    Route::get('/inventory/export/{format}', [InventoryController::class, 'export'])
        ->whereIn('format', ['xlsx', 'pdf'])
        ->name('inventory.export');
    Route::middleware('role:super_admin,admin')->group(function () {
        Route::post('/inventory', [InventoryController::class, 'store'])->name('inventory.store');
        Route::put('/inventory/{inventoryItem}', [InventoryController::class, 'update'])->name('inventory.update');

        // Accountable / Co-Accountable list
    });
    Route::delete('/inventory/{inventoryItem}', [InventoryController::class, 'destroy'])
        ->middleware('role:super_admin')
        ->name('inventory.destroy');

    // Settings (Super Administrators and Administrators)
    Route::middleware('role:super_admin,admin')->prefix('settings')->name('settings.')->group(function () {
        Route::get('/', fn () => redirect()->route('settings.positions.index'))->name('index');
        Route::get('/positions', [ContractPositionController::class, 'index'])->name('positions.index');
        Route::post('/positions', [ContractPositionController::class, 'store'])->name('positions.store');
        Route::delete('/positions/{contractPosition}', [ContractPositionController::class, 'destroy'])->name('positions.destroy');

        Route::get('/projects', [ProjectSettingsController::class, 'index'])->name('projects.index');
        Route::post('/projects', [ProjectSettingsController::class, 'store'])->name('projects.store');
        Route::put('/projects/{project}', [ProjectSettingsController::class, 'update'])->name('projects.update');
    });

    // Account management: Super Administrators and Administrators.
    // (An Administrator cannot touch Super Administrator accounts: see User::canManageAccount().)
    Route::middleware('role:super_admin,admin')->prefix('accounts')->name('accounts.')->group(function () {
        Route::get('/inactive', [AccountController::class, 'inactive'])->name('inactive');
        Route::post('/{user}/restore', [AccountController::class, 'restore'])->withTrashed()->name('restore');
        Route::get('/{user}/profile', [AccountController::class, 'profile'])->withTrashed()->name('profile');

        Route::get('/', [AccountController::class, 'index'])->name('index');
        Route::post('/', [AccountController::class, 'store'])->name('store');
        Route::put('/{user}', [AccountController::class, 'update'])->name('update');
        Route::delete('/{user}', [AccountController::class, 'destroy'])->name('destroy');
    });
});
