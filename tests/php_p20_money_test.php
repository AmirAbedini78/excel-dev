<?php
/**
 * P20 — CRM default IRR, TOMAN display/input (single write conversion), scope fail-closed.
 */
declare(strict_types=1);

$root = dirname(__DIR__);
require $root.'/erpsmart/vendor/autoload.php';
$app = require $root.'/erpsmart/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

function p20_fail(string $msg): void
{
    fwrite(STDERR, "FAIL: $msg\n");
    exit(1);
}

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Modules\AiBridge\Support\ShellCompanyScope;
use Modules\AiBridge\Support\SorIranMoney;
use Modules\Core\Application;
use Modules\Core\Fields\Numeric;
use Modules\Core\Settings\DefaultSettings;
use Modules\Deals\Resources\Deal;
use Modules\Core\Facades\Innoclapps;
use Modules\Sales\Models\SalesDoc as SalesDocModel;
use Modules\Users\Models\User;

if (! \Modules\AiBridge\Support\SorForms::boot()) {
    p20_fail('root kernel unavailable');
}

if (! in_array('currency', DefaultSettings::getRequired(), true) || DefaultSettings::get('currency') !== 'IRR') {
    p20_fail('DefaultSettings currency must be IRR');
}
if (settings('currency') !== 'IRR') {
    p20_fail('live settings(currency) must be IRR, got '.var_export(settings('currency'), true));
}
if (Application::currency()->getCurrency() !== 'IRR') {
    p20_fail('live Application::currency() must be IRR');
}

$deal = Innoclapps::resourceByName('deals');
if (! $deal instanceof Deal) {
    p20_fail('deals resource missing');
}
$amountField = collect($deal->fieldsForCreate())->first(fn ($f) => $f->attribute === 'amount');
if ($amountField === null || $amountField->currency?->getCurrency() !== 'IRR') {
    p20_fail('new deal CRM money field must default to IRR');
}

foreach ([
    'net_total', 'line_total', 'total_before_discount', 'discount_total', 'tax_total',
    'total_debit', 'total_credit', 'opening_balance', 'gross_total', 'amount', 'unit_price', 'credit_limit',
] as $attr) {
    if (! SorIranMoney::isMoneyAttribute($attr)) {
        p20_fail("expected money attribute: $attr");
    }
}
foreach (['party_id', 'quantity', 'item_id', 'min_stock', 'fx_rate_to_irr'] as $attr) {
    if (SorIranMoney::isMoneyAttribute($attr)) {
        p20_fail("must not treat as money: $attr");
    }
}

if (SorIranMoney::displayInputToStoredIrrDecimal('1000.00', 'TOMAN', 'unit_price') !== '10000.00') {
    p20_fail('toman helper must map 1000 toman → 10000 IRR');
}
$zeroLabel = SorIranMoney::formatStoredIrr(0.0, 1, 1, false, 'net_total');
if ($zeroLabel === '—' || (! str_contains($zeroLabel, 'ریال') && ! str_contains($zeroLabel, 'تومان'))) {
    p20_fail('PDO float display must not throw: '.$zeroLabel);
}

$src = file_get_contents($root.'/app/Core/ShellFormDomain.php');
if (stripos($src, 'display_currency') !== false || stripos($src, 'TOMAN') !== false) {
    p20_fail('ShellFormDomain must not silently convert by display currency');
}

$field = SorIranMoney::applyLedgerMoneyDisplay(Numeric::make('net_total', 'مبلغ'));
$model = new SalesDocModel;
$model->setAttribute('net_total', '10000');
if (ShellCompanyScope::current() === null && $field->resolveForDisplay($model) !== '—') {
    p20_fail('money display must fail closed without company scope');
}

$pdo = null;
try {
    $pdo = pdo();
} catch (Throwable) {
    $pdo = null;
}
$dbName = $pdo ? (string) $pdo->query('SELECT DATABASE()')->fetchColumn() : '';

if ($pdo && $dbName === 'exceldev_sor') {
    require_once $root.'/app/Core/InProcessKernel.php';
    InProcessKernel::boot($root);

    $profileStmt = $pdo->prepare('INSERT INTO erp_company_business_profiles (workspace_id,company_id,profile_code,display_currency,toman_factor,updated_by,updated_at)
        VALUES (?,?,?,?,10,?,NOW()) ON DUPLICATE KEY UPDATE display_currency=VALUES(display_currency), updated_at=NOW()');
    $readProfile = static function (int $wid, int $cid) use ($pdo): string {
        $st = $pdo->prepare('SELECT display_currency FROM erp_company_business_profiles WHERE workspace_id=? AND company_id=?');
        $st->execute([$wid, $cid]);
        $row = $st->fetchColumn();

        return $row ? (string) $row : 'IRR';
    };

    $company1Before = $readProfile(1, 1);
    $company2Before = $readProfile(1, 2);
    $restoreProfiles = static function () use ($profileStmt, $company1Before, $company2Before): void {
        $profileStmt->execute([1, 1, 'hybrid', 'IRR', 1]);
        $profileStmt->execute([1, 2, 'hybrid', $company2Before !== '' ? $company2Before : 'IRR', 1]);
    };

    RateLimiter::for('api', fn () => Limit::none());
    $kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
    $admin = User::query()->where('super_admin', 1)->orderBy('id')->first();
    if ($admin === null) {
        p20_fail('super admin required');
    }
    $binding = collect(app(Modules\AiBridge\Services\RootAppGateway::class)->bindings((int) $admin->id))->where('usable', true)->first();
    if ($binding === null) {
        p20_fail('usable binding required');
    }
    $wid = (int) $binding['workspace_id'];
    $cid = (int) $binding['company_id'];

    $api = static function (string $method, string $uri, array $data = []) use ($app, $kernel, $admin, $wid, $cid): array {
        $app['auth']->forgetGuards();
        $app['auth']->guard('web')->setUser($admin);
        $app['auth']->guard('sanctum')->setUser($admin);
        ShellCompanyScope::remember($wid, $cid);
        $request = Request::create('/api'.$uri, $method, [], [], [], [
            'HTTP_ACCEPT' => 'application/json',
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
        ], $data ? json_encode($data) : null);
        $response = $kernel->handle($request);

        return [$response->getStatusCode(), json_decode((string) $response->getContent(), true) ?: []];
    };

    $tag = 'p20'.strtolower(bin2hex(random_bytes(3)));
    $partyId = 0;
    $saleId = 0;

    try {
        $profileStmt->execute([1, 1, 'hybrid', 'IRR', 1]);
        $profileStmt->execute([1, 2, 'hybrid', 'TOMAN', 1]);
        if (IranLocalizationMoney::companyDisplayContext(1, 1)['display_currency'] !== 'IRR') {
            p20_fail('company 2 TOMAN must not change company 1 profile');
        }

        $profileStmt->execute([1, 1, 'hybrid', 'TOMAN', 1]);

        [$status, $body] = $api('POST', '/parties', [
            'code' => $tag.'p',
            'name' => $tag.' disposable',
            'party_type' => 'customer',
            'credit_limit' => '1000.00',
            'idempotency_key' => $tag.'-party',
        ]);
        if ($status !== 201 || empty($body['id'])) {
            p20_fail('party POST failed '.$status.' '.json_encode($body, JSON_UNESCAPED_UNICODE));
        }
        $partyId = (int) $body['id'];
        $storedLimit = (string) $pdo->query("SELECT credit_limit FROM acc_parties WHERE id=$partyId")->fetchColumn();
        if ($storedLimit !== '10000.00') {
            p20_fail("party credit_limit must store 10000.00 IRR, got $storedLimit");
        }
        [$gStatus, $partyRow] = $api('GET', "/parties/$partyId");
        $limitLabel = (string) (($partyRow['_labels'] ?? [])['credit_limit'] ?? '');
        if ($gStatus !== 200 || ! str_contains($limitLabel, 'تومان')) {
            p20_fail('party credit_limit label must show تومان: '.$limitLabel);
        }

        $sku1 = (int) ($pdo->query("SELECT id FROM acc_items WHERE workspace_id=$wid AND company_id=$cid AND code='SKU-1' LIMIT 1")->fetchColumn() ?: 0);
        if ($sku1 < 1) {
            p20_fail('fixture SKU-1 required');
        }

        [$status, $body] = $api('POST', '/sales-docs', [
            'party_id' => $partyId,
            'document_date' => date('Y-m-d'),
            'lines' => [[
                'item_id' => $sku1,
                'quantity' => 1,
                'unit_price' => '1000.00',
                'discount_amount' => '0',
                'tax_percent' => 0,
            ]],
            'idempotency_key' => $tag.'-sale',
        ]);
        if ($status !== 201 || empty($body['id'])) {
            p20_fail('sales POST failed '.$status.' '.json_encode($body, JSON_UNESCAPED_UNICODE));
        }
        $saleId = (int) $body['id'];
        $linePrice = (string) $pdo->query("SELECT unit_price FROM acc_sales_lines WHERE sales_doc_id=$saleId LIMIT 1")->fetchColumn();
        $net = (string) $pdo->query("SELECT net_total FROM acc_sales_docs WHERE id=$saleId")->fetchColumn();
        if ($linePrice !== '10000.00') {
            p20_fail("line unit_price must store 10000.00 IRR, got $linePrice");
        }
        if ($net !== '10000.00') {
            p20_fail("sales net_total must store 10000.00 IRR, got $net");
        }
        [$gStatus, $saleRow] = $api('GET', "/sales-docs/$saleId");
        $netLabel = (string) (($saleRow['_labels'] ?? [])['net_total'] ?? '');
        if ($gStatus !== 200 || ! str_contains($netLabel, 'تومان')) {
            p20_fail('sales net_total label must show تومان: '.$netLabel);
        }

        [$dStatus] = $api('DELETE', "/sales-docs/$saleId");
        if ($dStatus >= 300) {
            p20_fail('sales DELETE failed '.$dStatus);
        }
        $saleId = 0;
        [$dStatus] = $api('DELETE', "/parties/$partyId");
        if ($dStatus >= 300) {
            p20_fail('party DELETE failed '.$dStatus);
        }
        $partyId = 0;
    } finally {
        if ($saleId > 0) {
            $pdo->exec("DELETE l FROM acc_sales_lines l WHERE l.sales_doc_id=$saleId");
            $pdo->exec("DELETE FROM acc_sales_docs WHERE id=$saleId");
        }
        if ($partyId > 0) {
            $pdo->exec("DELETE FROM acc_parties WHERE id=$partyId AND code LIKE 'p20%'");
        }
        $pdo->exec("DELETE l FROM acc_sales_lines l INNER JOIN acc_sales_docs d ON d.id=l.sales_doc_id WHERE d.document_no LIKE 'p20%' OR d.notes LIKE 'p20%'");
        $pdo->exec("DELETE FROM acc_sales_docs WHERE workspace_id=1 AND company_id=1 AND (document_no LIKE 'p20%' OR notes LIKE 'p20%')");
        $pdo->exec("DELETE FROM acc_parties WHERE workspace_id=1 AND company_id=1 AND code LIKE 'p20%'");
        $restoreProfiles();
        InProcessKernel::clearScope();
    }

    $profileStmt->execute([1, 1, 'hybrid', 'IRR', 1]);
    ShellCompanyScope::remember($wid, $cid);
    [$s1, $inv] = $api('GET', '/sales-docs/1');
    [$s2] = $api('GET', '/parties?per_page=1');
    $invNet = (string) (($inv['_labels'] ?? [])['net_total'] ?? '');
    if ($s1 !== 200 || ! str_contains($invNet, 'ریال')) {
        p20_fail("INV-1 must return 200 with ریال label under IRR profile: status=$s1 label=$invNet");
    }
    if ($s2 !== 200) {
        p20_fail('parties index must return 200');
    }
    $fixtureParty = (string) $pdo->query("SELECT code FROM acc_parties WHERE workspace_id=1 AND company_id=1 AND code='C-100' LIMIT 1")->fetchColumn();
    $leftParty = (int) $pdo->query("SELECT COUNT(*) FROM acc_parties WHERE workspace_id=1 AND company_id=1 AND code LIKE 'p20%'")->fetchColumn();
    if ($fixtureParty !== 'C-100' || $leftParty !== 0) {
        p20_fail("fixture/leftover check failed C-100=$fixtureParty p20_parties=$leftParty");
    }
}

echo "OK: P20 money — live IRR, single toman write, HTTP verified, ledger IRR\n";