<?php
/**
 * P21: platform settings runbook exists; documents Q16 root-only Google login and SMTP/Ghasedak;
 * shell settings UI references runbook path and honest root boundary.
 */
declare(strict_types=1);

$root = dirname(__DIR__);

function platform_settings_fail(string $msg): void
{
    fwrite(STDERR, "FAIL: $msg\n");
    exit(1);
}

function platform_settings_check(bool $ok, string $msg): void
{
    if (! $ok) {
        platform_settings_fail($msg);
    }
}

$runbook = $root.'/docs/ai/audit/08-PLATFORM-SETTINGS-RUNBOOK.md';
platform_settings_check(is_file($runbook), 'P21 runbook 08-PLATFORM-SETTINGS-RUNBOOK.md missing');
$runbookText = (string) file_get_contents($runbook);

platform_settings_check(
    str_contains($runbookText, 'Q16') || str_contains($runbookText, '۰۸'),
    'runbook must reference Q16 decision context'
);
platform_settings_check(
    str_contains($runbookText, 'google_start'),
    'runbook must document root google_start'
);
platform_settings_check(
    str_contains($runbookText, 'index.php?page=settings'),
    'runbook must document root settings page'
);
platform_settings_check(
    preg_match('/ریشه.*تنها/u', $runbookText) === 1
    || str_contains($runbookText, 'فقط روی PHP ریشه'),
    'runbook must state root-only surface for platform secrets/settings'
);
platform_settings_check(
    str_contains($runbookText, 'Ghasedak') || str_contains($runbookText, 'قاصدک'),
    'runbook must cover Ghasedak'
);
platform_settings_check(
    str_contains($runbookText, '8088') && str_contains($runbookText, 'erpsmart/public'),
    'runbook must document 8088 document root vs root index.php'
);
platform_settings_check(
    str_contains($runbookText, '/settings/integrations/google'),
    'runbook must distinguish shell Google integration path'
);
platform_settings_check(
    ! str_contains($runbookText, 'smtp_password=')
    && ! preg_match('/ghasedak_api_key\s*[:=]\s*["\']?[a-z0-9]{8,}/i', $runbookText),
    'runbook must not embed live-style secrets'
);

$uiPaths = [
    $root.'/erpsmart/modules/Core/resources/js/views/Settings/PlatformRootSettingsNotice.vue',
    $root.'/erpsmart/modules/Core/resources/js/views/Settings/platformSettingsRunbook.js',
    $root.'/erpsmart/modules/Core/resources/js/views/Settings/Settings.vue',
    $root.'/erpsmart/modules/Core/resources/js/views/Settings/Integrations/SettingsGoogle.vue',
];

foreach ($uiPaths as $path) {
    platform_settings_check(is_file($path), 'missing shell settings source: '.basename($path));
}

$runbookJs = (string) file_get_contents($root.'/erpsmart/modules/Core/resources/js/views/Settings/platformSettingsRunbook.js');
platform_settings_check(
    str_contains($runbookJs, '08-PLATFORM-SETTINGS-RUNBOOK.md'),
    'platformSettingsRunbook.js must export runbook path'
);

$noticeVue = (string) file_get_contents($root.'/erpsmart/modules/Core/resources/js/views/Settings/PlatformRootSettingsNotice.vue');
platform_settings_check(
    str_contains($noticeVue, 'PLATFORM_SETTINGS_RUNBOOK_PATH'),
    'notice must link runbook path constant'
);
platform_settings_check(
    str_contains($noticeVue, 'index.php?page=google_start'),
    'notice must mention root google_start boundary'
);
platform_settings_check(
    str_contains($noticeVue, 'index.php?page=settings'),
    'notice must mention root settings boundary'
);

$settingsShell = (string) file_get_contents($root.'/erpsmart/modules/Core/resources/js/views/Settings/Settings.vue');
platform_settings_check(
    str_contains($settingsShell, 'PlatformRootSettingsNotice'),
    'Settings.vue must render platform root notice'
);

$googleSettings = (string) file_get_contents($root.'/erpsmart/modules/Core/resources/js/views/Settings/Integrations/SettingsGoogle.vue');
platform_settings_check(
    str_contains($googleSettings, 'PlatformRootSettingsNotice')
    && str_contains($googleSettings, 'variant="google"'),
    'SettingsGoogle.vue must render google-specific honest notice'
);

$indexPhp = (string) file_get_contents($root.'/index.php');
platform_settings_check(
    str_contains($indexPhp, "page === 'google_start'"),
    'root index.php must still expose google_start (behavior preserved)'
);
platform_settings_check(
    str_contains($indexPhp, 'غیرمجاز') || str_contains($indexPhp, 'مدیر کل پلتفرم'),
    'root settings must remain platform-admin gated'
);

echo "PLATFORM SETTINGS RUNBOOK TEST: PASS\n";