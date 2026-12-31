<?php

namespace Modules\Accounting\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\AiBridge\Services\RootAppGateway;
use Modules\AiBridge\Support\ShellPermission;
use RuntimeException;
use Throwable;

/**
 * Shell pages for accounting module settings and the purchase-by-party report.
 * Settings write through AccountingSettingsDomain. Reports stay company-scoped.
 */
class AccountingShellController extends Controller
{
    public function settings(Request $request, RootAppGateway $root): JsonResponse
    {
        return $this->handle($request, $root, 'accounting.settings.manage', function (array $actor) use ($root): array {
            return $root->accountingSettings($actor);
        });
    }

    public function saveSettings(Request $request, RootAppGateway $root): JsonResponse
    {
        return $this->handle($request, $root, 'accounting.settings.manage', function (array $actor) use ($request, $root): array {
            $values = $request->input('settings', []);
            if (! is_array($values)) {
                throw new RuntimeException('settings_invalid');
            }

            return $root->saveAccountingSettings($values, $actor);
        });
    }

    public function purchaseByParty(Request $request, RootAppGateway $root): JsonResponse
    {
        return $this->handle($request, $root, 'accounting.reports.view', function (array $actor) use ($root): array {
            return $root->purchaseByParty($actor);
        });
    }

    /**
     * @param  callable(array{erpsmart_user_id:int,workspace_id:int,company_id:int}): array<string, mixed>  $fn
     */
    private function handle(Request $request, RootAppGateway $root, string $permission, callable $fn): JsonResponse
    {
        if (! $root->available()) {
            return response()->json([
                'ok' => false,
                'error' => 'root_not_mounted',
                'message' => 'هسته ریشه در دسترس نیست.',
                'mutation' => false,
            ], 503);
        }

        try {
            $this->assertErpSmartPermission($request, $permission);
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

            return response()->json($fn($actor));
        } catch (Throwable $e) {
            return $this->kernelError($e);
        }
    }

    private function assertErpSmartPermission(Request $request, string $permission): void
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
            $allowed = (bool) $user->hasPermissionTo($permission);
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
        $messages = [
            'permission_denied' => ShellPermission::message('permission_denied'),
            'erpsmart_permission_denied' => ShellPermission::message('erpsmart_permission_denied'),
            'scope_unmapped' => ShellPermission::message('scope_unmapped'),
            'scope_required' => 'برای دیدن تنظیمات و گزارش‌ها یک شرکت نگاشت‌شده انتخاب کنید.',
            'membership_revoked' => ShellPermission::message('membership_revoked'),
            'company_forbidden' => ShellPermission::message('company_forbidden'),
            'actor_inactive' => ShellPermission::message('actor_inactive'),
            'workspace_inactive' => ShellPermission::message('workspace_inactive'),
            'root_not_mounted' => 'هسته ریشه در دسترس نیست.',
            'settings_invalid' => 'مقادیر تنظیمات معتبر نیست.',
            'کنترل بالانس سند باید none یا warn یا error باشد.' => 'کنترل بالانس سند باید یکی از مقادیر none، warn یا error باشد.',
        ];
        $status = match (true) {
            in_array($code, ['scope_unmapped', 'membership_revoked', 'company_forbidden', 'actor_inactive', 'workspace_inactive', 'permission_denied', 'erpsmart_permission_denied'], true) => 403,
            $code === 'scope_required' => 422,
            $code === 'root_not_mounted' => 503,
            default => 422,
        };
        $known = isset($messages[$code]) || preg_match('/\p{Arabic}/u', $code) === 1;

        return response()->json([
            'ok' => false,
            'error' => $known && isset($messages[$code]) ? $code : ($known ? 'settings_rejected' : $code),
            'message' => $messages[$code] ?? ($known ? $code : 'درخواست حسابداری انجام نشد.'),
            'mutation' => false,
        ], $status);
    }
}
