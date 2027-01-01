#!/usr/bin/env php
<?php
/**
 * P19 unified deploy package hygiene — PHP buildPlan parity with Python dry-run.
 * Run: php tests/php_unified_deploy_package_hygiene_test.php
 * No host access; uses repo root as package source + disposable dest dir.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "CLI only\n");
    exit(99);
}

$root = dirname(__DIR__);
require_once $root . '/scripts/lib/erpsmart_controlled_sync.php';

$failed = 0;
$passed = 0;

function assert_true(bool $cond, string $name, ?string $detail = null): void
{
    global $failed, $passed;
    if ($cond) {
        $passed++;
        echo "PASS {$name}\n";
        return;
    }
    $failed++;
    echo "FAIL {$name}" . ($detail ? " — {$detail}" : '') . "\n";
}

// Unit-level skip helpers (mirror Python contracts).
assert_true(
    ErpsmartControlledSync::shouldSkipPackageTreeRel('erpsmart/modules/Saas/vendor/config.php'),
    'skip_nested_module_vendor'
);
assert_true(
    ErpsmartControlledSync::shouldSkipPackageTreeRel('erpsmart/composer-install.log'),
    'skip_erpsmart_log'
);
assert_true(
    ErpsmartControlledSync::shouldSkipPackageTreeRel('erpsmart/scripts/_p2pdbg.php'),
    'skip_underscore_script'
);
assert_true(
    !ErpsmartControlledSync::shouldSkipPackageTreeRel('erpsmart/public/vendor/jquery/jquery.min.js'),
    'allow_public_vendor_cdn'
);
assert_true(
    ErpsmartControlledSync::isErpsmartComposerVendorRel('erpsmart/modules/Saas/vendor/x.php'),
    'composer_vendor_helper_nested'
);
assert_true(
    !ErpsmartControlledSync::isErpsmartComposerVendorRel('erpsmart/public/vendor/cdn.js'),
    'composer_vendor_helper_public_assets'
);

$dest = $root . '/storage/cache/php_unified_hygiene_dest';
if (!is_dir($dest) && !mkdir($dest, 0777, true) && !is_dir($dest)) {
    fwrite(STDERR, "mkdir dest failed\n");
    exit(2);
}

$ops = ErpsmartControlledSync::buildPlan($root, $dest);
$copy = [];
foreach ($ops as $op) {
    if (($op['op'] ?? '') === 'copy') {
        $copy[] = str_replace('\\', '/', (string) $op['rel']);
    }
}

$nestedVendor = [];
foreach ($copy as $r) {
    if (!str_starts_with($r, 'erpsmart/')) {
        continue;
    }
    if (str_starts_with($r, ErpsmartControlledSync::ERPSMART_PUBLIC_VENDOR_PREFIX)) {
        continue;
    }
    if (in_array('vendor', explode('/', $r), true)) {
        $nestedVendor[] = $r;
    }
}

$saasVendor = array_values(array_filter(
    $copy,
    static fn(string $r): bool => str_starts_with($r, 'erpsmart/modules/Saas/vendor/')
));
$logs = array_values(array_filter($copy, static fn(string $r): bool => str_ends_with($r, '.log')));
$underscore = array_values(array_filter(
    $copy,
    static fn(string $r): bool => str_starts_with($r, 'erpsmart/scripts/_')
));

assert_true($saasVendor === [], 'plan_no_saas_vendor', json_encode(array_slice($saasVendor, 0, 5)));
assert_true($nestedVendor === [], 'plan_no_nested_composer_vendor', json_encode(array_slice($nestedVendor, 0, 5)));
assert_true($logs === [], 'plan_no_logs', json_encode(array_slice($logs, 0, 5)));
assert_true($underscore === [], 'plan_no_underscore_scripts', json_encode(array_slice($underscore, 0, 5)));

foreach (
    [
        'mcp_api.php',
        'erpsmart/public/build/manifest.json',
    ] as $must
) {
    assert_true(in_array($must, $copy, true), 'plan_includes_' . str_replace('/', '_', $must));
}

$envPreserve = array_values(array_filter(
    $ops,
    static fn(array $o): bool => ($o['rel'] ?? '') === 'erpsmart/.env' && ($o['op'] ?? '') === 'skip_preserve'
));
assert_true(count($envPreserve) === 1, 'env_skip_preserve_op');
assert_true(!in_array('app/config.php', $copy, true), 'config_not_in_copy_list');

$publicVendor = array_values(array_filter(
    $copy,
    static fn(string $r): bool => str_starts_with($r, ErpsmartControlledSync::ERPSMART_PUBLIC_VENDOR_PREFIX)
));
assert_true(count($publicVendor) > 0, 'public_vendor_still_shipped', 'count=' . count($publicVendor));

$summary = [
    'ok' => $failed === 0,
    'passed' => $passed,
    'failed' => $failed,
    'copy_count' => count($copy),
    'nested_vendor_count' => count($nestedVendor),
    'public_vendor_count' => count($publicVendor),
    'php' => PHP_VERSION,
];

echo json_encode($summary, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . "\n";
exit($failed === 0 ? 0 : 1);