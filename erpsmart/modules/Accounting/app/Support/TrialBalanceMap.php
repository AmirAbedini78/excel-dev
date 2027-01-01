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
            $asOf = self::canonicalAsOf($payload);
            foreach ((array) ($payload['result'] ?? []) as $row) {
                if (! is_array($row) || empty($row['id'])) {
                    continue;
                }
                $rowAsOf = self::canonicalDate($row['as_of_date'] ?? null) ?? $asOf;
                $row['as_of_date'] = $rowAsOf;
                self::$rows[(int) $row['id']] = $row;
            }
        } catch (Throwable) {
            self::$rows = [];
        }

        return self::$rows;
    }

    public static function asOfDate(): string
    {
        foreach (self::rows() as $row) {
            $asOf = self::canonicalDate($row['as_of_date'] ?? null);
            if ($asOf !== null) {
                return $asOf;
            }
        }

        return self::tehranToday();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private static function canonicalAsOf(array $payload): string
    {
        $fromPayload = self::canonicalDate($payload['as_of_date'] ?? null);
        if ($fromPayload !== null) {
            return $fromPayload;
        }
        foreach ((array) ($payload['result'] ?? []) as $row) {
            if (! is_array($row)) {
                continue;
            }
            $fromRow = self::canonicalDate($row['as_of_date'] ?? null);
            if ($fromRow !== null) {
                return $fromRow;
            }
        }

        return self::tehranToday();
    }

    private static function canonicalDate(mixed $value): ?string
    {
        $raw = trim((string) $value);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw) !== 1) {
            return null;
        }

        return $raw;
    }

    private static function tehranToday(): string
    {
        if (class_exists(\Modules\Core\Support\JalaliDates::class)) {
            return \Modules\Core\Support\JalaliDates::todayGregorian();
        }
        if (class_exists('Jalali')) {
            return \Jalali::todayGregorian();
        }

        return (new \DateTimeImmutable('now', new \DateTimeZone('Asia/Tehran')))->format('Y-m-d');
    }
}
