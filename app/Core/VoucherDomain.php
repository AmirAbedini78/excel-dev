<?php
/**
 * Manual voucher create, draft update, draft delete and draft-to-final post.
 * Extracted from AccountingIndustrialModule so the root UI and the shell share one writer.
 * save() keeps the root insert contract: no fiscal-year stamp and no period-lock check.
 * updateDraft() rewrites a draft header and lines with the same validation as save().
 */
final class VoucherDomain
{
    public static function save(int $wid, int $cid, int $uid, array $input): array
    {
        Tenant::requirePermission('accounting.vouchers.manage');
        if ($cid < 1) {
            throw new RuntimeException('شرکت فعال انتخاب نشده است.');
        }
        [$no, $date, $type, $description, $debit, $credit, $valid] = self::prepare($wid, $cid, $input);
        $status = trim((string) ($input['status'] ?? 'draft'));
        $pdo = pdo();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('INSERT INTO acc_vouchers (workspace_id,company_id,voucher_no,voucher_date,voucher_type,status,description,total_debit,total_credit,created_by,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,NOW(),NOW())')
                ->execute([
                    $wid, $cid, $no, $date, $type, $status, $description, $debit, $credit, $uid,
                ]);
            $id = (int) $pdo->lastInsertId();
            self::insertLines($pdo, $wid, $cid, $id, $valid);
            $pdo->commit();
            self::audit('acc.voucher.create', 'acc_vouchers', $id, 'ایجاد سند حسابداری', ['debit' => $debit, 'credit' => $credit]);

            return ['id' => $id, 'voucher_no' => $no, 'status' => $status, 'total_debit' => $debit, 'total_credit' => $credit];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Rewrite a draft voucher. Posted/final rows stay immutable. Does not post GL.
     */
    public static function updateDraft(int $wid, int $cid, int $uid, int $id, array $input): array
    {
        Tenant::requirePermission('accounting.vouchers.manage');
        if ($cid < 1) {
            throw new RuntimeException('شرکت فعال انتخاب نشده است.');
        }
        if ($id < 1) {
            throw new RuntimeException('سند حسابداری پیدا نشد.');
        }
        [$no, $date, $type, $description, $debit, $credit, $valid] = self::prepare($wid, $cid, $input);
        $pdo = pdo();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('SELECT status FROM acc_vouchers WHERE id=? AND workspace_id=? AND company_id=? LIMIT 1 FOR UPDATE');
            $st->execute([$id, $wid, $cid]);
            $status = $st->fetchColumn();
            if ($status === false) {
                throw new RuntimeException('سند حسابداری پیدا نشد.');
            }
            if ((string) $status !== 'draft') {
                throw new RuntimeException('فقط پیش‌نویس سند حسابداری قابل ویرایش است.');
            }
            $up = $pdo->prepare("UPDATE acc_vouchers SET voucher_no=?,voucher_date=?,voucher_type=?,description=?,total_debit=?,total_credit=?,updated_at=NOW() WHERE id=? AND workspace_id=? AND company_id=? AND status='draft'");
            $up->execute([$no, $date, $type, $description, $debit, $credit, $id, $wid, $cid]);
            $again = $pdo->prepare('SELECT status FROM acc_vouchers WHERE id=? AND workspace_id=? AND company_id=? LIMIT 1');
            $again->execute([$id, $wid, $cid]);
            if ((string) $again->fetchColumn() !== 'draft') {
                throw new RuntimeException('وضعیت سند هم‌زمان تغییر کرده است.');
            }
            $pdo->prepare('DELETE FROM acc_voucher_lines WHERE workspace_id=? AND voucher_id=?')->execute([$wid, $id]);
            self::insertLines($pdo, $wid, $cid, $id, $valid);
            $pdo->commit();
            self::audit('acc.voucher.update', 'acc_vouchers', $id, 'ویرایش پیش‌نویس سند حسابداری', ['debit' => $debit, 'credit' => $credit]);

            return ['id' => $id, 'voucher_no' => $no, 'status' => 'draft', 'total_debit' => $debit, 'total_credit' => $credit];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function deleteDraft(int $wid, int $cid, int $uid, int $id): void
    {
        Tenant::requirePermission('accounting.vouchers.manage');
        $st = pdo()->prepare('SELECT status FROM acc_vouchers WHERE id=? AND workspace_id=? AND company_id=? LIMIT 1');
        $st->execute([$id, $wid, $cid]);
        $status = $st->fetchColumn();
        if ($status === false) {
            throw new RuntimeException('سند حسابداری پیدا نشد.');
        }
        if ($status !== 'draft') {
            throw new RuntimeException('فقط پیش‌نویس سند حسابداری قابل حذف است.');
        }
        $pdo = pdo();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('DELETE FROM acc_voucher_lines WHERE workspace_id=? AND voucher_id=?')->execute([$wid, $id]);
            $pdo->prepare("DELETE FROM acc_vouchers WHERE id=? AND workspace_id=? AND company_id=? AND status='draft'")->execute([$id, $wid, $cid]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        self::audit('acc.voucher.delete', 'acc_vouchers', $id, 'حذف پیش‌نویس سند حسابداری');
    }

    /**
     * Promote a balanced draft to final. Same balance rule as save(); still no fiscal stamp,
     * matching the root form which can insert status=final in one step.
     */
    public static function postDraft(int $wid, int $cid, int $uid, int $id): array
    {
        Tenant::requirePermission('accounting.vouchers.manage');
        $db = pdo();
        $db->beginTransaction();
        try {
            $st = $db->prepare('SELECT * FROM acc_vouchers WHERE id=? AND workspace_id=? AND company_id=? LIMIT 1 FOR UPDATE');
            $st->execute([$id, $wid, $cid]);
            $row = $st->fetch();
            if (!$row) {
                throw new RuntimeException('سند حسابداری پیدا نشد.');
            }
            if ((string) $row['status'] === 'final') {
                $db->commit();

                return ['id' => $id, 'status' => 'final', 'voucher_id' => $id, 'existing' => true];
            }
            if ((string) $row['status'] !== 'draft') {
                throw new RuntimeException('فقط پیش‌نویس سند حسابداری قابل ثبت قطعی است.');
            }
            $lq = $db->prepare('SELECT debit,credit FROM acc_voucher_lines WHERE workspace_id=? AND voucher_id=?');
            $lq->execute([$wid, $id]);
            $debit = 0.0;
            $credit = 0.0;
            $count = 0;
            foreach ($lq->fetchAll() as $line) {
                $debit += (float) $line['debit'];
                $credit += (float) $line['credit'];
                $count++;
            }
            if ($count < 1) {
                throw new RuntimeException('آرتیکل معتبر وجود ندارد.');
            }
            if (abs($debit - $credit) > 0.01 && self::settingValue($wid, $cid, 'voucher_balance_control', 'error') === 'error') {
                throw new RuntimeException('سند حسابداری بالانس نیست.');
            }
            $up = $db->prepare("UPDATE acc_vouchers SET status='final',updated_at=NOW() WHERE id=? AND workspace_id=? AND company_id=? AND status='draft'");
            $up->execute([$id, $wid, $cid]);
            if ($up->rowCount() !== 1) {
                throw new RuntimeException('وضعیت سند هم‌زمان تغییر کرده است.');
            }
            $db->commit();
            self::audit('acc.voucher.post', 'acc_vouchers', $id, 'ثبت قطعی سند حسابداری');

            return ['id' => $id, 'status' => 'final', 'voucher_id' => $id, 'existing' => false];
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    public static function nextNumber(int $wid, int $cid): string
    {
        $st = pdo()->prepare('SELECT COUNT(*)+1 FROM acc_vouchers WHERE workspace_id=? AND company_id=?');
        $st->execute([$wid, $cid]);

        return 'JV-'.str_pad((string) $st->fetchColumn(), 6, '0', STR_PAD_LEFT);
    }

    /**
     * @return array{0:string,1:string,2:string,3:string,4:float,5:float,6:list<array{0:array,1:float,2:float}>}
     */
    private static function prepare(int $wid, int $cid, array $input): array
    {
        $no = trim((string) ($input['voucher_no'] ?? ''));
        $date = AccountingRepository::date((string) ($input['voucher_date'] ?? ''));
        $lines = $input['lines'] ?? [];
        if (!$no || !$date || !is_array($lines) || !$lines) {
            throw new RuntimeException('شماره، تاریخ و آرتیکل‌ها الزامی است.');
        }
        $debit = 0.0;
        $credit = 0.0;
        $valid = [];
        foreach ($lines as $l) {
            if (!is_array($l)) {
                continue;
            }
            $acc = (int) ($l['account_id'] ?? 0);
            $d = max(0, (float) ($l['debit'] ?? 0));
            $c = max(0, (float) ($l['credit'] ?? 0));
            if (!$acc || ($d == 0 && $c == 0) || ($d > 0 && $c > 0)) {
                continue;
            }
            if (!self::owns($wid, $cid, 'acc_accounts', $acc)) {
                throw new RuntimeException('حساب انتخاب‌شده متعلق به شرکت فعال نیست.');
            }
            $debit += $d;
            $credit += $c;
            $valid[] = [$l, $d, $c];
        }
        if (!$valid) {
            throw new RuntimeException('آرتیکل معتبر وجود ندارد.');
        }
        if (abs($debit - $credit) > 0.01 && self::settingValue($wid, $cid, 'voucher_balance_control', 'error') === 'error') {
            throw new RuntimeException('سند حسابداری بالانس نیست.');
        }

        return [
            $no,
            $date,
            trim((string) ($input['voucher_type'] ?? 'general')),
            trim((string) ($input['description'] ?? '')),
            $debit,
            $credit,
            $valid,
        ];
    }

    /**
     * @param list<array{0:array,1:float,2:float}> $valid
     */
    private static function insertLines(PDO $pdo, int $wid, int $cid, int $id, array $valid): void
    {
        $ins = $pdo->prepare('INSERT INTO acc_voucher_lines (workspace_id,voucher_id,line_no,account_id,party_id,cost_center_id,project_id,description,debit,credit,created_at) VALUES (?,?,?,?,?,?,?,?,?,?,NOW())');
        $n = 1;
        foreach ($valid as [$l, $d, $c]) {
            $party = self::scopedId($wid, $cid, 'acc_parties', $l['party_id'] ?? 0);
            $cc = self::scopedId($wid, $cid, 'acc_cost_centers', $l['cost_center_id'] ?? 0);
            $project = self::scopedId($wid, $cid, 'acc_projects', $l['project_id'] ?? 0);
            $ins->execute([$wid, $id, $n++, (int) $l['account_id'], $party, $cc, $project, trim((string) ($l['description'] ?? '')), $d, $c]);
        }
    }

    private static function owns(int $wid, int $cid, string $table, int $id): bool
    {
        $allowed = ['acc_accounts', 'acc_parties', 'acc_cost_centers', 'acc_projects'];
        if ($id <= 0 || !in_array($table, $allowed, true)) {
            return false;
        }
        $st = pdo()->prepare("SELECT 1 FROM `$table` WHERE id=? AND workspace_id=? AND company_id=? LIMIT 1");
        $st->execute([$id, $wid, $cid]);

        return (bool) $st->fetchColumn();
    }

    private static function scopedId(int $wid, int $cid, string $table, $value): ?int
    {
        $id = (int) $value;
        if ($id <= 0) {
            return null;
        }
        if (!self::owns($wid, $cid, $table, $id)) {
            throw new RuntimeException('شناسه انتخاب‌شده متعلق به شرکت یا محیط کاری فعال نیست.');
        }

        return $id;
    }

    private static function settingValue(int $wid, int $cid, string $key, string $default = ''): string
    {
        $st = pdo()->prepare('SELECT value_text FROM acc_module_settings WHERE workspace_id=? AND company_id=? AND setting_key=? LIMIT 1');
        $st->execute([$wid, $cid, $key]);
        $v = $st->fetchColumn();

        return $v === false ? $default : (string) $v;
    }

    private static function audit(string $action, string $entity, int $id, string $summary, array $meta = []): void
    {
        if (class_exists('AccountingRepository')) {
            AccountingRepository::clear();
        }
        Audit::log($action, $entity, $id, $summary, null, null, $meta);
    }
}
