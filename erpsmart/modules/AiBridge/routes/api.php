<?php

use Illuminate\Support\Facades\Route;
use Modules\AiBridge\Http\Controllers\AiBridgeController;
use Modules\AiBridge\Http\Controllers\ShellMappingController;
use Modules\AiBridge\Http\Controllers\ShellWorkspaceAccessController;
use Modules\AiBridge\Http\Controllers\SorController;

/*
| AiBridge API. Reads and proposal transitions require an explicit actor binding.
| GL, stock, and cash execute only through approved ShellProposalWorkflow tools.
*/
Route::middleware(['auth:sanctum'])->prefix('aibridge')->group(function () {
    Route::get('/status', [AiBridgeController::class, 'status'])->name('aibridge.api.status');
    Route::get('/scope', [AiBridgeController::class, 'scope'])->name('aibridge.api.scope');
    Route::put('/scope', [AiBridgeController::class, 'selectScope'])->name('aibridge.api.scope.select');
    Route::get('/mapping', [ShellMappingController::class, 'index'])->name('aibridge.api.mapping');
    Route::post('/mapping', [ShellMappingController::class, 'store'])->name('aibridge.api.mapping.store');
    Route::post('/mapping/{id}/revoke', [ShellMappingController::class, 'revoke'])
        ->whereNumber('id')
        ->name('aibridge.api.mapping.revoke');
    Route::get('/workspace-access', [ShellWorkspaceAccessController::class, 'index'])->name('aibridge.api.workspace_access');
    Route::post('/workspace-access/members', [ShellWorkspaceAccessController::class, 'addMember'])->name('aibridge.api.workspace_access.members.add');
    Route::post('/workspace-access/members/{id}', [ShellWorkspaceAccessController::class, 'updateMember'])
        ->whereNumber('id')
        ->name('aibridge.api.workspace_access.members.update');
    Route::post('/workspace-access/members/{id}/remove', [ShellWorkspaceAccessController::class, 'removeMember'])
        ->whereNumber('id')
        ->name('aibridge.api.workspace_access.members.remove');
    Route::post('/workspace-access/roles', [ShellWorkspaceAccessController::class, 'saveRole'])->name('aibridge.api.workspace_access.roles');
    Route::get('/connection', [AiBridgeController::class, 'connection'])->name('aibridge.api.connection');
    Route::put('/connection', [AiBridgeController::class, 'updateConnection'])->name('aibridge.api.connection.update');
    Route::get('/workers', [AiBridgeController::class, 'workers'])->name('aibridge.api.workers');
    Route::post('/workers/tokens', [AiBridgeController::class, 'createWorkerToken'])->name('aibridge.api.workers.tokens.create');
    Route::post('/workers/tokens/{id}/revoke', [AiBridgeController::class, 'revokeWorkerToken'])
        ->whereNumber('id')
        ->name('aibridge.api.workers.tokens.revoke');
    Route::post('/chat', [AiBridgeController::class, 'chat'])->name('aibridge.api.chat');
    Route::get('/sidecar/search', [AiBridgeController::class, 'sidecarSearch'])->name('aibridge.api.sidecar_search');
    Route::get('/sidecar/conversation', [AiBridgeController::class, 'sidecarConversation'])->name('aibridge.api.sidecar_conversation');
    Route::get('/catalog', [AiBridgeController::class, 'catalog'])->name('aibridge.api.catalog');
    Route::get('/assistant/plane', [AiBridgeController::class, 'assistantPlane'])->name('aibridge.api.assistant_plane');
    Route::post('/assistant/findings/generate', [AiBridgeController::class, 'assistantFindingsGenerate'])
        ->name('aibridge.api.assistant_findings_generate');
    Route::get('/assistant/conversations/{id}', [AiBridgeController::class, 'assistantConversation'])
        ->whereNumber('id')
        ->name('aibridge.api.assistant_conversation');
    Route::get('/assistant/jobs/{id}', [AiBridgeController::class, 'assistantJob'])
        ->whereNumber('id')
        ->name('aibridge.api.assistant_job');
    Route::post('/assistant/rag/retrieve', [AiBridgeController::class, 'assistantRagRetrieve'])
        ->name('aibridge.api.assistant_rag_retrieve');
    Route::get('/assistant/semantic-routes', [AiBridgeController::class, 'assistantSemanticRoutes'])
        ->name('aibridge.api.assistant_semantic_routes');
    Route::post('/assistant/semantic-routes/remember', [AiBridgeController::class, 'assistantSemanticRemember'])
        ->name('aibridge.api.assistant_semantic_remember');
    Route::post('/assistant/semantic-routes/lookup', [AiBridgeController::class, 'assistantSemanticLookup'])
        ->name('aibridge.api.assistant_semantic_lookup');
    Route::get('/assistant/copilot-roles', [AiBridgeController::class, 'assistantCopilotRoles'])
        ->name('aibridge.api.assistant_copilot_roles');
    Route::post('/assistant/copilot-role', [AiBridgeController::class, 'assistantCopilotRoleSelect'])
        ->name('aibridge.api.assistant_copilot_role');
    Route::get('/master-data/search', [AiBridgeController::class, 'masterDataSearch'])->name('aibridge.api.master_data_search');
    Route::get('/proposals/inbox', [AiBridgeController::class, 'proposalsInbox'])->name('aibridge.api.proposals_inbox');
    Route::get('/operations/proposals/{id}', [AiBridgeController::class, 'proposalDetail'])
        ->whereNumber('id')
        ->name('aibridge.api.proposal_detail');
    Route::post('/operations/proposals/{id}/reject', [AiBridgeController::class, 'transitionProposal'])
        ->defaults('action', 'reject')
        ->whereNumber('id')
        ->name('aibridge.api.proposal_reject');
    Route::post('/operations/proposals/{id}/approve', [AiBridgeController::class, 'transitionProposal'])
        ->defaults('action', 'approve')
        ->whereNumber('id')
        ->name('aibridge.api.proposal_approve');
    Route::post('/operations/proposals/{id}/execute', [AiBridgeController::class, 'transitionProposal'])
        ->defaults('action', 'execute')
        ->whereNumber('id')
        ->name('aibridge.api.proposal_execute');
    Route::get('/operations', [AiBridgeController::class, 'operations'])->name('aibridge.api.operations');
    Route::get('/operations/search', [AiBridgeController::class, 'operationsSearch'])->name('aibridge.api.operations_search');
    Route::get('/operations/trial-balance', [AiBridgeController::class, 'operationsTrialBalance'])->name('aibridge.api.operations_trial_balance');
    Route::get('/operations/read', [AiBridgeController::class, 'operationsRead'])->name('aibridge.api.operations_read');
    Route::get('/surfaces/{kind}', [AiBridgeController::class, 'domainSurface'])
        ->where('kind', 'p2p|costing|bi|workflows|production|trade|procurement|trading_cockpit|manufacturing_cockpit|operations')
        ->name('aibridge.api.domain_surface');
    Route::get('/sales/docs/{id}/o2c', [AiBridgeController::class, 'salesO2cPanel'])
        ->whereNumber('id')
        ->name('aibridge.api.sales_o2c_panel');
    Route::post('/operations/proposals/{id}/confirm', [AiBridgeController::class, 'confirmProposal'])
        ->whereNumber('id')
        ->name('aibridge.api.operations_confirm');
    Route::get('/p2p/policy', [SorController::class, 'p2pPolicy'])->name('aibridge.api.p2p_policy');
    Route::post('/p2p/policy', [SorController::class, 'saveP2pPolicy'])->name('aibridge.api.p2p_policy.save');
    Route::get('/sor/{resource}/capabilities', [SorController::class, 'capabilities'])->name('aibridge.api.sor_capabilities');
    Route::post('/portal-systems/{id}/reveal', [SorController::class, 'revealPortal'])
        ->whereNumber('id')
        ->name('aibridge.api.portal_reveal');
    Route::post('/library/upload', [SorController::class, 'uploadLibrary'])->name('aibridge.api.library_upload');
    Route::get('/sor/{resource}/lines', [SorController::class, 'lines'])->name('aibridge.api.sor_lines');
    Route::get('/workbench/{page}', [SorController::class, 'page'])
        ->where('page', 'calendar|kanban|choices|shares|performance|modules|profile|enterprise')
        ->name('aibridge.api.workbench');
    Route::post('/workbench/{page}/{action}', [SorController::class, 'act'])
        ->where('page', 'kanban|choices|shares|performance|modules|profile')
        ->name('aibridge.api.workbench_act');
    Route::post('/builder/ensure-definition', [AiBridgeController::class, 'ensureBuilderDefinition'])
        ->name('aibridge.api.ensure_builder_definition');
});
