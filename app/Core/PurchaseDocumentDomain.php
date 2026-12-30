<?php
/**
 * Purchase document draft deletion extracted from AccountingIndustrialModule::deletePurchase.
 * Only draft rows without a posted inventory receipt or P2P vendor-bill link may be removed.
 */
final class PurchaseDocumentDomain
{
    public const TYPES = [
        'purchase_preinvoice_goods',
        'purchase_contract_goods',
        'purchase_order_goods',
        'purchase_invoice_goods',
        'purchase_return_goods',
        'purchase_preinvoice_service',
        'purchase_contract_service',
        'purchase_order_service',
        'purchase_invoice_service',
        'purchase_return_service',
    ];

    public static function deleteDraft(int $wid, int $cid, int $uid, int $id): void
    {
        Tenant::requirePermission('accounting.purchase.manage');
        if ($wid < 1 || $cid < 1 || $uid < 1 || $id < 1) {
            throw new RuntimeException('شناسه نامعتبر است.');
        }
        $pdo = pdo();
        $pdo->beginTransaction();
        try {
            $chk = $pdo->prepare('SELECT id,workflow_status FROM acc_purchase_docs WHERE id=? AND workspace_id=? AND company_id=? FOR UPDATE');
            $chk->execute([$id, $wid, $cid]);
            $doc = $chk->fetch();
            if (!$doc) {
                throw new RuntimeException('سند خرید متعلق به شرکت فعال نیست یا وجود ندارد.');
            }
            if ($doc['workflow_status'] !== 'draft') {
                throw new RuntimeException('برای حفظ سابقه خرید فقط سند موقت قابل حذف است.');
            }
            $q = $pdo->prepare("SELECT 1 FROM acc_inventory_receipts WHERE workspace_id=? AND company_id=? AND purchase_doc_id=? AND status='posted' LIMIT 1");
            $q->execute([$wid, $cid, $id]);
            if ($q->fetchColumn()) {
                throw new RuntimeException('سند دارای رسید قطعی انبار است و قابل حذف نیست.');
            }
            $q = $pdo->prepare('SELECT 1 FROM erp_p2p_vendor_bills WHERE workspace_id=? AND company_id=? AND (purchase_order_id=? OR canonical_doc_id=?) LIMIT 1');
            $q->execute([$wid, $cid, $id, $id]);
            if ($q->fetchColumn()) {
                throw new RuntimeException('سند دارای پیوند تطبیق خرید است و قابل حذف نیست.');
            }
            $pdo->prepare('DELETE FROM acc_purchase_lines WHERE workspace_id=? AND purchase_doc_id=?')->execute([$wid, $id]);
            $pdo->prepare("DELETE FROM acc_purchase_docs WHERE id=? AND workspace_id=? AND company_id=? AND workflow_status='draft'")->execute([$id, $wid, $cid]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        Audit::log('acc.purchase.delete', 'acc_purchase_docs', $id, 'حذف سند خرید موقت');
    }
}
