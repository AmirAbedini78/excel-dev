<?php

namespace Modules\AiBridge\Support;

use Modules\AiBridge\Services\RootAppGateway;
use Throwable;

/**
 * Company-scoped master-data reads through the in-process root kernel.
 * Does not write CRM Contacts, Companies, or Billable products.
 */
class MasterDataDomainRead
{
    /**
     * @return list<int>
     */
    public static function partyIds(): array
    {
        return self::ids('browseParties');
    }

    /**
     * @return list<int>
     */
    public static function itemIds(): array
    {
        return self::ids('browseItems');
    }

    public static function partyExists(int $id): bool
    {
        return self::find('findParty', $id) !== null;
    }

    public static function itemExists(int $id): bool
    {
        return self::find('findItem', $id) !== null;
    }

    /**
     * @return list<int>
     */
    private static function ids(string $method): array
    {
        $rows = self::call($method);
        if (! is_array($rows)) {
            return [];
        }

        $ids = [];
        foreach ($rows as $row) {
            if (is_array($row) && isset($row['id'])) {
                $ids[] = (int) $row['id'];
            }
        }

        return $ids;
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function find(string $method, int $id): ?array
    {
        if ($id < 1) {
            return null;
        }

        $row = self::call($method, $id);

        return is_array($row) ? $row : null;
    }

    public static function forget(): void
    {
        request()->attributes->remove('shell.master.memo');
    }

    private static function call(string $method, ?int $id = null): mixed
    {
        $scope = ShellCompanyScope::domainScope();
        if ($scope === null || ! ShellCompanyScope::rootCan('accounting.master.view')) {
            return $id === null ? [] : null;
        }

        $memo = request()->attributes->get('shell.master.memo', []);
        $key = ShellCompanyScope::key().':'.$method.':'.(int) $id;
        if (array_key_exists($key, $memo)) {
            return $memo[$key];
        }
        $memo[$key] = self::fetch($scope, $method, $id);
        request()->attributes->set('shell.master.memo', $memo);

        return $memo[$key];
    }

    private static function fetch(array $scope, string $method, ?int $id): mixed
    {
        $gateway = app(RootAppGateway::class);
        if (! $gateway->available()) {
            return $id === null ? [] : null;
        }
        $gateway->kernel();

        try {
            \InProcessKernel::useScope([
                'workspace_id' => $scope['workspace_id'],
                'company_id' => $scope['company_id'],
                'excel_user_id' => $scope['excel_user_id'],
                'erpsmart_user_id' => $scope['erpsmart_user_id'],
                'permissions' => $scope['permissions'] ?? [],
            ]);

            if (! class_exists('MasterDataDomain')) {
                return $id === null ? [] : null;
            }

            if ($id === null) {
                return \MasterDataDomain::{$method}((int) $scope['workspace_id'], (int) $scope['company_id']);
            }

            return \MasterDataDomain::{$method}((int) $scope['workspace_id'], (int) $scope['company_id'], $id);
        } catch (Throwable) {
            return $id === null ? [] : null;
        } finally {
            if (class_exists('InProcessKernel')) {
                \InProcessKernel::clearScope();
            }
        }
    }
}
