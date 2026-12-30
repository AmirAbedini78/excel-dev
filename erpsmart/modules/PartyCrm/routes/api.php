<?php

use Illuminate\Support\Facades\Route;
use Modules\PartyCrm\Http\Controllers\PartyCrmController;

Route::middleware(['auth:sanctum'])->group(function () {
    // Resource routes are registered by WithResourceRoutes.
    Route::get('/crm/customers', [PartyCrmController::class, 'customers'])->name('partycrm.api.customers');
    Route::get('/crm/customers/{id}', [PartyCrmController::class, 'customer360'])
        ->whereNumber('id')
        ->name('partycrm.api.customer360');
    Route::get('/crm/pipeline', [PartyCrmController::class, 'pipeline'])->name('partycrm.api.pipeline');
    Route::get('/crm/followups', [PartyCrmController::class, 'followups'])->name('partycrm.api.followups');
});
