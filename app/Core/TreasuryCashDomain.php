<?php
/**
 * Controlled treasury cash/bank/POS account writer.
 * Insert-only, matching original acc_save_cash. Mapping stays in ArSettlementDomain.
 */
final class TreasuryCashDomain
{
    public const KINDS = [
        'bank' => 'بانک',
        'cash' => 'صندوق',
        'pos' => 'کارتخوان',
    ];

    public static function formSpec(): array
    {
        return [
            'account_kind' => ['choice', 'نوع', ['required' => true, 'options' => self::KINDS, 'default' => 'bank']],
            'code' => ['text', 'کد', ['max' => 80]],
            'name' => ['text', 'عنوان', ['required' => true, 'max' => 190]],
            'bank_name' => ['text', 'نام بانک', ['max' => 190]],
            'account_no' => ['text', 'شماره حساب', ['max' => 120]],
            'iban' => ['text', 'شبا', ['max' => 80]],
            'opening_balance' => ['number', 'مانده اول دوره', ['default' => 0]],
        ];
    }

    public static function create(int $wid, int $cid, int $uid, array $input): int
    {
        Tenant::requirePermission('accounting.treasury.manage');
        self::assertScope($wid, $cid, $uid);
        $name = self::text($input['name'] ?? '', 190, true, 'عنوان بانک/صندوق');
        $kind = self::text($input['account_kind'] ?? 'bank', 30);
        if ($kind === '') {
            $kind = 'bank';
        }
        if (!isset(self::KINDS[$kind])) {
            throw new RuntimeException('نوع حساب خزانه باید صندوق، بانک یا کارتخوان باشد.');
        }
        $code = self::text($input['code'] ?? '', 80);
        $bank = self::text($input['bank_name'] ?? '', 190);
        $accountNo = self::text($input['account_no'] ?? '', 120);
        $iban = self::text($input['iban'] ?? '', 80);
        $opening = self::amount($input['opening_balance'] ?? 0);

        pdo()->prepare('INSERT INTO acc_cash_accounts (workspace_id,company_id,account_kind,code,name,bank_name,account_no,iban,opening_balance,active,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,1,NOW(),NOW())')
            ->execute([$wid, $cid, $kind, $code, $name, $bank, $accountNo, $iban, $opening]);
        $id = (int) pdo()->lastInsertId();
        Audit::log('acc.cash.create', 'acc_cash_accounts', $id, 'ایجاد بانک/صندوق');

        return $id;
    }

    private static function assertScope(int $wid, int $cid, int $uid): void
    {
        if ($wid < 1 || $cid < 1 || $uid < 1 || Tenant::id() !== $wid || Tenant::actorId() !== $uid) {
            throw new RuntimeException('scope_required');
        }
        $st = pdo()->prepare('SELECT 1 FROM companies WHERE workspace_id=? AND id=? AND active=1 LIMIT 1');
        $st->execute([$wid, $cid]);
        if (!$st->fetchColumn()) {
            throw new RuntimeException('scope_required');
        }
    }

    private static function text($value, int $limit, bool $required = false, string $label = ''): string
    {
        if (is_array($value) || is_object($value)) {
            throw new RuntimeException('مقدار متنی معتبر نیست.');
        }
        $value = trim((string) ($value ?? ''));
        if ($required && $value === '') {
            throw new RuntimeException(($label ?: 'فیلد').' الزامی است.');
        }
        if (mb_strlen($value, 'UTF-8') > $limit) {
            throw new RuntimeException(($label ?: 'متن').' بیش از حد طولانی است.');
        }

        return $value;
    }

    private static function amount($value): string
    {
        if ($value === null || $value === '') {
            return '0.00';
        }
        $raw = class_exists('Jalali') ? Jalali::enDigits(str_replace([',', '٬'], '', (string) $value)) : str_replace([',', '٬'], '', (string) $value);
        if (!is_numeric($raw)) {
            throw new RuntimeException('مانده اول دوره باید عدد باشد.');
        }

        return number_format((float) $raw, 2, '.', '');
    }
}
