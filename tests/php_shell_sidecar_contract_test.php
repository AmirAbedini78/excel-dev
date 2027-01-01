<?php
/**
 * R12 / ED-AI-015 — sidecar conversation persistence, deterministic @ search, page context.
 * Run: docker exec erpsmart_e_php php /opt/excel-dev/tests/php_shell_sidecar_contract_test.php
 */
declare(strict_types=1);

$root = dirname(__DIR__);
require $root.'/erpsmart/vendor/autoload.php';
$app = require $root.'/erpsmart/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Modules\Users\Models\User;

$cleanup = static function (): void {
};

function side_fail(string $msg): void
{
    global $cleanup;
    if (is_callable($cleanup)) {
        $cleanup();
    }
    fwrite(STDERR, "FAIL: $msg\n");
    exit(1);
}

function side_ok(bool $cond, string $msg): void
{
    if (! $cond) {
        side_fail($msg);
    }
}

function side_leaks_args(string $raw): array
{
    $hits = [];
    foreach (['"arguments"', '"tool_args"', '"tool_arguments"', '"parameters"', 'SELECT ', 'INSERT ', 'password', 'lease_token', 'token_hash'] as $needle) {
        if (stripos($raw, $needle) !== false) {
            $hits[] = $needle;
        }
    }

    return $hits;
}

$gateway = app(Modules\AiBridge\Services\RootAppGateway::class);
side_ok($gateway->available(), 'root kernel mounted');

$binding = collect($gateway->bindings(1))->firstWhere('usable', true);
side_ok((bool) $binding, 'admin mapping missing');
$actor = [
    'erpsmart_user_id' => 1,
    'workspace_id' => (int) $binding['workspace_id'],
    'company_id' => (int) $binding['company_id'],
];

$beforeJobs = (int) $gateway->scoped($actor, static function (): array {
    return ['n' => (int) pdo()->query('SELECT COALESCE(MAX(id),0) FROM ai_jobs')->fetchColumn()];
})['n'];
$beforeConv = (int) $gateway->scoped($actor, static function (): array {
    return ['n' => (int) pdo()->query('SELECT COALESCE(MAX(id),0) FROM ai_conversations')->fetchColumn()];
})['n'];
$proposal1 = $gateway->scoped($actor, static function (): array {
    $row = pdo()->query('SELECT id, status, tool_name FROM ai_action_proposals WHERE id=1 LIMIT 1')->fetch() ?: [];

    return ['row' => $row];
})['row'];

$createdUserId = 0;
$cleanup = static function () use ($gateway, $actor, $beforeJobs, $beforeConv, &$createdUserId): void {
    $gateway->scoped($actor, static function () use ($beforeJobs, $beforeConv): array {
        pdo()->exec('DELETE FROM ai_jobs WHERE id > '.(int) $beforeJobs);
        pdo()->exec('DELETE FROM ai_conversations WHERE id > '.(int) $beforeConv);

        return ['ok' => true];
    });
    if ($createdUserId > 0) {
        \Modules\Users\Models\User::query()->whereKey($createdUserId)->delete();
        $createdUserId = 0;
    }
};

$chat = app(Modules\AiBridge\Services\AiBridgeChatService::class);
$chat->useActor($actor);

$first = $chat->reply('وضعیت sidecar صفحه فروش', null, [
    'path' => '/sales-docs',
    'entities' => [],
]);
side_ok(($first['ok'] ?? false) === true, 'first sidecar chat ok');
side_ok(! empty($first['conversation_id']), 'first chat returned conversation_id');
side_ok(($first['page_context_accepted'] ?? false) === true, 'page context accepted');
side_ok(($first['page_context']['path'] ?? '') === '/sales-docs', 'page context path stored');
side_ok(($first['proposal_created'] ?? true) === false, 'ordinary chat proposal_created false');
side_ok(side_leaks_args(json_encode($first, JSON_UNESCAPED_UNICODE) ?: '') === [], 'first chat leaked tool args');

$conversationId = (int) $first['conversation_id'];
$second = $chat->reply('وضعیت sidecar صفحه طرف‌حساب', $conversationId, [
    'path' => '/parties',
    'entities' => [],
]);
side_ok((int) ($second['conversation_id'] ?? 0) === $conversationId, 'second request kept conversation_id');
side_ok(($second['page_context']['path'] ?? '') === '/parties', 'second page context path accepted');

$history = $gateway->scoped($actor, static function () use ($conversationId): array {
    return \Modules\AiBridge\Support\SidecarPlane::conversation($conversationId);
});
$prompts = array_map(static fn (array $row): string => (string) ($row['prompt'] ?? ''), $history['messages'] ?? []);
side_ok(in_array('وضعیت sidecar صفحه فروش', $prompts, true), 'history kept first prompt after second request');
side_ok(in_array('وضعیت sidecar صفحه طرف‌حساب', $prompts, true), 'history kept second prompt');
side_ok(side_leaks_args(json_encode($history, JSON_UNESCAPED_UNICODE) ?: '') === [], 'history leaked tool args');

$jobId = (int) ($second['job_id'] ?? 0);
side_ok($jobId > 0, 'second chat job id');
$jobContext = $gateway->scoped($actor, static function () use ($jobId): array {
    $st = pdo()->prepare('SELECT context_json FROM ai_jobs WHERE id=? LIMIT 1');
    $st->execute([$jobId]);
    $json = json_decode((string) $st->fetchColumn(), true);

    return ['context' => is_array($json) ? $json : []];
})['context'];
side_ok(($jobContext['page_context']['path'] ?? '') === '/parties', 'job context_json stored page path');
side_ok(($jobContext['page_context']['accepted'] ?? false) === true, 'job page context accepted flag');

$mention = $chat->reply('@C-100', $conversationId, ['path' => '/parties']);
side_ok(($mention['mention'] ?? false) === true, '@C-100 used mention path');
side_ok(($mention['proposal_created'] ?? true) === false, '@ search proposal_created false');
side_ok(($mention['llm_round'] ?? true) === false, '@ search llm_round false');
$mentionRows = $mention['tool_result']['results'] ?? [];
$codes = array_map(static fn ($row): string => (string) (($row['code'] ?? '')), is_array($mentionRows) ? $mentionRows : []);
side_ok(in_array('C-100', $codes, true), '@C-100 found party C-100');
side_ok(str_contains((string) ($mention['reply'] ?? ''), 'C-100'), '@C-100 reply names the party');
side_ok(side_leaks_args(json_encode($mention, JSON_UNESCAPED_UNICODE) ?: '') === [], '@ chat leaked tool args');

$empty = $gateway->scoped($actor, static function (): array {
    return \Modules\AiBridge\Support\SidecarPlane::search('');
});
side_ok(($empty['empty'] ?? false) === true, 'empty @ search is empty');
side_ok(($empty['results'] ?? ['x']) === [], 'empty @ search returned no rows');
side_ok(($empty['invented'] ?? true) === false, 'empty @ search did not invent');

$invalid = $gateway->scoped($actor, static function (): array {
    return \Modules\AiBridge\Support\SidecarPlane::search('NO-SUCH-R12-XYZ');
});
side_ok(($invalid['results'] ?? ['x']) === [], 'invalid @ search returned no rows');
side_ok(($invalid['invented'] ?? true) === false, 'invalid @ search did not invent');
$invalidChat = $chat->reply('@NO-SUCH-R12-XYZ', $conversationId, ['path' => '/parties']);
side_ok(($invalidChat['tool_result']['results'] ?? ['x']) === [], 'invalid @ chat did not invent a party');
side_ok(! str_contains((string) ($invalidChat['reply'] ?? ''), 'C-100'), 'invalid @ chat did not invent C-100');

$searchHit = $gateway->scoped($actor, static function (): array {
    return \Modules\AiBridge\Support\SidecarPlane::search('C-100');
});
$searchCodes = array_map(static fn ($row): string => (string) (($row['code'] ?? '')), $searchHit['results'] ?? []);
side_ok(in_array('C-100', $searchCodes, true), 'deterministic search C-100');

RateLimiter::for('api', fn () => Limit::none());
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$admin = User::query()->where('super_admin', 1)->orderBy('id')->first();
side_ok($admin !== null, 'super admin missing');

$api = function (User $user, string $method, string $uri, array $data = []) use ($app, $kernel): array {
    $app['auth']->forgetGuards();
    $app['auth']->guard('web')->setUser($user);
    $app['auth']->guard('sanctum')->setUser($user);
    $request = Request::create('/api'.$uri, $method, [], [], [], [
        'HTTP_ACCEPT' => 'application/json',
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
    ], $data ? json_encode($data, JSON_UNESCAPED_UNICODE) : null);
    $response = $kernel->handle($request);

    return [$response->getStatusCode(), json_decode((string) $response->getContent(), true) ?: [], (string) $response->getContent()];
};
$get = function (User $user, string $uri, array $query = []) use ($app, $kernel): array {
    $app['auth']->forgetGuards();
    $app['auth']->guard('web')->setUser($user);
    $app['auth']->guard('sanctum')->setUser($user);
    $request = Request::create('/api'.$uri, 'GET', $query, [], [], [
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
    ]);
    $response = $kernel->handle($request);

    return [$response->getStatusCode(), json_decode((string) $response->getContent(), true) ?: [], (string) $response->getContent()];
};

[$status, $httpSearch, $httpSearchRaw] = $get($admin, '/aibridge/sidecar/search', [
    'q' => 'C-100',
    'workspace_id' => $actor['workspace_id'],
    'company_id' => $actor['company_id'],
]);
side_ok($status === 200 && ($httpSearch['ok'] ?? false) === true, 'HTTP @ search ok');
$httpCodes = array_map(static fn ($row): string => (string) (($row['code'] ?? '')), $httpSearch['results'] ?? []);
side_ok(in_array('C-100', $httpCodes, true), 'HTTP @C-100 found party');
side_ok(side_leaks_args($httpSearchRaw) === [], 'HTTP search leaked tool args');

[$status, $httpEmpty] = $get($admin, '/aibridge/sidecar/search', [
    'q' => '',
    'workspace_id' => $actor['workspace_id'],
    'company_id' => $actor['company_id'],
]);
side_ok($status === 200 && ($httpEmpty['results'] ?? ['x']) === [], 'HTTP empty @ search honest empty');

[$status, $httpChat, $httpChatRaw] = $api($admin, 'POST', '/aibridge/chat', [
    'message' => 'وضعیت',
    'workspace_id' => $actor['workspace_id'],
    'company_id' => $actor['company_id'],
    'conversation_id' => $conversationId,
    'page_context' => ['path' => '/sales-docs', 'entities' => []],
]);
side_ok($status === 200 && ($httpChat['ok'] ?? false) === true, 'HTTP chat with page context ok');
side_ok((int) ($httpChat['conversation_id'] ?? 0) === $conversationId, 'HTTP chat kept conversation_id');
side_ok(($httpChat['page_context']['path'] ?? '') === '/sales-docs', 'HTTP chat accepted page context');
side_ok(($httpChat['proposal_created'] ?? true) === false, 'HTTP chat proposal_created false');
side_ok(side_leaks_args($httpChatRaw) === [], 'HTTP chat leaked tool args');

[$status, $httpHist, $httpHistRaw] = $get($admin, '/aibridge/sidecar/conversation', [
    'conversation_id' => $conversationId,
    'workspace_id' => $actor['workspace_id'],
    'company_id' => $actor['company_id'],
]);
side_ok($status === 200 && ($httpHist['ok'] ?? false) === true, 'HTTP conversation history ok');
$httpPrompts = array_map(static fn (array $row): string => (string) ($row['prompt'] ?? ''), $httpHist['messages'] ?? []);
side_ok(in_array('وضعیت sidecar صفحه فروش', $httpPrompts, true), 'HTTP history survived later request');
side_ok(side_leaks_args($httpHistRaw) === [], 'HTTP history leaked tool args');

$wrongCompany = (int) $gateway->scoped($actor, static function () use ($actor): array {
    $st = pdo()->prepare('SELECT id FROM companies WHERE workspace_id=? AND id<>? ORDER BY id LIMIT 1');
    $st->execute([$actor['workspace_id'], $actor['company_id']]);

    return ['id' => (int) $st->fetchColumn()];
})['id'];
if ($wrongCompany < 1) {
    $wrongCompany = $actor['company_id'] + 9999;
}
[$status, $wrong] = $get($admin, '/aibridge/sidecar/search', [
    'q' => 'C-100',
    'workspace_id' => $actor['workspace_id'],
    'company_id' => $wrongCompany,
]);
side_ok($status === 403, 'wrong company search status '.$status);
side_ok(in_array((string) ($wrong['error'] ?? ''), ['scope_unmapped', 'company_forbidden', 'scope_required'], true), 'wrong company fail-closed: '.($wrong['error'] ?? ''));
side_ok(! str_contains(json_encode($wrong, JSON_UNESCAPED_UNICODE) ?: '', 'C-100') || ($wrong['ok'] ?? true) === false, 'wrong company did not return party payload');

[$status, $wrongChat] = $api($admin, 'POST', '/aibridge/chat', [
    'message' => '@C-100',
    'workspace_id' => $actor['workspace_id'],
    'company_id' => $wrongCompany,
    'page_context' => ['path' => '/parties'],
]);
side_ok($status === 403, 'wrong company chat status '.$status);
side_ok(($wrongChat['ok'] ?? true) === false, 'wrong company chat not ok');

$tag = 'R12SIDE'.strtoupper(bin2hex(random_bytes(3)));
$user = User::query()->create([
    'name' => $tag.' unmapped',
    'email' => strtolower($tag).'@example.test',
    'password' => bcrypt('Unmap!234'),
    'timezone' => 'Asia/Tehran',
    'date_format' => 'Y-m-d',
    'time_format' => 'H:i',
    'locale' => 'fa_IR',
    'super_admin' => true,
    'access_api' => true,
]);
$createdUserId = (int) $user->id;
[$status, $unmapSearch] = $get($user, '/aibridge/sidecar/search', [
    'q' => 'C-100',
    'workspace_id' => $actor['workspace_id'],
    'company_id' => $actor['company_id'],
]);
side_ok($status === 403, 'unmapped search status '.$status);
side_ok(! str_contains(json_encode($unmapSearch, JSON_UNESCAPED_UNICODE) ?: '', '"code":"C-100"'), 'unmapped search leaked C-100');

[$status, $unmapChat, $unmapChatRaw] = $api($user, 'POST', '/aibridge/chat', [
    'message' => '@C-100',
    'page_context' => ['path' => '/parties'],
]);
$unmapError = (string) ($unmapChat['tool_result']['error'] ?? $unmapChat['error'] ?? '');
$unmapReply = (string) ($unmapChat['reply'] ?? '');
side_ok(
    $status === 403
    || $unmapError === 'scope_required'
    || $unmapError === 'scope_unmapped'
    || str_contains($unmapReply, 'نگاشت'),
    'unmapped chat fail-closed: '.$unmapChatRaw
);
side_ok(! str_contains($unmapChatRaw, '"code":"C-100"'), 'unmapped chat leaked C-100');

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
    side_ok($n >= 1, $code.' seed fixture missing after sidecar contract');
}

$proposalAfter = $gateway->scoped($actor, static function (): array {
    $row = pdo()->query('SELECT id, status, tool_name FROM ai_action_proposals WHERE id=1 LIMIT 1')->fetch() ?: [];

    return ['row' => $row];
})['row'];
side_ok(($proposalAfter['id'] ?? 0) == 1, 'proposal id 1 missing');
side_ok(($proposalAfter['status'] ?? '') === ($proposal1['status'] ?? ''), 'proposal id 1 status changed');
side_ok(($proposalAfter['tool_name'] ?? '') === ($proposal1['tool_name'] ?? ''), 'proposal id 1 tool changed');

$cleanup();
$cleanup = static function (): void {
};

$leftoverUser = User::query()->where('email', strtolower($tag).'@example.test')->first();
side_ok($leftoverUser === null, 'probe user leftover');

echo "SHELL SIDECAR CONTRACT TEST: PASS\n";
echo "CONVERSATION HISTORY: conversation_id={$conversationId} PASS\n";
echo "MENTION SEARCH: @C-100 PASS\n";
echo "PAGE CONTEXT: /sales-docs then /parties PASS\n";
exit(0);
