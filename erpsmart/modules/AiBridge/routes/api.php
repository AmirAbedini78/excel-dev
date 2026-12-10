<?php

use Illuminate\Support\Facades\Route;
use Modules\AiBridge\Http\Controllers\AiBridgeController;

/*
| AiBridge API — read-only. No proposal approve/execute. No GL/stock/cash writes.
*/
Route::middleware(['auth:sanctum'])->prefix('aibridge')->group(function () {
    Route::get('/status', [AiBridgeController::class, 'status'])->name('aibridge.api.status');
    Route::get('/connection', [AiBridgeController::class, 'connection'])->name('aibridge.api.connection');
    Route::put('/connection', [AiBridgeController::class, 'updateConnection'])->name('aibridge.api.connection.update');
    Route::post('/chat', [AiBridgeController::class, 'chat'])->name('aibridge.api.chat');
    Route::get('/catalog', [AiBridgeController::class, 'catalog'])->name('aibridge.api.catalog');
    Route::get('/master-data/search', [AiBridgeController::class, 'masterDataSearch'])->name('aibridge.api.master_data_search');
    Route::get('/proposals/inbox', [AiBridgeController::class, 'proposalsInbox'])->name('aibridge.api.proposals_inbox');
    Route::get('/operations', [AiBridgeController::class, 'operations'])->name('aibridge.api.operations');
    Route::get('/operations/search', [AiBridgeController::class, 'operationsSearch'])->name('aibridge.api.operations_search');
    Route::get('/operations/trial-balance', [AiBridgeController::class, 'operationsTrialBalance'])->name('aibridge.api.operations_trial_balance');
    Route::get('/operations/read', [AiBridgeController::class, 'operationsRead'])->name('aibridge.api.operations_read');
    Route::post('/operations/proposals/{id}/confirm', [AiBridgeController::class, 'confirmProposal'])
        ->whereNumber('id')
        ->name('aibridge.api.operations_confirm');
    Route::post('/builder/ensure-definition', [AiBridgeController::class, 'ensureBuilderDefinition'])
        ->name('aibridge.api.ensure_builder_definition');
});
