<?php

use Illuminate\Support\Facades\Route;
use Modules\AiBridge\Http\Controllers\AiBridgeController;

/*
| AiBridge API — read-only. No proposal approve/execute. No GL/stock/cash writes.
*/
Route::middleware(['auth:sanctum'])->prefix('aibridge')->group(function () {
    Route::get('/status', [AiBridgeController::class, 'status'])->name('aibridge.api.status');
    Route::get('/catalog', [AiBridgeController::class, 'catalog'])->name('aibridge.api.catalog');
    Route::get('/master-data/search', [AiBridgeController::class, 'masterDataSearch'])->name('aibridge.api.master_data_search');
    Route::get('/proposals/inbox', [AiBridgeController::class, 'proposalsInbox'])->name('aibridge.api.proposals_inbox');
    Route::post('/builder/ensure-definition', [AiBridgeController::class, 'ensureBuilderDefinition'])
        ->name('aibridge.api.ensure_builder_definition');
});
