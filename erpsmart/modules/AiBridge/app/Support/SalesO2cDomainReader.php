<?php

namespace Modules\AiBridge\Support;

use RuntimeException;

/**
 * Read-only O2C fulfillment and margin from excel-dev SalesDomain / OrderToCashDomain.
 * Never invents landed cost; blocks numeric margin when actual landed is unavailable.
 */
class SalesO2cDomainReader
{
    /**
     * @return array<string, mixed>
     */
    public static function salesDocPanel(int $wid, int $cid, int $salesDocId): array
    {
        if ($salesDocId < 1) {
            throw new RuntimeException('sales_doc_id_required');
        }

        $fulfillment = \OrderToCashDomain::fulfillmentSnapshot($wid, $cid, $salesDocId);
        $margin = \SalesDomain::marginSummary($wid, $cid, $salesDocId);

        return [
            'sales_doc_id' => $salesDocId,
            'document_no' => $margin['document_no'] ?? null,
            'fulfillment' => $fulfillment,
            'margin' => self::honestMargin($margin),
            'limitations' => [
                'delivery_does_not_post_gl' => true,
                'delivery_does_not_finalize_invoice' => true,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $margin
     * @return array<string, mixed>
     */
    private static function honestMargin(array $margin): array
    {
        $basis = (string) ($margin['margin_basis'] ?? 'not_delivered');
        $actual = ! empty($margin['actual_landed_margin_available']);

        $label = match ($basis) {
            'actual_landed' => null,
            'projected_or_fallback' => 'حاشیه نمایشی مسدود — بهای تمام‌شده landed واقعی برای همه سطرها موجود نیست.',
            'not_delivered' => 'تحویل ثبت نشده — حاشیه قابل محاسبه نیست.',
            default => 'پایه حاشیه نامشخص — عدد حاشیه نمایش داده نمی‌شود.',
        };

        $out = [
            'margin_basis' => $basis,
            'margin_basis_label' => self::basisLabel($basis),
            'actual_landed_margin_available' => $actual,
            'show_numeric_margin' => $actual,
            'margin_status_label' => $label,
            'delivered_quantity' => $margin['delivered_quantity'] ?? 0,
            'revenue_ex_tax_irr' => $margin['revenue_ex_tax_irr'] ?? 0,
            'line_rows' => [],
        ];

        if ($actual) {
            $out['cogs_irr'] = $margin['cogs_irr'] ?? 0;
            $out['gross_margin_irr'] = $margin['gross_margin_irr'] ?? 0;
            $out['gross_margin_pct'] = $margin['gross_margin_pct'] ?? 0;
        }

        foreach ((array) ($margin['rows'] ?? []) as $row) {
            $lineActual = ($row['cost_basis'] ?? '') === 'actual_landed';
            $line = [
                'item_code' => $row['item_code'] ?? '',
                'item_name' => $row['item_name'] ?? '',
                'delivered_qty' => $row['delivered_qty'] ?? 0,
                'revenue_ex_tax_irr' => $row['revenue_ex_tax_irr'] ?? 0,
                'cost_basis' => $row['cost_basis'] ?? '',
                'cost_basis_label' => self::costBasisLabel((string) ($row['cost_basis'] ?? '')),
            ];
            if ($lineActual) {
                $line['unit_cost_irr'] = $row['unit_cost_irr'] ?? null;
                $line['cogs_irr'] = $row['cogs_irr'] ?? null;
                $line['gross_margin_irr'] = $row['gross_margin_irr'] ?? null;
            } else {
                $line['margin_blocked_label'] = 'بهای تمام‌شده واقعی موجود نیست';
            }
            $out['line_rows'][] = $line;
        }

        return $out;
    }

    private static function basisLabel(string $basis): string
    {
        return match ($basis) {
            'actual_landed' => 'بهای تمام‌شده واقعی (landed)',
            'projected_or_fallback' => 'برآورد یا جایگزین — نه حاشیه landed قطعی',
            'not_delivered' => 'بدون تحویل',
            default => $basis,
        };
    }

    private static function costBasisLabel(string $basis): string
    {
        return match ($basis) {
            'actual_landed' => 'واقعی landed',
            'projected_landed' => 'برآورد landed',
            'moving_average', 'avg_cost' => 'میانگین متحرک',
            'fallback_zero', 'zero' => 'بدون بهای معتبر',
            default => $basis !== '' ? $basis : 'نامشخص',
        };
    }
}