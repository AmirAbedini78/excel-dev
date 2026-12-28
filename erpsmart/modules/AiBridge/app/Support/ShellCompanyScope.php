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
        $userId = (int) (Auth::id() ?? 0);
        if ($userId < 1) {
            return null;
        }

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

        try {
            $gateway->context([
                'erpsmart_user_id' => $userId,
                'workspace_id' => (int) $match['workspace_id'],
                'company_id' => (int) $match['company_id'],
            ]);
        } catch (Throwable) {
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
