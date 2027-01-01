<?php
/**
 * Company-scoped accounting reports extracted from AccountingIndustrialModule::reports.
 * Read-only. No legal or tax rates are invented.
 */
final class AccountingReportsDomain
{
    /**
     * Purchase totals grouped by party for the active company.
     *
     * @return list<array{party_id:int,name:string,doc_count:int,total:float}>
     */
    public static function purchaseByParty(int $wid, int $cid): array
    {
        if (! Tenant::can('accounting.reports.view')) {
            throw new RuntimeException('permission_denied');
        }
        if ($wid < 1 || $cid < 1 || Tenant::id() !== $wid) {
            throw new RuntimeException('scope_required');
        }
        $st = pdo()->prepare('SELECT 1 FROM companies WHERE workspace_id=? AND id=? AND active=1 LIMIT 1');
        $st->execute([$wid, $cid]);
        if (! $st->fetchColumn()) {
            throw new RuntimeException('scope_required');
        }
        $q = pdo()->prepare(
            'SELECT d.party_id, p.name, COUNT(d.id) doc_count, COALESCE(SUM(d.net_total),0) total
             FROM acc_purchase_docs d
             LEFT JOIN acc_parties p ON p.id=d.party_id AND p.workspace_id=d.workspace_id AND p.company_id=d.company_id
             WHERE d.workspace_id=? AND d.company_id=?
             GROUP BY d.party_id, p.name
             ORDER BY total DESC
             LIMIT 50'
        );
        $q->execute([$wid, $cid]);
        $rows = [];
        foreach ($q->fetchAll() as $row) {
            $rows[] = [
                'party_id' => (int) ($row['party_id'] ?? 0),
                'name' => trim((string) ($row['name'] ?? '')) !== '' ? (string) $row['name'] : 'بدون طرف حساب',
                'doc_count' => (int) $row['doc_count'],
                'total' => (float) $row['total'],
            ];
        }

        return $rows;
    }
}
