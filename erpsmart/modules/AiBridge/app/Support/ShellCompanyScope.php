<?php

namespace Modules\AiBridge\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Modules\AiBridge\Services\RootAppGateway;
use Throwable;

/**
 * Resolves the current ErpSmart user to one excel-dev workspace/company.
 * Uses ShellActorMap. No first-company fallback.
 */
class ShellCompanyScope
{
    public const SESSION_WORKSPACE = 'shell.workspace_id';

    public const SESSION_COMPANY = 'shell.company_id';

    /**
     * @return array<string, mixed>|null
     */
    public static function current(): ?array
    {
        $userId = (int) (request()->user()?->id ?? Auth::id() ?? 0);
        if ($userId < 1) {
            return null;
        }

        // Memoize for this HTTP request only; SoR queries resolve scope several times.
        $request = request();
        $key = self::memoKey($userId);
        $memo = $request->attributes->get('shell.scope.memo');
        if (is_array($memo) && $memo['key'] === $key) {
            return $memo['scope'];
        }

        $scope = self::resolve($userId);
        $request->attributes->set('shell.scope.memo', ['key' => self::memoKey($userId), 'scope' => $scope]);

        return $scope;
    }

    private static function memoKey(int $userId): string
    {
        return $userId.':'.(int) Session::get(self::SESSION_WORKSPACE, 0).':'.(int) Session::get(self::SESSION_COMPANY, 0);
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function resolve(int $userId): ?array
    {

        $gateway = app(RootAppGateway::class);
        if (! $gateway->available()) {
            return null;
        }

        try {
            $bindings = $gateway->bindings($userId);
        } catch (Throwable) {
            return null;
        }

        $usable = array_values(array_filter($bindings, static fn (array $row): bool => ! empty($row['usable'])));
        if ($usable === []) {
            return null;
        }

        $workspaceId = (int) Session::get(self::SESSION_WORKSPACE, 0);
        $companyId = (int) Session::get(self::SESSION_COMPANY, 0);

        $match = null;
        foreach ($usable as $row) {
            if ((int) $row['workspace_id'] === $workspaceId && (int) $row['company_id'] === $companyId) {
                $match = $row;
                break;
            }
        }

        if ($match === null && count($usable) === 1) {
            $match = $usable[0];
            self::remember((int) $match['workspace_id'], (int) $match['company_id']);
        }

        if ($match === null) {
            return null;
        }

        // bindings() already ran ShellActorMap::assertUsable for this row.
        if ((int) ($match['excel_user_id'] ?? 0) < 1) {
            return null;
        }

        return [
            'erpsmart_user_id' => $userId,
            'excel_user_id' => (int) ($match['excel_user_id'] ?? 0),
            'workspace_id' => (int) $match['workspace_id'],
            'company_id' => (int) $match['company_id'],
            'permissions' => $match['permissions'] ?? [],
        ];
    }

    public static function remember(int $workspaceId, int $companyId): void
    {
        Session::put(self::SESSION_WORKSPACE, $workspaceId);
        Session::put(self::SESSION_COMPANY, $companyId);
        request()->attributes->remove('shell.scope.memo');
    }

    /**
     * Root-side authorization for SoR reads: the mapped excel-dev role must hold the permission,
     * and user-owned rows (AI conversations/jobs) stay with the mapped excel-dev user.
     */
    public static function constrainRootAccess(Builder $builder, string $permission, string $ownerColumn): void
    {
        if ($permission === '' && $ownerColumn === '') {
            return;
        }

        $scope = self::current();
        $table = $builder->getModel()->getTable();
        if ($scope === null
            || ($permission !== '' && ! in_array($permission, (array) ($scope['permissions'] ?? []), true))
            || ($ownerColumn !== '' && (int) ($scope['excel_user_id'] ?? 0) < 1)) {
            $builder->whereRaw('1 = 0');

            return;
        }

        if ($ownerColumn !== '') {
            $builder->where($table.'.'.$ownerColumn, (int) $scope['excel_user_id']);
        }
    }

    public static function constrain(Builder $builder): void
    {
        $scope = self::current();
        $table = $builder->getModel()->getTable();

        if ($scope === null) {
            $builder->whereRaw('1 = 0');

            return;
        }

        $builder->where($table.'.workspace_id', $scope['workspace_id'])
            ->where($table.'.company_id', $scope['company_id']);
    }

    /**
     * AI tables may store company_id NULL for workspace-level rows.
     * Unmapped actor still yields an empty query. No first-company fallback.
     */
    public static function constrainNullableCompany(Builder $builder): void
    {
        $scope = self::current();
        $table = $builder->getModel()->getTable();

        if ($scope === null) {
            $builder->whereRaw('1 = 0');

            return;
        }

        $builder->where($table.'.workspace_id', $scope['workspace_id'])
            ->where(function (Builder $inner) use ($table, $scope) {
                $inner->where($table.'.company_id', $scope['company_id'])
                    ->orWhereNull($table.'.company_id');
            });
    }

    /**
     * Line tables that have workspace_id but no company_id inherit company scope from the parent document.
     */
    public static function constrainViaParent(Builder $builder, string $parentTable, string $parentKey): void
    {
        $scope = self::current();
        $table = $builder->getModel()->getTable();

        if ($scope === null) {
            $builder->whereRaw('1 = 0');

            return;
        }

        $builder->where($table.'.workspace_id', $scope['workspace_id'])
            ->whereExists(function ($query) use ($parentTable, $parentKey, $table, $scope) {
                $query->selectRaw('1')
                    ->from($parentTable)
                    ->whereColumn($parentTable.'.id', $table.'.'.$parentKey)
                    ->where($parentTable.'.workspace_id', $scope['workspace_id'])
                    ->where($parentTable.'.company_id', $scope['company_id']);
            });
    }

    /** The companies table itself: only the bound company is visible. */
    public static function constrainCompanyRow(Builder $builder): void
    {
        $scope = self::current();
        $table = $builder->getModel()->getTable();
        if ($scope === null) {
            $builder->whereRaw('1 = 0');

            return;
        }
        $builder->where($table.'.workspace_id', $scope['workspace_id'])->where($table.'.id', $scope['company_id']);
    }

    /** Phonebook rows keyed by client_company_id rather than company_id. */
    public static function constrainClientCompany(Builder $builder): void
    {
        $scope = self::current();
        $table = $builder->getModel()->getTable();
        if ($scope === null) {
            $builder->whereRaw('1 = 0');

            return;
        }
        $builder->where($table.'.workspace_id', $scope['workspace_id'])
            ->where($table.'.client_company_id', $scope['company_id']);
    }

    /** Workspace-level configuration tables. Still requires a mapped actor. */
    public static function constrainWorkspace(Builder $builder): void
    {
        $scope = self::current();
        $table = $builder->getModel()->getTable();
        if ($scope === null) {
            $builder->whereRaw('1 = 0');

            return;
        }
        $builder->where($table.'.workspace_id', $scope['workspace_id']);
    }

    public static function key(): string
    {
        $scope = self::current();

        return $scope === null ? 'none' : $scope['erpsmart_user_id'].':'.$scope['workspace_id'].':'.$scope['company_id'];
    }

    public static function rootCan(string $permission): bool
    {
        $scope = self::current();

        return $scope !== null && in_array($permission, (array) ($scope['permissions'] ?? []), true);
    }

    /**
     * Why the current user has no usable company scope.
     * Null means a mapped company is active.
     */
    public static function bindingDenial(): ?string
    {
        if (self::current() !== null) {
            return null;
        }

        $userId = (int) (Auth::id() ?? 0);
        if ($userId < 1) {
            return 'scope_required';
        }

        $gateway = app(RootAppGateway::class);
        if (! $gateway->available()) {
            return 'scope_required';
        }

        try {
            $bindings = $gateway->bindings($userId);
        } catch (Throwable) {
            return 'scope_unmapped';
        }

        $usable = array_values(array_filter($bindings, static fn (array $row): bool => ! empty($row['usable'])));
        if ($usable !== []) {
            return 'scope_required';
        }
        if ($bindings === []) {
            return 'scope_unmapped';
        }

        $reasons = [];
        foreach ($bindings as $row) {
            $reason = (string) ($row['reason'] ?? '');
            if ($reason !== '') {
                $reasons[] = $reason;
            }
        }
        foreach (['membership_revoked', 'scope_unmapped', 'company_forbidden', 'actor_inactive', 'workspace_inactive'] as $code) {
            if (in_array($code, $reasons, true)) {
                return $code;
            }
        }

        return 'scope_unmapped';
    }

    /**
     * @return array{erpsmart_user_id:int,workspace_id:int,company_id:int}|null
     */
    public static function actor(): ?array
    {
        $scope = self::current();
        if ($scope === null) {
            return null;
        }

        return [
            'erpsmart_user_id' => (int) $scope['erpsmart_user_id'],
            'workspace_id' => (int) $scope['workspace_id'],
            'company_id' => (int) $scope['company_id'],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function domainScope(): ?array
    {
        $scope = self::current();
        if ($scope === null || (int) ($scope['excel_user_id'] ?? 0) < 1) {
            return null;
        }

        return $scope;
    }
}
