<?php

use App\Http\Controllers\Shop\AuditController;
use App\Http\Controllers\Shop\BackupController;
use App\Http\Controllers\Shop\ShopSettingsController;
use App\Services\Backup\BackupRunner;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Single-owner app: no public landing page. Guests go to login, owner to dashboard.
Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', function (BackupRunner $backups) {
        return Inertia::render('dashboard', ['backup' => $backups->health()]);
    })->name('dashboard');

    Route::get('shop/settings', [ShopSettingsController::class, 'edit'])->name('shop.settings');
    Route::put('shop/settings', [ShopSettingsController::class, 'update']);
    Route::get('backups', [BackupController::class, 'index'])->name('backups');
    Route::post('backups/run', [BackupController::class, 'run'])->middleware('throttle:3,1')->name('backups.run');
    Route::get('audit', [AuditController::class, 'index'])->name('audit');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
