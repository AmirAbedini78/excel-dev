<?php

namespace Modules\AiBridge\Support;

use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Modules\AiBridge\Services\RootAppGateway;
use PDOException;
use RuntimeException;
use Throwable;

/**
 * Bridges ErpSmart resource writes to ShellFormDomain.
 * Requires the authenticated user, the Spatie permission and the mapped root role permission.
 */
class SorWriter
{
    public static function can(?string $permission, $user = null): bool
    {
        $auth = Auth::user();
        $user ??= $auth;
        if ($permission === null || ! $auth || ! $user || (int) $user->getKey() !== (int) $auth->getKey()) {
            return false;
        }
        if (! ($user->isSuperAdmin() || $user->can($permission))) {
            return false;
        }

        return ShellCompanyScope::rootCan($permission);
    }

    public static function allowed(?array $form, string $verb, $user = null): bool
    {
        if ($form === null || ! Auth::check() || ! SorForms::boot()) {
            return false;
        }
        if (! self::can(SorForms::permission($form, $verb), $user)) {
            return false;
        }
        if ($form[1] === 'master_proposal' && ! self::can('ai.use', $user)) {
            return false;
        }

        return SorForms::moduleEnabled($form);
    }

    /**
     * @param  callable(int,int,int): array  $fn
     */
    public static function run(callable $fn): array
    {
        $actor = ShellCompanyScope::actor();
        if ($actor === null) {
            $denial = ShellCompanyScope::bindingDenial() ?? 'scope_required';
            abort(403, ShellPermission::message($denial));
        }
        try {
            $out = app(RootAppGateway::class)->scoped($actor, static fn (array $scope) => $fn(
                (int) $scope['workspace_id'],
                (int) $scope['company_id'],
                (int) $scope['excel_user_id']
            ));
        } catch (Throwable $e) {
            self::fail($e);
        } finally {
            MasterDataDomainRead::forget();
        }

        return $out;
    }

    public static function fail(Throwable $e): never
    {
        $code = $e->getMessage();
        if ($e instanceof PDOException) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                throw ValidationException::withMessages(['form' => 'رکوردی با همین کد در این شرکت وجود دارد.']);
            }
            report($e);
            throw ValidationException::withMessages(['form' => 'ذخیره رکورد انجام نشد.']);
        }
        if (! $e instanceof RuntimeException) {
            report($e);
            throw ValidationException::withMessages(['form' => 'ذخیره رکورد انجام نشد.']);
        }
        if (in_array($code, ['permission_denied', 'scope_required', 'shell_draft_not_allowed'], true)) {
            abort(403, 'دسترسی لازم برای این عملیات وجود ندارد.');
        }
        if ($code === 'record_not_in_scope') {
            abort(404, 'رکورد در شرکت فعال یافت نشد.');
        }
        $message = [
            'idempotency_key_required' => 'شناسه درخواست ارسال نشده است.',
            'idempotency_conflict' => 'این درخواست قبلاً با محتوای دیگری ثبت شده است.',
            'write_in_progress' => 'درخواست در حال پردازش است.',
            'write_outcome_unknown' => 'نتیجه درخواست قبلی نامشخص است؛ فهرست را بررسی کنید.',
            'custom_field_not_registered' => 'فیلد سفارشی ثبت نشده است.',
            'invalid_action' => 'عملیات نامعتبر است.',
        ][$code] ?? $code;

        throw ValidationException::withMessages(['form' => $message]);
    }
}
