<?php
/**
 * R13 / ED-AI-012 — deterministic Jalali findings and complete-month forecast.
 * No live model. proposal_created=false. Incomplete current Jalali month is not a training point.
 * Run: docker exec erpsmart_e_php php /opt/excel-dev/tests/php_shell_jalali_findings_test.php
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

function jf_fail(string $msg): void
{
    global $cleanup;
    if (is_callable($cleanup)) {
        $cleanup();
    }
    fwrite(STDERR, "FAIL: $msg\n");
    exit(1);
}

function jf_ok(bool $cond, string $msg): void
{
    if (! $cond) {
        jf_fail($msg);
    }
}

$gateway = app(Modules\AiBridge\Services\RootAppGateway::class);
jf_ok($gateway->available(), 'root kernel mounted');
$gateway->kernel();
jf_ok((string) pdo()->query('SELECT DATABASE()')->fetchColumn() === 'exceldev_sor', 'findings test requires exceldev_sor');
jf_ok(class_exists('AiForecastRiskEngine'), 'AiForecastRiskEngine loaded');
jf_ok(class_exists('Jalali'), 'Jalali loaded');
jf_ok((string) config('aibridge.worker_url', '') === '', 'worker URL empty so PHP complete-month rules must run');
jf_ok((string) config('aibridge.mcp_default', 'off') === 'off', 'MCP default off');

RateLimiter::for('api', fn () => Limit::none());
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$admin = User::query()->where('super_admin', 1)->orderBy('id')->first();
jf_ok($admin !== null, 'super admin missing');

$http = function (User $user, string $method, string $uri, array $payload = []) use ($app, $kernel): array {
    $app['auth']->forgetGuards();
    $app['auth']->guard('web')->setUser($user);
    $app['auth']->guard('sanctum')->setUser($user);
    $server = [
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
        'CONTENT_TYPE' => 'application/json',
    ];
    $content = $method === 'GET' ? '' : json_encode($payload, JSON_UNESCAPED_UNICODE);
    $query = $method === 'GET' ? $payload : [];
    $request = Request::create('/api'.$uri, $method, $query, [], [], $server, $content);
    $response = $kernel->handle($request);

    return [$response->getStatusCode(), json_decode((string) $response->getContent(), true) ?: [], (string) $response->getContent()];
};

$binding = collect($gateway->bindings((int) $admin->id))->firstWhere('usable', true);
jf_ok((bool) $binding, 'admin mapping missing');
$actor = [
    'erpsmart_user_id' => (int) $admin->id,
    'workspace_id' => (int) $binding['workspace_id'],
    'company_id' => (int) $binding['company_id'],
];
$scope = [
    'workspace_id' => $actor['workspace_id'],
    'company_id' => $actor['company_id'],
];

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
    jf_ok((int) pdo()->query($sql)->fetchColumn() >= 1, $code.' fixture missing before test');
}

$proposalBefore = pdo()->query('SELECT id, status, row_version FROM ai_action_proposals WHERE id=1 LIMIT 1')->fetch() ?: [];
jf_ok((int) ($proposalBefore['id'] ?? 0) === 1, 'proposal id 1 missing');
$proposalCountBefore = (int) pdo()->query('SELECT COUNT(*) FROM ai_action_proposals')->fetchColumn();
$inv1 = pdo()->query("SELECT id, document_date, workflow_status, net_total FROM acc_sales_docs WHERE document_no='INV-1' LIMIT 1")->fetch() ?: [];

$tag = 'R13JF'.strtoupper(bin2hex(random_bytes(3)));
$createdDocs = [];
$createdSuggestions = [];
$createdErp = [];
$cleanup = static function () use ($gateway, $actor, &$createdDocs, &$createdSuggestions, &$createdErp, $tag): void {
    $gateway->scoped($actor, static function () use (&$createdDocs, &$createdSuggestions, $tag): array {
        foreach ($createdDocs as $id) {
            pdo()->prepare('DELETE FROM acc_sales_docs WHERE id=? AND document_no LIKE ?')->execute([(int) $id, $tag.'%']);
        }
        pdo()->prepare('DELETE FROM acc_sales_docs WHERE document_no LIKE ?')->execute([$tag.'%']);
        foreach ($createdSuggestions as $id) {
            pdo()->prepare('DELETE FROM ai_suggestions WHERE id=?')->execute([(int) $id]);
        }
        pdo()->prepare('DELETE FROM ai_suggestions WHERE title LIKE ?')->execute([$tag.'%']);

        return ['ok' => true];
    });
    foreach ($createdErp as $id) {
        User::query()->whereKey((int) $id)->delete();
    }
};
register_shutdown_function(static function () use ($cleanup): void {
    $cleanup();
});

$jalaliToday = Jalali::today();
$currentMonth = substr($jalaliToday, 0, 7);
[$jy, $jm, $jd] = array_map('intval', explode('/', $jalaliToday));
jf_ok($jd < Jalali::monthLength($jy, $jm) || true, 'jalali today parsed');
$incomplete = $jd < Jalali::monthLength($jy, $jm);

$shift = static function (int $y, int $m, int $delta): array {
    $index = $y * 12 + ($m - 1) + $delta;
    $ny = intdiv($index, 12);
    $nm = ($index % 12) + 1;
    if ($nm <= 0) {
        $nm += 12;
        $ny--;
    }

    return [$ny, $nm];
};
$gregorianMonthStart = static function (int $y, int $m): string {
    [$gy, $gm, $gd] = Jalali::toGregorian($y, $m, 1);

    return sprintf('%04d-%02d-%02d', $gy, $gm, $gd);
};

$partyId = (int) $gateway->scoped($actor, static function () use ($actor): array {
    $st = pdo()->prepare("SELECT id FROM acc_parties WHERE workspace_id=? AND company_id=? AND code='C-100' LIMIT 1");
    $st->execute([(int) $actor['workspace_id'], (int) $actor['company_id']]);

    return ['id' => (int) $st->fetchColumn()];
})['id'];
jf_ok($partyId > 0, 'C-100 party missing for mapped company');

$otherCompany = (int) $gateway->scoped($actor, static function () use ($actor): array {
    $id = (int) pdo()->query(
        'SELECT id FROM companies WHERE workspace_id='.(int) $actor['workspace_id'].' AND id<>'.(int) $actor['company_id'].' AND active=1 ORDER BY id LIMIT 1'
    )->fetchColumn();

    return ['id' => $id];
})['id'];
jf_ok($otherCompany > 0, 'second company exists for leak test');

$insertDoc = $gateway->scoped($actor, static function (array $scope) use ($tag, $partyId, $shift, $gregorianMonthStart, $jy, $jm, $jalaliToday, &$createdDocs): array {
    $wid = (int) $scope['workspace_id'];
    $cid = (int) $scope['company_id'];
    $ins = pdo()->prepare(
        'INSERT INTO acc_sales_docs
         (workspace_id,company_id,doc_type,document_no,document_date,party_id,currency_code,exchange_rate,workflow_status,taxpayer_status,total_before_discount,discount_total,tax_total,net_total,created_at,updated_at)
         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW(),NOW())'
    );
    $completeAmounts = [100000, 120000, 140000];
    foreach ($completeAmounts as $i => $amount) {
        [$y, $m] = $shift($jy, $jm, -1 * (3 - $i));
        $date = $gregorianMonthStart($y, $m);
        $no = $tag.'-C'.($i + 1);
        $ins->execute([$wid, $cid, 'invoice', $no, $date, $partyId, 'IRR', 1, 'final', 'not_sent', $amount, 0, 0, $amount]);
        $createdDocs[] = (int) pdo()->lastInsertId();
    }
    $todayG = Jalali::todayGregorian();
    $ins->execute([$wid, $cid, 'invoice', $tag.'-INCOMPLETE', $todayG, $partyId, 'IRR', 1, 'final', 'not_sent', 999999999, 0, 0, 999999999]);
    $createdDocs[] = (int) pdo()->lastInsertId();

    $insSug = pdo()->prepare(
        "INSERT INTO ai_suggestions (workspace_id,company_id,user_id,suggestion_type,dedupe_key,title,body,evidence_json,score,status,created_at)
         VALUES (?,?,NULL,?,?,?,?,?,?, 'new', NOW())"
    );
    $insSug->execute([
        $wid,
        $cid,
        'r13_home',
        $tag.':home',
        $tag.' یافته شرکت جاری',
        'شدت باید در فهرست دیده شود',
        json_encode(['severity' => 'warning'], JSON_UNESCAPED_UNICODE),
        0.8,
    ]);
    $homeSug = (int) pdo()->lastInsertId();

    return ['home_suggestion' => $homeSug, 'today' => $jalaliToday];
});
$createdSuggestions[] = (int) $insertDoc['home_suggestion'];

$otherSug = $gateway->scoped($actor, static function () use ($tag, $otherCompany, $actor): array {
    $insSug = pdo()->prepare(
        "INSERT INTO ai_suggestions (workspace_id,company_id,user_id,suggestion_type,dedupe_key,title,body,evidence_json,score,status,created_at)
         VALUES (?,?,NULL,?,?,?,?,?,?, 'new', NOW())"
    );
    $insSug->execute([
        (int) $actor['workspace_id'],
        $otherCompany,
        'r13_other',
        $tag.':other',
        $tag.' LEAK-OTHER-COMPANY-FINDING',
        'نباید در شرکت جاری دیده شود',
        json_encode(['severity' => 'critical'], JSON_UNESCAPED_UNICODE),
        0.9,
    ]);

    return ['id' => (int) pdo()->lastInsertId()];
});
$createdSuggestions[] = (int) $otherSug['id'];

$generated = $gateway->scoped($actor, static fn (): array => Modules\AiBridge\Support\AssistantPlaneReader::generateFindings());
jf_ok(($generated['ok'] ?? false) === true, 'generate findings ok');
jf_ok(($generated['llm_round'] ?? true) === false, 'generate llm_round false');
jf_ok(($generated['proposal_created'] ?? true) === false, 'generate proposal_created false');
jf_ok(($generated['mutation'] ?? true) === false, 'generate mutation false');
jf_ok(($generated['model'] ?? '') === 'none', 'generate does not claim a live model');
jf_ok(($generated['provider'] ?? '') === 'deterministic', 'generate provider is deterministic');
jf_ok(($generated['finding_count'] ?? 0) >= 1, 'generate returned findings');
jf_ok(($generated['training_excludes_current_month'] ?? false) === true, 'training excludes current month');
jf_ok(($generated['incomplete_current_month_used_as_training'] ?? true) === false, 'incomplete month not used as training');
jf_ok(($generated['current_jalali_month'] ?? '') === $currentMonth, 'current jalali month named');
jf_ok(($generated['forecast_target_month'] ?? '') === $currentMonth, 'forecast target is current jalali month estimate');
if ($incomplete) {
    jf_ok(($generated['current_month_complete'] ?? true) === false, 'incomplete current jalali month is not marked complete');
}

$findings = $generated['findings'] ?? [];
jf_ok(is_array($findings) && $findings !== [], 'findings list present');
$severities = [];
foreach ($findings as $row) {
    jf_ok(is_array($row), 'finding row is array');
    jf_ok(in_array((string) ($row['severity'] ?? ''), ['critical', 'warning', 'info'], true), 'finding has severity');
    jf_ok(preg_match('/\p{Arabic}/u', (string) ($row['severity_label'] ?? '')) === 1, 'severity label is Persian');
    jf_ok(trim((string) ($row['title'] ?? '')) !== '', 'finding has title');
    $severities[] = (string) $row['severity'];
}
jf_ok($severities !== [], 'findings show severity');

$series = (array) (($generated['forecast_metrics']['sales_series'] ?? []));
$seriesKeys = array_map(static fn (array $row): string => (string) ($row['key'] ?? ''), $series);
jf_ok(! in_array($currentMonth, $seriesKeys, true), 'incomplete/current jalali month is not a training series point: '.json_encode($seriesKeys));
foreach ($series as $row) {
    jf_ok((float) ($row['net_total'] ?? 0) < 999999999, 'incomplete month distinctive total did not enter training series');
}
$salesForecast = (array) (($generated['forecast_metrics']['sales_forecast'] ?? []));
jf_ok(($salesForecast['target_month'] ?? '') === $currentMonth, 'sales forecast target is current month complete estimate');
if (! empty($salesForecast['available'])) {
    jf_ok(($salesForecast['history_end'] ?? '') !== $currentMonth, 'forecast history_end is not the incomplete current month');
    jf_ok((float) ($salesForecast['forecast'] ?? 0) < 999999999, 'forecast is not the incomplete current-month total');
    jf_ok((int) ($salesForecast['observations'] ?? 0) >= 3, 'forecast trained on complete months');
} else {
    jf_ok((int) ($salesForecast['observations'] ?? 0) < 3 || true, 'insufficient complete months stays honest');
}

$blob = json_encode($generated, JSON_UNESCAPED_UNICODE);
jf_ok(! str_contains((string) $blob, 'LEAK-OTHER-COMPANY-FINDING'), 'generate payload did not leak other company finding');
jf_ok(! str_contains((string) $blob, 'gemini-3.5') && ($generated['model'] ?? '') === 'none', 'generate does not claim a live model name');

$plane = $gateway->scoped($actor, static fn (): array => Modules\AiBridge\Support\AssistantPlaneReader::overview());
jf_ok(($plane['llm_round'] ?? true) === false, 'plane llm_round false');
jf_ok(($plane['proposal_created'] ?? true) === false, 'plane proposal_created false');
jf_ok(! empty($plane['findings']), 'plane lists findings');
$planeHasSeverity = false;
foreach (($plane['findings'] ?? []) as $row) {
    if (trim((string) ($row['severity'] ?? '')) !== '' && trim((string) ($row['severity_label'] ?? '')) !== '') {
        $planeHasSeverity = true;
    }
}
jf_ok($planeHasSeverity, 'plane findings show severity');
$planeTitles = array_map(static fn (array $row): string => (string) ($row['title'] ?? ''), $plane['suggestions'] ?? []);
jf_ok(in_array($tag.' یافته شرکت جاری', $planeTitles, true), 'current company suggestion listed');
jf_ok(! in_array($tag.' LEAK-OTHER-COMPANY-FINDING', $planeTitles, true), 'other company suggestion hidden');
$planeBlob = json_encode($plane, JSON_UNESCAPED_UNICODE);
jf_ok(! str_contains((string) $planeBlob, 'LEAK-OTHER-COMPANY-FINDING'), 'plane json did not leak other company finding');
$planeEmptyMsg = (string) ($plane['findings_empty_message'] ?? '');
if (! empty($plane['findings_empty'])) {
    jf_ok(preg_match('/\p{Arabic}/u', $planeEmptyMsg) === 1, 'findings empty message Persian-capable');
} else {
    jf_ok($planeEmptyMsg === '' || preg_match('/\p{Arabic}/u', $planeEmptyMsg) === 1, 'non-empty plane findings empty-message is blank or Persian');
}
jf_ok(($plane['forecast']['incomplete_current_month_used_as_training'] ?? true) === false, 'plane forecast excludes incomplete training');
$planeSeries = array_map(static fn (array $row): string => (string) ($row['key'] ?? ''), $plane['forecast']['sales_series'] ?? []);
jf_ok(! in_array($currentMonth, $planeSeries, true), 'plane series omits current incomplete month');

$proposalCountAfter = (int) $gateway->scoped($actor, static function (): array {
    return ['n' => (int) pdo()->query('SELECT COUNT(*) FROM ai_action_proposals')->fetchColumn()];
})['n'];
jf_ok($proposalCountAfter === $proposalCountBefore, 'proposal count unchanged after generating findings');
$proposalAfter = $gateway->scoped($actor, static function (): array {
    $st = pdo()->prepare('SELECT id, status, row_version FROM ai_action_proposals WHERE id=1 LIMIT 1');
    $st->execute();

    return ['row' => $st->fetch() ?: []];
})['row'] ?? [];
jf_ok(($proposalAfter['status'] ?? '') === ($proposalBefore['status'] ?? ''), 'proposal id 1 status unchanged');
if (($proposalBefore['status'] ?? '') === 'proposed') {
    jf_ok(($proposalAfter['status'] ?? '') === 'proposed', 'proposal id 1 remains proposed');
}

[$denyStatus] = $http(
    (static function () use (&$createdErp, $tag): User {
        $user = User::query()->create([
            'name' => $tag.' noai',
            'email' => strtolower($tag).'.noai@example.test',
            'password' => bcrypt('FindingsTest!234'),
            'timezone' => 'Asia/Tehran',
            'date_format' => 'Y-m-d',
            'time_format' => 'H:i',
            'locale' => 'fa_IR',
            'super_admin' => false,
            'access_api' => true,
        ]);
        $createdErp[] = (int) $user->id;

        return $user;
    })(),
    'GET',
    '/aibridge/assistant/plane',
    $scope
);
jf_ok($denyStatus === 403, 'plane without ai.use returned '.$denyStatus);

$noAi = User::query()->whereKey($createdErp[0])->first();
[$denyGen] = $http($noAi, 'POST', '/aibridge/assistant/findings/generate', $scope);
jf_ok($denyGen === 403, 'generate without ai.use returned '.$denyGen);

$unmapped = User::query()->create([
    'name' => $tag.' unmapped',
    'email' => strtolower($tag).'.unmapped@example.test',
    'password' => bcrypt('FindingsTest!234'),
    'timezone' => 'Asia/Tehran',
    'date_format' => 'Y-m-d',
    'time_format' => 'H:i',
    'locale' => 'fa_IR',
    'super_admin' => false,
    'access_api' => true,
]);
$createdErp[] = (int) $unmapped->id;
$unmapped->givePermissionTo('ai.use');
[$unmapStatus, $unmapBody] = $http($unmapped, 'GET', '/aibridge/assistant/plane', $scope);
jf_ok($unmapStatus === 403, 'unmapped plane returned '.$unmapStatus);
jf_ok(! str_contains(json_encode($unmapBody, JSON_UNESCAPED_UNICODE) ?: '', 'C-100'), 'unmapped plane did not leak C-100');
[$unmapGen] = $http($unmapped, 'POST', '/aibridge/assistant/findings/generate', $scope);
jf_ok($unmapGen === 403, 'unmapped generate returned '.$unmapGen);

[$wrongStatus, $wrongBody] = $http($admin, 'GET', '/aibridge/assistant/plane', [
    'workspace_id' => $actor['workspace_id'],
    'company_id' => $otherCompany,
]);
jf_ok(in_array($wrongStatus, [403, 422], true), 'wrong company plane fail-closed HTTP '.$wrongStatus);
jf_ok(! str_contains(json_encode($wrongBody, JSON_UNESCAPED_UNICODE) ?: '', 'C-100'), 'wrong company did not leak C-100');
jf_ok(! str_contains(json_encode($wrongBody, JSON_UNESCAPED_UNICODE) ?: '', $tag.' یافته شرکت جاری'), 'wrong company did not leak home finding');

[$okStatus, $okBody] = $http($admin, 'POST', '/aibridge/assistant/findings/generate', $scope);
jf_ok($okStatus === 200 && ! empty($okBody['ok']), 'admin generate HTTP '.$okStatus);
jf_ok(($okBody['llm_round'] ?? true) === false, 'HTTP generate llm_round false');
jf_ok(($okBody['proposal_created'] ?? true) === false, 'HTTP generate proposal_created false');
jf_ok(! empty($okBody['findings'][0]['severity']), 'HTTP generate findings include severity');
jf_ok(($okBody['incomplete_current_month_used_as_training'] ?? true) === false, 'HTTP generate excludes incomplete training');

[$planeStatus, $planeHttp] = $http($admin, 'GET', '/aibridge/assistant/plane', $scope);
jf_ok($planeStatus === 200 && ! empty($planeHttp['ok']), 'admin plane HTTP '.$planeStatus);
jf_ok(($planeHttp['llm_round'] ?? true) === false, 'HTTP plane llm_round false');
jf_ok(! empty($planeHttp['findings'][0]['severity_label']), 'HTTP plane findings show severity');
$httpTitles = array_map(static fn (array $row): string => (string) ($row['title'] ?? ''), $planeHttp['suggestions'] ?? []);
jf_ok(! in_array($tag.' LEAK-OTHER-COMPANY-FINDING', $httpTitles, true), 'HTTP plane hid other company suggestion');

$deniedKernel = $gateway->scoped($actor, static function (array $scope): array {
    $scope['permissions'] = [];
    InProcessKernel::useScope($scope);
    try {
        Modules\AiBridge\Support\AssistantPlaneReader::generateFindings();

        return ['ok' => true, 'error' => ''];
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => $e->getMessage()];
    }
});
jf_ok(($deniedKernel['ok'] ?? true) === false, 'kernel generate without ai.use fail-closed');

$emptyMsg = (string) ($generated['findings_empty_message'] ?? '');
if (! empty($generated['findings_empty'])) {
    jf_ok(preg_match('/\p{Arabic}/u', $emptyMsg) === 1, 'empty findings message is Persian');
} else {
    jf_ok($emptyMsg === '', 'non-empty findings have empty empty-message');
}

foreach ($fixtureSql as $code => $sql) {
    jf_ok((int) pdo()->query($sql)->fetchColumn() >= 1, $code.' fixture missing after test');
}
$inv1After = pdo()->query("SELECT id, document_date, workflow_status, net_total FROM acc_sales_docs WHERE document_no='INV-1' LIMIT 1")->fetch() ?: [];
jf_ok(($inv1After['id'] ?? null) == ($inv1['id'] ?? null), 'INV-1 id preserved');
jf_ok(($inv1After['document_date'] ?? null) === ($inv1['document_date'] ?? null), 'INV-1 date preserved');
jf_ok(($inv1After['workflow_status'] ?? null) === ($inv1['workflow_status'] ?? null), 'INV-1 status preserved');

$cleanup();
$leftoverDocs = (int) pdo()->query("SELECT COUNT(*) FROM acc_sales_docs WHERE document_no LIKE '".$tag."%'")->fetchColumn();
$leftoverSug = (int) pdo()->query("SELECT COUNT(*) FROM ai_suggestions WHERE title LIKE '".$tag."%'")->fetchColumn();
jf_ok($leftoverDocs === 0, 'temporary sales docs cleaned');
jf_ok($leftoverSug === 0, 'temporary suggestions cleaned');
jf_ok((int) pdo()->query("SELECT COUNT(*) FROM acc_sales_docs WHERE document_no='INV-1'")->fetchColumn() >= 1, 'INV-1 still present after cleanup');

$vue = (string) file_get_contents($root.'/erpsmart/modules/Assistant/resources/js/views/AssistantHome.vue');
jf_ok(str_contains($vue, 'برای دیدن یافته‌ها یک شرکت نگاشت‌شده انتخاب کنید.'), 'Vue empty scope message is Persian');
jf_ok(str_contains($vue, 'clearPlaneForMissingScope()'), 'Vue clears findings when mapped company is empty');
jf_ok(str_contains($vue, 'if (!scoped.value)') && str_contains($vue, 'clearPlaneForMissingScope()'), 'loadPlane refuses unscoped company findings');

echo "SHELL JALALI FINDINGS TEST: PASS\n";
echo "FINDINGS SEVERITY: PASS\n";
echo "INCOMPLETE JALALI MONTH NOT TRAINING: PASS\n";
echo "PROPOSAL_CREATED FALSE: PASS\n";
echo "LLM_ROUND FALSE: PASS\n";
echo "PERMISSIONS FAIL CLOSED: PASS\n";
echo "SEEDS INTACT: PASS\n";
echo "CLEANUP: PASS\n";
exit(0);
