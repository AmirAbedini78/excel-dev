<?php

namespace Modules\AiBridge\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\AiBridge\Services\RootAppGateway;
use Modules\AiBridge\Support\ShellCompanyScope;
use RuntimeException;
use Throwable;

/**
 * Admin page for ROOT workspace members, roles, and permissions.
 * Does not manage ErpSmart CRM users and does not write shell_actor_bindings.
 */
class ShellWorkspaceAccessController extends Controller
{
    public function index(Request $request, RootAppGateway $root): JsonResponse
    {
        $this->assertAdmin($request);
        if (! $root->available()) {
            return response()->json(['ok' => false, 'error' => 'root_not_mounted', 'message' => 'هسته ریشه در دسترس نیست.'], 503);
        }
        try {
            return response()->json($root->workspaceAccessIndex($this->actor($request)));
        } catch (Throwable $e) {
            return $this->accessError($e);
        }
    }

    public function addMember(Request $request, RootAppGateway $root): JsonResponse
    {
        $this->assertAdmin($request);
        if (! $root->available()) {
            return response()->json(['ok' => false, 'error' => 'root_not_mounted', 'message' => 'هسته ریشه در دسترس نیست.'], 503);
        }
        try {
            return response()->json($root->workspaceAccessAddMember($this->actor($request), $request->all()));
        } catch (Throwable $e) {
            return $this->accessError($e);
        }
    }

    public function updateMember(int $id, Request $request, RootAppGateway $root): JsonResponse
    {
        $this->assertAdmin($request);
        if (! $root->available()) {
            return response()->json(['ok' => false, 'error' => 'root_not_mounted', 'message' => 'هسته ریشه در دسترس نیست.'], 503);
        }
        try {
            return response()->json($root->workspaceAccessUpdateMember(
                $this->actor($request),
                $id,
                (int) $request->input('role_id', 0)
            ));
        } catch (Throwable $e) {
            return $this->accessError($e);
        }
    }

    public function removeMember(int $id, Request $request, RootAppGateway $root): JsonResponse
    {
        $this->assertAdmin($request);
        if (! $root->available()) {
            return response()->json(['ok' => false, 'error' => 'root_not_mounted', 'message' => 'هسته ریشه در دسترس نیست.'], 503);
        }
        try {
            return response()->json($root->workspaceAccessRemoveMember($this->actor($request), $id));
        } catch (Throwable $e) {
            return $this->accessError($e);
        }
    }

    public function saveRole(Request $request, RootAppGateway $root): JsonResponse
    {
        $this->assertAdmin($request);
        if (! $root->available()) {
            return response()->json(['ok' => false, 'error' => 'root_not_mounted', 'message' => 'هسته ریشه در دسترس نیست.'], 503);
        }
        try {
            return response()->json($root->workspaceAccessSaveRole($this->actor($request), $request->all()));
        } catch (Throwable $e) {
            return $this->accessError($e);
        }
    }

    private function assertAdmin(Request $request): void
    {
        $user = $request->user();
        $allowed = $user && (
            (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin())
            || (method_exists($user, 'can') && $user->can('settings.manage'))
        );
        abort_unless($allowed, 403, 'برای مدیریت دسترسی اعضای محیط کاری مجوز مدیر لازم است.');
    }

    /**
     * Mapped workspace only. Missing or unmapped scope fails closed; never picks the first workspace.
     *
     * @return array{erpsmart_user_id:int,workspace_id:int,company_id:int}
     */
    private function actor(Request $request): array
    {
        $workspaceId = (int) $request->input('workspace_id', 0);
        $companyId = (int) $request->input('company_id', 0);
        if ($workspaceId < 1 || $companyId < 1) {
            $current = ShellCompanyScope::current();
            if (is_array($current)) {
                $workspaceId = (int) ($current['workspace_id'] ?? 0);
                $companyId = (int) ($current['company_id'] ?? 0);
            }
        }
        if ($workspaceId < 1 || $companyId < 1) {
            throw new RuntimeException('scope_required');
        }

        return [
            'erpsmart_user_id' => (int) $request->user()->id,
            'workspace_id' => $workspaceId,
            'company_id' => $companyId,
        ];
    }

    private function accessError(Throwable $e): JsonResponse
    {
        $code = $e->getMessage();
        $messages = [
            'scope_required' => 'برای دیدن اعضای محیط کاری باید به یک فضای کاری و شرکت نگاشت‌شده وصل باشید. فضای کاری پیش‌فرض انتخاب نمی‌شود.',
            'scope_unmapped' => 'این کاربر ErpSmart به بازیگر ریشه نگاشت نشده است. این صفحه دسترسی دفتر نمی‌سازد.',
            'membership_revoked' => 'عضویت بازیگر ریشه در این محیط کاری فعال نیست.',
            'company_forbidden' => 'شرکت انتخاب‌شده در دسترس نیست.',
            'actor_inactive' => 'بازیگر ریشه غیرفعال است.',
            'workspace_inactive' => 'فضای کاری غیرفعال است.',
            'permission_denied' => 'دسترسی لازم برای این عملیات را ندارید.',
            'access_main_invite_locked' => 'محیط کاری اصلی اختصاصی مالک پلتفرم است و کاربر دیگری نمی‌تواند به آن اضافه شود.',
            'access_main_membership_locked' => 'عضویت محیط کاری اصلی قابل واگذاری به کاربران دیگر نیست.',
            'access_main_remove_locked' => 'عضویت محیط کاری اصلی از این صفحه قابل تغییر نیست.',
            'access_self_remove_forbidden' => 'برای جلوگیری از قفل شدن حساب، عضویت خودتان را حذف نکنید.',
            'access_owner_assign_forbidden' => 'فقط مالک Workspace می‌تواند کاربر دیگری را Owner کند.',
            'access_owner_change_forbidden' => 'فقط مالک Workspace می‌تواند نقش Owner را واگذار یا تغییر دهد.',
            'access_owner_remove_forbidden' => 'فقط مالک Workspace می‌تواند عضویت Owner دیگری را مدیریت کند.',
            'access_member_incomplete' => 'اطلاعات کاربر کامل نیست.',
            'access_member_invalid' => 'عضویت یا نقش نامعتبر است.',
            'access_member_missing' => 'عضویت در این Workspace پیدا نشد.',
            'access_role_invalid' => 'نقش انتخاب‌شده متعلق به این محیط کاری نیست.',
            'access_password_required' => 'برای کاربر جدید رمز حداقل ۸ کاراکتر وارد کنید.',
            'access_role_fields_required' => 'نام و کلید نقش الزامی است.',
            'root_not_mounted' => 'هسته ریشه در دسترس نیست.',
        ];
        $status = match ($code) {
            'scope_unmapped', 'membership_revoked', 'company_forbidden', 'actor_inactive', 'workspace_inactive', 'permission_denied' => 403,
            'root_not_mounted' => 503,
            default => 422,
        };

        return response()->json([
            'ok' => false,
            'error' => isset($messages[$code]) ? $code : 'access_failed',
            'message' => $messages[$code] ?? 'مدیریت دسترسی محیط کاری ناموفق بود.',
            'mutation' => false,
        ], isset($messages[$code]) ? $status : 422);
    }
}
