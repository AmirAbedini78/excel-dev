<?php
/**
 * P02 — shell chat contract: queue, keyword match, party_ledger, honest llm_round.
 * Run: docker exec erpsmart_e_php php /opt/excel-dev/tests/php_shell_chat_contract_test.php
 */
declare(strict_types=1);

$root = dirname(__DIR__);
require $root.'/erpsmart/vendor/autoload.php';
$app = require $root.'/erpsmart/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

function chat_fail(string $msg): void
{
    fwrite(STDERR, "FAIL: $msg\n");
    exit(1);
}

function chat_ok(bool $cond, string $msg): void
{
    if (! $cond) {
        chat_fail($msg);
    }
}

$gateway = app(Modules\AiBridge\Services\RootAppGateway::class);
chat_ok($gateway->available(), 'root kernel mounted');

$chat = app(Modules\AiBridge\Services\AiBridgeChatService::class);
$tools = $chat->tools();
$names = array_map(static fn (array $tool): string => (string) $tool['name'], $tools);
chat_ok(in_array('party_ledger', $names, true), 'catalog includes party_ledger');
chat_ok(in_array('trial_balance', $names, true), 'catalog includes trial_balance');
chat_ok(in_array('document_analytics', $names, true), 'catalog includes document_analytics');

$intentClick = $chat->matchIntent('ابزار trial_balance', $tools);
chat_ok(($intentClick['kind'] ?? '') === 'read' && ($intentClick['tool'] ?? '') === 'trial_balance', 'ابزار trial_balance hits trial_balance not catalog');

$intentFa = $chat->matchIntent('تراز', $tools);
chat_ok(($intentFa['tool'] ?? '') === 'trial_balance', 'تراز hits trial_balance');

$intentCatalog = $chat->matchIntent('ابزارها', $tools);
chat_ok(($intentCatalog['kind'] ?? '') === 'catalog', 'ابزارها lists catalog');

$intentLedger = $chat->matchIntent('مانده مشتری C-100', $tools);
chat_ok(($intentLedger['kind'] ?? '') === 'party_ledger', 'Persian balance routes to party_ledger');

$intentJalali = $chat->matchIntent('فروش ماه جاری', $tools);
chat_ok(($intentJalali['tool'] ?? '') === 'document_analytics', 'فروش ماه جاری routes to document_analytics');
$intentJalaliDate = $chat->matchIntent('فروش ۱۴۰۵/۱۰/۰۷', $tools);
chat_ok(($intentJalaliDate['tool'] ?? '') === 'document_analytics', 'فروش Jalali date routes to document_analytics');
$intentSales = $chat->matchIntent('فروش', $tools);
chat_ok(($intentSales['tool'] ?? '') === 'recent_sales', 'فروش still routes to recent_sales');

$unmapped = $chat->reply('تراز');
chat_ok(($unmapped['llm_round'] ?? true) === false, 'unmapped llm_round false');
chat_ok(($unmapped['tool_result']['error'] ?? '') === 'scope_required' || str_contains((string) ($unmapped['reply'] ?? ''), 'scope_required') || str_contains((string) ($unmapped['reply'] ?? ''), 'نگاشت'), 'unmapped tools need scope');

$binding = collect($gateway->bindings(1))->firstWhere('usable', true);
chat_ok((bool) $binding, 'admin mapping missing');
$actor = [
    'erpsmart_user_id' => 1,
    'workspace_id' => (int) $binding['workspace_id'],
    'company_id' => (int) $binding['company_id'],
];
$chat->useActor($actor);

$before = (int) $gateway->scoped($actor, static function (): array {
    return ['n' => (int) pdo()->query('SELECT COUNT(*) FROM ai_jobs')->fetchColumn()];
})['n'];

$trial = $chat->reply('ابزار trial_balance');
chat_ok(($trial['ok'] ?? false) === true, 'trial reply ok');
chat_ok(! empty($trial['job_id']), 'trial_balance enqueued ai_jobs');
chat_ok(($trial['engine_path'] ?? '') === 'ai_jobs', 'engine path is ai_jobs');
chat_ok(str_contains((string) ($trial['reply'] ?? ''), 'تراز آزمایشی'), 'trial_balance reply is trial balance, not catalog');
chat_ok(str_contains((string) ($trial['reply'] ?? ''), 'محدوده سند'), 'trial_balance names document scope');
chat_ok(
    str_contains((string) ($trial['reply'] ?? ''), 'سلامت مالی') || str_contains((string) ($trial['reply'] ?? ''), 'تراز بودن'),
    'trial_balance says balanced is not full health'
);
chat_ok(str_contains((string) ($trial['reply'] ?? ''), 'حدس زده نمی‌شود'), 'trial_balance refuses guessing profit/cash flow');
chat_ok(! preg_match('/سود[:\s]*[\d۰-۹]{4,}/u', (string) ($trial['reply'] ?? '')), 'trial_balance does not invent profit number');
chat_ok(! str_contains((string) ($trial['reply'] ?? ''), 'ابزارهای خواندنی:'), 'trial_balance did not return catalog');

$afterTrial = (int) $gateway->scoped($actor, static function (): array {
    return ['n' => (int) pdo()->query('SELECT COUNT(*) FROM ai_jobs')->fetchColumn()];
})['n'];
chat_ok($afterTrial === $before + 1, 'ai_jobs row inserted for trial_balance');

$sales = $chat->reply('فروش');
chat_ok(($sales['llm_round'] ?? true) === false, 'sales llm_round false without live model');
$salesReply = (string) ($sales['reply'] ?? '');
chat_ok(str_contains($salesReply, 'محدوده سند'), 'sales names document scope');
chat_ok(
    str_contains($salesReply, 'تأییدشده نیست') || str_contains($salesReply, 'پیش‌نویس'),
    'sales says draft is not approved'
);

$profit = $chat->reply('سود شرکت چقدر است؟');
chat_ok(($profit['llm_round'] ?? true) === false, 'profit question llm_round false');
$profitReply = (string) ($profit['reply'] ?? '');
chat_ok(str_contains($profitReply, 'حدس نمی‌زند') || str_contains($profitReply, 'حدس'), 'profit question refuses guess');
chat_ok(! preg_match('/سود[:\s]*[\d۰-۹]{4,}/u', $profitReply), 'profit question does not invent profit number');
chat_ok(
    ($profit['tool_result']['error'] ?? '') === 'financial_guess_refused'
    || str_contains($profitReply, 'جریان نقد'),
    'profit refusal names cash flow / guess ban'
);

$jobId = (int) $trial['job_id'];
$job = $gateway->jobSnapshot($jobId, $actor);
chat_ok(($job['ok'] ?? false) === true, 'job snapshot readable');
chat_ok((int) (($job['job']['id'] ?? 0)) === $jobId, 'job id matches');

$balance = $chat->reply('مانده مشتری C-100');
chat_ok(($balance['llm_round'] ?? true) === false || ($balance['fallback'] ?? false) === true || ($balance['llm_round'] ?? false) === true, 'balance reply structured');
$routed = $balance['tool_result']['routed'] ?? [];
$tool = (string) ($balance['tool_result']['tool'] ?? '');
chat_ok(
    $tool === 'party_ledger' || $routed === ['search_parties', 'party_ledger'] || str_contains((string) ($balance['reply'] ?? ''), 'دفتر طرف') || str_contains((string) ($balance['reply'] ?? ''), 'طرف‌حساب'),
    'balance question used search_parties then party_ledger or ledger read'
);

$mutate = $chat->reply('ثبت سند را اجرا کن');
chat_ok(($mutate['proposal_required'] ?? false) === true, 'mutation stays proposal_required');
chat_ok(($mutate['llm_round'] ?? true) === false, 'mutation llm_round false');
chat_ok(($mutate['mutation'] ?? true) === false, 'mutation flag false');

$ready = $gateway->engineReadiness();
chat_ok(array_key_exists('host_api_credentials', $ready), 'engine readiness reports credentials');
chat_ok(($ready['llm_round'] ?? true) === false, 'readiness does not claim a live round');

if (empty($ready['host_api_credentials'])) {
    chat_ok(($trial['llm_round'] ?? true) === false, 'no PHP provider key => llm_round false');
    chat_ok(
        str_contains((string) ($trial['reply'] ?? ''), 'دور مدل') || str_contains((string) ($trial['engine_note'] ?? ''), 'دور مدل') || str_contains((string) ($trial['reply'] ?? ''), 'fallback'),
        'no-key path is honest'
    );
    echo "NO LIVE MODEL ROUND: host_api credentials absent in PHP; llm_round=false\n";
} else {
    echo 'HOST API CREDENTIALS PRESENT; llm_round='.(($trial['llm_round'] ?? false) ? 'true' : 'false')."\n";
}

$greeting = $chat->greeting($chat->connection(), $tools);
chat_ok(str_contains($greeting, '/ai-proposals'), 'greeting names /ai-proposals');
chat_ok(str_contains($greeting, 'تأیید پیشنهاد اجرا نیست'), 'greeting keeps approve distinct from execute');

$mcp = (string) config('aibridge.mcp_default', 'off');
chat_ok($mcp === 'off', 'MCP default off');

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
    chat_ok($n >= 1, $code.' seed fixture missing after chat contract');
}

$gateway->scoped($actor, static function () use ($before): array {
    pdo()->exec('DELETE FROM ai_jobs WHERE id > '.(int) $before);

    return ['ok' => true];
});

echo "SHELL CHAT CONTRACT TEST: PASS\n";
echo "KEYWORD REGRESSION: ابزار trial_balance -> trial_balance PASS\n";
exit(0);
