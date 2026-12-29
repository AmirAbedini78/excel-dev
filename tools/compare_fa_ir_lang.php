<?php
/**
 * Compare English and fa_IR translation keys for the ErpSmart shell.
 *
 * Usage (from repo root or erpsmart):
 *   php tools/compare_fa_ir_lang.php
 *   php tools/compare_fa_ir_lang.php --json
 *
 * Reports missing files, missing keys, extra keys, and values that are still
 * identical to English. Product names, codes, and placeholders are listed as
 * allowed identical values. Contains no secrets.
 */
declare(strict_types=1);

$asJson = in_array('--json', $argv, true);
$root = dirname(__DIR__);
$app = is_dir($root.'/erpsmart/modules') ? $root.'/erpsmart' : $root;

$identicalAllowed = [
    'ID', 'URL', 'API', 'PDF', 'SMTP', 'IMAP', 'OAuth', 'OK', 'CSV', 'JSON',
    'HTML', 'SMS', 'SKU', 'QR', 'PWA', 'cPanel', 'Saas', 'Twilio', 'Gmail',
    'Outlook', 'reCaptcha', 'MCP', 'Gemini', 'xAI', 'Excel', 'Webhook',
    'Google', 'Microsoft', 'WhatsApp', 'Telegram', 'Slack', 'Zapier',
    '.ics', 'ICS', 'USD', 'IRR', 'ETA', 'HTML', 'CSS', 'css', 'Pusher',
    'API', '403!', 'TEST', 'B', 'W', 'Saas', 'cPanel', 'Plesk', 'MySQL',
    'A4', 'Letter', 'Twilio', 'Account SID', 'Auth Token', 'IMAP', 'SMTP',
    'Gmail', 'Outlook', 'Youtube', 'HTML/JS', 'Tab', 'Shift', 'Esc', 'Enter',
    'SM', 'MD', 'LG', 'XL', '2XL', '3XL', 'SKU', 'reCaptcha',
];

$flatten = static function (array $items, string $prefix = '') use (&$flatten): array {
    $out = [];
    foreach ($items as $key => $value) {
        $path = $prefix === '' ? (string) $key : $prefix.'.'.$key;
        if (is_array($value)) {
            $out += $flatten($value, $path);
        } else {
            $out[$path] = is_scalar($value) || $value === null ? (string) $value : json_encode($value);
        }
    }

    return $out;
};

$load = static function (string $path): ?array {
    if (! is_file($path)) {
        return null;
    }
    $data = include $path;

    return is_array($data) ? $data : null;
};

$pairs = [];

$rootEn = glob($app.'/lang/en/*.php') ?: [];
foreach ($rootEn as $enFile) {
    $name = basename($enFile);
    $pairs[] = [
        'module' => 'app',
        'file' => $name,
        'en' => $enFile,
        'fa' => $app.'/lang/fa_IR/'.$name,
    ];
}

$modules = glob($app.'/modules/*/lang/en/*.php') ?: [];
foreach ($modules as $enFile) {
    $enFile = str_replace('\\', '/', $enFile);
    if (! preg_match('#/modules/([^/]+)/lang/en/([^/]+)$#', $enFile, $m)) {
        continue;
    }
    $pairs[] = [
        'module' => $m[1],
        'file' => $m[2],
        'en' => $enFile,
        'fa' => $app.'/modules/'.$m[1].'/lang/fa_IR/'.$m[2],
    ];
}

$report = [
    'modules' => [],
    'totals' => [
        'en_keys' => 0,
        'fa_keys' => 0,
        'missing_keys' => 0,
        'identical' => 0,
        'identical_allowed' => 0,
        'missing_files' => 0,
    ],
];

foreach ($pairs as $pair) {
    $en = $load($pair['en']);
    if ($en === null) {
        continue;
    }
    $enFlat = $flatten($en);
    $fa = $load($pair['fa']);
    $module = $pair['module'];
    if (! isset($report['modules'][$module])) {
        $report['modules'][$module] = [
            'files' => [],
            'en_keys' => 0,
            'fa_keys' => 0,
            'missing_keys' => 0,
            'identical' => 0,
            'identical_allowed' => 0,
            'missing_files' => 0,
        ];
    }

    $fileReport = [
        'file' => $pair['file'],
        'en_keys' => count($enFlat),
        'fa_keys' => 0,
        'missing_file' => $fa === null,
        'missing_keys' => [],
        'extra_keys' => [],
        'identical' => [],
        'identical_allowed' => [],
    ];

    $report['modules'][$module]['en_keys'] += count($enFlat);
    $report['totals']['en_keys'] += count($enFlat);

    if ($fa === null) {
        $fileReport['missing_keys'] = array_keys($enFlat);
        $report['modules'][$module]['missing_files']++;
        $report['modules'][$module]['missing_keys'] += count($enFlat);
        $report['totals']['missing_files']++;
        $report['totals']['missing_keys'] += count($enFlat);
        $report['modules'][$module]['files'][] = $fileReport;
        continue;
    }

    $faFlat = $flatten($fa);
    $fileReport['fa_keys'] = count($faFlat);
    $report['modules'][$module]['fa_keys'] += count($faFlat);
    $report['totals']['fa_keys'] += count($faFlat);

    foreach ($enFlat as $key => $enValue) {
        if (! array_key_exists($key, $faFlat)) {
            $fileReport['missing_keys'][] = $key;
            continue;
        }
        $faValue = $faFlat[$key];
        if ($faValue === $enValue && $enValue !== '') {
            $looksEnglish = preg_match('/[A-Za-z]{3,}/', $enValue) === 1;
            $placeholderOnly = preg_match('/^[A-Za-z0-9_ .:\/-]+$/', $enValue) === 1
                && preg_match('/:[A-Za-z_]+/', $enValue) === 1
                && preg_match('/[A-Za-z]{4,}/', preg_replace('/:[A-Za-z_]+/', '', $enValue) ?? '') !== 1;
            $isUrl = preg_match('#^https?://#', $enValue) === 1;
            $allowed = in_array($enValue, $identicalAllowed, true)
                || (! $looksEnglish)
                || $placeholderOnly
                || $isUrl;
            if ($allowed) {
                $fileReport['identical_allowed'][] = ['key' => $key, 'value' => $enValue];
            } else {
                $fileReport['identical'][] = ['key' => $key, 'value' => $enValue];
            }
        }
    }
    foreach ($faFlat as $key => $_) {
        if (! array_key_exists($key, $enFlat)) {
            $fileReport['extra_keys'][] = $key;
        }
    }

    $missingCount = count($fileReport['missing_keys']);
    $identicalCount = count($fileReport['identical']);
    $allowedCount = count($fileReport['identical_allowed']);
    $report['modules'][$module]['missing_keys'] += $missingCount;
    $report['modules'][$module]['identical'] += $identicalCount;
    $report['modules'][$module]['identical_allowed'] += $allowedCount;
    $report['totals']['missing_keys'] += $missingCount;
    $report['totals']['identical'] += $identicalCount;
    $report['totals']['identical_allowed'] += $allowedCount;
    $report['modules'][$module]['files'][] = $fileReport;
}

ksort($report['modules']);

if ($asJson) {
    echo json_encode($report, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), PHP_EOL;
    exit(($report['totals']['missing_keys'] + $report['totals']['identical']) > 0 ? 1 : 0);
}

echo "fa_IR vs en translation compare\n";
echo str_repeat('-', 72), "\n";
printf("%-16s %6s %6s %8s %8s %8s\n", 'module', 'en', 'fa', 'missing', 'ident', 'files');
foreach ($report['modules'] as $name => $mod) {
    printf(
        "%-16s %6d %6d %8d %8d %8d\n",
        $name,
        $mod['en_keys'],
        $mod['fa_keys'],
        $mod['missing_keys'],
        $mod['identical'],
        $mod['missing_files']
    );
}
echo str_repeat('-', 72), "\n";
printf(
    "totals en=%d fa=%d missing=%d identical=%d allowed_identical=%d missing_files=%d\n",
    $report['totals']['en_keys'],
    $report['totals']['fa_keys'],
    $report['totals']['missing_keys'],
    $report['totals']['identical'],
    $report['totals']['identical_allowed'],
    $report['totals']['missing_files']
);

foreach ($report['modules'] as $name => $mod) {
    foreach ($mod['files'] as $file) {
        if (! $file['missing_file'] && $file['missing_keys'] === [] && $file['identical'] === []) {
            continue;
        }
        echo "\n{$name}/{$file['file']}";
        if ($file['missing_file']) {
            echo "  [missing file, {$file['en_keys']} keys]\n";
            continue;
        }
        echo "\n";
        foreach ($file['missing_keys'] as $key) {
            echo "  missing  {$key}\n";
        }
        foreach ($file['identical'] as $row) {
            echo "  identical  {$row['key']} = {$row['value']}\n";
        }
    }
}

exit(($report['totals']['missing_keys'] + $report['totals']['identical']) > 0 ? 1 : 0);
