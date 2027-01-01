<?php
/**
 * Validated write path for the legacy workbench (companies, daily/monthly plans, kanban, legacy custom fields).
 * Mirrors the index.php handlers and pins every row to the mapped company.
 */
final class WorkbenchDomain
{
    public static function entities(): array
    {
        $t = static fn (string $label, int $max, bool $required = false) => ['text', $label, ['max' => $max, 'required' => $required]];
        $c = static fn (string $label, int $max, string $set, bool $required = false) => ['text', $label, ['max' => $max, 'required' => $required, 'choices' => $set]];
        $d = static fn (string $label) => ['date', $label, []];
        $n = ['textarea', 'توضیحات', ['max' => 4000]];

        return [
            'companies' => ['create' => 'companies.create', 'update' => 'companies.update', 'delete' => null, 'fields' => [
                'name' => $t('نام شرکت', 190, true),
                'company_type' => $c('نوع شرکت', 100, 'company_type'),
                'legal_personality' => $c('شخصیت', 80, 'legal_personality'),
                'national_id' => $t('شناسه ملی', 80),
                'economic_code' => $t('کد اقتصادی', 80),
                'registration_number' => $t('شماره ثبت', 100),
                'postal_code' => $t('کد پستی', 30),
                'phone' => $t('تلفن', 100),
                'ceo_name' => $t('مدیرعامل', 150),
                'ceo_national_id' => $t('کد ملی مدیرعامل', 30),
                'ceo_mobile' => $t('موبایل مدیرعامل', 40),
                'software' => $c('نرم‌افزار حسابداری', 120, 'accounting_software'),
                'address' => ['textarea', 'آدرس', ['max' => 2000]],
            ]],
            'daily_plans' => ['create' => 'daily.create', 'update' => 'daily.update', 'delete' => 'daily.delete', 'fields' => [
                'plan_date' => $d('تاریخ'),
                'work_description' => $t('شرح کار', 255, true),
                'notes' => $n,
            ]],
            'monthly_plans' => ['create' => 'monthly.create', 'update' => 'monthly.update', 'delete' => 'monthly.delete', 'fields' => [
                'jalali_year' => ['int', 'سال', ['min' => 1300, 'max' => 1600, 'default' => (int) substr(Jalali::today(), 0, 4)]],
                'month_name' => $c('ماه', 40, 'monthly_month'),
                'season' => $c('فصل', 40, 'monthly_season'),
                'work_type' => $c('نوع کار', 120, 'monthly_work_type', true),
                'legal_deadline' => $d('مهلت قانونی'),
                'status' => ['text', 'وضعیت', ['max' => 50, 'required' => true, 'default' => 'باز', 'choices' => 'monthly_status']],
                'work_day' => $t('روز انجام', 80),
                'completed_date' => $d('تاریخ انجام'),
                'notes' => $n,
            ]],
        ];
    }

    public static function spec(string $entity): array
    {
        return self::entities()[$entity] ?? throw new RuntimeException('بخش قابل ویرایش نیست.');
    }

    public static function legacyFields(int $wid, string $entity): array
    {
        $st = pdo()->prepare('SELECT field_key,label,field_type,options FROM custom_fields WHERE workspace_id=? AND entity_key=? AND active=1 ORDER BY sort_order,id');
        $st->execute([$wid, $entity]);

        return array_values(array_filter($st->fetchAll() ?: [], static fn ($r) => preg_match('/^[a-z0-9_]+$/', (string) $r['field_key']) === 1));
    }

    public static function save(string $entity, int $wid, int $cid, int $uid, array $input, ?int $id = null, string $key = '', array $extra = []): int
    {
        $spec = self::spec($entity);
        $permission = $id === null ? $spec['create'] : $spec['update'];
        if ($permission === null) {
            throw new RuntimeException('permission_denied');
        }
        ShellFormSupport::assertScope($wid, $cid, $uid, $permission);
        $data = ShellFormSupport::normalize($spec['fields'], $input, $wid, $cid, $id === null);
        if ($entity === 'daily_plans' && array_key_exists('plan_date', $data)) {
            $data['day_name'] = self::dayName($data['plan_date']);
        }
        $extra = self::cleanExtra($wid, $entity, $extra);

        if ($id === null) {
            $payload = $data + ['_extra' => $extra];

            return ShellFormSupport::once($wid, $cid, $uid, 'workbench.'.$entity, $key, $payload, function () use ($entity, $data, $extra, $wid, $cid, $uid) {
                if ($entity === 'companies') {
                    $name = (string) ($data['name'] ?? '');
                    $dup = pdo()->prepare('SELECT 1 FROM companies WHERE workspace_id=? AND name=? LIMIT 1');
                    $dup->execute([$wid, $name]);
                    if ($dup->fetchColumn()) {
                        throw new RuntimeException('شرکتی با این نام در این فضای کاری وجود دارد.');
                    }
                    $row = ['workspace_id' => $wid, 'active' => 1, 'extra_json' => json_encode($extra, JSON_UNESCAPED_UNICODE)] + $data;
                    $newId = ShellFormSupport::insert('companies', $row);
                    self::log($wid, $uid, $entity, $newId, 'save', 'ذخیره شرکت');

                    return $newId;
                }
                $row = ['workspace_id' => $wid, 'company_id' => $cid, 'created_by' => $uid, 'extra_json' => json_encode($extra, JSON_UNESCAPED_UNICODE)] + $data;
                if ($entity === 'daily_plans') {
                    $row['status'] = 'باز';
                }
                $newId = ShellFormSupport::insert($entity, $row);
                self::log($wid, $uid, $entity, $newId, 'save', 'ذخیره رکورد');

                return $newId;
            });
        }

        return ShellFormSupport::transaction(function (PDO $db) use ($entity, $data, $extra, $wid, $cid, $uid, $id) {
            [$where, $args] = self::scopeWhere($entity, $wid, $cid, $id);
            $st = $db->prepare("SELECT * FROM `$entity` WHERE $where FOR UPDATE");
            $st->execute($args);
            $current = $st->fetch() ?: throw new RuntimeException('record_not_in_scope');
            if ($extra) {
                $merged = json_decode((string) ($current['extra_json'] ?? ''), true);
                $data['extra_json'] = json_encode(array_merge(is_array($merged) ? $merged : [], $extra), JSON_UNESCAPED_UNICODE);
            }
            ShellFormSupport::update($entity, $data, $where, $args);
            self::log($wid, $uid, $entity, $id, 'save', 'ویرایش رکورد');

            return $id;
        });
    }

    public static function delete(string $entity, int $wid, int $cid, int $uid, int $id): void
    {
        $permission = self::spec($entity)['delete'] ?? throw new RuntimeException('permission_denied');
        ShellFormSupport::assertScope($wid, $cid, $uid, $permission);
        [$where, $args] = self::scopeWhere($entity, $wid, $cid, $id);
        $st = pdo()->prepare("DELETE FROM `$entity` WHERE $where");
        $st->execute($args);
        if ($st->rowCount() !== 1) {
            throw new RuntimeException('record_not_in_scope');
        }
        self::log($wid, $uid, $entity, $id, 'delete', 'حذف رکورد');
    }

    public static function moveKanban(int $wid, int $cid, int $uid, int $id, string $status): void
    {
        ShellFormSupport::assertScope($wid, $cid, $uid, 'kanban.update');
        $status = ShellFormSupport::choice($status, self::kanbanStatuses(), '', 'وضعیت');
        $st = pdo()->prepare('SELECT id FROM monthly_plans WHERE id=? AND workspace_id=? AND company_id=?');
        $st->execute([$id, $wid, $cid]);
        if (!$st->fetchColumn()) {
            throw new RuntimeException('record_not_in_scope');
        }
        pdo()->prepare('UPDATE monthly_plans SET status=?,updated_at=NOW() WHERE id=? AND workspace_id=? AND company_id=?')->execute([$status, $id, $wid, $cid]);
        self::log($wid, $uid, 'monthly_plans', $id, 'kanban_move', $status);
    }

    public static function kanbanStatuses(): array
    {
        return self::choices('monthly_status');
    }

    public static function choices(string $set): array
    {
        $labels = ChoiceRegistry::labels($set);

        return $labels ?: (ChoiceRegistry::definitions()[$set]['defaults'] ?? []);
    }

    public static function choiceSets(int $wid): array
    {
        $out = [];
        $st = pdo()->prepare('SELECT s.set_key,v.id,v.value,v.active FROM choice_values v JOIN choice_sets s ON s.id=v.set_id AND s.workspace_id=v.workspace_id WHERE v.workspace_id=? ORDER BY v.sort_order,v.id');
        $st->execute([$wid]);
        $values = [];
        foreach ($st->fetchAll() ?: [] as $r) {
            $values[$r['set_key']][] = ['id' => (int) $r['id'], 'value' => $r['value'], 'active' => (bool) $r['active']];
        }
        foreach (ChoiceRegistry::definitions() as $key => $def) {
            $out[] = ['key' => $key, 'title' => $def['title'], 'description' => $def['description'], 'values' => $values[$key] ?? [], 'defaults' => $def['defaults']];
        }

        return $out;
    }

    public static function manageChoice(int $wid, int $cid, int $uid, string $action, array $input): void
    {
        ShellFormSupport::assertScope($wid, $cid, $uid, 'choices.manage');
        $set = ShellFormSupport::text($input['set_key'] ?? '', 100);
        $defs = ChoiceRegistry::definitions();
        if (in_array($action, ['add', 'restore'], true)) {
            $def = $defs[$set] ?? throw new RuntimeException('گروه مقادیر معتبر نیست.');
            if (!ChoiceRegistry::set($set)) {
                pdo()->prepare('INSERT IGNORE INTO choice_sets (workspace_id,set_key,title,description,active,created_at,updated_at) VALUES (?,?,?,?,1,NOW(),NOW())')
                    ->execute([$wid, $set, $def['title'], $def['description']]);
                ChoiceRegistry::restoreDefaults($set);
            }
        }
        $id = (int) ($input['id'] ?? 0);
        match ($action) {
            'add' => ChoiceRegistry::addValue($set, ShellFormSupport::text($input['value'] ?? '', 255, true, 'مقدار')),
            'restore' => ChoiceRegistry::restoreDefaults($set),
            'toggle' => ChoiceRegistry::toggle($id, !empty($input['active'])),
            'up', 'down' => ChoiceRegistry::move($id, $action),
            default => throw new RuntimeException('invalid_action'),
        };
        self::log($wid, $uid, 'choice_values', $id, 'choice.'.$action, 'مدیریت مقادیر انتخابی');
    }

    public static function kanban(int $wid, int $cid): array
    {
        $st = pdo()->prepare('SELECT id,work_type,month_name,season,legal_deadline,status FROM monthly_plans WHERE workspace_id=? AND company_id=? ORDER BY legal_deadline IS NULL,legal_deadline,id LIMIT 500');
        $st->execute([$wid, $cid]);
        $columns = [];
        foreach (self::kanbanStatuses() as $s) {
            $columns[$s] = [];
        }
        foreach ($st->fetchAll() ?: [] as $row) {
            $row['deadline'] = Jalali::fromGregorian($row['legal_deadline']);
            $columns[(string) $row['status']][] = $row;
        }
        $out = [];
        foreach ($columns as $status => $cards) {
            $out[] = ['status' => (string) $status, 'cards' => $cards];
        }

        return $out;
    }

    public static function calendar(int $wid, int $cid, int $jy, int $jm): array
    {
        [$ty, $tm] = array_map('intval', explode('/', Jalali::today()));
        if ($jy < 1300 || $jy > 1499) {
            $jy = $ty;
        }
        if ($jm < 1 || $jm > 12) {
            $jm = $tm;
        }
        $days = Jalali::monthLength($jy, $jm);
        $start = Jalali::parse(sprintf('%04d/%02d/01', $jy, $jm));
        $end = Jalali::parse(sprintf('%04d/%02d/%02d', $jy, $jm, $days));
        $events = [];
        if (Tenant::can('daily.view')) {
            $st = pdo()->prepare('SELECT id,plan_date d,work_description title,status FROM daily_plans WHERE workspace_id=? AND company_id=? AND plan_date BETWEEN ? AND ? ORDER BY plan_date,id');
            $st->execute([$wid, $cid, $start, $end]);
            foreach ($st->fetchAll() ?: [] as $r) {
                $events[$r['d']][] = ['id' => (int) $r['id'], 'source' => 'daily', 'title' => $r['title'], 'status' => $r['status']];
            }
        }
        if (Tenant::can('monthly.view')) {
            $st = pdo()->prepare('SELECT id,legal_deadline d,work_type title,status FROM monthly_plans WHERE workspace_id=? AND company_id=? AND legal_deadline BETWEEN ? AND ? ORDER BY legal_deadline,id');
            $st->execute([$wid, $cid, $start, $end]);
            foreach ($st->fetchAll() ?: [] as $r) {
                $events[$r['d']][] = ['id' => (int) $r['id'], 'source' => 'monthly', 'title' => $r['title'], 'status' => $r['status']];
            }
        }
        $cells = [];
        $ts = strtotime($start.' 12:00:00');
        for ($i = 1; $i <= $days; $i++) {
            $g = date('Y-m-d', strtotime('+'.($i - 1).' days', $ts));
            $cells[] = ['day' => $i, 'date' => $g, 'today' => $g === Jalali::todayGregorian(), 'events' => $events[$g] ?? []];
        }

        return [
            'year' => $jy,
            'month' => $jm,
            'title' => Jalali::monthName($jm).' '.$jy,
            'offset' => ((int) date('w', $ts) + 1) % 7,
            'days' => $cells,
        ];
    }

    public static function saveLegacyField(int $wid, int $cid, int $uid, array $input, ?int $id = null, string $key = ''): int
    {
        ShellFormSupport::assertScope($wid, $cid, $uid, 'custom_fields.manage');
        $data = ShellFormSupport::normalize(self::legacyFieldSpec(), $input, $wid, $cid, $id === null);
        if ($id === null) {
            $fieldKey = preg_replace('/[^a-z0-9_]+/', '_', strtolower((string) $data['field_key']));
            $data['field_key'] = trim((string) $fieldKey, '_') ?: 'field_'.bin2hex(random_bytes(3));

            return ShellFormSupport::once($wid, $cid, $uid, 'workbench.custom_fields', $key, $data, function () use ($data, $wid, $uid) {
                $newId = ShellFormSupport::insert('custom_fields', ['workspace_id' => $wid, 'active' => 1] + $data);
                self::log($wid, $uid, 'custom_fields', $newId, 'save', 'ذخیره فیلد اضافی');

                return $newId;
            });
        }
        unset($data['field_key'], $data['entity_key']);
        $st = pdo()->prepare('SELECT 1 FROM custom_fields WHERE id=? AND workspace_id=? AND active=1');
        $st->execute([$id, $wid]);
        if (!$st->fetchColumn()) {
            throw new RuntimeException('record_not_in_scope');
        }
        ShellFormSupport::update('custom_fields', $data, 'id=? AND workspace_id=?', [$id, $wid]);
        self::log($wid, $uid, 'custom_fields', $id, 'save', 'ویرایش فیلد اضافی');

        return $id;
    }

    public static function legacyFieldSpec(): array
    {
        return [
            'entity_key' => ['choice', 'بخش', ['options' => ['daily_plans' => 'برنامه روزانه', 'monthly_plans' => 'برنامه ماهانه', 'companies' => 'اطلاعات شرکت']]],
            'label' => ['text', 'عنوان ستون', ['max' => 120, 'required' => true]],
            'field_key' => ['text', 'کلید انگلیسی', ['max' => 80]],
            'field_type' => ['choice', 'نوع فیلد', ['options' => ['text' => 'متن', 'number' => 'عدد', 'date' => 'تاریخ', 'select' => 'لیست']]],
            'options' => ['text', 'گزینه‌ها', ['max' => 1000]],
            'sort_order' => ['int', 'ترتیب', ['max' => 10000, 'default' => 100]],
        ];
    }

    public static function archiveLegacyField(int $wid, int $cid, int $uid, int $id): void
    {
        ShellFormSupport::assertScope($wid, $cid, $uid, 'custom_fields.manage');
        $st = pdo()->prepare('UPDATE custom_fields SET active=0,updated_at=NOW() WHERE id=? AND workspace_id=? AND active=1');
        $st->execute([$id, $wid]);
        if ($st->rowCount() !== 1) {
            throw new RuntimeException('record_not_in_scope');
        }
        self::log($wid, $uid, 'custom_fields', $id, 'delete', 'حذف فیلد اضافی');
    }

    private static function cleanExtra(int $wid, string $entity, array $extra): array
    {
        if (!$extra) {
            return [];
        }
        $allowed = array_column(self::legacyFields($wid, $entity), null, 'field_key');
        $out = [];
        foreach ($extra as $k => $v) {
            if (!isset($allowed[$k])) {
                throw new RuntimeException('custom_field_not_registered');
            }
            $out[$k] = ShellFormSupport::text($v, 1000, false, (string) $allowed[$k]['label']);
        }

        return $out;
    }

    private static function scopeWhere(string $entity, int $wid, int $cid, int $id): array
    {
        if ($entity === 'companies') {
            return ['id=? AND workspace_id=?', [$id, $wid]];
        }

        return ['id=? AND workspace_id=? AND company_id=?', [$id, $wid, $cid]];
    }

    private static function dayName(?string $d): string
    {
        if (!$d) {
            return '';
        }
        $days = ['Saturday' => 'شنبه', 'Sunday' => 'یکشنبه', 'Monday' => 'دوشنبه', 'Tuesday' => 'سه‌شنبه', 'Wednesday' => 'چهارشنبه', 'Thursday' => 'پنجشنبه', 'Friday' => 'جمعه'];

        return $days[date('l', strtotime($d))] ?? '';
    }

    private static function log(int $wid, int $uid, string $entity, int $id, string $action, string $summary): void
    {
        RuntimeCache::clearWorkspace($wid);
        Audit::log($action, $entity, $id, $summary);
        try {
            pdo()->prepare('INSERT INTO activity_logs (workspace_id,user_id,entity_key,record_id,action,summary,payload,ip,created_at) VALUES (?,?,?,?,?,?,?,?,NOW())')
                ->execute([$wid, $uid, $entity, $id, $action, $summary, '[]', $_SERVER['REMOTE_ADDR'] ?? '']);
        } catch (Throwable) {
        }
    }
}
