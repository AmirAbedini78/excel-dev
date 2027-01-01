<?php

namespace Modules\AiBridge\Support;

/**
 * Shell semantic-route cache over the dedicated kernel path.
 * Not on the chat read allowlist. Remember is an operator cache write, not a live model round.
 * Feedback stays read-only; original PHP application code had no feedback write UI.
 */
class SemanticRoutePlane
{
    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function remember(array $input): array
    {
        $payload = \InProcessKernel::semanticRouteRemember($input);
        $payload['routes'] = self::list()['routes'] ?? [];
        $payload['empty_message'] = '';
        $payload['note'] = 'ثبت مسیر معنایی کش داخلی اپراتور است. دور مدل زنده ادعا نمی‌شود و پیشنهاد یا اجرا ساخته نمی‌شود.';

        return self::withJalali($payload);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function lookup(array $input): array
    {
        $payload = \InProcessKernel::semanticRouteLookup($input);
        $hit = (bool) (($payload['result']['hit'] ?? false));
        $payload['hit'] = $hit;
        $payload['plan'] = $hit ? (array) ($payload['result']['plan'] ?? []) : [];
        $payload['empty_message'] = $hit ? '' : 'برای این کلید مسیر معنایی فعالی پیدا نشد.';
        $payload['note'] = 'جستجوی مسیر معنایی کش داخلی است. llm_round تا دور مدل واقعی نادرست می‌ماند.';

        return self::withJalali($payload);
    }

    /**
     * @return array<string, mixed>
     */
    public static function list(): array
    {
        $payload = \InProcessKernel::semanticRouteList();
        $payload['feedback_write'] = false;
        $payload['feedback_write_reason'] = 'نوشتن بازخورد در کد اصلی PHP رابط کاربری نداشت؛ این صفحه فقط می‌خواند.';
        $payload['note'] = 'مسیرهای معنایی از ابزار ریشه lookup/remember خوانده و با منبع admin ثبت می‌شوند. این ابزارها روی allowlist خواندن چت نیستند.';

        return self::withJalali($payload);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private static function withJalali(array $payload): array
    {
        $routes = [];
        foreach ((array) ($payload['routes'] ?? []) as $row) {
            if (! is_array($row)) {
                continue;
            }
            $row['last_used_at_jalali'] = self::jalaliStamp((string) ($row['last_used_at'] ?? ''));
            $row['created_at_jalali'] = self::jalaliStamp((string) ($row['created_at'] ?? ''));
            $row['updated_at_jalali'] = self::jalaliStamp((string) ($row['updated_at'] ?? ''));
            $routes[] = $row;
        }
        if (array_key_exists('routes', $payload)) {
            $payload['routes'] = $routes;
        }
        $payload['llm_round'] = false;

        return $payload;
    }

    public static function jalaliStamp(string $canonical): string
    {
        $canonical = trim($canonical);
        if ($canonical === '' || ! class_exists('Jalali')) {
            return '';
        }
        $date = (string) \Jalali::fromGregorian($canonical);
        if ($date === '') {
            return '';
        }
        $shown = (string) \Jalali::faDigits($date);
        if (preg_match('/\b(\d{2}:\d{2}(?::\d{2})?)\b/', $canonical, $match) === 1) {
            $shown .= ' '.\Jalali::faDigits($match[1]);
        }

        return $shown;
    }
}
