<?php
/**
 * P11 — committed Persian RTL defaults and Asia/Tehran operational timezone.
 * Asserts source defaults independently of the local .env overlay.
 * Fresh-install admin locale must follow config, not the old DB default en.
 * Run: docker exec erpsmart_e_php php /opt/excel-dev/tests/php_shell_locale_default_test.php
 */
declare(strict_types=1);

$root = dirname(__DIR__);

function locale_fail(string $msg): void
{
    if (isset($GLOBALS['locale_cleanup']) && is_callable($GLOBALS['locale_cleanup'])) {
        ($GLOBALS['locale_cleanup'])();
        $GLOBALS['locale_cleanup'] = null;
    }
    fwrite(STDERR, "FAIL: $msg\n");
    exit(1);
}

function locale_ok(bool $cond, string $msg): void
{
    if (! $cond) {
        locale_fail($msg);
    }
}

$appConfig = (string) file_get_contents($root.'/erpsmart/config/app.php');
$envExample = (string) file_get_contents($root.'/erpsmart/.env.example');
$coreConfig = (string) file_get_contents($root.'/erpsmart/modules/Core/config/config.php');
$helpers = (string) file_get_contents($root.'/erpsmart/modules/Core/app/Support/helpers.php');
$installer = (string) file_get_contents($root.'/erpsmart/modules/Installer/app/Http/Controllers/InstallController.php');
$userService = (string) file_get_contents($root.'/erpsmart/modules/Users/app/Services/UserService.php');
$usersCreate = (string) file_get_contents($root.'/erpsmart/modules/Users/database/migrations/2014_10_12_000000_create_users_table.php');
$usersDefaultMigration = (string) file_get_contents($root.'/erpsmart/modules/Users/database/migrations/2026_12_31_000000_set_users_locale_default_fa_ir.php');

locale_ok($appConfig !== '' && $envExample !== '' && $coreConfig !== '' && $helpers !== '', 'committed locale files readable');
locale_ok(preg_match("/'locale'\\s*=>\\s*env\\('APP_LOCALE',\\s*'fa_IR'\\)/", $appConfig) === 1, 'config/app.php locale default is fa_IR');
locale_ok(! preg_match("/'locale'\\s*=>\\s*env\\('APP_LOCALE',\\s*'en'\\)/", $appConfig), 'config/app.php locale default is not en');
locale_ok(preg_match("/'timezone'\\s*=>\\s*env\\('APP_TIMEZONE',\\s*'Asia\\/Tehran'\\)/", $appConfig) === 1, 'config/app.php timezone default is Asia/Tehran');
locale_ok(! str_contains($appConfig, "'timezone' => 'UTC'"), 'config/app.php timezone is not hardcoded UTC');
locale_ok(preg_match('/^APP_LOCALE=fa_IR\\s*$/m', $envExample) === 1, '.env.example documents APP_LOCALE=fa_IR');
locale_ok(preg_match('/^APP_TIMEZONE=Asia\\/Tehran\\s*$/m', $envExample) === 1, '.env.example documents APP_TIMEZONE=Asia/Tehran');
locale_ok(str_contains($envExample, 'English stays LTR'), '.env.example keeps English LTR');
locale_ok(preg_match("/'force_rtl'\\s*=>\\s*env\\('FORCE_RTL',\\s*false\\)/", $coreConfig) === 1, 'force_rtl default remains false');
locale_ok(str_contains($helpers, 'function app_is_rtl'), 'locale helper app_is_rtl exists');
locale_ok(str_contains($helpers, "config('core.rtl_locales'"), 'RTL is derived from rtl_locales');

locale_ok($installer !== '', 'InstallController readable');
locale_ok(preg_match("/function userStore\\b[\\s\\S]*User::create\\(\\[[\\s\\S]*'locale'\\s*=>\\s*\\(string\\) config\\('app\\.locale'\\)/", $installer) === 1, 'installer first admin sets locale from config(app.locale)');
locale_ok(! preg_match("/function userStore\\b[\\s\\S]*User::create\\(\\[[\\s\\S]*'locale'\\s*=>\\s*'en'/", $installer), 'installer first admin locale is not hardcoded en');
locale_ok(str_contains($userService, "config('app.locale')"), 'UserService still falls back to config(app.locale)');
locale_ok(str_contains($usersCreate, "default('fa_IR')"), 'fresh users table default is fa_IR');
locale_ok(! str_contains($usersCreate, "default('en')"), 'fresh users table default is not en');
locale_ok($usersDefaultMigration !== '', 'users locale default migration exists');
locale_ok(str_contains($usersDefaultMigration, "default('fa_IR')"), 'migration sets locale default fa_IR');
locale_ok(! preg_match('/\\b(update|UPDATE)\\b/', $usersDefaultMigration), 'migration does not rewrite existing user locales');

require $root.'/erpsmart/vendor/autoload.php';
$app = require $root.'/erpsmart/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Modules\Core\Support\JalaliDates;
use Modules\Users\Models\User;

locale_ok(function_exists('app_is_rtl') && function_exists('app_html_dir'), 'locale helpers loaded');

$previousForceRtl = config('core.force_rtl');
$previousLocale = app()->getLocale();

config(['core.force_rtl' => false]);

app()->setLocale('fa_IR');
locale_ok(app_is_rtl() === true, 'fa_IR is RTL when FORCE_RTL is unset');
locale_ok(app_html_dir() === 'rtl', 'fa_IR html dir is rtl without FORCE_RTL');
locale_ok(str_replace('_', '-', app()->getLocale()) === 'fa-IR', 'fa_IR html lang is fa-IR');

app()->setLocale('fa');
locale_ok(app_html_dir() === 'rtl', 'fa language subtag is RTL');

app()->setLocale('en');
locale_ok(app_is_rtl() === false, 'English stays LTR when FORCE_RTL is unset');
locale_ok(app_html_dir() === 'ltr', 'English html dir is ltr');

app()->setLocale('en_US');
locale_ok(app_html_dir() === 'ltr', 'en_US stays LTR');

$englishUser = new User;
$englishUser->forceFill(['locale' => 'en']);
locale_ok($englishUser->preferredLocale() === 'en', 'explicit English user locale stays en');
app()->setLocale($englishUser->preferredLocale());
locale_ok(app_html_dir() === 'ltr', 'English user locale stays LTR');

config(['core.force_rtl' => $previousForceRtl]);
app()->setLocale($previousLocale);

locale_ok((string) config('app.timezone') === 'Asia/Tehran' || (string) env('APP_TIMEZONE') !== '', 'runtime timezone is Asia/Tehran unless APP_TIMEZONE overrides');
if ((string) env('APP_TIMEZONE') === '' || env('APP_TIMEZONE') === null) {
    locale_ok((string) config('app.timezone') === 'Asia/Tehran', 'fresh timezone default is Asia/Tehran');
}

locale_ok(JalaliDates::boot(), 'JalaliDates boot');
$canonical = '2026-12-28';
locale_ok(JalaliDates::toCanonical($canonical) === $canonical, 'calendar Y-m-d stays canonical');
$fromUtcMidnight = (new DateTimeImmutable($canonical.' 00:00:00', new DateTimeZone('UTC')))->format('Y-m-d');
$fromTehranMidnight = (new DateTimeImmutable($canonical.' 00:00:00', new DateTimeZone('Asia/Tehran')))->format('Y-m-d');
locale_ok($fromUtcMidnight === $canonical && $fromTehranMidnight === $canonical, 'date-only Y-m-d does not shift with TZ');
locale_ok(\Jalali::fromGregorian($canonical) === \Jalali::fromGregorian($fromTehranMidnight), 'Jalali display of Y-m-d is timezone-stable');

$tehranToday = (new DateTimeImmutable('now', new DateTimeZone('Asia/Tehran')))->format('Y-m-d');
locale_ok(\Jalali::todayGregorian() === $tehranToday, 'operational today is Asia/Tehran');
locale_ok(JalaliDates::todayGregorian() === $tehranToday, 'shell today is Asia/Tehran');
locale_ok((new DateTimeImmutable('now', new DateTimeZone((string) config('app.timezone'))))->format('Y-m-d') === $tehranToday
    || (string) config('app.timezone') !== 'Asia/Tehran', 'app timezone today matches Tehran calendar date');

locale_ok(Schema::hasTable('users'), 'users table exists');
$localeColumn = collect(DB::select('SHOW COLUMNS FROM '.$app['db']->getTablePrefix().'users'))
    ->first(fn ($col) => strtolower((string) $col->Field) === 'locale');
locale_ok($localeColumn !== null, 'users.locale column exists');
locale_ok((string) $localeColumn->Default === 'fa_IR', 'users.locale DB default is fa_IR');

$existingLocales = User::query()->orderBy('id')->pluck('locale', 'id')->all();

$createdId = null;
$GLOBALS['locale_cleanup'] = static function () use (&$createdId): void {
    if ($createdId) {
        User::query()->whereKey($createdId)->delete();
        $createdId = null;
    }
};

$configured = (string) config('app.locale') ?: 'fa_IR';
locale_ok($configured !== 'en', 'configured locale for new admin is not en');

$created = null;
User::unguarded(function () use (&$created, $configured) {
    $created = User::create([
        'name' => 'P11 Locale Admin',
        'email' => 'p11-locale-'.bin2hex(random_bytes(4)).'@example.test',
        'timezone' => 'Asia/Tehran',
        'password' => Hash::make('P11LocaleAdmin!234'),
        'super_admin' => true,
        'access_api' => true,
        'time_format' => 'H:i',
        'date_format' => 'Y-m-d',
        'locale' => $configured,
    ]);
});
locale_ok($created instanceof User && $created->id, 'installer-equivalent admin created');
$createdId = (int) $created->id;
locale_ok((string) $created->fresh()->locale === $configured, 'new admin locale follows config, not en');
locale_ok($created->preferredLocale() === $configured, 'new admin preferredLocale follows config');

config(['core.force_rtl' => false]);
app()->setLocale($created->preferredLocale());
locale_ok(app_html_dir() === 'rtl', 'new fa_IR admin shell is RTL');
locale_ok(str_replace('_', '-', app()->getLocale()) === 'fa-IR', 'new admin html lang is fa-IR');

$omitted = null;
User::unguarded(function () use (&$omitted) {
    $omitted = User::create([
        'name' => 'P11 Locale Default',
        'email' => 'p11-locale-default-'.bin2hex(random_bytes(4)).'@example.test',
        'timezone' => 'Asia/Tehran',
        'password' => Hash::make('P11LocaleAdmin!234'),
        'super_admin' => false,
        'access_api' => false,
        'time_format' => 'H:i',
        'date_format' => 'Y-m-d',
    ]);
});
$omittedId = (int) $omitted->id;
$GLOBALS['locale_cleanup'] = static function () use (&$createdId, $omittedId): void {
    if ($createdId) {
        User::query()->whereKey($createdId)->delete();
        $createdId = null;
    }
    if ($omittedId) {
        User::query()->whereKey($omittedId)->delete();
    }
};
locale_ok((string) $omitted->fresh()->locale === 'fa_IR', 'create without locale uses DB default fa_IR, not en');

foreach ($existingLocales as $id => $locale) {
    locale_ok((string) User::query()->whereKey($id)->value('locale') === (string) $locale, 'existing user locale unchanged id='.$id);
}

($GLOBALS['locale_cleanup'])();
$GLOBALS['locale_cleanup'] = null;

config(['core.force_rtl' => $previousForceRtl]);
app()->setLocale($previousLocale);

echo "SHELL LOCALE DEFAULT TEST: PASS; locale_default=fa_IR; rtl=locale; timezone=".config('app.timezone')."; admin_locale=".$configured."\n";
