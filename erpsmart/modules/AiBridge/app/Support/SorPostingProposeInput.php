<?php

namespace Modules\AiBridge\Support;

/**
 * Normalizes shell posting.propose action input from operator form fields into domain arrays.
 * When line fields are omitted, ShellPostingDomain keeps full remaining quantities.
 */
final class SorPostingProposeInput
{
    /** @return list<string> */
    public static function fieldNames(string $tool): array
    {
        return match ($tool) {
            'shell_inventory_receipt' => ['accepted_qty', 'rejected_qty', 'purchase_line_id', 'lines'],
            'shell_p2p_submit_bill' => ['bill_line_quantity', 'purchase_line_id', 'lines'],
            default => [],
        };
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function normalize(string $tool, array $input, int $wid, int $cid, int $recordId): array
    {
        if ($tool === 'shell_inventory_receipt') {
            return self::inventoryReceipt($input, $wid, $cid, $recordId);
        }
        if ($tool === 'shell_p2p_submit_bill') {
            return self::p2pSubmitBill($input, $wid, $cid, $recordId);
        }

        return $input;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private static function inventoryReceipt(array $input, int $wid, int $cid, int $recordId): array
    {
        $input['lines'] = self::decodeLines($input['lines'] ?? null);
        if ($input['lines'] !== []) {
            unset($input['accepted_qty'], $input['rejected_qty'], $input['purchase_line_id']);

            return $input;
        }
        $accepted = trim((string) ($input['accepted_qty'] ?? ''));
        if ($accepted === '') {
            unset($input['accepted_qty'], $input['rejected_qty'], $input['purchase_line_id']);

            return $input;
        }
        $lineId = (int) ($input['purchase_line_id'] ?? 0);
        if ($lineId < 1) {
            $rows = \InventoryDomain::purchasePipeline($wid, $cid, ['purchase_doc_id' => $recordId, 'limit' => 300])['rows'];
            if (count($rows) === 1) {
                $lineId = (int) $rows[0]['purchase_line_id'];
            } elseif (count($rows) > 1) {
                throw new \RuntimeException('برای سفارش چندردیفی شناسه ردیف خرید یا فیلد lines لازم است.');
            } else {
                throw new \RuntimeException('ردیف دریافت‌نشده‌ای برای این سند خرید وجود ندارد.');
            }
        }
        $rejected = trim((string) ($input['rejected_qty'] ?? ''));
        if ($rejected === '') {
            $rejected = '0';
        }
        $input['lines'] = [[
            'purchase_line_id' => $lineId,
            'accepted_qty' => $accepted,
            'rejected_qty' => $rejected,
        ]];
        unset($input['accepted_qty'], $input['rejected_qty'], $input['purchase_line_id']);

        return $input;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private static function p2pSubmitBill(array $input, int $wid, int $cid, int $recordId): array
    {
        $decoded = self::decodeBillLines($input['lines'] ?? null);
        if ($decoded !== []) {
            $input['lines'] = $decoded;
            unset($input['bill_line_quantity'], $input['purchase_line_id']);

            return $input;
        }
        $qty = trim((string) ($input['bill_line_quantity'] ?? ''));
        if ($qty === '') {
            unset($input['bill_line_quantity'], $input['purchase_line_id']);

            return $input;
        }
        $lineId = (int) ($input['purchase_line_id'] ?? 0);
        $preview = \PurchaseMatchingDomain::preview($wid, $cid, $recordId)['lines'];
        if ($lineId < 1) {
            $open = array_values(array_filter($preview, static fn (array $l): bool => (float) ($l['invoiceable_qty'] ?? 0) > 0));
            if (count($open) === 1) {
                $lineId = (int) $open[0]['id'];
            } elseif (count($open) > 1) {
                throw new \RuntimeException('برای سفارش چندردیفی شناسه ردیف خرید یا فیلد lines لازم است.');
            } else {
                throw new \RuntimeException('مقدار دریافت‌شده صورتحساب‌نشده‌ای برای این سفارش وجود ندارد.');
            }
        }
        $unit = '0';
        foreach ($preview as $line) {
            if ((int) $line['id'] === $lineId) {
                $unit = (string) $line['unit_price'];
                break;
            }
        }
        $input['lines'] = [$lineId => ['quantity' => $qty, 'unit_price' => $unit]];
        unset($input['bill_line_quantity'], $input['purchase_line_id']);

        return $input;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function decodeLines(mixed $raw): array
    {
        if (is_array($raw)) {
            return $raw;
        }
        if (! is_string($raw) || trim($raw) === '') {
            return [];
        }
        $data = json_decode(trim($raw), true);
        if (! is_array($data)) {
            throw new \RuntimeException('فرمت JSON فیلد lines نامعتبر است.');
        }

        return $data;
    }

    /**
     * @return array<int, array{quantity:string, unit_price:string}>
     */
    private static function decodeBillLines(mixed $raw): array
    {
        if (is_array($raw) && $raw !== [] && ! array_is_list($raw)) {
            return $raw;
        }
        if (! is_string($raw) || trim($raw) === '') {
            return [];
        }
        $data = json_decode(trim($raw), true);
        if (! is_array($data)) {
            throw new \RuntimeException('فرمت JSON فیلد lines نامعتبر است.');
        }
        $out = [];
        foreach ($data as $key => $spec) {
            if (! is_array($spec)) {
                continue;
            }
            $lid = is_int($key) ? $key : (int) $key;
            if ($lid < 1) {
                continue;
            }
            $out[$lid] = [
                'quantity' => (string) ($spec['quantity'] ?? ''),
                'unit_price' => (string) ($spec['unit_price'] ?? ''),
            ];
        }

        return $out;
    }
}