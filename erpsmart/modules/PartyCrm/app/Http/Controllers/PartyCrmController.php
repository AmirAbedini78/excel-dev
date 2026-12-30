<?php

namespace Modules\PartyCrm\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\AiBridge\Services\RootAppGateway;
use RuntimeException;
use Throwable;

/**
 * Party CRM pages over acc_parties. Distinct from ErpSmart /contacts.
 */
class PartyCrmController extends Controller
{
    public function customers(Request $request, RootAppGateway $root): JsonResponse
    {
        return $this->read($request, $root, 'customers', [
            'query' => (string) $request->query('q', ''),
        ]);
    }

    public function customer360(int $id, Request $request, RootAppGateway $root): JsonResponse
    {
        return $this->read($request, $root, 'customer360', ['party_id' => $id]);
    }

    public function pipeline(Request $request, RootAppGateway $root): JsonResponse
    {
        return $this->read($request, $root, 'pipeline');
    }

    public function followups(Request $request, RootAppGateway $root): JsonResponse
    {
        return $this->read($request, $root, 'followups', [
            'days' => (int) $request->query('days', 7),
        ]);
    }

    /**
     * @param  array<string, mixed>  $args
     */
    private function read(Request $request, RootAppGateway $root, string $kind, array $args = []): JsonResponse
    {
        if (! $root->available()) {
            return response()->json(['ok' => false, 'error' => 'root_not_mounted', 'mutation' => false], 503);
        }

        try {
            $this->assertCrmView($request);
            $workspaceId = (int) $request->input('workspace_id', 0);
            $companyId = (int) $request->input('company_id', 0);
            if ($workspaceId < 1 || $companyId < 1) {
                throw new RuntimeException('scope_required');
            }
            $actor = [
                'erpsmart_user_id' => (int) $request->user()->id,
                'workspace_id' => $workspaceId,
                'company_id' => $companyId,
            ];

            return response()->json($root->crmRead($kind, $args, $actor));
        } catch (Throwable $e) {
            return $this->kernelError($e);
        }
    }

    private function assertCrmView(Request $request): void
    {
        $user = $request->user();
        if ($user === null) {
            throw new RuntimeException('erpsmart_permission_denied');
        }
        if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
            return;
        }
        if (! method_exists($user, 'hasPermissionTo')) {
            throw new RuntimeException('erpsmart_permission_denied');
        }
        try {
            $allowed = (bool) $user->hasPermissionTo('crm.view');
        } catch (Throwable) {
            $allowed = false;
        }
        if (! $allowed) {
            throw new RuntimeException('erpsmart_permission_denied');
        }
    }

    private function kernelError(Throwable $e): JsonResponse
    {
        $code = $e->getMessage();
        $status = match ($code) {
            'unknown_crm_read' => 404,
            'crm_party_not_found', 'company_not_found' => 422,
            'scope_unmapped', 'membership_revoked', 'company_forbidden', 'actor_inactive', 'workspace_inactive', 'permission_denied', 'erpsmart_permission_denied' => 403,
            'scope_required' => 422,
            'root_not_mounted' => 503,
            default => 422,
        };

        return response()->json([
            'ok' => false,
            'error' => $code,
            'mutation' => false,
        ], $status);
    }
}
