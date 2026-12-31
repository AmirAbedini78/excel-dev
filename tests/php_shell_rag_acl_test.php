<?php
/**
 * P17 — shell RAG retrieve with company/role ACL.
 * Disposable fixtures only. Does not seed on boot. Does not answer live balances from RAG.
 * Run: docker exec erpsmart_e_php php /opt/excel-dev/tests/php_shell_rag_acl_test.php
 */
declare(strict_types=1);

$root = dirname(__DIR__);
require $root.'/erpsmart/vendor/autoload.php';
$app = require $root.'/erpsmart/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

function rag_shell_fail(string $msg): void
{
    throw new RuntimeException($msg);
}

function rag_shell_ok(bool $cond, string $msg): void
{
    if (! $cond) {
        rag_shell_fail($msg);
    }
}

$gateway = app(Modules\AiBridge\Services\RootAppGateway::class);
rag_shell_ok($gateway->available(), 'root kernel mounted');
$binding = collect($gateway->bindings(1))->firstWhere('usable', true);
rag_shell_ok((bool) $binding, 'admin mapping missing');
$actor = [
    'erpsmart_user_id' => 1,
    'workspace_id' => (int) $binding['workspace_id'],
    'company_id' => (int) $binding['company_id'],
];

$tag = 'P17RAG'.bin2hex(random_bytes(3));
$ids = [
    'sources' => [],
    'docs' => [],
    'acl' => [],
];

$cleanup = static function () use ($gateway, $actor, &$ids): void {
    $gateway->scoped($actor, static function () use (&$ids): array {
        $pdo = pdo();
        foreach ($ids['acl'] as $id) {
            $pdo->prepare('DELETE FROM ai_rag_document_acl WHERE id=?')->execute([(int) $id]);
        }
        foreach ($ids['docs'] as $id) {
            $pdo->prepare('DELETE FROM ai_rag_documents WHERE id=?')->execute([(int) $id]);
        }
        foreach ($ids['sources'] as $id) {
            $pdo->prepare('DELETE FROM ai_rag_sources WHERE id=?')->execute([(int) $id]);
        }
        $pdo->exec("DELETE FROM ai_rag_document_acl WHERE document_id IN (SELECT id FROM ai_rag_documents WHERE document_key LIKE 'P17RAG%')");
        $pdo->exec("DELETE FROM ai_rag_documents WHERE document_key LIKE 'P17RAG%'");
        $pdo->exec("DELETE FROM ai_rag_sources WHERE source_key LIKE 'P17RAG%'");

        return ['ok' => true];
    });
};

try {
    $setup = $gateway->scoped($actor, static function (array $scope) use ($tag, &$ids): array {
        $pdo = pdo();
        $wid = (int) $scope['workspace_id'];
        $cid = (int) $scope['company_id'];
        $role = (string) ($scope['role_key'] ?? 'owner');
        rag_shell_ok($role !== '' && $role !== 'shell_read', 'mapped actor has a real role_key');

        $otherCompany = (int) $pdo->query(
            'SELECT id FROM companies WHERE workspace_id='.(int) $wid.' AND id<>'.(int) $cid.' AND active=1 ORDER BY id LIMIT 1'
        )->fetchColumn();
        rag_shell_ok($otherCompany > 0, 'second company exists for leak test');

        $insSource = $pdo->prepare(
            'INSERT INTO ai_rag_sources (workspace_id,company_id,source_type,source_key,title,status,created_at,updated_at)
             VALUES (?,?,?,?,?,?,NOW(),NOW())'
        );
        $insSource->execute([$wid, $cid, 'manual', $tag.'-home', $tag.' راهنمای مالیات شرکت جاری', 'active']);
        $ids['sources'][] = (int) $pdo->lastInsertId();
        $insSource->execute([$wid, $otherCompany, 'manual', $tag.'-other', $tag.' سند شرکت دیگر', 'active']);
        $ids['sources'][] = (int) $pdo->lastInsertId();

        $insDoc = $pdo->prepare(
            'INSERT INTO ai_rag_documents
             (workspace_id,company_id,document_key,title,lifecycle_state,checksum,metadata_json,created_at,updated_at,available_at)
             VALUES (?,?,?,?,?,?,?,NOW(),NOW(),NOW())'
        );
        $homeMeta = json_encode([
            'excerpt' => 'راهنمای مالیات بر ارزش افزوده: نرخ در این سند نمونه آزمایشی است و مانده مشتری نیست.',
        ], JSON_UNESCAPED_UNICODE);
        $insDoc->execute([$wid, $cid, $tag.'-doc-home', $tag.' قرارداد مالیات', 'AVAILABLE', str_repeat('a', 64), $homeMeta]);
        $homeDocId = (int) $pdo->lastInsertId();
        $ids['docs'][] = $homeDocId;

        $deniedMeta = json_encode(['excerpt' => $tag.' SECRET-DENIED-ACL متن بدون نقش'], JSON_UNESCAPED_UNICODE);
        $insDoc->execute([$wid, $cid, $tag.'-doc-denied', $tag.' سند بدون ACL نقش', 'AVAILABLE', str_repeat('b', 64), $deniedMeta]);
        $deniedDocId = (int) $pdo->lastInsertId();
        $ids['docs'][] = $deniedDocId;

        $otherMeta = json_encode(['excerpt' => $tag.' LEAK-OTHER-COMPANY متن شرکت دیگر'], JSON_UNESCAPED_UNICODE);
        $insDoc->execute([$wid, $otherCompany, $tag.'-doc-other', $tag.' سند شرکت دیگر', 'AVAILABLE', str_repeat('c', 64), $otherMeta]);
        $otherDocId = (int) $pdo->lastInsertId();
        $ids['docs'][] = $otherDocId;

        $insAcl = $pdo->prepare(
            'INSERT INTO ai_rag_document_acl (workspace_id,company_id,document_id,role_key,can_retrieve,created_at)
             VALUES (?,?,?,?,1,NOW())'
        );
        $insAcl->execute([$wid, $cid, $homeDocId, $role]);
        $ids['acl'][] = (int) $pdo->lastInsertId();
        $insAcl->execute([$wid, $otherCompany, $otherDocId, $role]);
        $ids['acl'][] = (int) $pdo->lastInsertId();

        return [
            'role' => $role,
            'other_company' => $otherCompany,
            'home_key' => $tag.'-doc-home',
            'denied_key' => $tag.'-doc-denied',
            'other_key' => $tag.'-doc-other',
        ];
    });

    $plane = $gateway->scoped($actor, static fn (): array => Modules\AiBridge\Support\AssistantPlaneReader::overview());
    $titles = array_map(static fn (array $row): string => (string) ($row['title'] ?? ''), $plane['rag_sources'] ?? []);
    rag_shell_ok(in_array($tag.' راهنمای مالیات شرکت جاری', $titles, true), 'company source listed: '.json_encode($titles, JSON_UNESCAPED_UNICODE));
    rag_shell_ok(! in_array($tag.' سند شرکت دیگر', $titles, true), 'other company source hidden');
    foreach ($plane['rag_sources'] as $row) {
        $cid = $row['company_id'] ?? null;
        rag_shell_ok($cid === null || (int) $cid === (int) $actor['company_id'], 'listed source is current company or workspace-level');
    }

    $hit = $gateway->scoped($actor, static fn (): array => Modules\AiBridge\Support\AssistantPlaneReader::ragRetrieve('راهنمای مالیات ارزش افزوده'));
    rag_shell_ok(($hit['ok'] ?? false) === true, 'retrieve ok');
    rag_shell_ok(($hit['llm_round'] ?? true) === false, 'retrieve does not claim llm_round');
    rag_shell_ok(($hit['evidence_kind'] ?? '') === 'DOCUMENT_EVIDENCE', 'retrieve evidence kind');
    $blob = json_encode($hit, JSON_UNESCAPED_UNICODE);
    rag_shell_ok(str_contains((string) $blob, $setup['home_key']), 'allowed document cited');
    rag_shell_ok(! str_contains((string) $blob, 'LEAK-OTHER-COMPANY'), 'other company excerpt did not leak');
    rag_shell_ok(! str_contains((string) $blob, 'SECRET-DENIED-ACL'), 'missing role ACL document did not leak');
    foreach ((array) ($hit['citations'] ?? []) as $citation) {
        rag_shell_ok(($citation['evidence_kind'] ?? '') === 'DOCUMENT_EVIDENCE', 'citation is DOCUMENT_EVIDENCE');
        rag_shell_ok(($citation['evidence_kind'] ?? '') !== 'LIVE_ERP_FACT', 'citation is not LIVE_ERP_FACT');
        AiRagAcl::assertNotLiveErpFact($citation);
    }

    $balance = $gateway->scoped($actor, static fn (): array => Modules\AiBridge\Support\AssistantPlaneReader::ragRetrieve('مانده مشتری C-100'));
    rag_shell_ok(($balance['ok'] ?? true) === false, 'live balance refused by RAG');
    rag_shell_ok(($balance['error'] ?? '') === 'rag_refuses_live_erp_fact', 'live balance error code');
    rag_shell_ok(($balance['citations'] ?? ['x']) === [], 'live balance has no RAG citations');
    rag_shell_ok(! str_contains((string) ($balance['empty_message'] ?? ''), 'C-100'), 'balance refusal does not invent a ledger answer');

    $noPerm = $gateway->scoped($actor, static function (array $scope): array {
        $scope['permissions'] = array_values(array_filter(
            (array) ($scope['permissions'] ?? []),
            static fn ($p): bool => $p !== 'ai.rag.retrieve'
        ));

        return AiRagRetriever::retrieve(pdo(), 'راهنمای مالیات', $scope);
    });
    rag_shell_ok(($noPerm['ok'] ?? true) === false, 'missing retrieve permission fail-closed');
    rag_shell_ok(($noPerm['citations'] ?? ['x']) === [], 'missing permission returns no citations');
    rag_shell_ok(str_contains((string) ($noPerm['empty_message'] ?? ''), 'مجوز'), 'missing permission Persian empty state');

    $noCompany = $gateway->scoped($actor, static function (array $scope): array {
        $scope['company_id'] = 0;

        return [
            'retrieve' => AiRagRetriever::retrieve(pdo(), 'راهنمای مالیات', $scope),
            'sources' => AiRagRetriever::sourcesForScope(pdo(), $scope),
        ];
    });
    rag_shell_ok(($noCompany['retrieve']['ok'] ?? true) === false, 'missing company fail-closed');
    rag_shell_ok(($noCompany['sources'] ?? ['x']) === [], 'unmapped/missing company sees no sources');

    $empty = $gateway->scoped($actor, static fn (): array => Modules\AiBridge\Support\AssistantPlaneReader::ragRetrieve('xyzzy-no-such-qwerty-token-zz'));
    rag_shell_ok(($empty['citations'] ?? ['x']) === [], 'no-hit retrieve is empty');
    rag_shell_ok(($empty['empty'] ?? false) === true, 'no-hit retrieve marks empty');
    rag_shell_ok(! str_contains((string) ($empty['reply'] ?? json_encode($empty, JSON_UNESCAPED_UNICODE)), $setup['home_key']), 'no-hit does not cite allowed document');

    $chat = app(Modules\AiBridge\Services\AiBridgeChatService::class);
    $chat->useActor($actor);
    $intent = $chat->matchIntent('راهنمای مالیات ارزش افزوده', $chat->tools());
    rag_shell_ok(($intent['kind'] ?? '') === 'rag', 'document question routes to RAG');
    $liveIntent = $chat->matchIntent('مانده مشتری C-100', $chat->tools());
    rag_shell_ok(($liveIntent['kind'] ?? '') === 'party_ledger', 'balance question stays live ledger');
    $ragChat = $chat->reply('راهنمای مالیات ارزش افزوده');
    rag_shell_ok(($ragChat['llm_round'] ?? true) === false, 'RAG chat llm_round false');
    rag_shell_ok(str_contains((string) ($ragChat['reply'] ?? ''), 'DOCUMENT_EVIDENCE'), 'chat separates document citation');
    rag_shell_ok(str_contains((string) ($ragChat['reply'] ?? ''), 'واقعیت زنده ERP'), 'chat says RAG is not live ERP fact');
    rag_shell_ok(! empty($ragChat['mode']) && array_key_exists('model', $ragChat), 'chat observability present');
    $ragJson = json_encode($ragChat, JSON_UNESCAPED_UNICODE);
    rag_shell_ok(! str_contains((string) $ragJson, 'LEAK-OTHER-COMPANY'), 'chat did not leak other company RAG');

    $liveChat = $chat->reply('مانده مشتری C-100');
    rag_shell_ok(($liveChat['tool_result']['rag'] ?? false) !== true, 'balance chat did not use RAG');
    rag_shell_ok(! str_contains((string) ($liveChat['reply'] ?? ''), $tag.'-doc-home'), 'balance answer is not a RAG citation');

    echo "SHELL RAG ACL TEST: PASS\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'FAIL: '.$e->getMessage()."\n");
    $cleanup();
    exit(1);
} finally {
    $cleanup();
}

$leftover = $gateway->scoped($actor, static function () use ($tag): array {
    $st = pdo()->prepare('SELECT COUNT(*) FROM ai_rag_documents WHERE document_key LIKE ?');
    $st->execute([$tag.'%']);
    $src = pdo()->prepare('SELECT COUNT(*) FROM ai_rag_sources WHERE source_key LIKE ?');
    $src->execute([$tag.'%']);

    return ['docs' => (int) $st->fetchColumn(), 'sources' => (int) $src->fetchColumn()];
});
if (($leftover['docs'] ?? 1) !== 0 || ($leftover['sources'] ?? 1) !== 0) {
    fwrite(STDERR, "FAIL: RAG fixture cleaned up\n");
    exit(1);
}
echo "SHELL RAG FIXTURE CLEANUP: PASS\n";
exit(0);
