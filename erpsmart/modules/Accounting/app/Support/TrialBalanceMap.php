<?php

namespace Modules\Accounting\Support;

use Modules\AiBridge\Services\RootAppGateway;
use Modules\AiBridge\Support\ShellCompanyScope;
use Throwable;

class TrialBalanceMap
{
    /** @var array<int, array<string, mixed>>|null */
    private static ?array $rows = null;

    private static string $key = '';

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function rows(): array
    {
        $key = ShellCompanyScope::key();
        if (self::$rows !== null && self::$key === $key) {
            return self::$rows;
        }

        self::$key = $key;
        self::$rows = [];
        $actor = ShellCompanyScope::actor();
        if ($actor === null) {
            return self::$rows;
        }

        try {
            $payload = app(RootAppGateway::class)->read('trial_balance', [], $actor);
            foreach ((array) ($payload['result'] ?? []) as $row) {
                if (! is_array($row) || empty($row['id'])) {
                    continue;
                }
                self::$rows[(int) $row['id']] = $row;
            }
        } catch (Throwable) {
            self::$rows = [];
        }

        return self::$rows;
    }
}
