<?php

namespace Modules\AiBridge\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\AiBridge\Services\RootAppGateway;
use Modules\Users\Models\User;
use RuntimeException;
use Throwable;

/**
 * Explicit ErpSmart user → excel workspace/company mapping.
 * Writes only shell_actor_bindings. No user-table merge, SSO, or first-company fallback.
 */
class ShellMappingController extends Controller
{
    public function index(Request $request, RootAppGateway $root): JsonResponse
    {
        $this->assertAdmin($request);
        if (! $root->available()) {
            return response()->json(['ok' => false, 'error' => 'root_not_mounted', 'message' => 'هسته ریشه در دسترس نیست.'], 503);
        }
        try {
            $payload = $root->mappingAdmin();
            $payload['erpsmart_users'] = User::query()
                ->orderBy('id')
                ->get(['id', 'name', 'email', 'super_admin'])
                ->map(static fn (User $user): array => [
                    'id' => (int) $user->id,
                    'name' => (string) $user->name,
                    'email' => (string) $user->email,
                    'super_admin' => (bool) $user->super_admin,
                ])
                ->values()
                ->all();
            $payload['empty'] = ($payload['bindings'] ?? []) === [];
            $payload['empty_message'] = 'هنوز نگاشت هویتی ثبت نشده است.';

            return response()->json($payload);
        } catch (Throwable $e) {
            return $this->mappingError($e);
        }
    }

    public function store(Request $request, RootAppGateway $root): JsonResponse
    {
        $this->assertAdmin($request);
        if (! $root->available()) {
            return response()->json(['ok' => false, 'error' => 'root_not_mounted', 'message' => 'هسته ریشه در دسترس نیست.'], 503);
        }

        $erpsmartUserId = (int) $request->input('erpsmart_user_id', 0);
        $excelUserId = (int) $request->input('excel_user_id', 0);
        $workspaceId = (int) $request->input('workspace_id', 0);
        $companyId = (int) $request->input('company_id', 0);
        if ($erpsmartUserId < 1 || $excelUserId < 1 || $workspaceId < 1 || $companyId < 1) {
            return response()->json([
                'ok' => false,
                'error' => 'mapping_fields_required',
                'message' => 'کاربر ErpSmart، بازیگر ریشه، فضای کاری و شرکت را صریح انتخاب کنید. شرکت پیش‌فرض انتخاب نمی‌شود.',
                'mutation' => false,
            ], 422);
        }
        if (! User::query()->whereKey($erpsmartUserId)->exists()) {
            return response()->json([
                'ok' => false,
                'error' => 'mapping_erpsmart_user_missing',
                'message' => 'کاربر ErpSmart پیدا نشد. جدول کاربران ادغام نمی‌شود.',
                'mutation' => false,
            ], 422);
        }

        try {
            return response()->json($root->mappingCreate($erpsmartUserId, $excelUserId, $workspaceId, $companyId));
        } catch (Throwable $e) {
            return $this->mappingError($e);
        }
    }

    public function revoke(int $id, Request $request, RootAppGateway $root): JsonResponse
    {
        $this->assertAdmin($request);
        if (! $root->available()) {
            return response()->json(['ok' => false, 'error' => 'root_not_mounted', 'message' => 'هسته ریشه در دسترس نیست.'], 503);
        }
        try {
            return response()->json($root->mappingRevoke($id));
        } catch (Throwable $e) {
            return $this->mappingError($e);
        }
    }

    private function assertAdmin(Request $request): void
    {
        $user = $request->user();
        $allowed = $user && (
            (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin())
            || (method_exists($user, 'can') && $user->can('settings.manage'))
        );
        abort_unless($allowed, 403, 'برای مدیریت نگاشت هویت مجوز مدیر لازم است.');
    }

    private function mappingError(Throwable $e): JsonResponse
    {
        $code = $e->getMessage();
        $messages = [
            'mapping_fields_required' => 'کاربر ErpSmart، بازیگر ریشه، فضای کاری و شرکت را صریح انتخاب کنید. شرکت پیش‌فرض انتخاب نمی‌شود.',
            'mapping_erpsmart_user_missing' => 'کاربر ErpSmart پیدا نشد. جدول کاربران ادغام نمی‌شود.',
            'mapping_excel_user_missing' => 'بازیگر ریشه پیدا نشد یا غیرفعال است.',
            'mapping_workspace_missing' => 'فضای کاری پیدا نشد یا غیرفعال است.',
            'mapping_company_mismatch' => 'شرکت انتخاب‌شده به این فضای کاری تعلق ندارد.',
            'mapping_membership_required' => 'بازیگر ریشه عضو فعال این فضای کاری نیست. عضویت به‌صورت خودکار ساخته نمی‌شود.',
            'mapping_not_found' => 'ردیف نگاشت پیدا نشد.',
            'root_not_mounted' => 'هسته ریشه در دسترس نیست.',
        ];
        $status = match ($code) {
            'mapping_not_found' => 404,
            'root_not_mounted' => 503,
            default => 422,
        };

        return response()->json([
            'ok' => false,
            'error' => isset($messages[$code]) ? $code : 'mapping_failed',
            'message' => $messages[$code] ?? 'ثبت نگاشت ناموفق بود.',
            'mutation' => false,
        ], isset($messages[$code]) ? $status : 422);
    }
}
