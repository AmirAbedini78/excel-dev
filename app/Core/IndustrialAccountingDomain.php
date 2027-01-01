<?php
/**
 * Industrial accounting BOM and production-order writers.
 * Extracted from AccountingIndustrialModule so the root UI and the shell share one writer.
 * These tables are not the manufacturing SoR (`erp_production_boms`, `erp_mf_production_orders`).
 * saveBom / saveProductionOrder keep the root insert contract, including skipped empty BOM lines.
 */
final class IndustrialAccountingDomain
{
    public static function saveBom(int $wid, int $cid, int $uid, array $input): array
    {
        Tenant::requirePermission('accounting.production.manage');
        if ($cid < 1) {
            throw new RuntimeException('شرکت فعال انتخاب نشده است.');
        }
        $lines = $input['lines'] ?? [];
        $code = trim((string) ($input['code'] ?? ''));
        $name = trim((string) ($input['name'] ?? ''));
        $product = (int) ($input['product_item_id'] ?? 0);
        if (!$code || !$name || !$product || !is_array($lines) || !$lines) {
            throw new RuntimeException('اطلاعات BOM کامل نیست.');
        }
        if (!self::owns($wid, $cid, 'acc_items', $product)) {
            throw new RuntimeException('محصول متعلق به شرکت فعال نیست.');
        }
        $pdo = pdo();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('INSERT INTO acc_boms (workspace_id,company_id,product_item_id,code,name,version_no,output_qty,active,created_at,updated_at) VALUES (?,?,?,?,?,?,?,1,NOW(),NOW())')
                ->execute([$wid, $cid, $product, $code, $name, trim((string) ($input['version_no'] ?? '')), max(.0001, (float) ($input['output_qty'] ?? 1))]);
            $id = (int) $pdo->lastInsertId();
            $ins = $pdo->prepare('INSERT INTO acc_bom_lines (workspace_id,bom_id,material_item_id,unit_id,quantity,waste_percent,stage_no,created_at) VALUES (?,?,?,?,?,?,?,NOW())');
            foreach ($lines as $l) {
                if (!is_array($l)) {
                    continue;
                }
                $item = (int) ($l['material_item_id'] ?? 0);
                $qty = (float) ($l['quantity'] ?? 0);
                if (!$item || $qty <= 0) {
                    continue;
                }
                if (!self::owns($wid, $cid, 'acc_items', $item)) {
                    throw new RuntimeException('ماده اولیه متعلق به شرکت فعال نیست.');
                }
                $ins->execute([$wid, $id, $item, (int) ($l['unit_id'] ?? 0) ?: null, $qty, max(0, (float) ($l['waste_percent'] ?? 0)), max(1, (int) ($l['stage_no'] ?? 1))]);
            }
            $pdo->commit();
            self::audit('acc.bom.create', 'acc_boms', $id, 'ایجاد فرمول ساخت');

            return ['id' => $id, 'code' => $code, 'name' => $name, 'product_item_id' => $product];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function saveProductionOrder(int $wid, int $cid, int $uid, array $input): array
    {
        Tenant::requirePermission('accounting.production.manage');
        if ($cid < 1) {
            throw new RuntimeException('شرکت فعال انتخاب نشده است.');
        }
        $no = trim((string) ($input['order_no'] ?? ''));
        $product = (int) ($input['product_item_id'] ?? 0);
        if (!$no || !$product) {
            throw new RuntimeException('شماره دستور و محصول الزامی است.');
        }
        if (!self::owns($wid, $cid, 'acc_items', $product)) {
            throw new RuntimeException('محصول متعلق به شرکت فعال نیست.');
        }
        $bom = self::scopedId($wid, $cid, 'acc_boms', $input['bom_id'] ?? 0);
        $rawWarehouse = self::scopedId($wid, $cid, 'acc_warehouses', $input['raw_warehouse_id'] ?? 0);
        $finishedWarehouse = self::scopedId($wid, $cid, 'acc_warehouses', $input['finished_warehouse_id'] ?? 0);
        $costCenter = self::scopedId($wid, $cid, 'acc_cost_centers', $input['cost_center_id'] ?? 0);
        $project = self::scopedId($wid, $cid, 'acc_projects', $input['project_id'] ?? 0);
        $costs = ['material_cost', 'labor_cost', 'overhead_cost', 'subcontract_cost', 'scrap_cost'];
        $v = [];
        $total = 0;
        foreach ($costs as $k) {
            $v[$k] = max(0, (float) ($input[$k] ?? 0));
            $total += $v[$k];
        }
        pdo()->prepare('INSERT INTO acc_production_orders (workspace_id,company_id,order_no,product_item_id,bom_id,planned_qty,actual_qty,raw_warehouse_id,finished_warehouse_id,cost_center_id,project_id,start_date,end_date,status,material_cost,labor_cost,overhead_cost,subcontract_cost,scrap_cost,actual_total_cost,created_by,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW(),NOW())')
            ->execute([
                $wid, $cid, $no, $product, $bom,
                (float) ($input['planned_qty'] ?? 0), (float) ($input['actual_qty'] ?? 0),
                $rawWarehouse, $finishedWarehouse, $costCenter, $project,
                AccountingRepository::date($input['start_date'] ?? ''), AccountingRepository::date($input['end_date'] ?? ''),
                trim((string) ($input['status'] ?? 'planned')),
                $v['material_cost'], $v['labor_cost'], $v['overhead_cost'], $v['subcontract_cost'], $v['scrap_cost'],
                $total, $uid,
            ]);
        $id = (int) pdo()->lastInsertId();
        self::audit('acc.production.create', 'acc_production_orders', $id, 'ایجاد دستور تولید', ['actual_total_cost' => $total]);

        return ['id' => $id, 'order_no' => $no, 'status' => trim((string) ($input['status'] ?? 'planned')), 'actual_total_cost' => $total];
    }

    private static function owns(int $wid, int $cid, string $table, int $id): bool
    {
        $allowed = ['acc_items', 'acc_boms', 'acc_warehouses', 'acc_cost_centers', 'acc_projects'];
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

    private static function audit(string $action, string $entity, int $id, string $summary, array $meta = []): void
    {
        if (class_exists('AccountingRepository')) {
            AccountingRepository::clear();
        }
        Audit::log($action, $entity, $id, $summary, null, null, $meta);
    }
}
