<?php

use Illuminate\Support\Facades\Route;

/*
| AiBridge — status endpoint only until control-plane re-home.
| Does not execute financial mutations.
*/
Route::middleware(['auth'])->prefix('aibridge')->group(function () {
    Route::get('/status', function () {
        return response()->json([
            'module' => 'AiBridge',
            'status' => 'scaffold',
            'sor' => 'excel-dev root PHP control plane',
            'host_api_doc' => 'docs/ai/merge/04-HOST-API-ENGINE.md',
            'mcp_default' => 'off',
        ]);
    })->name('aibridge.status');
});
