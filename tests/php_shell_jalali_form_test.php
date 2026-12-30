<?php
/**
 * P01 — SoR form date defaults and Jalali parse on the shell path.
 * Run: docker exec erpsmart_e_php php /opt/excel-dev/tests/php_shell_jalali_form_test.php
 */
declare(strict_types=1);

$root = dirname(__DIR__);
require $root.'/erpsmart/vendor/autoload.php';
$app = require $root.'/erpsmart/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Modules\AiBridge\Support\SorForms;
use Modules\Core\Fields\Date;
use Modules\Core\Support\JalaliDates;

function jalali_check(bool $ok, string $msg): void
{
    if (! $ok) {
        throw new RuntimeException('FAIL '.$msg);
    }
}

jalali_check(SorForms::boot(), 'root kernel unavailable');
jalali_check(class_exists('Jalali'), 'Jalali loaded');
jalali_check(JalaliDates::boot(), 'JalaliDates boot');

$tehran = (new DateTimeImmutable('now', new DateTimeZone('Asia/Tehran')))->format('Y-m-d');
jalali_check(Jalali::todayGregorian() === $tehran, 'today gregorian is Tehran');
jalali_check(SorForms::boot() && JalaliDates::todayGregorian() === $tehran, 'shell today is Tehran');

$sales = SorForms::spec(['draft', 'sales']);
jalali_check(($sales['document_date'][2]['default'] ?? '') === $tehran, 'sales create default is Tehran Y-m-d');
jalali_check(preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $sales['document_date'][2]['default']) === 1, 'default stays canonical');
jalali_check(! preg_match('/[۰-۹]/u', (string) $sales['document_date'][2]['default']), 'default not persian digits');

$purchase = SorForms::spec(['draft', 'purchase']);
jalali_check(($purchase['document_date'][2]['default'] ?? '') === $tehran, 'purchase create default is Tehran Y-m-d');

$field = Date::make('document_date', 'تاریخ')->withDefaultValue($sales['document_date'][2]['default']);
jalali_check($field->value === $tehran, 'date field default canonical');

$inv = Jalali::fromGregorian('2026-12-28');
jalali_check(JalaliDates::toCanonical($inv) === '2026-12-28', 'form jalali parse');
jalali_check(JalaliDates::toCanonical(Jalali::faDigits($inv)) === '2026-12-28', 'form persian digits parse');
jalali_check(JalaliDates::toCanonical('1402/12/30') === null, 'form rejects 30 esfand');
jalali_check(JalaliDates::toCanonical('2026-12-28T12:00:00Z') === null, 'form rejects datetime TZ');
jalali_check(JalaliDates::toCanonical('2026-12-28') === '2026-12-28', 'form keeps gregorian');

app()->setLocale('fa_IR');
$shown = JalaliDates::display('2026-12-28');
jalali_check($shown === Jalali::display('2026-12-28'), 'fa display is jalali persian digits');
jalali_check(preg_match('/[۰-۹]/u', (string) $shown) === 1, 'display has persian digits');
jalali_check(! str_contains((string) $shown, '2026-12-28'), 'display is not gregorian');

echo "SHELL_JALALI_FORM=PASS; sales_default={$tehran}; inv1_display={$shown}\n";
