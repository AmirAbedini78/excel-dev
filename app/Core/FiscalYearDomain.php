<?php
/**
 * Fiscal-year close extracted from AccountingIndustrialModule::closeFiscal.
 * Self-contained: open year, no draft vouchers in range, then status=closed.
 */
final class FiscalYearDomain
{
    public static function close(int $wid, int $cid, int $uid, int $id): array
    {
        Tenant::requirePermission('accounting.settings.manage');
        $st = pdo()->prepare("SELECT start_date,end_date,status FROM acc_fiscal_years WHERE id=? AND workspace_id=? AND company_id=? LIMIT 1");
        $st->execute([$id, $wid, $cid]);
        $fy = $st->fetch();
        if (!$fy || (string) $fy['status'] !== 'open') {
            throw new RuntimeException('سال مالی باز پیدا نشد.');
        }
        $st = pdo()->prepare("SELECT COUNT(*) FROM acc_vouchers WHERE workspace_id=? AND company_id=? AND voucher_date BETWEEN ? AND ? AND status='draft'");
        $st->execute([$wid, $cid, $fy['start_date'], $fy['end_date']]);
        if ((int) $st->fetchColumn() > 0) {
            throw new RuntimeException('اسناد موقت این دوره را تعیین تکلیف کنید.');
        }
        pdo()->prepare("UPDATE acc_fiscal_years SET status='closed',is_active=0,updated_at=NOW() WHERE id=? AND workspace_id=? AND company_id=?")
            ->execute([$id, $wid, $cid]);
        if (class_exists('AccountingRepository')) {
            AccountingRepository::clear();
        }
        Audit::log('acc.fiscal.close', 'acc_fiscal_years', $id, 'بستن سال مالی');

        return ['id' => $id, 'status' => 'closed'];
    }
}
