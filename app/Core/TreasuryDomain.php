<?php
/**
 * Treasury cycle writes for checks. Creation stays on AiToolRegistry / acc_save_check (open only).
 */
final class TreasuryDomain
{
    /** @var array<string, string> */
    public const CHECK_STATUS_LABELS = [
        'open' => 'باز',
        'received' => 'وصول',
        'paid' => 'پرداخت',
        'bounced' => 'برگشتی',
        'canceled' => 'باطل',
    ];

    /** @return list<string> */
    public static function allowedTargetStatuses(string $direction, string $currentStatus): array
    {
        if ($currentStatus !== 'open') {
            return [];
        }
        if ($direction === 'payable') {
            return ['paid', 'bounced', 'canceled'];
        }
        if ($direction === 'receivable') {
            return ['received', 'bounced', 'canceled'];
        }

        return [];
    }

    public static function transitionCheck(int $wid, int $cid, int $uid, int $checkId, string $targetStatus, string $notes = ''): array
    {
        self::assertCompany($wid, $cid);
        if ($uid < 1) {
            throw new RuntimeException('actor_invalid');
        }
        $targetStatus = trim($targetStatus);
        if (!isset(self::CHECK_STATUS_LABELS[$targetStatus])) {
            throw new RuntimeException('وضعیت چک نامعتبر است.');
        }
        $pdo = pdo();
        $owns = !$pdo->inTransaction();
        if ($owns) {
            $pdo->beginTransaction();
        }
        try {
            $st = $pdo->prepare('SELECT * FROM acc_checks WHERE id=? AND workspace_id=? AND company_id=? LIMIT 1 FOR UPDATE');
            $st->execute([$checkId, $wid, $cid]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                throw new RuntimeException('چک پیدا نشد.');
            }
            $current = (string) ($row['status'] ?? '');
            $direction = (string) ($row['direction'] ?? '');
            $allowed = self::allowedTargetStatuses($direction, $current);
            if (!in_array($targetStatus, $allowed, true)) {
                throw new RuntimeException('این گذار وضعیت چک مجاز نیست.');
            }
            $note = mb_substr(trim($notes), 0, 500);
            $pdo->prepare('UPDATE acc_checks SET status=?, notes=CASE WHEN ?<>"" THEN ? ELSE notes END, updated_at=NOW() WHERE id=? AND workspace_id=? AND company_id=?')
                ->execute([$targetStatus, $note, $note, $checkId, $wid, $cid]);
            Audit::logForWorkspace($wid, 'acc.check.transition', 'acc_checks', $checkId, 'تغییر وضعیت چک', ['status' => $current], ['status' => $targetStatus], ['direction' => $direction, 'company_id' => $cid]);
            if ($owns) {
                $pdo->commit();
            }

            return [
                'entity' => 'acc_checks',
                'id' => $checkId,
                'check_no' => (string) $row['check_no'],
                'direction' => $direction,
                'status' => $targetStatus,
                'from_status' => $current,
            ];
        } catch (Throwable $e) {
            if ($owns && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    private static function assertCompany(int $wid, int $cid): void
    {
        $st = pdo()->prepare('SELECT id FROM companies WHERE workspace_id=? AND id=? AND active=1 LIMIT 1');
        $st->execute([$wid, $cid]);
        if (!$st->fetchColumn()) {
            throw new RuntimeException('company_not_found');
        }
    }
}