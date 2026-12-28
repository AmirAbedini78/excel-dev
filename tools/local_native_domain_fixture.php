<?php
/**
 * Explicit local-only fixture for the native ErpSmart domain pages.
 * Never invoked by a request. Requires SHELL_LOCAL_FIXTURE=1 and the local exceldev_sor database.
 * Rows are drafts tagged LOCALFX. No voucher, stock movement, or cash row is written.
 *
 *   SHELL_LOCAL_FIXTURE=1 php tools/local_native_domain_fixture.php add <erpsmart_user_id>
 *   SHELL_LOCAL_FIXTURE=1 php tools/local_native_domain_fixture.php remove <erpsmart_user_id>
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli' || getenv('SHELL_LOCAL_FIXTURE') !== '1') {
    fwrite(STDERR, "Refusing: set SHELL_LOCAL_FIXTURE=1 and run from CLI.\n");
    exit(1);
}

$mode = $argv[1] ?? '';
$userId = (int) ($argv[2] ?? 0);
if (! in_array($mode, ['add', 'remove'], true) || $userId < 1) {
    fwrite(STDERR, "Usage: php tools/local_native_domain_fixture.php add|remove <erpsmart_user_id>\n");
    exit(1);
}

$root = dirname(__DIR__);
require_once $root.'/app/Core/InProcessKernel.php';
InProcessKernel::boot($root);
$pdo = pdo();
if ((string) $pdo->query('SELECT DATABASE()')->fetchColumn() !== 'exceldev_sor') {
    fwrite(STDERR, "Refusing: only the local exceldev_sor database is allowed.\n");
    exit(1);
}

$bindings = array_values(array_filter(ShellActorMap::listFor($pdo, $userId), static fn (array $b): bool => ! empty($b['usable'])));
if (count($bindings) !== 1) {
    fwrite(STDERR, "Refusing: exactly one usable actor binding is required.\n");
    exit(1);
}
$wid = (int) $bindings[0]['workspace_id'];
$cid = (int) $bindings[0]['company_id'];
$uid = (int) $bindings[0]['excel_user_id'];
$now = date('Y-m-d H:i:s');
$today = date('Y-m-d');
$tag = 'LOCALFX';

$one = static function (string $sql, array $args) use ($pdo) {
    $st = $pdo->prepare($sql);
    $st->execute($args);

    return $st->fetchColumn() ?: null;
};
$run = static function (string $sql, array $args) use ($pdo): void {
    $pdo->prepare($sql)->execute($args);
};
$insert = static function (string $table, array $row) use ($pdo): int {
    $cols = array_keys($row);
    $sql = "INSERT INTO `$table` (`".implode('`,`', $cols).'`) VALUES ('.implode(',', array_fill(0, count($cols), '?')).')';
    $pdo->prepare($sql)->execute(array_values($row));

    return (int) $pdo->lastInsertId();
};

$find = static fn (string $table, string $col, string $value) => $one(
    "SELECT id FROM `$table` WHERE workspace_id=? AND company_id=? AND `$col`=? LIMIT 1",
    [$wid, $cid, $value]
);

$remove = static function () use ($find, $run, $wid, $cid, $uid, $tag): void {
    $tree = [
        ['acc_boms', 'code', "$tag-BOM", [['acc_bom_lines', 'bom_id']]],
        ['erp_mf_production_orders', 'order_no', "$tag-MO", [['erp_mf_order_bom_snapshot', 'production_order_id']]],
        ['erp_production_boms', 'code', "$tag-PBOM", [['erp_production_bom_lines', 'bom_id'], ['erp_production_plans', 'bom_id']]],
        ['acc_trade_cases', 'case_no', "$tag-TC", [['acc_trade_shipments', 'trade_case_id'], ['acc_trade_costs', 'trade_case_id'], ['acc_trade_milestones', 'trade_case_id']]],
        ['acc_purchase_docs', 'document_no', "$tag-PO", [['acc_purchase_lines', 'purchase_doc_id']]],
        ['erp_workflow_cases', 'code', "$tag-WC", [['erp_workflow_events', 'case_id']]],
        ['erp_workflow_definitions', 'code', "$tag-WF", [['erp_workflow_steps', 'definition_id']]],
        ['crm_opportunities', 'opportunity_no', "$tag-OPP", []],
        ['acc_payroll_runs', 'period_key', $tag, [['acc_payroll_lines', 'payroll_run_id']]],
        ['acc_employees', 'personnel_no', "$tag-E1", []],
        ['acc_fixed_assets', 'asset_no', "$tag-FA", [['acc_asset_events', 'asset_id']]],
        ['ai_rag_sources', 'source_key', "$tag-rag", []],
    ];
    foreach ($tree as [$table, $col, $value, $children]) {
        $id = $find($table, $col, $value);
        if (! $id) {
            continue;
        }
        foreach ($children as [$child, $fk]) {
            $run("DELETE FROM `$child` WHERE workspace_id=? AND `$fk`=?", [$wid, $id]);
        }
        $run("DELETE FROM `$table` WHERE id=? AND workspace_id=? AND company_id=?", [$id, $wid, $cid]);
    }
    $run('DELETE FROM acc_sales_lines WHERE workspace_id=? AND description=?', [$wid, "$tag sales line"]);
    $run('DELETE FROM ai_jobs WHERE workspace_id=? AND requested_by=? AND job_type=?', [$wid, $uid, 'localfx']);
    $run('DELETE FROM ai_conversations WHERE workspace_id=? AND user_id=? AND title=?', [$wid, $uid, "$tag گفتگوی نمونه"]);
};

$pdo->beginTransaction();
try {
    $remove();
    $ids = [];
    if ($mode === 'add') {
        $item = (int) $one('SELECT id FROM acc_items WHERE workspace_id=? AND company_id=? ORDER BY id LIMIT 1', [$wid, $cid]);
        $party = (int) $one('SELECT id FROM acc_parties WHERE workspace_id=? AND company_id=? ORDER BY id DESC LIMIT 1', [$wid, $cid]);
        $wh = (int) $one('SELECT id FROM acc_warehouses WHERE workspace_id=? AND company_id=? ORDER BY id LIMIT 1', [$wid, $cid]);
        $sales = (int) $one("SELECT id FROM acc_sales_docs WHERE workspace_id=? AND company_id=? AND workflow_status='draft' ORDER BY id LIMIT 1", [$wid, $cid]);
        if (! $item || ! $party || ! $wh) {
            throw new RuntimeException('Local item, party and warehouse are required.');
        }
        $c = ['workspace_id' => $wid, 'company_id' => $cid];
        $ts = ['created_at' => $now, 'updated_at' => $now];

        $ids['acc_bom'] = $insert('acc_boms', $c + ['product_item_id' => $item, 'code' => "$tag-BOM", 'name' => 'فرمول نمونه محلی', 'version_no' => '1'] + $ts);
        $insert('acc_bom_lines', ['workspace_id' => $wid, 'bom_id' => $ids['acc_bom'], 'material_item_id' => $item, 'quantity' => 2, 'created_at' => $now]);

        $ids['production_bom'] = $insert('erp_production_boms', $c + ['code' => "$tag-PBOM", 'output_item_id' => $item, 'output_qty' => 1, 'created_by' => $uid, 'created_at' => $now]);
        $insert('erp_production_bom_lines', $c + ['bom_id' => $ids['production_bom'], 'line_no' => 1, 'component_item_id' => $item, 'quantity_per' => 2]);
        $insert('erp_production_plans', $c + ['bom_id' => $ids['production_bom'], 'warehouse_id' => $wh, 'planned_qty' => 5, 'target_date' => $today, 'created_by' => $uid, 'created_at' => $now]);
        $ids['mf_order'] = $insert('erp_mf_production_orders', $c + ['order_no' => "$tag-MO", 'bom_id' => $ids['production_bom'], 'bom_code' => "$tag-PBOM", 'bom_revision' => 1, 'output_item_id' => $item, 'output_qty_bom' => 1, 'planned_qty' => 5, 'raw_warehouse_id' => $wh, 'fg_warehouse_id' => $wh, 'created_by' => $uid] + $ts);
        $insert('erp_mf_order_bom_snapshot', $c + ['production_order_id' => $ids['mf_order'], 'line_no' => 1, 'component_item_id' => $item, 'quantity_per' => 2, 'required_qty' => 10]);

        $ids['purchase_doc'] = $insert('acc_purchase_docs', $c + ['doc_type' => 'purchase_order_goods', 'document_no' => "$tag-PO", 'document_date' => $today, 'party_id' => $party, 'net_total' => 1000, 'created_by' => $uid] + $ts);
        $insert('acc_purchase_lines', ['workspace_id' => $wid, 'purchase_doc_id' => $ids['purchase_doc'], 'line_no' => 1, 'item_id' => $item, 'description' => 'سطر خرید نمونه', 'quantity' => 10, 'unit_price' => 100, 'line_total' => 1000, 'created_at' => $now]);

        $ids['trade_case'] = $insert('acc_trade_cases', $c + ['case_no' => "$tag-TC", 'purchase_doc_id' => $ids['purchase_doc'], 'supplier_id' => $party, 'incoterm' => 'FOB', 'created_by' => $uid] + $ts);
        $insert('acc_trade_shipments', $c + ['trade_case_id' => $ids['trade_case'], 'shipment_no' => "$tag-SH", 'mode' => 'sea', 'eta' => $today, 'created_by' => $uid] + $ts);
        $insert('acc_trade_costs', $c + ['trade_case_id' => $ids['trade_case'], 'cost_type' => 'freight', 'basis' => 'estimated', 'amount' => 100, 'amount_irr' => 100, 'created_by' => $uid] + $ts);
        $insert('acc_trade_milestones', $c + ['trade_case_id' => $ids['trade_case'], 'milestone_type' => 'booking', 'planned_date' => $today, 'created_by' => $uid] + $ts);

        $ids['workflow_definition'] = $insert('erp_workflow_definitions', $c + ['code' => "$tag-WF", 'title' => 'فرآیند نمونه محلی', 'category' => 'general', 'created_by' => $uid] + $ts);
        $insert('erp_workflow_steps', $c + ['definition_id' => $ids['workflow_definition'], 'step_no' => 1, 'title' => 'بررسی', 'created_at' => $now]);
        $ids['workflow_case'] = $insert('erp_workflow_cases', $c + ['definition_id' => $ids['workflow_definition'], 'code' => "$tag-WC", 'title' => 'پرونده نمونه محلی', 'opened_by' => $uid] + $ts);
        $insert('erp_workflow_events', $c + ['case_id' => $ids['workflow_case'], 'step_no' => 1, 'action_key' => hash('sha256', $tag), 'actor_id' => $uid, 'action' => 'open', 'previous_status' => 'none', 'next_status' => 'open', 'created_at' => $now]);

        $ids['crm_opportunity'] = $insert('crm_opportunities', $c + ['opportunity_no' => "$tag-OPP", 'party_id' => $party, 'title' => 'فرصت نمونه محلی', 'created_by' => $uid] + $ts);

        $ids['employee'] = $insert('acc_employees', $c + ['personnel_no' => "$tag-E1", 'first_name' => 'کارمند', 'last_name' => 'نمونه'] + $ts);
        $ids['payroll_run'] = $insert('acc_payroll_runs', $c + ['period_key' => $tag, 'title' => 'دوره نمونه محلی', 'created_by' => $uid] + $ts);
        $insert('acc_payroll_lines', ['workspace_id' => $wid, 'payroll_run_id' => $ids['payroll_run'], 'employee_id' => $ids['employee'], 'work_days' => 1, 'created_at' => $now]);
        $ids['fixed_asset'] = $insert('acc_fixed_assets', $c + ['asset_no' => "$tag-FA", 'title' => 'دارایی نمونه محلی', 'acquisition_date' => $today] + $ts);
        $insert('acc_asset_events', $c + ['asset_id' => $ids['fixed_asset'], 'event_type' => 'note', 'event_date' => $today, 'created_by' => $uid, 'created_at' => $now]);

        $ids['ai_conversation'] = $insert('ai_conversations', $c + ['user_id' => $uid, 'title' => "$tag گفتگوی نمونه"] + $ts);
        $ids['ai_job'] = $insert('ai_jobs', $c + ['conversation_id' => $ids['ai_conversation'], 'requested_by' => $uid, 'job_type' => 'localfx', 'prompt' => 'local fixture', 'status' => 'cancelled'] + $ts);
        $ids['ai_rag_source'] = $insert('ai_rag_sources', $c + ['source_type' => 'local', 'source_key' => "$tag-rag", 'title' => 'منبع نمونه محلی', 'status' => 'archived'] + $ts);

        if ($sales) {
            $insert('acc_sales_lines', ['workspace_id' => $wid, 'sales_doc_id' => $sales, 'line_no' => 999, 'item_id' => $item, 'description' => "$tag sales line", 'quantity' => 1, 'created_at' => $now]);
            $ids['sales_doc'] = $sales;
        }
    }
    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, 'Fixture failed: '.$e->getMessage()."\n");
    exit(1);
}

echo json_encode(['ok' => true, 'mode' => $mode, 'ids' => $ids], JSON_UNESCAPED_UNICODE), PHP_EOL;
