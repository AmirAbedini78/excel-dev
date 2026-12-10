<?php

use Illuminate\Support\Facades\Route;
use Modules\AiBridge\Http\Controllers\AiBridgeController;

/*
| Web status for authenticated operators (JSON). Mutations forbidden.
*/
Route::middleware(['auth'])->prefix('aibridge')->group(function () {
    Route::get('/status', [AiBridgeController::class, 'status'])->name('aibridge.status');
    Route::get('/catalog', [AiBridgeController::class, 'catalog'])->name('aibridge.catalog');
});
