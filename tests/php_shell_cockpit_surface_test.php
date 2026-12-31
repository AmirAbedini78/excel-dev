<?php
/**
 * P14: trading/manufacturing cockpit surfaces and honest sales margin panel reader.
 */
declare(strict_types=1);

$root = dirname(__DIR__);
require $root.'/erpsmart/vendor/autoload.php';
$app = require $root.'/erpsmart/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Modules\AiBridge\Support\DomainSurfaceReader;
use Modules\AiBridge\Support\SalesO2cDomainReader;
use Modules\AiBridge\Support\SorForms;

function p14_check(bool $ok, string $msg): void
{
    if (! $ok) {
        throw new RuntimeException($msg);
    }
}

p14_check(SorForms::boot(), 'root kernel unavailable');
$db = pdo();
$dbName = (string) $db->query('SELECT DATABASE()')->fetchColumn();
if ($dbName !== 'exceldev_sor') {
    fwrite(STDERR, "SKIP: requires local exceldev_sor (got {$dbName})\n");
    exit(1);
}

$binding = $db->query("SELECT workspace_id, company_id FROM shell_actor_bindings WHERE status='active' ORDER BY id LIMIT 1")->fetch(PDO::FETCH_ASSOC);
if (! $binding) {
    fwrite(STDERR, "SKIP: no active shell_actor_bindings\n");
    exit(1);
}
$wid = (int) $binding['workspace_id'];
$cid = (int) $binding['company_id'];

$trading = DomainSurfaceReader::read('trading_cockpit', $wid, $cid, 0);
$labels = array_column($trading['summary'], 'label');
p14_check(in_array('سفارش‌های خرید', $labels, true), 'trading summary missing PO counter');
p14_check(in_array('در انتظار رسید', $labels, true), 'trading summary missing receipt counter');
$keys = array_column($trading['sections'], 'key');
p14_check(in_array('pipeline', $keys, true), 'trading pipeline section missing');
p14_check(in_array('po_lifecycle', $keys, true), 'trading poLifecycle section missing');
p14_check(
    (bool) array_filter($trading['notes'], static fn (string $n): bool => str_contains($n, 'فقط‌خواندنی')),
    'trading read-only note missing'
);

$mf = DomainSurfaceReader::read('manufacturing_cockpit', $wid, $cid, 0);
$gl = null;
foreach ($mf['summary'] as $item) {
    if ($item['label'] === 'ارزش‌گذاری GL') {
        $gl = (string) $item['value'];
    }
}
p14_check($gl === 'GL_BLOCKED', 'manufacturing GL label expected GL_BLOCKED got '.($gl ?? 'null'));
p14_check(
    (bool) array_filter($mf['notes'], static fn (string $n): bool => str_contains($n, 'GL_BLOCKED')),
    'manufacturing GL_BLOCKED note missing'
);

$inv = $db->query("SELECT id FROM acc_sales_docs WHERE workspace_id={$wid} AND company_id={$cid} ORDER BY id DESC LIMIT 1")->fetchColumn();
p14_check($inv !== false, 'fixture sales doc missing');
$panel = SalesO2cDomainReader::salesDocPanel($wid, $cid, (int) $inv);
p14_check(isset($panel['margin']['margin_basis']), 'margin basis missing');
$margin = $panel['margin'];
if (! ($margin['show_numeric_margin'] ?? false)) {
    p14_check(! isset($margin['gross_margin_irr']) || $margin['gross_margin_irr'] === null, 'blocked margin must not expose gross_margin_irr');
    p14_check(! empty($margin['margin_status_label']), 'blocked margin needs status label');
} else {
    p14_check(isset($margin['gross_margin_irr']), 'actual landed margin should expose gross_margin_irr');
}

echo "PASS p14_trading_cockpit_surface\n";
echo "PASS p14_manufacturing_gl_blocked\n";
echo "PASS p14_sales_margin_honest_label\n";