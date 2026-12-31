<?php
/**
 * Accounting module settings writer extracted from AccountingIndustrialModule::saveSettings.
 * Updates acc_module_settings.value_text for the active company. Does not seed rows.
 */
final class AccountingSettingsDomain
{
    public const SECTIONS = [
        'general' => 'عمومی',
        'purchase' => 'خرید',
        'inventory' => 'انبار',
        'sales' => 'فروش',
        'payroll' => 'حقوق و دستمزد',
        'tax' => 'مالیاتی/مودیان',
        'treasury' => 'خزانه‌داری',
        'accounting' => 'حسابداری',
    ];

    public const BALANCE_VALUES = ['none', 'warn', 'error'];

    /**
     * @return list<array<string, mixed>>
     */
    public static function list(int $wid, int $cid, string $section = ''): array
    {
        if (! Tenant::can('accounting.settings.manage')) {
            throw new RuntimeException('permission_denied');
        }
        self::assertCompany($wid, $cid);
        $sql = 'SELECT id,section_key,setting_key,label,control_type,options_json,value_text,sort_order,source_note,updated_at
                FROM acc_module_settings WHERE workspace_id=? AND company_id=?';
        $args = [$wid, $cid];
        if ($section !== '') {
            if (! isset(self::SECTIONS[$section])) {
                throw new RuntimeException('بخش تنظیمات معتبر نیست.');
            }
            $sql .= ' AND section_key=?';
            $args[] = $section;
        }
        $sql .= ' ORDER BY section_key,sort_order,id';
        $st = pdo()->prepare($sql);
        $st->execute($args);
        $rows = [];
        foreach ($st->fetchAll() as $row) {
            $options = [];
            if (! empty($row['options_json'])) {
                $decoded = json_decode((string) $row['options_json'], true);
                if (is_array($decoded)) {
                    $options = $decoded;
                }
            }
            $rows[] = [
                'id' => (int) $row['id'],
                'section_key' => (string) $row['section_key'],
                'setting_key' => (string) $row['setting_key'],
                'label' => (string) $row['label'],
                'control_type' => (string) $row['control_type'],
                'options' => $options,
                'value_text' => (string) ($row['value_text'] ?? ''),
                'sort_order' => (int) $row['sort_order'],
                'source_note' => (string) ($row['source_note'] ?? ''),
                'updated_at' => $row['updated_at'] !== null ? (string) $row['updated_at'] : null,
            ];
        }

        return $rows;
    }

    /**
     * Same UPDATE contract as the original industrial settings form: value_text only.
     *
     * @param  array<string, mixed>  $values
     * @return array{updated:int,settings:list<array<string, mixed>>}
     */
    public static function save(int $wid, int $cid, int $uid, array $values): array
    {
        if (! Tenant::can('accounting.settings.manage')) {
            throw new RuntimeException('permission_denied');
        }
        self::assertCompany($wid, $cid);
        if ($uid < 1 || Tenant::actorId() !== $uid) {
            throw new RuntimeException('scope_required');
        }
        $existing = [];
        foreach (self::list($wid, $cid) as $row) {
            $existing[$row['setting_key']] = $row;
        }
        $st = pdo()->prepare('UPDATE acc_module_settings SET value_text=?,updated_at=NOW() WHERE workspace_id=? AND company_id=? AND setting_key=?');
        $updated = 0;
        foreach ($values as $key => $value) {
            $key = (string) $key;
            if ($key === '' || ! isset($existing[$key])) {
                continue;
            }
            $normalized = self::normalizeValue($existing[$key], $value);
            $st->execute([$normalized, $wid, $cid, $key]);
            $updated += $st->rowCount() > 0 ? 1 : 0;
        }
        if (class_exists('AccountingRepository')) {
            AccountingRepository::clear();
        }
        Audit::log('acc.settings.update', 'acc_module_settings', $cid, 'ویرایش تنظیمات');

        return [
            'updated' => $updated,
            'settings' => self::list($wid, $cid),
        ];
    }

    public static function value(int $wid, int $cid, string $key, string $default = ''): string
    {
        self::assertCompany($wid, $cid);
        $st = pdo()->prepare('SELECT value_text FROM acc_module_settings WHERE workspace_id=? AND company_id=? AND setting_key=? LIMIT 1');
        $st->execute([$wid, $cid, $key]);
        $v = $st->fetchColumn();

        return $v === false ? $default : (string) $v;
    }

    private static function assertCompany(int $wid, int $cid): void
    {
        if ($wid < 1 || $cid < 1 || Tenant::id() !== $wid) {
            throw new RuntimeException('scope_required');
        }
        $st = pdo()->prepare('SELECT 1 FROM companies WHERE workspace_id=? AND id=? AND active=1 LIMIT 1');
        $st->execute([$wid, $cid]);
        if (! $st->fetchColumn()) {
            throw new RuntimeException('scope_required');
        }
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private static function normalizeValue(array $row, mixed $value): string
    {
        if (is_array($value) || is_object($value)) {
            throw new RuntimeException('مقدار تنظیمات معتبر نیست.');
        }
        $type = (string) $row['control_type'];
        $key = (string) $row['setting_key'];
        if ($type === 'bool') {
            if (is_bool($value)) {
                return $value ? '1' : '0';
            }
            $raw = trim((string) $value);
            if (in_array($raw, ['1', 'true', 'yes', 'on'], true)) {
                return '1';
            }
            if (in_array($raw, ['0', 'false', 'no', 'off', ''], true)) {
                return '0';
            }
            throw new RuntimeException('مقدار بله/خیر معتبر نیست.');
        }
        $raw = trim((string) $value);
        if ($type === 'select') {
            $options = (array) ($row['options'] ?? []);
            if ($key === 'voucher_balance_control' && ! in_array($raw, self::BALANCE_VALUES, true)) {
                throw new RuntimeException('کنترل بالانس سند باید none یا warn یا error باشد.');
            }
            if ($options !== [] && ! array_key_exists($raw, $options)) {
                throw new RuntimeException('مقدار انتخاب‌شده برای '.$row['label'].' مجاز نیست.');
            }
        }
        if ($type === 'number' && $raw !== '' && ! is_numeric($raw)) {
            throw new RuntimeException(($row['label'] ?: 'مقدار').' باید عدد باشد.');
        }

        return $raw;
    }
}
