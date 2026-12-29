<?php
/**
 * Explicit local-only parties rows for native-list pagination QA.
 * Never invoked by a request. Requires SHELL_LOCAL_FIXTURE=1 and exceldev_sor.
 * Does not modify seed parties C-100 or S-200.
 *
 *   SHELL_LOCAL_FIXTURE=1 php tools/local_parties_pagination_fixture.php add
 *   SHELL_LOCAL_FIXTURE=1 php tools/local_parties_pagination_fixture.php remove
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli' || getenv('SHELL_LOCAL_FIXTURE') !== '1') {
    fwrite(STDERR, "Refusing: set SHELL_LOCAL_FIXTURE=1 and run from CLI.\n");
    exit(1);
}

$mode = $argv[1] ?? '';
if (! in_array($mode, ['add', 'remove'], true)) {
    fwrite(STDERR, "Usage: php tools/local_parties_pagination_fixture.php add|remove\n");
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

$seed = $pdo->query("SELECT workspace_id, company_id FROM acc_parties WHERE code IN ('C-100','S-200')")->fetchAll(PDO::FETCH_ASSOC);
if (count($seed) < 2) {
    fwrite(STDERR, "Refusing: seed parties C-100 and S-200 must stay present.\n");
    exit(1);
}
$wid = (int) $seed[0]['workspace_id'];
$cid = (int) $seed[0]['company_id'];
$tag = 'PAGFX';
$now = date('Y-m-d H:i:s');

$pdo->prepare('DELETE FROM acc_parties WHERE workspace_id=? AND company_id=? AND code LIKE ?')
    ->execute([$wid, $cid, $tag.'-%']);

$inserted = 0;
if ($mode === 'add') {
    $insert = $pdo->prepare(
        'INSERT INTO acc_parties (workspace_id, company_id, code, name, party_type, active, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, 1, ?, ?)'
    );
    for ($i = 1; $i <= 30; $i++) {
        $code = sprintf('%s-%02d', $tag, $i);
        $insert->execute([$wid, $cid, $code, 'طرف حساب صفحه‌بندی '.$i, $i % 2 === 0 ? 'customer' : 'supplier', $now, $now]);
        $inserted++;
    }
}

$remaining = (int) $pdo->query("SELECT COUNT(*) FROM acc_parties WHERE workspace_id={$wid} AND company_id={$cid}")->fetchColumn();
$seeds = (int) $pdo->query("SELECT COUNT(*) FROM acc_parties WHERE code IN ('C-100','S-200')")->fetchColumn();
echo json_encode([
    'mode' => $mode,
    'inserted' => $inserted,
    'parties' => $remaining,
    'seed_parties' => $seeds,
], JSON_UNESCAPED_UNICODE), PHP_EOL;
