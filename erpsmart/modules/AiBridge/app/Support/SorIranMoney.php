<?php

namespace Modules\AiBridge\Support;

use Modules\Core\Fields\Numeric;

/**
 * SoR ledger amounts are stored in IRR (DECIMAL). Toman is display/input only per company profile.
 * Conversion uses IranLocalizationMoney / PurchaseMatchingDomain — never silent float posting math.
 */
final class SorIranMoney
{
    private const NON_MONEY_EXACT = [
        'quantity', 'qty', 'received_qty', 'accepted_qty', 'planned_qty', 'actual_qty', 'output_qty',
        'quantity_per', 'package_count', 'work_days', 'step_no', 'line_no', 'current_step', 'due_hours',
        'minutes', 'decimal_places', 'probability', 'scrap_percent', 'tax_percent', 'waste_percent',
        'discount_pct', 'min_stock', 'max_stock', 'gross_weight_kg', 'fx_rate_to_irr',
    ];

    public static function isExplicitIrrAttribute(string $name): bool
    {
        if ($name === 'fx_rate_to_irr' || str_contains($name, 'fx_rate')) {
            return false;
        }

        return (bool) preg_match('/_irr$/', $name);
    }

    public static function isMoneyAttribute(string $name): bool
    {
        if (str_ends_with($name, '_id') || in_array($name, self::NON_MONEY_EXACT, true)) {
            return false;
        }
        if (self::isExplicitIrrAttribute($name)) {
            return true;
        }
        if (preg_match('/^(amount|unit_price|discount_amount|debit|credit|open_amount|unallocated_amount|credit_limit|opening_balance|line_total|acquisition_cost|gross_total|net_amount|total_amount)$/', $name)) {
            return true;
        }
        if (preg_match('/^(total_debit|total_credit|total_before_discount|discount_total|tax_total|net_total)$/', $name)) {
            return true;
        }
        if (preg_match('/_total$/', $name)) {
            return true;
        }
        if (preg_match('/^total_/', $name)) {
            return true;
        }

        return (bool) preg_match('/(_amount|_cost|purchase_price_\d)$/', $name);
    }

    public static function companyDisplay(array $scope): string
    {
        if (! class_exists('IranLocalizationMoney')) {
            return 'IRR';
        }
        $ctx = \IranLocalizationMoney::companyDisplayContext((int) $scope['workspace_id'], (int) $scope['company_id']);

        return (string) ($ctx['display_currency'] ?? 'IRR');
    }

    /**
     * @param  mixed  $value  IRR decimal from storage
     */
    public static function formatStoredIrr($value, int $workspaceId, int $companyId, bool $persianDigits = true, ?string $attribute = null): string
    {
        if ($value === null || $value === '') {
            return '—';
        }
        if (! class_exists('IranLocalizationMoney')) {
            return is_numeric($value) ? (string) $value : '—';
        }
        $decimal = self::normalizeStoredIrrDecimal($value);
        if ($decimal === null) {
            return '—';
        }
        try {
            $scaled = \PurchaseMatchingDomain::scaled($decimal, \IranLocalizationMoney::SCALE, \IranLocalizationMoney::MAX_WHOLE);
        } catch (\Throwable) {
            return '—';
        }
        $ctx = \IranLocalizationMoney::companyDisplayContext($workspaceId, $companyId);
        $display = ($attribute !== null && self::isExplicitIrrAttribute($attribute))
            ? \IranLocalizationMoney::DISPLAY_IRR
            : (string) ($ctx['display_currency'] ?? \IranLocalizationMoney::DISPLAY_IRR);

        try {
            return \IranLocalizationMoney::formatLabeled($scaled, $display, $persianDigits);
        } catch (\Throwable) {
            return '—';
        }
    }

    /** Stored IRR decimal string → form/list display amount (no label). */
    public static function storedIrrToDisplayAmount($storedIrr, string $displayCurrency, ?string $attribute = null): string
    {
        if ($storedIrr === null || $storedIrr === '') {
            return '';
        }
        $decimal = self::normalizeStoredIrrDecimal($storedIrr);
        if ($decimal === null || ! class_exists('IranLocalizationMoney')) {
            return '';
        }
        $display = ($attribute !== null && self::isExplicitIrrAttribute($attribute))
            ? \IranLocalizationMoney::DISPLAY_IRR
            : strtoupper(trim($displayCurrency));
        if ($display === \IranLocalizationMoney::DISPLAY_IRR) {
            return $decimal;
        }
        try {
            $scaled = \PurchaseMatchingDomain::scaled($decimal, \IranLocalizationMoney::SCALE, \IranLocalizationMoney::MAX_WHOLE);

            return \IranLocalizationMoney::irrScaledToDisplay($scaled, \IranLocalizationMoney::DISPLAY_TOMAN);
        } catch (\Throwable) {
            return '';
        }
    }

    /** User display input → stored IRR decimal string for persistence. */
    public static function displayInputToStoredIrrDecimal(string $displayInput, string $displayCurrency, ?string $attribute = null): string
    {
        $raw = trim($displayInput);
        if ($raw === '') {
            return '';
        }
        if (! class_exists('IranLocalizationMoney')) {
            return $raw;
        }
        $display = ($attribute !== null && self::isExplicitIrrAttribute($attribute))
            ? \IranLocalizationMoney::DISPLAY_IRR
            : strtoupper(trim($displayCurrency));
        if (is_float($raw)) {
            \IranLocalizationMoney::assertNotFloat($raw);
        }
        if ($display === \IranLocalizationMoney::DISPLAY_IRR) {
            $decimal = self::normalizeUserDecimalInput($raw);

            return $decimal ?? (string) $raw;
        }
        $scaled = \IranLocalizationMoney::displayToIrrScaled($raw, \IranLocalizationMoney::DISPLAY_TOMAN);

        return \PurchaseMatchingDomain::fixed($scaled, \IranLocalizationMoney::SCALE);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function normalizeDocumentInput(array $input, array $spec, int $workspaceId, int $companyId): array
    {
        $scope = ['workspace_id' => $workspaceId, 'company_id' => $companyId];
        $display = self::companyDisplay($scope);
        if ($display === 'IRR') {
            return $input;
        }
        foreach ($input as $name => $value) {
            if ($value === null || $value === '' || ! self::shouldNormalizeInputField($name, $spec)) {
                continue;
            }
            if (is_array($value)) {
                continue;
            }
            $input[$name] = self::displayInputToStoredIrrDecimal((string) $value, $display, $name);
        }

        return $input;
    }

    /**
     * @param  list<array<string, mixed>>  $lines
     * @return list<array<string, mixed>>
     */
    public static function normalizeLinesInput(array $lines, string $draftEntity, int $workspaceId, int $companyId): array
    {
        $scope = ['workspace_id' => $workspaceId, 'company_id' => $companyId];
        $display = self::companyDisplay($scope);
        if ($display === 'IRR') {
            return $lines;
        }
        $lineSpec = SorForms::lineSpec($draftEntity);
        foreach ($lines as $i => $line) {
            if (! is_array($line)) {
                continue;
            }
            foreach ($line as $name => $value) {
                if ($value === null || $value === '' || ! isset($lineSpec[$name])) {
                    continue;
                }
                [$kind] = $lineSpec[$name];
                if ($kind !== 'number' || ! self::isMoneyAttribute($name)) {
                    continue;
                }
                $lines[$i][$name] = self::displayInputToStoredIrrDecimal((string) $value, $display, $name);
            }
        }

        return $lines;
    }

    private static function shouldNormalizeInputField(string $name, array $spec): bool
    {
        if (! self::isMoneyAttribute($name)) {
            return false;
        }
        if (isset($spec[$name])) {
            [$kind] = $spec[$name];

            return in_array($kind, ['number', 'int'], true);
        }

        return true;
    }

    /**
     * PDO / model attribute values (float DECIMAL allowed).
     */
    private static function normalizeStoredIrrDecimal($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_float($value)) {
            $s = self::floatToDecimalString($value);
        } elseif (is_int($value)) {
            $s = (string) $value;
        } else {
            $s = trim((string) $value);
        }
        if ($s === '' || ! is_numeric($s)) {
            return null;
        }

        return self::scaledDecimalFixed($s);
    }

    /**
     * User-submitted amounts: reject raw floats at the localization boundary.
     */
    private static function normalizeUserDecimalInput($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_float($value)) {
            \IranLocalizationMoney::assertNotFloat($value);
        }
        $s = trim((string) $value);
        if ($s === '') {
            return null;
        }

        return self::scaledDecimalFixed($s);
    }

    private static function floatToDecimalString(float $value): string
    {
        return number_format($value, \IranLocalizationMoney::SCALE, '.', '');
    }

    private static function scaledDecimalFixed(string $s): ?string
    {
        try {
            $scaled = \PurchaseMatchingDomain::scaled($s, \IranLocalizationMoney::SCALE, \IranLocalizationMoney::MAX_WHOLE);

            return \PurchaseMatchingDomain::fixed($scaled, \IranLocalizationMoney::SCALE);
        } catch (\Throwable) {
            return null;
        }
    }

    public static function applyLedgerMoneyDisplay(Numeric $field): Numeric
    {
        $name = $field->attribute;
        $explicitIrr = self::isExplicitIrrAttribute($name);
        $field->withMeta([
            'iranLedgerMoney' => true,
            'iranLedgerMoneyExplicitIrr' => $explicitIrr,
        ])->precision(2);

        $field->displayUsing(function ($model, $value) use ($name) {
            $scope = ShellCompanyScope::current();
            if (! $scope) {
                return '—';
            }

            return self::formatStoredIrr($value, (int) $scope['workspace_id'], (int) $scope['company_id'], true, $name);
        });

        $field->prepareForValidation(function ($value) {
            if ($value === null || $value === '') {
                return $value;
            }
            if (is_float($value)) {
                \IranLocalizationMoney::assertNotFloat($value);
            }

            return $value;
        });

        return $field;
    }
}