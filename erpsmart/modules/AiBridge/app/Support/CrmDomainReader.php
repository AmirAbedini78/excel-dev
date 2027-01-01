<?php

namespace Modules\AiBridge\Support;

use RuntimeException;

/**
 * Read-only Customer 360, pipeline, and follow-up queue from excel-dev CrmDomain.
 * Identity stays on acc_parties. Never writes ErpSmart Contacts or Deals.
 */
class CrmDomainReader
{
    public const EMPTY_SEARCH = 'برای این جستجو مشتری پیدا نشد.';

    public const EMPTY_CUSTOMERS = 'در شرکت فعال مشتری پیدا نشد.';

    public const EMPTY_FOLLOWUPS = 'در صف پیگیری این شرکت موردی نیست.';

    public const EMPTY_PIPELINE = 'فرصت بازی در خط لوله این شرکت نیست.';

    public const EMPTY_ACTIVITIES = 'برای این مشتری فعالیتی ثبت نشده است.';

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    public static function read(string $kind, int $wid, int $cid, array $args = []): array
    {
        return match ($kind) {
            'customers' => self::customers($wid, $cid, (string) ($args['query'] ?? '')),
            'customer360' => self::customer360($wid, $cid, (int) ($args['party_id'] ?? 0)),
            'pipeline' => self::pipeline($wid, $cid),
            'followups' => self::followups($wid, $cid, (int) ($args['days'] ?? 7)),
            default => throw new RuntimeException('unknown_crm_read'),
        };
    }

    /**
     * @return array<string, mixed>
     */
    private static function customers(int $wid, int $cid, string $query): array
    {
        $query = trim($query);
        $rows = \CrmDomain::searchCustomers($wid, $cid, $query);
        $empty = $rows === [];

        return [
            'query' => $query,
            'rows' => $rows,
            'empty' => $empty,
            'empty_message' => $empty
                ? ($query !== '' ? self::EMPTY_SEARCH : self::EMPTY_CUSTOMERS)
                : '',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function customer360(int $wid, int $cid, int $partyId): array
    {
        if ($partyId < 1) {
            throw new RuntimeException('crm_party_not_found');
        }
        $data = \CrmDomain::customer360($wid, $cid, $partyId);
        $activities = (array) ($data['activities'] ?? []);

        return $data + [
            'empty_activities' => $activities === [],
            'empty_activities_message' => $activities === [] ? self::EMPTY_ACTIVITIES : '',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function pipeline(int $wid, int $cid): array
    {
        $data = \CrmDomain::pipelineSummary($wid, $cid);
        $rows = (array) ($data['opportunities'] ?? []);
        $empty = $rows === [];

        return $data + [
            'empty' => $empty,
            'empty_message' => $empty ? self::EMPTY_PIPELINE : '',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function followups(int $wid, int $cid, int $days): array
    {
        $data = \CrmDomain::followupQueue($wid, $cid, $days);
        $rows = (array) ($data['rows'] ?? []);
        $empty = $rows === [];

        return $data + [
            'empty' => $empty,
            'empty_message' => $empty ? self::EMPTY_FOLLOWUPS : '',
        ];
    }
}
