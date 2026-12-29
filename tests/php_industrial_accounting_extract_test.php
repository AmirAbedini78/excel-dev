<?php
/**
 * Root-equivalent industrial BOM and production-order writers after extraction.
 * Runs only on the local exceldev_sor database and removes every tagged row.
 */
declare(strict_types=1);

$root = dirname(__DIR__);
require_once $root.'/app/Core/InProcessKernel.php';
InProcessKernel::boot($root);
$pdo = pdo();
if ((string) $pdo->query('SELECT DATABASE()')->fetchColumn() !== 'exceldev_sor') {
    fwrite(STDERR, "FAIL: extract test only runs on the local exceldev_sor database\n");
    exit(1);
}

function ix_fail(string $msg): void
{
    fwrite(STDERR, "FAIL: $msg\n");
    exit(1);
}

function ix_expect(string $needle, callable $fn): void
{
    try {
        $fn();
    } catch (Throwable $e) {
        if (!str_contains($e->getMessage(), $needle)) {
            ix_fail("expected '$needle' got ".$e->getMessage());
        }

        return;
    }
    ix_fail("expected failure containing '$needle'");
}

$tag = 'IXTEST'.strtoupper(bin2hex(random_bytes(3)));
$cid = 0;
$cleanup = static function () use ($pdo, &$cid): void {
    if ($cid < 1) {
        return;
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
    $pdo->exec('DELETE FROM acc_production_orders WHERE company_id='.(int) $cid);
    $pdo->exec('DELETE l FROM acc_bom_lines l JOIN acc_boms b ON b.id=l.bom_id WHERE b.company_id='.(int) $cid);
    $pdo->exec('DELETE FROM acc_boms WHERE company_id='.(int) $cid);
    foreach ($pdo->query('SELECT TABLE_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND COLUMN_NAME=\'company_id\'')->fetchAll(PDO::FETCH_COLUMN) as $table) {
        if ($table === 'companies') {
            continue;
        }
        $pdo->exec("DELETE FROM `$table` WHERE company_id=".(int) $cid);
    }
    $pdo->exec('DELETE FROM companies WHERE id='.(int) $cid);
    $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
};

try {
    $module = file_get_contents($root.'/app/Modules/AccountingIndustrialModule.php');
    if (!str_contains($module, 'IndustrialAccountingDomain::saveBom') || !str_contains($module, 'IndustrialAccountingDomain::saveProductionOrder')) {
        ix_fail('root industrial handlers no longer call the extracted domain');
    }
    if (str_contains($module, 'INSERT INTO acc_boms') || str_contains($module, 'INSERT INTO acc_production_orders')) {
        ix_fail('root industrial module still contains inline BOM or production-order SQL');
    }

    $pdo->prepare("INSERT INTO companies (name, workspace_id, active, company_type, created_at, updated_at) VALUES (?,1,1,'تولیدی',NOW(),NOW())")->execute([$tag]);
    $cid = (int) $pdo->lastInsertId();
    AccountingSchema::seedCompany(1, $cid);
    $pdo->prepare("INSERT INTO acc_items (workspace_id,company_id,code,name,item_type,active,created_at,updated_at) VALUES (1,?,?,'محصول','product',1,NOW(),NOW()), (1,?,?,'ماده','raw',1,NOW(),NOW())")
        ->execute([$cid, $tag.'P', $cid, $tag.'M']);
    $product = (int) $pdo->query("SELECT id FROM acc_items WHERE company_id=$cid AND code=".$pdo->quote($tag.'P'))->fetchColumn();
    $material = (int) $pdo->query("SELECT id FROM acc_items WHERE company_id=$cid AND code=".$pdo->quote($tag.'M'))->fetchColumn();
    $permissions = array_column($pdo->query("SELECT p.permission_key FROM workspace_members m JOIN workspace_role_permissions rp ON rp.role_id=m.role_id JOIN workspace_permissions p ON p.id=rp.permission_id WHERE m.workspace_id=1 AND m.user_id=1")->fetchAll(), 'permission_key');
    InProcessKernel::useScope(['workspace_id' => 1, 'company_id' => $cid, 'excel_user_id' => 1, 'erpsmart_user_id' => 1, 'permissions' => $permissions]);

    ix_expect('اطلاعات BOM کامل نیست', static fn () => IndustrialAccountingDomain::saveBom(1, $cid, 1, [
        'code' => $tag, 'name' => $tag, 'product_item_id' => $product, 'lines' => [],
    ]));
    $bom = IndustrialAccountingDomain::saveBom(1, $cid, 1, [
        'code' => $tag, 'name' => "$tag bom", 'product_item_id' => $product, 'version_no' => '1', 'output_qty' => 2,
        'lines' => [
            ['material_item_id' => $material, 'quantity' => 3, 'waste_percent' => 5, 'stage_no' => 1],
            ['material_item_id' => 0, 'quantity' => 1],
        ],
    ]);
    $bomId = (int) $bom['id'];
    if ((int) $pdo->query("SELECT COUNT(*) FROM acc_bom_lines WHERE bom_id=$bomId")->fetchColumn() !== 1) {
        ix_fail('extracted saveBom did not keep the root skip-empty-line rule');
    }
    if ((float) $pdo->query("SELECT output_qty FROM acc_boms WHERE id=$bomId")->fetchColumn() !== 2.0) {
        ix_fail('extracted saveBom did not store output_qty');
    }

    ix_expect('شماره دستور و محصول الزامی است', static fn () => IndustrialAccountingDomain::saveProductionOrder(1, $cid, 1, [
        'order_no' => '', 'product_item_id' => $product,
    ]));
    $order = IndustrialAccountingDomain::saveProductionOrder(1, $cid, 1, [
        'order_no' => $tag, 'product_item_id' => $product, 'bom_id' => $bomId,
        'planned_qty' => 4, 'actual_qty' => 2, 'status' => 'planned',
        'material_cost' => 10, 'labor_cost' => 5, 'overhead_cost' => 2, 'subcontract_cost' => 1, 'scrap_cost' => 2,
    ]);
    $orderId = (int) $order['id'];
    $row = $pdo->query("SELECT status, actual_total_cost, bom_id FROM acc_production_orders WHERE id=$orderId")->fetch();
    if (($row['status'] ?? '') !== 'planned' || (float) ($row['actual_total_cost'] ?? 0) !== 20.0 || (int) ($row['bom_id'] ?? 0) !== $bomId) {
        ix_fail('extracted saveProductionOrder did not keep root cost total or status');
    }
    if ((int) $pdo->query("SELECT COUNT(*) FROM acc_stock_movements WHERE company_id=$cid")->fetchColumn() !== 0) {
        ix_fail('industrial order create moved stock');
    }

    InProcessKernel::useScope(['workspace_id' => 1, 'company_id' => $cid, 'excel_user_id' => 1, 'erpsmart_user_id' => 1, 'permissions' => ['accounting.production.view']]);
    ix_expect('دسترسی لازم برای این عملیات را ندارید.', static fn () => IndustrialAccountingDomain::saveBom(1, $cid, 1, [
        'code' => $tag.'X', 'name' => $tag, 'product_item_id' => $product,
        'lines' => [['material_item_id' => $material, 'quantity' => 1]],
    ]));
} catch (Throwable $e) {
    $cleanup();
    InProcessKernel::clearScope();
    ix_fail($e->getMessage().' @ '.$e->getFile().':'.$e->getLine());
}
$cleanup();
InProcessKernel::clearScope();
if ((int) $pdo->query("SELECT COUNT(*) FROM companies WHERE name LIKE 'IXTEST%'")->fetchColumn() !== 0) {
    ix_fail('fixture company was not removed');
}
echo "INDUSTRIAL ACCOUNTING EXTRACT TEST: PASS\n";
