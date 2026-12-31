<?php

use Illuminate\Support\Facades\Route;
use Modules\Accounting\Http\Controllers\AccountingShellController;

Route::middleware(['auth:sanctum'])->group(function () {
    // Resource routes are registered by WithResourceRoutes.
    Route::get('/accounting/settings', [AccountingShellController::class, 'settings'])->name('accounting.api.settings');
    Route::put('/accounting/settings', [AccountingShellController::class, 'saveSettings'])->name('accounting.api.settings.save');
    Route::post('/accounting/settings', [AccountingShellController::class, 'saveSettings'])->name('accounting.api.settings.save_post');
    Route::get('/accounting/purchase-by-party', [AccountingShellController::class, 'purchaseByParty'])->name('accounting.api.purchase_by_party');
});
