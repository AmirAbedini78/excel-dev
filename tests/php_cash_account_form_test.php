<?php
/**
 * P04 cash account create and GL mapping through the ErpSmart shell.
 * Runs only against the local exceldev_sor database and removes every tagged row it creates.
 */
declare(strict_types=1);

$root = dirname(__DIR__);
require $root.'/erpsmart/vendor/autoload.php';
$app = require $root.'/erpsmart/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Modules\AiBridge\Support\SorForms;
use Modules\Users\Models\User;

function ca_check(bool $ok, string $msg): void
{
    if (! $ok) {
        throw new RuntimeException($msg);
    }
}

function ca_expect(string $code, callable $fn): void
{
    try {
        $fn();
    } catch (Throwable $e) {
        ca_check(str_contains($e->getMessage(), $code), "expected $code, got ".$e->getMessage());

        return;
    }
    throw new RuntimeException("expected $code");
}

ca_check(SorForms::boot(), 'root kernel unavailable');
ca_check(SorForms::for('acc_cash_accounts') === ['treasury', 'cash_accounts'], 'cash accounts are not registered as treasury forms');
ca_check(SorForms::permission(['treasury', 'cash_accounts'], 'create') === 'accounting.treasury.manage', 'cash create permission is not treasury.manage');
ca_check(SorForms::permission(['treasury', 'cash_accounts'], 'update') === null, 'cash accounts must stay insert-only');

$db = pdo();
if ((string) $db->query('SELECT DATABASE()')->fetchColumn() !== 'exceldev_sor') {
    fwrite(STDERR, "SKIP: requires the local exceldev_sor database\n");
    exit(1);
}

RateLimiter::for('api', fn () => Limit::none());
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$admin = User::query()->where('super_admin', 1)->orderBy('id')->first();
$binding = collect(app(Modules\AiBridge\Services\RootAppGateway::class)->bindings((int) $admin->id))->where('usable', true);
ca_check($binding->count() === 1, 'exactly one usable binding is required');
$scope = $binding->first();
$wid = (int) $scope['workspace_id'];
$cid = (int) $scope['company_id'];
$uid = (int) $scope['excel_user_id'];

$api = function (User $user, string $method, string $uri, array $data = []) use ($app, $kernel): array {
    $app['auth']->forgetGuards();
    $app['auth']->guard('web')->setUser($user);
    $app['auth']->guard('sanctum')->setUser($user);
    $request = Request::create('/api'.$uri, $method, [], [], [], [
        'HTTP_ACCEPT' => 'application/json',
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
    ], $data ? json_encode($data) : null);
    $response = $kernel->handle($request);

    return [$response->getStatusCode(), json_decode((string) $response->getContent(), true) ?: []];
};
$one = function (string $sql, array $args = []) use ($db) {
    $st = $db->prepare($sql);
    $st->execute($args);

    return $st->fetchColumn();
};

$tag = 'P04'.strtoupper(bin2hex(random_bytes(3)));
$auditStart = (int) $one('SELECT COALESCE(MAX(id),0) FROM audit_logs');
$bnkBefore = $db->query("SELECT id,code,name,iban,gl_account_id FROM acc_cash_accounts WHERE code='BNK-1'")->fetch(PDO::FETCH_ASSOC);
ca_check(is_array($bnkBefore) && (int) $bnkBefore['id'] === 1, 'seed cash account BNK-1 is required');
$mapBefore = $db->prepare('SELECT * FROM erp_ar_company_maps WHERE workspace_id=? AND company_id=? LIMIT 1');
$mapBefore->execute([$wid, $cid]);
$mapBefore = $mapBefore->fetch(PDO::FETCH_ASSOC) ?: null;
$cashGl1101 = (int) $one("SELECT id FROM acc_accounts WHERE workspace_id=? AND company_id=? AND code='1101' AND active=1", [$wid, $cid]);
$rev4101 = (int) $one("SELECT id FROM acc_accounts WHERE workspace_id=? AND company_id=? AND code='4101' AND active=1", [$wid, $cid]);
ca_check($cashGl1101 > 0 && $rev4101 > 0, 'seed GL accounts 1101 and 4101 are required');
$partyId = (int) $one("SELECT id FROM acc_parties WHERE workspace_id=? AND company_id=? AND code='C-100'", [$wid, $cid]);
ca_check($partyId > 0, 'seed party C-100 is required');
$ledgerBefore = [
    (int) $one('SELECT COUNT(*) FROM acc_vouchers WHERE workspace_id=? AND company_id=?', [$wid, $cid]),
    (int) $one('SELECT COUNT(*) FROM acc_cash_transactions WHERE workspace_id=? AND company_id=?', [$wid, $cid]),
];
$failure = null;
$tempAccountId = 0;
$cashId = 0;

try {
    [$status, $caps] = $api($admin, 'GET', '/aibridge/sor/cash-accounts/capabilities');
    ca_check($status === 200 && ! empty($caps['create']), 'admin cannot create cash accounts: '.json_encode($caps, JSON_UNESCAPED_UNICODE));
    ca_check(($caps['family'] ?? '') === 'treasury', 'cash account family is not treasury');
    ca_check(empty($caps['update']), 'cash accounts advertised update');

    [$status, $list] = $api($admin, 'GET', '/cash-accounts');
    ca_check($status === 200, "cash account list returned $status");
    $listed = json_encode($list, JSON_UNESCAPED_UNICODE);
    ca_check(str_contains((string) $listed, 'BNK-1'), 'list omitted seed code BNK-1');

    $payload = [
        'account_kind' => 'bank',
        'code' => $tag,
        'name' => "$tag بانک آزمایشی",
        'bank_name' => 'بانک ملی',
        'account_no' => '123456',
        'iban' => 'IR120170000000123456789001',
        'opening_balance' => 1500,
        'idempotency_key' => "$tag-cash",
    ];
    [$status, $body] = $api($admin, 'POST', '/cash-accounts', $payload);
    ca_check($status < 300 && ! empty($body['id']), 'cash create failed: '.json_encode($body, JSON_UNESCAPED_UNICODE));
    $cashId = (int) $body['id'];
    $row = $db->prepare('SELECT company_id,account_kind,code,name,bank_name,account_no,iban,opening_balance,active,gl_account_id FROM acc_cash_accounts WHERE id=?');
    $row->execute([$cashId]);
    $saved = $row->fetch(PDO::FETCH_ASSOC);
    ca_check((int) $saved['company_id'] === $cid, 'cash account stored outside scope');
    ca_check($saved['code'] === $tag && $saved['iban'] === $payload['iban'] && $saved['account_kind'] === 'bank', 'cash account fields were not stored');
    ca_check((int) $saved['active'] === 1 && $saved['gl_account_id'] === null, 'new cash account should be active and unmapped');

    [$status, $again] = $api($admin, 'POST', '/cash-accounts', $payload);
    ca_check($status < 300 && (int) ($again['id'] ?? 0) === $cashId, 'replayed cash create was not idempotent');
    [$status] = $api($admin, 'POST', '/cash-accounts', ['name' => "$tag other"] + $payload);
    ca_check($status === 422, "conflicting cash replay returned $status");
    [$status] = $api($admin, 'POST', '/cash-accounts', ['code' => $tag.'X', 'idempotency_key' => "$tag-noname"]);
    ca_check($status === 422, "missing cash name returned $status");

    [$status, $detail] = $api($admin, 'GET', "/cash-accounts/$cashId");
    $detailJson = json_encode($detail, JSON_UNESCAPED_UNICODE);
    ca_check($status === 200 && str_contains((string) $detailJson, $tag) && str_contains((string) $detailJson, $payload['iban']), 'detail omitted code or IBAN');

    [$status] = $api($admin, 'PUT', "/cash-accounts/$cashId", ['name' => 'hijack']);
    ca_check($status === 403, "cash account update returned $status");
    ca_check($one('SELECT name FROM acc_cash_accounts WHERE id=?', [$cashId]) === $payload['name'], 'cash account was updated');

    $limited = clone $admin;
    $limited->forceFill(['super_admin' => false]);
    [$status] = $api($limited, 'POST', '/cash-accounts', ['idempotency_key' => "$tag-deny"] + $payload);
    ca_check($status === 403, "user without Spatie permission returned $status");

    Tenant::bindServiceContext($wid, ['accounting.view', 'accounting.master.manage'], $uid);
    ca_expect('permission_denied', fn () => ShellFormDomain::save('treasury', 'cash_accounts', $wid, $cid, $uid, $payload, null, "$tag-root"));
    InProcessKernel::clearScope();

    Tenant::bindServiceContext($wid, ['accounting.treasury.manage'], $uid);
    ca_expect('برای این حساب خزانه، نگاشت دفتر کل تنظیم نشده است.', function () use ($wid, $cid, $cashId) {
        ArSettlementDomain::resolveCashGl($wid, $cid, $cashId);
    });
    ca_expect('برای این حساب خزانه، نگاشت دفتر کل تنظیم نشده است.', function () use ($wid, $cid, $uid, $partyId, $cashId, $tag) {
        ArSettlementDomain::createDraftReceipt($wid, $cid, $uid, [
            'party_id' => $partyId,
            'cash_account_id' => $cashId,
            'payment_method' => 'bank_transfer',
            'receipt_date' => date('Y-m-d'),
            'amount' => '100',
            'idempotency_key' => substr(hash('sha256', $tag.'-rcpt'), 0, 32),
        ]);
    });
    InProcessKernel::clearScope();

    [$status, $mapBody] = $api($admin, 'POST', '/cash-accounts/actions/sor-cash-gl/run', [
        'ids' => [$cashId],
        'gl_account_id' => $cashGl1101,
    ]);
    ca_check($status < 300, 'per-account cash GL mapping failed: '.json_encode($mapBody, JSON_UNESCAPED_UNICODE));
    ca_check((int) $one('SELECT gl_account_id FROM acc_cash_accounts WHERE id=?', [$cashId]) === $cashGl1101, 'per-account GL map was not stored');
    Tenant::bindServiceContext($wid, ['accounting.treasury.manage', 'accounting.settings.manage'], $uid);
    ca_check(ArSettlementDomain::resolveCashGl($wid, $cid, $cashId) === $cashGl1101, 'resolveCashGl did not use the per-account map');
    InProcessKernel::clearScope();

    $db->prepare('INSERT INTO acc_accounts (workspace_id,company_id,code,name,account_type,allow_posting,active,created_at,updated_at) VALUES (?,?,?,?,?,?,1,NOW(),NOW())')
        ->execute([$wid, $cid, $tag.'AR', "$tag دریافتنی", 'asset', 1]);
    $tempAccountId = (int) $db->lastInsertId();
    Tenant::bindServiceContext($wid, ['accounting.settings.manage'], $uid);
    AccountingPostingDomain::setCompanyMap($wid, $cid, $uid, [
        'receivable_account_id' => $tempAccountId,
        'revenue_account_id' => $rev4101,
    ]);
    InProcessKernel::clearScope();

    $db->prepare('UPDATE acc_cash_accounts SET gl_account_id=NULL WHERE id=?')->execute([$cashId]);
    [$status, $companyMap] = $api($admin, 'POST', '/cash-accounts/actions/sor-cash-gl-company/run', [
        'ids' => [$cashId],
        'cash_gl_account_id' => $cashGl1101,
    ]);
    ca_check($status < 300, 'company cash GL fallback failed: '.json_encode($companyMap, JSON_UNESCAPED_UNICODE));
    ca_check((int) $one('SELECT cash_gl_account_id FROM erp_ar_company_maps WHERE workspace_id=? AND company_id=?', [$wid, $cid]) === $cashGl1101, 'company cash fallback was not stored');
    Tenant::bindServiceContext($wid, ['accounting.treasury.manage'], $uid);
    ca_check(ArSettlementDomain::resolveCashGl($wid, $cid, $cashId) === $cashGl1101, 'resolveCashGl did not use the company fallback');
    InProcessKernel::clearScope();

    Tenant::bindServiceContext($wid, ['accounting.view'], $uid);
    ca_expect('permission_denied', fn () => ShellFormDomain::action('treasury.cash_gl_company', '', $wid, $cid, $uid, $cashId, ['cash_gl_account_id' => $cashGl1101]));
    InProcessKernel::clearScope();

    ca_check([
        (int) $one('SELECT COUNT(*) FROM acc_vouchers WHERE workspace_id=? AND company_id=?', [$wid, $cid]),
        (int) $one('SELECT COUNT(*) FROM acc_cash_transactions WHERE workspace_id=? AND company_id=?', [$wid, $cid]),
    ] === $ledgerBefore, 'cash master create or mapping posted GL or cash');
    $bnkAfter = $db->query("SELECT id,code,name,iban,gl_account_id FROM acc_cash_accounts WHERE code='BNK-1'")->fetch(PDO::FETCH_ASSOC);
    ca_check($bnkAfter == $bnkBefore, 'seed BNK-1 changed');
} catch (Throwable $e) {
    $failure = $e->getMessage().' @'.$e->getFile().':'.$e->getLine();
} finally {
    InProcessKernel::clearScope();
    if ($cashId > 0) {
        $db->prepare('DELETE FROM erp_ar_cash_gl_map_audit WHERE cash_account_id=?')->execute([$cashId]);
        $db->prepare('DELETE FROM acc_cash_accounts WHERE id=? AND code=?')->execute([$cashId, $tag]);
    }
    $db->prepare('DELETE FROM acc_cash_accounts WHERE workspace_id=? AND code LIKE ?')->execute([$wid, $tag.'%']);
    if ($mapBefore === null) {
        $db->prepare('DELETE FROM erp_ar_company_maps WHERE workspace_id=? AND company_id=?')->execute([$wid, $cid]);
    } else {
        $db->prepare('UPDATE erp_ar_company_maps SET receivable_account_id=?, revenue_account_id=?, tax_account_id=?, cash_gl_account_id=?, updated_by=?, updated_at=? WHERE workspace_id=? AND company_id=?')
            ->execute([
                $mapBefore['receivable_account_id'],
                $mapBefore['revenue_account_id'],
                $mapBefore['tax_account_id'],
                $mapBefore['cash_gl_account_id'],
                $mapBefore['updated_by'],
                $mapBefore['updated_at'],
                $wid,
                $cid,
            ]);
    }
    if ($tempAccountId > 0) {
        $db->prepare('DELETE FROM acc_accounts WHERE id=? AND code=?')->execute([$tempAccountId, $tag.'AR']);
    }
    $db->prepare('DELETE FROM shell_form_writes WHERE workspace_id=? AND idempotency_key LIKE ?')->execute([$wid, "$tag-%"]);
    $db->prepare("DELETE FROM audit_logs WHERE workspace_id=? AND id>? AND (action LIKE 'acc.cash.%' OR action LIKE 'ar.%' OR action LIKE 'shell.%')")->execute([$wid, $auditStart]);
}

if ($failure !== null) {
    fwrite(STDERR, "FAIL: $failure\n");
    exit(1);
}
echo "CASH ACCOUNT FORM TEST: PASS\n";
