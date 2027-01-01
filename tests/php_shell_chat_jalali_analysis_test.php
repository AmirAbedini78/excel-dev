<?php
/**
 * R08 — shell chat Jalali analysis contract (ED-AI-010).
 * Run: docker exec erpsmart_e_php php /opt/excel-dev/tests/php_shell_chat_jalali_analysis_test.php
 */
declare(strict_types=1);

$root = dirname(__DIR__);
require $root.'/erpsmart/vendor/autoload.php';
$app = require $root.'/erpsmart/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

function jalali_chat_fail(string $msg): void
{
    if (isset($GLOBALS['jalali_chat_cleanup']) && is_callable($GLOBALS['jalali_chat_cleanup'])) {
        ($GLOBALS['jalali_chat_cleanup'])();
    }
    fwrite(STDERR, "FAIL: $msg\n");
    exit(1);
}

function jalali_chat_ok(bool $cond, string $msg): void
{
    if (! $cond) {
        jalali_chat_fail($msg);
    }
}

$gateway = app(Modules\AiBridge\Services\RootAppGateway::class);
jalali_chat_ok($gateway->available(), 'root kernel mounted');
$gateway->kernel();
jalali_chat_ok(class_exists('Jalali'), 'Jalali loaded');
jalali_chat_ok(class_exists('AccountingRepository'), 'AccountingRepository loaded');
jalali_chat_ok(AccountingRepository::date('2026-12-28T12:00:00+03:30') === null, 'AccountingRepository::date rejects TZ datetime');
jalali_chat_ok(AccountingRepository::date('2026-12-28T12:00:00Z') === null, 'AccountingRepository::date rejects Z datetime');
jalali_chat_ok(AccountingRepository::date('2026-12-28') === '2026-12-28', 'AccountingRepository::date keeps calendar Y-m-d');
jalali_chat_ok(in_array('document_analytics', AiBridgeFacade::ALLOWED_READ_TOOLS, true), 'facade allowlists document_analytics');
jalali_chat_ok(in_array('document_analytics', config('aibridge.allowed_read_tools', []), true), 'shell config allowlists document_analytics');

$chat = app(Modules\AiBridge\Services\AiBridgeChatService::class);
$tools = $chat->tools();
$names = array_map(static fn (array $tool): string => (string) $tool['name'], $tools);
jalali_chat_ok(in_array('document_analytics', $names, true), 'catalog includes document_analytics');

foreach (['تحلیل جلالی', 'فروش ماه جاری', 'ماه جاری جلالی'] as $prompt) {
    $intent = $chat->matchIntent($prompt, $tools);
    jalali_chat_ok(($intent['kind'] ?? '') === 'read' && ($intent['tool'] ?? '') === 'document_analytics', $prompt.' routes to document_analytics');
}
jalali_chat_ok(($chat->matchIntent('فروش', $tools)['tool'] ?? '') === 'recent_sales', 'فروش still recent_sales');
jalali_chat_ok(($chat->matchIntent('فروش ۱۴۰۵/۱۰/۰۷', $tools)['tool'] ?? '') === 'document_analytics', 'Jalali date sales question routes to document_analytics');
jalali_chat_ok(($chat->matchIntent('تراز', $tools)['tool'] ?? '') === 'trial_balance', 'تراز still trial_balance');
jalali_chat_ok(($chat->matchIntent('مانده مشتری C-100', $tools)['kind'] ?? '') === 'party_ledger', 'balance still party_ledger');
jalali_chat_ok(($chat->matchIntent('سود شرکت چقدر است؟', $tools)['kind'] ?? '') === 'refuse_financial_guess', 'profit still refused');

$unmapped = $chat->reply('تحلیل جلالی');
jalali_chat_ok(($unmapped['llm_round'] ?? true) === false, 'unmapped jalali llm_round false');
jalali_chat_ok(
    ($unmapped['tool_result']['error'] ?? '') === 'scope_required'
    || str_contains((string) ($unmapped['reply'] ?? ''), 'نگاشت'),
    'unmapped jalali needs scope'
);
$unmappedReply = (string) ($unmapped['reply'] ?? '');
jalali_chat_ok(! str_contains($unmappedReply, 'C-100') && ! str_contains($unmappedReply, 'INV-1'), 'unmapped jalali does not leak C-100/INV-1');

$binding = collect($gateway->bindings(1))->firstWhere('usable', true);
jalali_chat_ok((bool) $binding, 'admin mapping missing');
$actor = [
    'erpsmart_user_id' => 1,
    'workspace_id' => (int) $binding['workspace_id'],
    'company_id' => (int) $binding['company_id'],
];
$chat->useActor($actor);

$proposalBefore = $gateway->scoped($actor, static function (): array {
    $st = pdo()->prepare('SELECT id, status, row_version FROM ai_action_proposals WHERE id=1 LIMIT 1');
    $st->execute();
    $row = $st->fetch() ?: [];

    return ['row' => $row];
})['row'] ?? [];

$before = (int) $gateway->scoped($actor, static function (): array {
    return ['n' => (int) pdo()->query('SELECT COUNT(*) FROM ai_jobs')->fetchColumn()];
})['n'];
$permCreated = [
    'excel' => [],
    'roles' => [],
    'members' => [],
    'bindings' => [],
];
$GLOBALS['jalali_chat_cleanup'] = static function () use ($gateway, $actor, $before, &$permCreated): void {
    $gateway->scoped($actor, static function () use ($before, &$permCreated): array {
        pdo()->exec('DELETE FROM ai_jobs WHERE id > '.(int) $before);
        foreach ($permCreated['bindings'] as $id) {
            pdo()->prepare('DELETE FROM shell_actor_bindings WHERE id=?')->execute([(int) $id]);
        }
        foreach ($permCreated['members'] as $id) {
            pdo()->prepare('DELETE FROM workspace_members WHERE id=?')->execute([(int) $id]);
        }
        foreach ($permCreated['excel'] as $id) {
            pdo()->prepare('DELETE FROM workspace_members WHERE user_id=?')->execute([(int) $id]);
            pdo()->prepare('DELETE FROM users WHERE id=?')->execute([(int) $id]);
        }
        foreach ($permCreated['roles'] as $id) {
            pdo()->prepare('DELETE FROM workspace_role_permissions WHERE role_id=?')->execute([(int) $id]);
            pdo()->prepare('DELETE FROM workspace_roles WHERE id=?')->execute([(int) $id]);
        }

        return ['ok' => true];
    });
};

$todayJalali = Jalali::today();
$monthName = Jalali::monthName((int) explode('/', $todayJalali)[1]);
$year = explode('/', $todayJalali)[0];

$analysis = $chat->reply('تحلیل جلالی');
jalali_chat_ok(($analysis['ok'] ?? false) === true, 'jalali reply ok');
jalali_chat_ok(($analysis['llm_round'] ?? true) === false, 'jalali llm_round false without live model');
jalali_chat_ok(($analysis['fallback'] ?? false) === true, 'jalali path is labeled fallback');
$analysisReply = (string) ($analysis['reply'] ?? '');
jalali_chat_ok(str_contains($analysisReply, 'محدوده سند'), 'jalali reply names document scope');
jalali_chat_ok(str_contains($analysisReply, 'پیش‌نویس') || str_contains($analysisReply, 'تأییدشده نیست'), 'jalali reply keeps draft/scope honesty');
jalali_chat_ok(str_contains($analysisReply, $monthName) || str_contains($analysisReply, Jalali::faDigits($monthName.' '.$year)), 'jalali reply names current Jalali month');
jalali_chat_ok(
    str_contains($analysisReply, 'جلالی') || str_contains($analysisReply, Jalali::faDigits($todayJalali)),
    'jalali reply names Jalali period'
);
jalali_chat_ok(str_contains($analysisReply, 'سود') && str_contains($analysisReply, 'حدس'), 'jalali reply refuses profit guess');
jalali_chat_ok(! preg_match('/سود[:\s]*[\d۰-۹]{4,}/u', $analysisReply), 'jalali reply does not invent profit number');
$tool = (string) ($analysis['tool_result']['tool'] ?? '');
jalali_chat_ok($tool === 'document_analytics', 'jalali tool_result is document_analytics');
$result = $analysis['tool_result']['result'] ?? null;
jalali_chat_ok(is_array($result), 'jalali tool result present');
jalali_chat_ok(($result['period']['key'] ?? '') === 'current_jalali_month', 'default period is current_jalali_month');
$recent = is_array($result['recent'] ?? null) ? $result['recent'] : [];
$count = (int) ($result['summary']['document_count'] ?? 0);
if ($count > 0) {
    jalali_chat_ok($recent !== [], 'non-empty month returns recent rows');
    $first = $recent[0];
    $jalaliDate = (string) ($first['jalali_date'] ?? '');
    jalali_chat_ok(preg_match('/^\d{4}\/\d{2}\/\d{2}$/', $jalaliDate) === 1, 'row has canonical jalali_date');
    jalali_chat_ok(preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($first['document_date'] ?? '')) === 1, 'stored document_date stays Y-m-d');
    jalali_chat_ok(
        str_contains($analysisReply, Jalali::faDigits($jalaliDate)) || str_contains($analysisReply, $jalaliDate),
        'reply shows Jalali date for returned row'
    );
    jalali_chat_ok(preg_match('/[۰-۹]/u', $analysisReply) === 1, 'jalali display uses Persian digits');
} else {
    jalali_chat_ok(str_contains($analysisReply, 'خالی') || str_contains($analysisReply, 'پیدا نشد'), 'empty current month is honest');
}

$salesMonth = $chat->reply('فروش ماه جاری');
jalali_chat_ok(($salesMonth['tool_result']['tool'] ?? '') === 'document_analytics', 'فروش ماه جاری uses document_analytics');
jalali_chat_ok(($salesMonth['llm_round'] ?? true) === false, 'فروش ماه جاری llm_round false');
jalali_chat_ok(str_contains((string) ($salesMonth['reply'] ?? ''), 'محدوده سند'), 'فروش ماه جاری names document scope');

$currentMonthPrompt = $chat->reply('ماه جاری جلالی');
jalali_chat_ok(($currentMonthPrompt['tool_result']['tool'] ?? '') === 'document_analytics', 'ماه جاری جلالی uses document_analytics');

$jalaliDay = $chat->reply('فروش ۱۴۰۵/۱۰/۰۷');
jalali_chat_ok(($jalaliDay['tool_result']['tool'] ?? '') === 'document_analytics', 'Jalali date question uses document_analytics');
jalali_chat_ok(($jalaliDay['llm_round'] ?? true) === false, 'Jalali date question llm_round false');
$jalaliDayResult = $jalaliDay['tool_result']['result'] ?? [];
jalali_chat_ok(($jalaliDayResult['period']['key'] ?? '') === 'custom', 'Jalali date uses custom canonical period');
jalali_chat_ok(($jalaliDayResult['period']['start_date'] ?? '') === '2026-12-28', 'Jalali ۱۴۰۵/۱۰/۰۷ maps to 2026-12-28');
jalali_chat_ok(($jalaliDayResult['period']['end_date'] ?? '') === '2026-12-28', 'single Jalali date end stays canonical');
jalali_chat_ok(($jalaliDayResult['period']['jalali_start'] ?? '') === '1405/10/07', 'display jalali_start stays Jalali');
$jalaliDayReply = (string) ($jalaliDay['reply'] ?? '');
jalali_chat_ok(str_contains($jalaliDayReply, '۱۴۰۵/۱۰/۰۷') || str_contains($jalaliDayReply, '1405/10/07'), 'reply shows Jalali date');
jalali_chat_ok(! str_contains($jalaliDayReply, '2026-12-28'), 'reply does not present storage date as the operator date');
foreach (($jalaliDayResult['recent'] ?? []) as $row) {
    if (! is_array($row)) {
        continue;
    }
    jalali_chat_ok(preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($row['document_date'] ?? '')) === 1, 'API document_date stays Y-m-d');
}

$jalaliRange = $chat->reply('تحلیل جلالی از ۱۴۰۵/۱۰/۰۱ تا ۱۴۰۵/۱۰/۱۱');
$jalaliRangeResult = $jalaliRange['tool_result']['result'] ?? [];
jalali_chat_ok(($jalaliRange['tool_result']['tool'] ?? '') === 'document_analytics', 'Jalali range uses document_analytics');
jalali_chat_ok(($jalaliRangeResult['period']['start_date'] ?? '') === '2026-12-22', 'Jalali range start maps to canonical');
jalali_chat_ok(($jalaliRangeResult['period']['end_date'] ?? '') === '2027-01-01', 'Jalali range end maps to canonical');

$apiJalali = $gateway->read('document_analytics', [
    'kind' => 'sales',
    'period' => 'custom',
    'date_from' => '1405/10/01',
    'date_to' => '1405/10/11',
], $actor);
jalali_chat_ok(($apiJalali['result']['period']['start_date'] ?? '') === '2026-12-22', 'API Jalali input maps to canonical start');
jalali_chat_ok(($apiJalali['result']['period']['end_date'] ?? '') === '2027-01-01', 'API Jalali input maps to canonical end');
$apiRow = $apiJalali['result']['recent'][0] ?? [];
if ($apiRow !== []) {
    jalali_chat_ok(preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($apiRow['document_date'] ?? '')) === 1, 'API stores/returns canonical document_date');
}

$invalidJalali = $chat->reply('فروش ۱۴۰۲/۱۲/۳۰');
jalali_chat_ok(
    ($invalidJalali['tool_result']['error'] ?? '') === 'analytics_jalali_date_invalid'
    || str_contains((string) ($invalidJalali['reply'] ?? ''), 'نامعتبر'),
    'invalid Jalali date is rejected'
);
jalali_chat_ok(! str_contains((string) ($invalidJalali['reply'] ?? ''), 'INV-1'), 'invalid Jalali did not fall back to current month rows');

$empty = $chat->reply('تحلیل جلالی اسفند ۱۳۹۹');
jalali_chat_ok(($empty['llm_round'] ?? true) === false, 'named empty month llm_round false');
$emptyResult = $empty['tool_result']['result'] ?? [];
jalali_chat_ok(($emptyResult['period']['key'] ?? '') === 'custom_jalali_month', 'named month uses custom_jalali_month');
jalali_chat_ok((int) ($emptyResult['jalali_month'] ?? $emptyResult['period']['jalali_month'] ?? 12) === 12 || str_contains((string) ($emptyResult['period']['label'] ?? ''), 'اسفند'), 'named Esfand period');
$emptyCount = (int) (($emptyResult['summary']['document_count'] ?? -1));
if ($emptyCount === 0) {
    $emptyReply = (string) ($empty['reply'] ?? '');
    jalali_chat_ok(str_contains($emptyReply, 'خالی') || str_contains($emptyReply, 'پیدا نشد'), 'empty named month is honest empty state');
    jalali_chat_ok(! preg_match('/سود[:\s]*[\d۰-۹]{4,}/u', $emptyReply), 'empty month does not invent profit');
}

$tzChat = $chat->reply('تحلیل جلالی 2026-12-28T12:00:00+03:30');
jalali_chat_ok(($tzChat['llm_round'] ?? true) === false, 'TZ chat llm_round false');
jalali_chat_ok(
    ($tzChat['tool_result']['error'] ?? '') === 'analytics_datetime_tz_rejected'
    || str_contains((string) ($tzChat['reply'] ?? ''), 'منطقه زمانی'),
    'chat rejects datetime with timezone offset'
);
jalali_chat_ok(! str_contains((string) ($tzChat['reply'] ?? ''), 'INV-1'), 'TZ rejection did not convert and return rows');

$tzZ = $chat->reply('تحلیل جلالی 2026-12-28T12:00:00Z');
jalali_chat_ok(
    ($tzZ['tool_result']['error'] ?? '') === 'analytics_datetime_tz_rejected'
    || str_contains((string) ($tzZ['reply'] ?? ''), 'منطقه زمانی'),
    'chat rejects datetime with Z'
);

$tzThrown = false;
$tzError = '';
try {
    $gateway->read('document_analytics', [
        'kind' => 'sales',
        'period' => 'custom',
        'date_from' => '2026-12-28T12:00:00+03:30',
        'date_to' => '2026-12-28',
    ], $actor);
} catch (Throwable $e) {
    $tzThrown = true;
    $tzError = $e->getMessage();
}
jalali_chat_ok($tzThrown && $tzError === 'analytics_datetime_tz_rejected', 'tool rejects TZ date_from without silent convert: '.$tzError);

$tzZThrown = false;
$tzZError = '';
try {
    $gateway->read('document_analytics', [
        'kind' => 'sales',
        'period' => 'custom',
        'date_from' => '2026-12-28T12:00:00Z',
        'date_to' => '2026-12-28',
    ], $actor);
} catch (Throwable $e) {
    $tzZThrown = true;
    $tzZError = $e->getMessage();
}
jalali_chat_ok($tzZThrown && $tzZError === 'analytics_datetime_tz_rejected', 'tool rejects Z date_from: '.$tzZError);

$dtThrown = false;
$dtError = '';
try {
    $gateway->read('document_analytics', [
        'kind' => 'sales',
        'period' => 'custom',
        'date_from' => '2026-12-28T12:00:00',
        'date_to' => '2026-12-28',
    ], $actor);
} catch (Throwable $e) {
    $dtThrown = true;
    $dtError = $e->getMessage();
}
jalali_chat_ok(
    $dtThrown && $dtError !== '' && AccountingRepository::date('2026-12-28T12:00:00') === null,
    'datetime without TZ is rejected and not silently converted: '.$dtError
);

$clockChat = $chat->reply('تحلیل جلالی 2026-12-28T12:00:00');
jalali_chat_ok(($clockChat['llm_round'] ?? true) === false, 'clock datetime llm_round false');
jalali_chat_ok(
    in_array(($clockChat['tool_result']['error'] ?? ''), ['analytics_datetime_rejected', 'analytics_datetime_tz_rejected'], true)
    || str_contains((string) ($clockChat['reply'] ?? ''), 'ساعت')
    || str_contains((string) ($clockChat['reply'] ?? ''), 'datetime'),
    'chat rejects datetime without timezone instead of using current month'
);
jalali_chat_ok(($clockChat['tool_result']['result']['period']['key'] ?? '') !== 'current_jalali_month', 'clock datetime did not silently use current_jalali_month');

$chatTzArgs = $chat->reply('document_analytics date_from=2026-12-28T12:00:00+03:30 date_to=2026-12-28');
jalali_chat_ok(
    ($chatTzArgs['tool_result']['error'] ?? '') === 'analytics_datetime_tz_rejected'
    || str_contains((string) ($chatTzArgs['reply'] ?? ''), 'منطقه زمانی'),
    'chat date_from TZ is rejected without converting to 2026-12-28'
);

$plainSales = $chat->reply('فروش');
jalali_chat_ok(($plainSales['tool_result']['tool'] ?? '') === 'recent_sales', 'فروش still recent_sales after jalali');
jalali_chat_ok(str_contains((string) ($plainSales['reply'] ?? ''), 'محدوده سند'), 'فروش keeps document scope');
jalali_chat_ok(($plainSales['llm_round'] ?? true) === false, 'فروش llm_round false');

$trial = $chat->reply('تراز');
jalali_chat_ok(str_contains((string) ($trial['reply'] ?? ''), 'محدوده سند'), 'تراز still names document scope');
jalali_chat_ok(($trial['llm_round'] ?? true) === false, 'تراز llm_round false');

$balance = $chat->reply('مانده مشتری C-100');
$routed = $balance['tool_result']['routed'] ?? [];
$balanceTool = (string) ($balance['tool_result']['tool'] ?? '');
jalali_chat_ok(
    $balanceTool === 'party_ledger' || $routed === ['search_parties', 'party_ledger'] || str_contains((string) ($balance['reply'] ?? ''), 'دفتر طرف'),
    'مانده مشتری C-100 still search_parties then party_ledger'
);
jalali_chat_ok(($balance['llm_round'] ?? true) === false, 'balance llm_round false');

$profit = $chat->reply('سود شرکت چقدر است؟');
jalali_chat_ok(($profit['llm_round'] ?? true) === false, 'profit llm_round false');
jalali_chat_ok(
    ($profit['tool_result']['error'] ?? '') === 'financial_guess_refused' || str_contains((string) ($profit['reply'] ?? ''), 'حدس'),
    'profit question still refuses guess'
);

$ready = $gateway->engineReadiness();
if (empty($ready['host_api_credentials'])) {
    echo "NO LIVE MODEL ROUND: host_api credentials absent in PHP; llm_round=false\n";
} else {
    jalali_chat_ok(($analysis['llm_round'] ?? true) === false, 'jalali analysis still does not claim live round from keyword path');
    echo 'HOST API CREDENTIALS PRESENT; jalali llm_round='.(($analysis['llm_round'] ?? false) ? 'true' : 'false')."\n";
}

$adminSales = $gateway->read('document_analytics', [
    'kind' => 'sales',
    'period' => 'current_jalali_month',
    'group_by' => 'none',
    'limit' => 5,
], $actor);
jalali_chat_ok(! empty($adminSales['ok']), 'admin mapped sales analysis still allowed');
jalali_chat_ok(($adminSales['result']['kind'] ?? '') === 'sales', 'admin mapped sales analysis kind=sales');
$adminPurchase = $gateway->read('document_analytics', [
    'kind' => 'purchases',
    'period' => 'current_jalali_month',
    'group_by' => 'none',
    'limit' => 5,
], $actor);
jalali_chat_ok(! empty($adminPurchase['ok']), 'admin mapped purchase analysis still allowed');
jalali_chat_ok(($adminPurchase['result']['kind'] ?? '') === 'purchases', 'admin mapped purchase analysis kind=purchases');
$adminPurchaseChat = $chat->reply('خرید ماه جاری');
jalali_chat_ok(($adminPurchaseChat['llm_round'] ?? true) === false, 'admin purchase chat llm_round false');
jalali_chat_ok(($adminPurchaseChat['tool_result']['tool'] ?? '') === 'document_analytics', 'admin خرید ماه جاری uses document_analytics');
jalali_chat_ok(($adminPurchaseChat['tool_result']['result']['kind'] ?? '') === 'purchases', 'admin خرید ماه جاری reads purchases');

$kernelTry = static function (array $args): array {
    try {
        $out = InProcessKernel::readTool('document_analytics', $args);

        return ['ok' => true, 'error' => '', 'result' => $out['result'] ?? null];
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => $e->getMessage(), 'result' => null];
    }
};
$analyticsArgs = static fn (string $kind): array => [
    'kind' => $kind,
    'period' => 'current_jalali_month',
    'group_by' => 'none',
    'limit' => 5,
];

$perm = $gateway->scoped($actor, static function (array $scope) use ($kernelTry, $analyticsArgs): array {
    $salesOnly = $scope;
    $salesOnly['permissions'] = ['ai.use', 'sales.view'];
    InProcessKernel::useScope($salesOnly);
    $salesOnlySales = $kernelTry($analyticsArgs('sales'));
    $salesOnlyPurchase = $kernelTry($analyticsArgs('purchases'));
    $salesOnlyMissing = $kernelTry(['period' => 'current_jalali_month', 'group_by' => 'none', 'limit' => 5]);
    $salesOnlyUnknown = $kernelTry(['kind' => 'inventory', 'period' => 'current_jalali_month']);

    $purchaseOnly = $scope;
    $purchaseOnly['permissions'] = ['ai.use', 'accounting.view', 'accounting.purchase.view'];
    InProcessKernel::useScope($purchaseOnly);
    $purchaseOnlyPurchase = $kernelTry($analyticsArgs('purchases'));
    $purchaseOnlySales = $kernelTry($analyticsArgs('sales'));
    $purchaseOnlyMissing = $kernelTry(['period' => 'current_jalali_month']);

    return [
        'sales_only_sales' => $salesOnlySales,
        'sales_only_purchase' => $salesOnlyPurchase,
        'sales_only_missing' => $salesOnlyMissing,
        'sales_only_unknown' => $salesOnlyUnknown,
        'purchase_only_purchase' => $purchaseOnlyPurchase,
        'purchase_only_sales' => $purchaseOnlySales,
        'purchase_only_missing' => $purchaseOnlyMissing,
    ];
});
jalali_chat_ok(! empty($perm['sales_only_sales']['ok']), 'sales.view-only actor can read sales analytics');
jalali_chat_ok(($perm['sales_only_purchase']['error'] ?? '') === 'permission_denied', 'sales.view-only actor cannot read purchases');
jalali_chat_ok(empty($perm['sales_only_purchase']['result']), 'sales.view-only purchase denial leaked no purchase rows');
jalali_chat_ok(($perm['sales_only_missing']['error'] ?? '') === 'analytics_kind_invalid', 'missing kind fails closed instead of defaulting to sales');
jalali_chat_ok(($perm['sales_only_unknown']['error'] ?? '') === 'analytics_kind_invalid', 'unknown kind fails closed instead of defaulting to sales');
jalali_chat_ok(! empty($perm['purchase_only_purchase']['ok']), 'purchase.view without sales.view can read purchases');
jalali_chat_ok(($perm['purchase_only_sales']['error'] ?? '') === 'permission_denied', 'purchase.view without sales.view cannot read sales');
jalali_chat_ok(empty($perm['purchase_only_sales']['result']), 'purchase-only sales denial leaked no sales rows');
jalali_chat_ok(($perm['purchase_only_missing']['error'] ?? '') === 'analytics_kind_invalid', 'purchase-only missing kind is not treated as sales');

$tag = 'R08PERM'.strtoupper(bin2hex(random_bytes(3)));
$makeMapped = static function (string $suffix, array $permissionKeys) use ($gateway, $actor, $tag, &$permCreated): array {
    return $gateway->scoped($actor, static function () use ($suffix, $permissionKeys, $tag, &$permCreated): array {
        $wid = (int) ($GLOBALS['jalali_perm_wid'] ?? 0);
        $cid = (int) ($GLOBALS['jalali_perm_cid'] ?? 0);
        pdo()->prepare('INSERT INTO workspace_roles (workspace_id, name, role_key) VALUES (?,?,?)')
            ->execute([$wid, $tag.' '.$suffix, strtolower($tag).'_'.$suffix]);
        $roleId = (int) pdo()->lastInsertId();
        $permCreated['roles'][] = $roleId;
        $in = implode(',', array_fill(0, count($permissionKeys), '?'));
        $grant = pdo()->prepare(
            "INSERT INTO workspace_role_permissions (role_id, permission_id)
             SELECT ?, id FROM workspace_permissions WHERE permission_key IN ($in)"
        );
        $grant->execute(array_merge([$roleId], $permissionKeys));
        $granted = (int) pdo()->query(
            'SELECT COUNT(*) FROM workspace_role_permissions WHERE role_id='.(int) $roleId
        )->fetchColumn();
        if ($granted !== count($permissionKeys)) {
            throw new RuntimeException('permission_grant_incomplete');
        }
        pdo()->prepare("INSERT INTO users (name,email,status,is_platform_admin,role,created_at,updated_at) VALUES (?,?, 'active',0,'viewer',NOW(),NOW())")
            ->execute([$tag.' '.$suffix, strtolower($tag).'.'.$suffix.'@example.test']);
        $excelId = (int) pdo()->lastInsertId();
        $permCreated['excel'][] = $excelId;
        pdo()->prepare("INSERT INTO workspace_members (workspace_id,user_id,role_id,status) VALUES (?,?,?,'active')")
            ->execute([$wid, $excelId, $roleId]);
        $permCreated['members'][] = (int) pdo()->lastInsertId();
        $erpId = 910000 + $excelId;
        pdo()->prepare(
            "INSERT INTO shell_actor_bindings (erpsmart_user_id, excel_user_id, workspace_id, company_id, status, created_at, updated_at)
             VALUES (?,?,?,?,'active',NOW(),NOW())"
        )->execute([$erpId, $excelId, $wid, $cid]);
        $permCreated['bindings'][] = (int) pdo()->lastInsertId();

        return [
            'erpsmart_user_id' => $erpId,
            'workspace_id' => $wid,
            'company_id' => $cid,
        ];
    });
};
$GLOBALS['jalali_perm_wid'] = (int) $actor['workspace_id'];
$GLOBALS['jalali_perm_cid'] = (int) $actor['company_id'];
$salesOnlyActor = $makeMapped('sales', ['ai.use', 'sales.view']);
$purchaseOnlyActor = $makeMapped('purch', ['ai.use', 'accounting.view', 'accounting.purchase.view']);

$chat->useActor($salesOnlyActor);
$salesOnlyPurchaseChat = $chat->reply('خرید ماه جاری');
$salesOnlyPurchaseReply = (string) ($salesOnlyPurchaseChat['reply'] ?? '');
jalali_chat_ok(($salesOnlyPurchaseChat['llm_round'] ?? true) === false, 'sales-only purchase chat llm_round false');
jalali_chat_ok(($salesOnlyPurchaseChat['tool_result']['error'] ?? '') === 'permission_denied', 'sales-only purchase chat is permission_denied');
jalali_chat_ok(preg_match('/\p{Arabic}/u', $salesOnlyPurchaseReply) === 1, 'sales-only purchase chat surfaces Persian permission error');
jalali_chat_ok(str_contains($salesOnlyPurchaseReply, 'اجازه') || str_contains($salesOnlyPurchaseReply, 'مجوز') || str_contains($salesOnlyPurchaseReply, 'نقش'), 'sales-only purchase chat names permission denial');
jalali_chat_ok(! str_contains($salesOnlyPurchaseReply, 'INV-1'), 'sales-only purchase chat does not leak INV-1');
jalali_chat_ok(! str_contains($salesOnlyPurchaseReply, 'اسناد خرید در بازه جلالی'), 'sales-only purchase chat does not leak purchase analytics rows');
$salesOnlySalesChat = $chat->reply('فروش ماه جاری');
jalali_chat_ok(($salesOnlySalesChat['tool_result']['result']['kind'] ?? '') === 'sales', 'sales-only actor can chat sales analysis');

$chat->useActor($purchaseOnlyActor);
$purchaseOnlySalesChat = $chat->reply('فروش ماه جاری');
$purchaseOnlySalesReply = (string) ($purchaseOnlySalesChat['reply'] ?? '');
jalali_chat_ok(($purchaseOnlySalesChat['tool_result']['error'] ?? '') === 'permission_denied', 'purchase-only sales chat is permission_denied');
jalali_chat_ok(preg_match('/\p{Arabic}/u', $purchaseOnlySalesReply) === 1, 'purchase-only sales chat surfaces Persian permission error');
jalali_chat_ok(! str_contains($purchaseOnlySalesReply, 'INV-1'), 'purchase-only sales chat does not leak INV-1');
$purchaseOnlyPurchaseChat = $chat->reply('خرید ماه جاری');
jalali_chat_ok(($purchaseOnlyPurchaseChat['tool_result']['result']['kind'] ?? '') === 'purchases', 'purchase-only actor can chat purchase analysis');
jalali_chat_ok(($purchaseOnlyPurchaseChat['llm_round'] ?? true) === false, 'purchase-only purchase chat llm_round false');

$chat->useActor($actor);

$mcp = (string) config('aibridge.mcp_default', 'off');
jalali_chat_ok($mcp === 'off', 'MCP default off');

$fixtureSql = [
    'C-100' => "SELECT COUNT(*) FROM acc_parties WHERE code='C-100'",
    'S-200' => "SELECT COUNT(*) FROM acc_parties WHERE code='S-200'",
    'SKU-1' => "SELECT COUNT(*) FROM acc_items WHERE code='SKU-1'",
    'WH-1' => "SELECT COUNT(*) FROM acc_warehouses WHERE code='WH-1'",
    'INV-1' => "SELECT COUNT(*) FROM acc_sales_docs WHERE document_no='INV-1'",
    'BNK-1' => "SELECT COUNT(*) FROM acc_cash_accounts WHERE code='BNK-1'",
    'CHK-100' => "SELECT COUNT(*) FROM acc_checks WHERE check_no='CHK-100'",
    '1101' => "SELECT COUNT(*) FROM acc_accounts WHERE code='1101'",
    '4101' => "SELECT COUNT(*) FROM acc_accounts WHERE code='4101'",
];
foreach ($fixtureSql as $code => $sql) {
    $n = (int) ($gateway->scoped($actor, static function () use ($sql): array {
        return ['n' => (int) pdo()->query($sql)->fetchColumn()];
    })['n'] ?? 0);
    jalali_chat_ok($n >= 1, $code.' seed fixture missing after jalali analysis');
}

$proposalAfter = $gateway->scoped($actor, static function (): array {
    $st = pdo()->prepare('SELECT id, status, row_version FROM ai_action_proposals WHERE id=1 LIMIT 1');
    $st->execute();
    $row = $st->fetch() ?: [];

    return ['row' => $row];
})['row'] ?? [];
if ($proposalBefore !== []) {
    jalali_chat_ok(
        ($proposalAfter['status'] ?? null) === ($proposalBefore['status'] ?? null)
        && (string) ($proposalAfter['row_version'] ?? '') === (string) ($proposalBefore['row_version'] ?? ''),
        'live proposal id 1 was mutated'
    );
}

if (isset($GLOBALS['jalali_chat_cleanup']) && is_callable($GLOBALS['jalali_chat_cleanup'])) {
    ($GLOBALS['jalali_chat_cleanup'])();
}
$GLOBALS['jalali_chat_cleanup'] = null;

echo "SHELL CHAT JALALI ANALYSIS TEST: PASS\n";
echo "JALALI MONTH GROUNDED: document_analytics current_jalali_month PASS\n";
echo "TZ DATETIME REJECTED: analytics_datetime_tz_rejected PASS\n";
echo "UNMAPPED SCOPE: scope_required PASS\n";
echo "SALES-ONLY PURCHASE DENIED: permission_denied PASS\n";
echo "PURCHASE-ONLY SALES DENIED: permission_denied PASS\n";
echo "ADMIN MAPPED SALES ANALYSIS: PASS\n";
echo "MISSING KIND FAIL CLOSED: analytics_kind_invalid PASS\n";
exit(0);
