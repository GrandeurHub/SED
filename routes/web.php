<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ContractController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\ProjectController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

    Route::get('/', HomeController::class)->name('home');
    Route::view('/about', 'about')->name('about');

    // Projects
    Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::get('/projects/{code}', [ProjectController::class, 'show'])->name('projects.show');
    Route::get('/projects/{code}/{category}', [ProjectController::class, 'files'])->name('projects.files');
    Route::post('/projects/{code}/{category}/files', [ProjectController::class, 'store'])
        ->middleware('role:super_admin,admin')
        ->name('projects.files.store');

    // Contracts
    Route::redirect('/contracts', '/contracts/contract');
    Route::get('/contracts/{type}', [ContractController::class, 'index'])->name('contracts.index');
    Route::post('/contracts/{type}', [ContractController::class, 'store'])
        ->middleware('role:super_admin,admin')
        ->name('contracts.store');

    // Files (preview / download for everyone, delete for super administrators)
    Route::get('/documents/{document}/preview', [DocumentController::class, 'preview'])->name('documents.preview');
    Route::get('/documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download');
    Route::delete('/documents/{document}', [DocumentController::class, 'destroy'])
        ->middleware('role:super_admin')
        ->name('documents.destroy');

    // Inventory
    Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
    Route::middleware('role:super_admin,admin')->group(function () {
        Route::post('/inventory', [InventoryController::class, 'store'])->name('inventory.store');
        Route::put('/inventory/{inventoryItem}', [InventoryController::class, 'update'])->name('inventory.update');
    });
    Route::delete('/inventory/{inventoryItem}', [InventoryController::class, 'destroy'])
        ->middleware('role:super_admin')
        ->name('inventory.destroy');

    // Inactive accounts: Administrators and Super Administrators can restore them
    Route::middleware('role:super_admin,admin')->prefix('accounts')->name('accounts.')->group(function () {
        Route::get('/inactive', [AccountController::class, 'inactive'])->name('inactive');
        Route::post('/{user}/restore', [AccountController::class, 'restore'])->withTrashed()->name('restore');
    });

    // Account management
    Route::middleware('role:super_admin')->prefix('accounts')->name('accounts.')->group(function () {
        Route::get('/', [AccountController::class, 'index'])->name('index');
        Route::post('/', [AccountController::class, 'store'])->name('store');
        Route::put('/{user}', [AccountController::class, 'update'])->name('update');
        Route::delete('/{user}', [AccountController::class, 'destroy'])->name('destroy');
    });
});
