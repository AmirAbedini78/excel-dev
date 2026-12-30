<?php

namespace Modules\Core\Support;

/**
 * Operator-facing Jalali dates for the ErpSmart shell.
 * Canonical storage and API values remain Gregorian Y-m-d.
 */
final class JalaliDates
{
    public static function boot(): bool
    {
        if (class_exists('Jalali', false)) {
            return true;
        }
        foreach (self::candidates() as $path) {
            if (is_file($path)) {
                require_once $path;

                return class_exists('Jalali', false);
            }
        }

        return false;
    }

    public static function todayGregorian(): string
    {
        if (self::boot()) {
            return \Jalali::todayGregorian();
        }

        return now('Asia/Tehran')->toDateString();
    }

    /**
     * Parse Jalali or Gregorian date-only input into canonical Y-m-d.
     * Rejects datetime/timezone strings.
     */
    public static function toCanonical(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        if (! is_scalar($value)) {
            return null;
        }
        $raw = trim((string) $value);
        if ($raw === '') {
            return null;
        }
        if (! self::boot()) {
            return preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw) ? $raw : null;
        }
        $raw = \Jalali::enDigits($raw);
        if (preg_match('/[T\s:+Z]/i', $raw) || strlen($raw) > 10) {
            return null;
        }
        $jalali = \Jalali::parse($raw);
        if ($jalali) {
            return $jalali;
        }
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $raw, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return $raw;
        }

        return null;
    }

    public static function display(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return $value;
        }
        $canonical = self::toCanonical($value);
        if ($canonical === null && preg_match('/^(\d{4}-\d{2}-\d{2})/', $value, $m)) {
            $canonical = $m[1];
        }
        if ($canonical === null) {
            return $value;
        }
        if (self::usesJalali() && self::boot()) {
            $shown = \Jalali::display($canonical);

            return $shown !== '' ? $shown : $canonical;
        }

        return $canonical;
    }

    public static function usesJalali(): bool
    {
        $locale = strtolower((string) app()->getLocale());

        return str_starts_with($locale, 'fa');
    }

    /** @return list<string> */
    private static function candidates(): array
    {
        $root = (string) (env('EXCELDEV_ROOT') ?: getenv('EXCELDEV_ROOT') ?: '');
        $paths = [];
        if ($root !== '') {
            $paths[] = rtrim($root, '/\\').'/app/Core/Jalali.php';
        }
        $paths[] = dirname(base_path()).DIRECTORY_SEPARATOR.'app'.DIRECTORY_SEPARATOR.'Core'.DIRECTORY_SEPARATOR.'Jalali.php';
        $paths[] = '/opt/excel-dev/app/Core/Jalali.php';

        return $paths;
    }
}
