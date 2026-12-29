<?php
/**
 * Typed master-data mutations for parties (customer/supplier) and products (items).
 * Soft-archive only (active=0). No physical delete. No LLM SQL.
 * Intended for AiToolRegistry proposal → human approve → execute path.
 */
final class MasterDataDomain
{
    public const VERSION = 'master-data-ops-v1';

    private static function text($value, int $limit = 190): string
    {
        if (is_array($value) || is_object($value)) {
            throw new RuntimeException('مقدار متنی معتبر نیست.');
        }
        $value = trim((string)($value ?? ''));
        if (function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') > $limit : strlen($value) > ($limit * 4)) {
            throw new RuntimeException('متن بیش از حد طولانی است.');
        }
        return $value;
    }

    public static function entities(): array
    {
        return [
            'customer' => [
                'table' => 'acc_parties',
                'title' => 'مشتری',
                'party_type' => 'customer',
                'permission' => 'accounting.master.manage',
                'fields' => ['code', 'name', 'national_id', 'economic_code', 'mobile', 'phone', 'credit_limit', 'address'],
            ],
            'supplier' => [
                'table' => 'acc_parties',
                'title' => 'تأمین‌کننده',
                'party_type' => 'supplier',
                'permission' => 'accounting.master.manage',
                'fields' => ['code', 'name', 'national_id', 'economic_code', 'mobile', 'phone', 'credit_limit', 'address'],
            ],
            'product' => [
                'table' => 'acc_items',
                'title' => 'کالا/خدمت',
                'permission' => 'accounting.master.manage',
                'fields' => ['code', 'name', 'item_type', 'barcode', 'taxpayer_goods_id', 'purchase_price_1', 'min_stock', 'max_stock'],
            ],
        ];
    }

    public static function spec(string $entity): array
    {
        $all = self::entities();
        if (!isset($all[$entity])) {
            throw new RuntimeException('موجودیت اطلاعات پایه پشتیبانی نمی‌شود.');
        }
        return $all[$entity];
    }

    private static function assertCompany(int $wid, int $cid): void
    {
        if ($wid < 1 || $cid < 1) {
            throw new RuntimeException('شرکت فعال مشخص نیست.');
        }
        $st = pdo()->prepare('SELECT 1 FROM companies WHERE workspace_id=? AND id=? AND active=1 LIMIT 1');
        $st->execute([$wid, $cid]);
        if (!$st->fetchColumn()) {
            throw new RuntimeException('شرکت فعال یافت نشد.');
        }
    }

    public static function find(string $entity, int $wid, int $cid, int $id): ?array
    {
        self::assertCompany($wid, $cid);
        $spec = self::spec($entity);
        $table = $spec['table'];
        $st = pdo()->prepare("SELECT * FROM `$table` WHERE id=? AND workspace_id=? AND company_id=? LIMIT 1");
        $st->execute([$id, $wid, $cid]);
        $row = $st->fetch();
        if (!$row) {
            return null;
        }
        if ($table === 'acc_parties' && isset($spec['party_type'])) {
            $pt = (string)($row['party_type'] ?? '');
            $want = (string)$spec['party_type'];
            if ($pt !== $want && $pt !== 'both') {
                return null;
            }
        }
        return $row;
    }

    /**
     * Company-scoped party row. Does not filter customer vs supplier.
     *
     * @return array<string, mixed>|null
     */
    public static function findParty(int $wid, int $cid, int $id): ?array
    {
        self::assertCompany($wid, $cid);
        Tenant::requirePermission('accounting.master.view');
        $st = pdo()->prepare('SELECT * FROM acc_parties WHERE id=? AND workspace_id=? AND company_id=? LIMIT 1');
        $st->execute([$id, $wid, $cid]);
        $row = $st->fetch();

        return $row ?: null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findItem(int $wid, int $cid, int $id): ?array
    {
        self::assertCompany($wid, $cid);
        Tenant::requirePermission('accounting.master.view');
        $st = pdo()->prepare('SELECT * FROM acc_items WHERE id=? AND workspace_id=? AND company_id=? LIMIT 1');
        $st->execute([$id, $wid, $cid]);
        $row = $st->fetch();

        return $row ?: null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function browseParties(int $wid, int $cid): array
    {
        self::assertCompany($wid, $cid);
        Tenant::requirePermission('accounting.master.view');
        $st = pdo()->prepare(
            'SELECT id,code,name,party_type,national_id,mobile,active FROM acc_parties
             WHERE workspace_id=? AND company_id=? AND active=1
             ORDER BY name'
        );
        $st->execute([$wid, $cid]);

        return $st->fetchAll() ?: [];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function browseItems(int $wid, int $cid): array
    {
        self::assertCompany($wid, $cid);
        Tenant::requirePermission('accounting.master.view');
        $st = pdo()->prepare(
            'SELECT id,code,name,item_type,barcode,active FROM acc_items
             WHERE workspace_id=? AND company_id=? AND active=1
             ORDER BY name'
        );
        $st->execute([$wid, $cid]);

        return $st->fetchAll() ?: [];
    }

    public static function search(string $entity, int $wid, int $cid, string $query, int $limit = 30): array
    {
        self::assertCompany($wid, $cid);
        Tenant::requirePermission('accounting.master.view');
        $spec = self::spec($entity);
        $limit = max(1, min(50, $limit));
        $q = self::text($query, 120);
        $like = '%' . $q . '%';
        if ($spec['table'] === 'acc_parties') {
            $want = (string)$spec['party_type'];
            $st = pdo()->prepare(
                "SELECT id,code,name,party_type,national_id,mobile,active FROM acc_parties
                 WHERE workspace_id=? AND company_id=? AND active=1
                   AND (party_type=? OR party_type='both')
                   AND (name LIKE ? OR code LIKE ? OR national_id LIKE ? OR mobile LIKE ?)
                 ORDER BY name LIMIT $limit"
            );
            $st->execute([$wid, $cid, $want, $like, $like, $like, $like]);
            return $st->fetchAll();
        }
        $st = pdo()->prepare(
            "SELECT id,code,name,item_type,barcode,active FROM acc_items
             WHERE workspace_id=? AND company_id=? AND active=1
               AND (name LIKE ? OR code LIKE ? OR barcode LIKE ?)
             ORDER BY name LIMIT $limit"
        );
        $st->execute([$wid, $cid, $like, $like, $like]);
        return $st->fetchAll();
    }

    private static function normalize(string $entity, array $data): array
    {
        $spec = self::spec($entity);
        $out = [];
        foreach ($spec['fields'] as $field) {
            if (!array_key_exists($field, $data)) {
                continue;
            }
            $raw = $data[$field];
            if (in_array($field, ['credit_limit', 'purchase_price_1', 'min_stock', 'max_stock'], true)) {
                $out[$field] = (float)$raw;
            } elseif ($field === 'item_type') {
                $v = self::text($raw, 30);
                if (!in_array($v, ['goods', 'service', ''], true)) {
                    throw new RuntimeException('نوع کالا/خدمت نامعتبر است.');
                }
                $out[$field] = $v !== '' ? $v : 'goods';
            } else {
                $out[$field] = self::text($raw, $field === 'address' ? 1000 : 190);
            }
        }
        if ($entity !== 'product' && isset($spec['party_type'])) {
            $out['party_type'] = (string)$spec['party_type'];
        }
        if (!isset($out['name']) || $out['name'] === '') {
            // create requires name; update may omit if not changing
            if (!empty($data['__require_name'])) {
                throw new RuntimeException('نام الزامی است.');
            }
        }
        return $out;
    }

    public static function prepareProposal(int $wid, int $cid, array $args): array
    {
        self::assertCompany($wid, $cid);
        Tenant::requirePermission('accounting.master.manage');
        $entity = self::text($args['entity'] ?? '', 32);
        $operation = strtolower(self::text($args['operation'] ?? '', 20));
        if (!in_array($operation, ['create', 'update', 'archive'], true)) {
            throw new RuntimeException('عملیات اطلاعات پایه پشتیبانی نمی‌شود.');
        }
        $spec = self::spec($entity);
        $out = [
            'domain' => 'master',
            'entity' => $entity,
            'entity_title' => (string)$spec['title'],
            'operation' => $operation,
            'note' => self::text($args['note'] ?? '', 1000),
            'data' => [],
            'physical_delete' => false,
        ];
        if ($operation === 'create') {
            $data = $args['data'] ?? null;
            if (!is_array($data) || !$data) {
                throw new RuntimeException('برای ایجاد، فیلدها لازم است.');
            }
            $data['__require_name'] = true;
            $out['data'] = self::normalize($entity, $data);
            if (($out['data']['name'] ?? '') === '') {
                throw new RuntimeException('نام الزامی است.');
            }
            $out['target_label'] = (string)$spec['title'] . ' — ' . (string)$out['data']['name'];
            return $out;
        }
        $id = (int)($args['record_id'] ?? 0);
        if ($id < 1) {
            $query = self::text($args['target_query'] ?? '', 190);
            $rows = self::search($entity, $wid, $cid, $query, 5);
            if (count($rows) !== 1) {
                throw new RuntimeException(count($rows) ? 'چند رکورد پیدا شد؛ دقیق‌تر جست‌وجو کن.' : 'رکورد پیدا نشد.');
            }
            $id = (int)$rows[0]['id'];
        }
        $row = self::find($entity, $wid, $cid, $id);
        if (!$row || (int)($row['active'] ?? 0) !== 1) {
            throw new RuntimeException('رکورد فعال در دسترس نیست.');
        }
        $out['record_id'] = $id;
        $out['target_label'] = (string)($row['name'] ?? ('#' . $id));
        $out['expected_updated_at'] = (string)($row['updated_at'] ?? '');
        if ($operation === 'update') {
            $data = $args['data'] ?? null;
            if (!is_array($data) || !$data) {
                throw new RuntimeException('برای ویرایش حداقل یک فیلد لازم است.');
            }
            $out['data'] = self::normalize($entity, $data);
            if (!$out['data']) {
                throw new RuntimeException('هیچ فیلد مجازی برای ویرایش ارسال نشده است.');
            }
        }
        return $out;
    }

    public static function validateStoredProposal(int $wid, int $cid, array $args): void
    {
        Tenant::requirePermission('accounting.master.manage');
        $entity = (string)($args['entity'] ?? '');
        $operation = (string)($args['operation'] ?? '');
        self::spec($entity);
        if ($operation === 'create') {
            if (!is_array($args['data'] ?? null) || !$args['data']) {
                throw new RuntimeException('پیش‌نویس ایجاد معتبر نیست.');
            }
            return;
        }
        $row = self::find($entity, $wid, $cid, (int)($args['record_id'] ?? 0));
        if (!$row || (int)($row['active'] ?? 0) !== 1) {
            throw new RuntimeException('رکورد هدف دیگر فعال نیست.');
        }
        if ((string)($args['expected_updated_at'] ?? '') !== (string)($row['updated_at'] ?? '')) {
            throw new RuntimeException('رکورد پس از ساخت پیشنهاد تغییر کرده است.');
        }
    }

    /**
     * Interactive form entities. Mirrors AccountingIndustrialModule::saveMaster rules.
     * Field spec: [kind, label, options]
     */
    public static function formEntities(): array
    {
        $code = static fn (bool $required, int $len = 80) => ['text', 'کد', ['max' => $len, 'required' => $required]];
        $name = static fn (string $label, int $len = 190) => ['text', $label, ['max' => $len, 'required' => true]];
        $text = static fn (string $label, int $len) => ['text', $label, ['max' => $len]];
        $money = static fn (string $label) => ['number', $label, []];

        return [
            'parties' => ['table' => 'acc_parties', 'fields' => [
                'code' => $code(false),
                'name' => $name('نام طرف حساب'),
                'party_type' => ['choice', 'نوع', ['options' => ['both' => 'هر دو', 'customer' => 'مشتری', 'supplier' => 'تأمین‌کننده']]],
                'national_id' => $text('شناسه ملی', 40),
                'economic_code' => $text('کد اقتصادی', 80),
                'registration_no' => $text('شماره ثبت', 80),
                'mobile' => $text('موبایل', 80),
                'phone' => $text('تلفن', 80),
                'email' => $text('ایمیل', 190),
                'credit_limit' => $money('سقف اعتبار'),
                'address' => ['textarea', 'آدرس', ['max' => 1000]],
            ]],
            'items' => ['table' => 'acc_items', 'fields' => [
                'code' => $code(true, 100),
                'name' => $name('نام کالا/خدمت', 255),
                'item_type' => ['choice', 'نوع', ['options' => ['material' => 'مواد اولیه', 'product' => 'محصول', 'goods' => 'کالا', 'service' => 'خدمت', 'wip' => 'در جریان ساخت']]],
                'group_id' => ['ref', 'گروه کالا', ['table' => 'acc_item_groups']],
                'base_unit_id' => ['ref', 'واحد اصلی', ['table' => 'acc_units']],
                'taxpayer_goods_id' => $text('شناسه مودیان', 80),
                'barcode' => $text('بارکد', 120),
                'purchase_price_1' => $money('قیمت خرید ۱'),
                'purchase_price_2' => $money('قیمت خرید ۲'),
                'purchase_price_3' => $money('قیمت خرید ۳'),
                'min_stock' => $money('حداقل موجودی'),
                'max_stock' => $money('حداکثر موجودی'),
            ]],
            'item_groups' => ['table' => 'acc_item_groups', 'fields' => [
                'code' => $code(false),
                'name' => $name('نام گروه'),
                'parent_id' => ['ref', 'گروه والد', ['table' => 'acc_item_groups']],
            ]],
            'units' => ['table' => 'acc_units', 'fields' => [
                'code' => $code(false, 50),
                'name' => $name('نام واحد', 100),
                'decimal_places' => ['int', 'تعداد اعشار', ['max' => 6, 'default' => 3]],
            ]],
            'cost_centers' => ['table' => 'acc_cost_centers', 'fields' => [
                'code' => $code(true),
                'name' => $name('نام مرکز هزینه'),
                'parent_id' => ['ref', 'مرکز هزینه والد', ['table' => 'acc_cost_centers']],
            ]],
            'projects' => ['table' => 'acc_projects', 'fields' => [
                'code' => $code(true),
                'name' => $name('نام پروژه'),
                'start_date' => ['date', 'شروع', []],
                'end_date' => ['date', 'پایان', []],
            ]],
            'warehouses' => ['table' => 'acc_warehouses', 'fields' => [
                'code' => $code(true),
                'name' => $name('نام انبار'),
                'warehouse_type' => ['choice', 'نوع', ['options' => ['general' => 'عمومی', 'raw' => 'مواد اولیه', 'wip' => 'در جریان ساخت', 'finished' => 'محصول نهایی', 'scrap' => 'ضایعات']]],
                'address' => ['textarea', 'آدرس', ['max' => 1000]],
            ]],
            'accounts' => ['table' => 'acc_accounts', 'no_archive' => true, 'fields' => [
                'code' => $code(true),
                'name' => $name('نام حساب'),
                'parent_id' => ['ref', 'حساب والد', ['table' => 'acc_accounts', 'filter' => 'active=1']],
                'account_type' => ['choice', 'نوع حساب', ['options' => ['asset' => 'دارایی', 'liability' => 'بدهی', 'equity' => 'حقوق مالکانه', 'revenue' => 'درآمد', 'income' => 'درآمد (income)', 'expense' => 'هزینه', 'contra' => 'کاهنده']]],
                'nature' => ['choice', 'ماهیت', ['options' => ['debit' => 'بدهکار', 'credit' => 'بستانکار', 'both' => 'دو ماهیت']]],
            ]],
            'fiscal_years' => ['table' => 'acc_fiscal_years', 'no_archive' => true, 'active_column' => 'is_active', 'fields' => [
                'title' => $name('عنوان سال مالی', 120),
                'start_date' => ['date', 'شروع', ['required' => true]],
                'end_date' => ['date', 'پایان', ['required' => true]],
            ]],
        ];
    }

    public static function formSpec(string $entity): array
    {
        $all = self::formEntities();
        if (!isset($all[$entity])) {
            throw new RuntimeException('موجودیت اطلاعات پایه پشتیبانی نمی‌شود.');
        }

        return $all[$entity];
    }

    /**
     * Create or update one master-data row for the mapped actor.
     *
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $custom  cf_ column => value
     * @param  list<string>  $registeredCustom
     */
    public static function saveForm(string $entity, int $wid, int $cid, int $uid, array $input, ?int $id = null, string $idempotencyKey = '', array $custom = [], array $registeredCustom = []): int
    {
        $spec = self::formSpec($entity);
        ShellFormSupport::assertScope($wid, $cid, $uid, 'accounting.master.manage');
        $table = $spec['table'];
        $data = ShellFormSupport::normalize($spec['fields'], $input, $wid, $cid, $id === null);
        $data += ShellFormSupport::customColumns($table, $custom, $registeredCustom);
        $active = $spec['active_column'] ?? 'active';

        if ($id === null) {
            self::assertFormRules($entity, $data, null);

            return ShellFormSupport::once($wid, $cid, $uid, 'master.'.$entity, $idempotencyKey, $data, function () use ($table, $data, $wid, $cid, $entity, $active) {
                return ShellFormSupport::transaction(function (PDO $db) use ($table, $data, $wid, $cid, $entity, $active) {
                    $extra = self::ledgerRules($db, $entity, $wid, $cid, $data, null);
                    $newId = ShellFormSupport::insert($table, ['workspace_id' => $wid, 'company_id' => $cid] + $data + $extra + [$active => 1]);
                    Audit::log('shell.master.create', $table, $newId, 'ایجاد اطلاعات پایه', null, $data, ['entity' => $entity, 'company_id' => $cid]);

                    return $newId;
                });
            });
        }

        return ShellFormSupport::transaction(function (PDO $db) use ($table, $data, $wid, $cid, $id, $entity, $active) {
            $st = $db->prepare("SELECT * FROM `$table` WHERE id=? AND workspace_id=? AND company_id=? FOR UPDATE");
            $st->execute([$id, $wid, $cid]);
            $current = $st->fetch();
            if (!$current || (int) $current[$active] !== 1) {
                throw new RuntimeException('record_not_in_scope');
            }
            self::assertFormRules($entity, $data + $current, $id);
            $data += self::ledgerRules($db, $entity, $wid, $cid, $data + $current, $current);
            $changed = array_filter($data, function ($v, $k) use ($current) {
                $old = $current[$k] ?? null;
                if ((is_int($v) || is_float($v)) && is_numeric($old)) {
                    return (float) $old !== (float) $v;
                }

                return (string) ($old ?? '') !== (string) ($v ?? '');
            }, ARRAY_FILTER_USE_BOTH);
            if ($changed) {
                ShellFormSupport::update($table, $changed, 'id=? AND workspace_id=? AND company_id=?', [$id, $wid, $cid]);
                Audit::log('shell.master.update', $table, $id, 'ویرایش اطلاعات پایه', array_intersect_key($current, $changed), $changed, ['entity' => $entity, 'company_id' => $cid]);
            }

            return $id;
        });
    }

    public static function archiveForm(string $entity, int $wid, int $cid, int $uid, int $id): void
    {
        $spec = self::formSpec($entity);
        $table = $spec['table'];
        ShellFormSupport::assertScope($wid, $cid, $uid, 'accounting.master.manage');
        if (!empty($spec['no_archive'])) {
            throw new RuntimeException('permission_denied');
        }
        $st = pdo()->prepare("UPDATE `$table` SET active=0,updated_at=NOW() WHERE id=? AND workspace_id=? AND company_id=? AND active=1");
        $st->execute([$id, $wid, $cid]);
        if ($st->rowCount() !== 1) {
            throw new RuntimeException('record_not_in_scope');
        }
        Audit::log('shell.master.archive', $table, $id, 'بایگانی نرم اطلاعات پایه', null, ['active' => 0], ['entity' => $entity, 'company_id' => $cid]);
    }

    /**
     * Guards for chart accounts and fiscal years. Used ledger structure is frozen; only labels may change.
     *
     * @return array<string, mixed> derived columns
     */
    private static function ledgerRules(PDO $db, string $entity, int $wid, int $cid, array $row, ?array $current): array
    {
        if (!in_array($entity, ['accounts', 'fiscal_years'], true)) {
            return [];
        }
        $id = (int) ($current['id'] ?? 0);
        $exists = static function (string $sql, array $args) use ($db): bool {
            $st = $db->prepare($sql);
            $st->execute($args);

            return (bool) $st->fetchColumn();
        };
        $changed = static function (array $cols) use ($row, $current): bool {
            foreach ($cols as $c) {
                if ($current && (string) ($row[$c] ?? '') !== (string) ($current[$c] ?? '')) {
                    return true;
                }
            }

            return false;
        };

        if ($entity === 'fiscal_years') {
            if ($row['end_date'] <= $row['start_date']) {
                throw new RuntimeException('تاریخ پایان سال مالی باید پس از شروع باشد.');
            }
            if ($current && $current['status'] !== 'open') {
                throw new RuntimeException('سال مالی بسته قابل ویرایش نیست.');
            }
            if ($changed(['start_date', 'end_date']) && (
                $exists('SELECT 1 FROM acc_vouchers WHERE workspace_id=? AND company_id=? AND (fiscal_year_id=? OR voucher_date BETWEEN ? AND ?) LIMIT 1', [$wid, $cid, $id, $current['start_date'], $current['end_date']])
                || $exists('SELECT 1 FROM acc_period_closes WHERE workspace_id=? AND company_id=? AND fiscal_year_id=? LIMIT 1', [$wid, $cid, $id])
            )) {
                throw new RuntimeException('بازه سال مالی دارای سند قابل تغییر نیست.');
            }
            if (!$current || $changed(['start_date', 'end_date'])) {
                $st = $db->prepare('SELECT id FROM acc_fiscal_years WHERE workspace_id=? AND company_id=? AND id<>? AND start_date<=? AND end_date>=? LIMIT 1 FOR UPDATE');
                $st->execute([$wid, $cid, $id, $row['end_date'], $row['start_date']]);
                if ($st->fetchColumn()) {
                    throw new RuntimeException('بازه سال مالی با سال مالی دیگری هم‌پوشانی دارد.');
                }
            }

            return $current ? [] : ['status' => 'open'];
        }

        if ($current && !$changed(['code', 'parent_id', 'account_type', 'nature'])) {
            return [];
        }
        if ($current) {
            $used = $exists('SELECT 1 FROM acc_voucher_lines WHERE workspace_id=? AND account_id=? LIMIT 1', [$wid, $id])
                || $exists('SELECT 1 FROM acc_cash_accounts WHERE workspace_id=? AND company_id=? AND gl_account_id=? LIMIT 1', [$wid, $cid, $id])
                || $exists('SELECT 1 FROM erp_ar_company_maps WHERE workspace_id=? AND company_id=? AND ? IN (receivable_account_id,revenue_account_id,tax_account_id,cash_gl_account_id)', [$wid, $cid, $id])
                || $exists('SELECT 1 FROM erp_ap_company_maps WHERE workspace_id=? AND company_id=? AND ? IN (payable_account_id,purchase_account_id,clearing_account_id,input_vat_account_id,ppv_account_id)', [$wid, $cid, $id])
                || $exists('SELECT 1 FROM acc_accounts WHERE workspace_id=? AND company_id=? AND parent_id=? LIMIT 1', [$wid, $cid, $id]);
            if ($used) {
                throw new RuntimeException('برای حساب استفاده‌شده فقط نام قابل ویرایش است.');
            }
        }
        $level = 1;
        $parent = (int) ($row['parent_id'] ?? 0);
        $seen = [$id];
        $st = $db->prepare('SELECT parent_id,level_no FROM acc_accounts WHERE id=? AND workspace_id=? AND company_id=?');
        while ($parent > 0) {
            if (in_array($parent, $seen, true) || count($seen) > 20) {
                throw new RuntimeException('ساختار حساب والد حلقه دارد.');
            }
            $seen[] = $parent;
            $st->execute([$parent, $wid, $cid]);
            $p = $st->fetch();
            if (!$p) {
                throw new RuntimeException('حساب والد متعلق به شرکت فعال نیست.');
            }
            if ($level === 1) {
                $level = (int) $p['level_no'] + 1;
            }
            $parent = (int) $p['parent_id'];
        }

        return ['level_no' => $level];
    }

    private static function assertFormRules(string $entity, array $row, ?int $id): void
    {
        if ($id !== null && (int) ($row['parent_id'] ?? 0) === $id) {
            throw new RuntimeException('رکورد نمی‌تواند والد خودش باشد.');
        }
        if ($entity === 'projects' && !empty($row['start_date']) && !empty($row['end_date']) && $row['end_date'] < $row['start_date']) {
            throw new RuntimeException('تاریخ پایان نمی‌تواند پیش از شروع باشد.');
        }
        if ($entity === 'items' && (float) ($row['max_stock'] ?? 0) > 0 && (float) $row['max_stock'] < (float) ($row['min_stock'] ?? 0)) {
            throw new RuntimeException('حداکثر موجودی کمتر از حداقل موجودی است.');
        }
    }

    public static function executeProposal(int $wid, int $cid, int $userId, array $args): array
    {
        self::validateStoredProposal($wid, $cid, $args);
        $entity = (string)$args['entity'];
        $operation = (string)$args['operation'];
        $spec = self::spec($entity);
        $table = $spec['table'];
        $db = pdo();
        $owns = !$db->inTransaction();
        if ($owns) {
            $db->beginTransaction();
        }
        try {
            $resultId = (int)($args['record_id'] ?? 0);
            if ($operation === 'create') {
                $data = (array)$args['data'];
                $cols = array_keys($data);
                $cols[] = 'active';
                $data['active'] = 1;
                $marks = implode(',', array_fill(0, count($cols), '?'));
                $sql = "INSERT INTO `$table` (workspace_id,company_id," . implode(',', $cols) . ",created_at,updated_at) VALUES (?,?," . $marks . ",NOW(),NOW())";
                $vals = [$wid, $cid];
                foreach ($cols as $c) {
                    $vals[] = $data[$c];
                }
                $db->prepare($sql)->execute($vals);
                $resultId = (int)$db->lastInsertId();
                Audit::log('ai.master.create', $table, $resultId, 'ایجاد اطلاعات پایه از Proposal', ['entity' => $entity]);
            } elseif ($operation === 'update') {
                $lock = $db->prepare("SELECT * FROM `$table` WHERE id=? AND workspace_id=? AND company_id=? FOR UPDATE");
                $lock->execute([$resultId, $wid, $cid]);
                $current = $lock->fetch();
                if (!$current || (int)($current['active'] ?? 0) !== 1) {
                    throw new RuntimeException('رکورد قفل‌شده در دسترس نیست.');
                }
                if ((string)($args['expected_updated_at'] ?? '') !== (string)($current['updated_at'] ?? '')) {
                    throw new RuntimeException('رکورد هم‌زمان تغییر کرده است.');
                }
                $sets = [];
                $vals = [];
                foreach ((array)$args['data'] as $k => $v) {
                    $sets[] = "`$k`=?";
                    $vals[] = $v;
                }
                $vals[] = $resultId;
                $vals[] = $wid;
                $vals[] = $cid;
                $db->prepare("UPDATE `$table` SET " . implode(',', $sets) . ",updated_at=NOW() WHERE id=? AND workspace_id=? AND company_id=?")
                    ->execute($vals);
                Audit::log('ai.master.update', $table, $resultId, 'ویرایش اطلاعات پایه از Proposal', ['entity' => $entity]);
            } elseif ($operation === 'archive') {
                $db->prepare("UPDATE `$table` SET active=0,updated_at=NOW() WHERE id=? AND workspace_id=? AND company_id=? AND active=1")
                    ->execute([$resultId, $wid, $cid]);
                Audit::log('ai.master.archive', $table, $resultId, 'بایگانی نرم اطلاعات پایه', ['entity' => $entity]);
            } else {
                throw new RuntimeException('عملیات نامعتبر است.');
            }
            if ($owns) {
                $db->commit();
            }
            return [
                'domain' => 'master',
                'entity' => $entity,
                'id' => $resultId,
                'operation' => $operation,
                'executed' => true,
                'physical_delete' => false,
                'status' => $operation === 'archive' ? 'archived' : 'saved',
            ];
        } catch (Throwable $e) {
            if ($owns && $db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }
}
