<?php
/**
 * P16 — grounded chat draft proposals (sales / voucher tools on shell execute).
 * Run: docker exec -e SHELL_FIXTURE_HOST=exceldev_spec_fixture -e SHELL_FIXTURE_PORT=3306 erpsmart_e_php php /opt/excel-dev/tests/php_shell_chat_draft_proposal_test.php
 */
declare(strict_types=1);

$root = dirname(__DIR__);
require $root.'/erpsmart/vendor/autoload.php';
$app = require $root.'/erpsmart/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

function p16_fail(string $msg): void
{
    fwrite(STDERR, "FAIL: $msg\n");
    exit(1);
}

function p16_ok(bool $cond, string $msg): void
{
    if (! $cond) {
        p16_fail($msg);
    }
}

/** @return array<string, mixed> */
function p16_scope(Modules\AiBridge\Services\RootAppGateway $gateway, array $actor, callable $fn): array
{
  return $gateway->scoped($actor, static function (array $scope) use ($fn): array {
        return $fn(pdo(), $scope);
    });
}

function p16_count(Modules\AiBridge\Services\RootAppGateway $gateway, array $actor, string $sql): int
{
    return (int) (p16_scope($gateway, $actor, static fn (PDO $pdo): array => ['n' => (int) $pdo->query($sql)->fetchColumn()])['n'] ?? 0);
}

function p16_cleanup_proposal(
    Modules\AiBridge\Services\RootAppGateway $gateway,
    array $actor,
    int $proposalId,
    ?int $salesDocId,
    ?int $voucherId,
    ?int $tempVoucherId = null
): void {
    p16_scope($gateway, $actor, static function (PDO $pdo) use ($proposalId, $salesDocId, $voucherId, $tempVoucherId): array {
        $pdo->exec("DELETE FROM shell_proposal_transitions WHERE proposal_id=$proposalId");
        if ($salesDocId !== null && $salesDocId > 0) {
            $pdo->exec("DELETE FROM acc_sales_lines WHERE sales_doc_id=$salesDocId");
            $pdo->exec("DELETE FROM acc_sales_docs WHERE id=$salesDocId");
        }
        if ($voucherId !== null && $voucherId > 0) {
            $pdo->exec("DELETE FROM acc_voucher_lines WHERE voucher_id=$voucherId");
            $pdo->exec("DELETE FROM acc_vouchers WHERE id=$voucherId");
        }
        if ($tempVoucherId !== null && $tempVoucherId > 0) {
            $pdo->exec("DELETE FROM acc_voucher_lines WHERE voucher_id=$tempVoucherId");
            $pdo->exec("DELETE FROM acc_vouchers WHERE id=$tempVoucherId");
        }
        $pdo->exec("DELETE FROM ai_action_proposals WHERE id=$proposalId");

        return ['ok' => true];
    });
}

$gateway = app(Modules\AiBridge\Services\RootAppGateway::class);
p16_ok($gateway->available(), 'root kernel mounted');

$binding = collect($gateway->bindings(1))->firstWhere('usable', true);
p16_ok((bool) $binding, 'admin mapping missing');
$actor = [
    'erpsmart_user_id' => 1,
    'workspace_id' => (int) $binding['workspace_id'],
    'company_id' => (int) $binding['company_id'],
];
$cid = (int) $actor['company_id'];
$wid = (int) $actor['workspace_id'];

$oneLineSales = 'برای مشتری «C-100» پیش‌نویس فاکتور فروش بساز: 1 عدد SKU-1 با قیمت واحد 10000 ریال';

$seed = p16_scope($gateway, $actor, static function (PDO $pdo) use ($cid): array {
    return [
        'inv' => (int) $pdo->query("SELECT COUNT(*) FROM acc_sales_docs WHERE document_no='INV-1'")->fetchColumn(),
        'party' => (int) $pdo->query("SELECT id FROM acc_parties WHERE code='C-100' AND company_id=$cid LIMIT 1")->fetchColumn(),
        'item' => (int) $pdo->query("SELECT id FROM acc_items WHERE code='SKU-1' AND company_id=$cid LIMIT 1")->fetchColumn(),
        'proposals' => (int) $pdo->query("SELECT COUNT(*) FROM ai_action_proposals WHERE company_id=$cid")->fetchColumn(),
    ];
});
p16_ok($seed['party'] > 0 && $seed['item'] > 0, 'fixtures C-100/SKU-1 missing');

$chat = app(Modules\AiBridge\Services\AiBridgeChatService::class);
$chat->useActor($actor);

$ambiguous = $chat->reply('پیش‌نویس فاکتور فروش بساز');
p16_ok(($ambiguous['proposal_required'] ?? false) === true, 'ambiguous stays proposal_required');
p16_ok(($ambiguous['proposal_created'] ?? true) === false, 'ambiguous does not create proposal');
p16_ok(p16_count($gateway, $actor, "SELECT COUNT(*) FROM ai_action_proposals WHERE company_id=$cid") === $seed['proposals'], 'ambiguous did not insert proposal row');

$grounded = $chat->reply($oneLineSales);
p16_ok(($grounded['proposal_created'] ?? false) === true, 'one-line grounded chat creates proposal');
$salesProposalId = (int) ($grounded['proposal_id'] ?? 0);
p16_ok($salesProposalId > 0, 'sales proposal_id returned');

$multiline = $chat->reply("برای مشتری «C-100» پیش‌نویس فاکتور فروش بساز:\n1 عدد SKU-1\nبا قیمت واحد 10000 ریال");
p16_ok(($multiline['proposal_created'] ?? false) === true, 'multiline grounded chat still works');

$detail = $gateway->proposalDetail($salesProposalId, $actor);
$args = (array) ($detail['arguments'] ?? []);
p16_ok(($args['document_date'] ?? '') === Jalali::todayGregorian(), 'document_date uses Tehran operational today');

$salesBefore = p16_count($gateway, $actor, "SELECT COUNT(*) FROM acc_sales_docs WHERE company_id=$cid");
$vouchersBefore = p16_count($gateway, $actor, "SELECT COUNT(*) FROM acc_vouchers WHERE company_id=$cid");

$approved = $gateway->transitionProposal('approve', $salesProposalId, $actor, (int) ($detail['row_version'] ?? 1), 'p16-approve-'.$salesProposalId);
p16_ok(($approved['executed'] ?? true) === false, 'approve does not execute');
p16_ok(p16_count($gateway, $actor, "SELECT COUNT(*) FROM acc_sales_docs WHERE company_id=$cid") === $salesBefore, 'approve did not insert acc_sales_docs');

$version = (int) ($approved['row_version'] ?? 2);
$key = 'p16-exec-'.$salesProposalId;
$executed = $gateway->transitionProposal('execute', $salesProposalId, $actor, $version, $key);
p16_ok(($executed['executed'] ?? false) === true, 'sales execute ran');
$salesDocId = (int) (($executed['domain_result']['id'] ?? 0));
p16_ok($salesDocId > 0, 'sales execute returned draft id');
p16_ok(p16_count($gateway, $actor, "SELECT COUNT(*) FROM acc_sales_docs WHERE company_id=$cid") === $salesBefore + 1, 'execute created one sales draft');
$draftStatus = (string) (p16_scope($gateway, $actor, static function (PDO $pdo) use ($salesDocId): array {
    $st = $pdo->prepare('SELECT workflow_status FROM acc_sales_docs WHERE id=?');
    $st->execute([$salesDocId]);

    return ['s' => (string) $st->fetchColumn()];
})['s'] ?? '');
p16_ok($draftStatus === 'draft', 'sales doc stays draft');

$replay = $gateway->transitionProposal('execute', $salesProposalId, $actor, $version, $key);
p16_ok(($replay['replay'] ?? false) === true, 'sales execute replay same idempotency_key');

p16_cleanup_proposal($gateway, $actor, $salesProposalId, $salesDocId, null);
p16_ok(p16_count($gateway, $actor, "SELECT COUNT(*) FROM acc_sales_docs WHERE document_no LIKE 'AI-SAL-%'") === 0, 'sales draft cleaned by proposal result id');

// Voucher / receipt path
$chatNoActor = app(Modules\AiBridge\Services\AiBridgeChatService::class);
$proposalsBeforeUnmapped = p16_count($gateway, $actor, "SELECT COUNT(*) FROM ai_action_proposals WHERE company_id=$cid");
$unmapped = $chatNoActor->reply($oneLineSales);
p16_ok(empty($unmapped['proposal_created']), 'unmapped actor does not create proposal');
p16_ok(p16_count($gateway, $actor, "SELECT COUNT(*) FROM ai_action_proposals WHERE company_id=$cid") === $proposalsBeforeUnmapped, 'unmapped did not insert proposal row');

$voucherIncomplete = $chat->reply('اگر بدهکار است پیشنهاد پیش‌نویس سند دریافت برای مانده مشتری «C-100»');
p16_ok(($voucherIncomplete['proposal_created'] ?? true) === false, 'incomplete voucher prompt creates nothing');

$debtorSetup = p16_scope($gateway, $actor, static function (PDO $pdo) use ($cid, $seed, $wid): array {
    $partyId = $seed['party'];
    $st = $pdo->prepare('SELECT COALESCE(SUM(l.debit-l.credit),0) FROM acc_voucher_lines l JOIN acc_vouchers v ON v.id=l.voucher_id WHERE v.company_id=? AND v.status IN (\'approved\',\'final\') AND l.party_id=?');
    $st->execute([$cid, $partyId]);
    $balance = (float) $st->fetchColumn();
    $tempVoucherId = 0;
    if ($balance <= 0) {
        $recv = (int) $pdo->query("SELECT id FROM acc_accounts WHERE company_id=$cid AND code='1101' LIMIT 1")->fetchColumn();
        $rev = (int) $pdo->query("SELECT id FROM acc_accounts WHERE company_id=$cid AND code='4101' LIMIT 1")->fetchColumn();
        p16_ok($recv > 0 && $rev > 0, '1101/4101 accounts required for debtor fixture');
        $no = 'P16-SEED-'.strtoupper(bin2hex(random_bytes(2)));
        $today = Jalali::todayGregorian();
        $pdo->prepare("INSERT INTO acc_vouchers (workspace_id,company_id,voucher_no,voucher_date,voucher_type,status,description,total_debit,total_credit,created_by,created_at,updated_at) VALUES (?,?,?,?,'general','final','P16 debtor seed',50000,50000,1,NOW(),NOW())")
            ->execute([$wid, $cid, $no, $today]);
        $tempVoucherId = (int) $pdo->lastInsertId();
        $pdo->prepare('INSERT INTO acc_voucher_lines (workspace_id,voucher_id,line_no,account_id,party_id,description,debit,credit,created_at) VALUES (?,?,1,?,?,?,50000,0,NOW())')
            ->execute([$wid, $tempVoucherId, $recv, $partyId, 'seed AR']);
        $pdo->prepare('INSERT INTO acc_voucher_lines (workspace_id,voucher_id,line_no,account_id,description,debit,credit,created_at) VALUES (?,?,2,?,?,0,50000,NOW())')
            ->execute([$wid, $tempVoucherId, $rev, 'seed revenue']);
        $st->execute([$cid, $partyId]);
        $balance = (float) $st->fetchColumn();
    }
    $recvCode = (string) $pdo->query("SELECT code FROM acc_accounts WHERE company_id=$cid AND code='1101' LIMIT 1")->fetchColumn();
    $debitCode = (string) $pdo->query("SELECT code FROM acc_accounts WHERE company_id=$cid AND code='4101' LIMIT 1")->fetchColumn();
    if ($debitCode === '' || $recvCode === '') {
        throw new RuntimeException('missing GL codes');
    }

    return [
        'balance' => $balance,
        'temp_voucher_id' => $tempVoucherId,
        'recv_code' => $recvCode,
        'debit_code' => $debitCode,
    ];
});

p16_ok($debtorSetup['balance'] > 0, 'C-100 is debtor for voucher test');

$debitCode = (string) ($debtorSetup['debit_code'] ?? '');
$recvCode = (string) ($debtorSetup['recv_code'] ?? '');
$voucherPrompt = "اگر بدهکار است مانده مشتری «C-100» را پیشنهاد پیش‌نویس سند دریافت 10000 ریال حساب بدهکار «{$debitCode}» حساب بستانکار «{$recvCode}»";
$voucherChat = $chat->reply($voucherPrompt);
p16_ok(($voucherChat['proposal_created'] ?? false) === true, 'grounded voucher chat creates proposal');
$voucherProposalId = (int) ($voucherChat['proposal_id'] ?? 0);
p16_ok($voucherProposalId > 0, 'voucher proposal_id returned');

$vDetail = $gateway->proposalDetail($voucherProposalId, $actor);
p16_ok(($vDetail['tool_name'] ?? '') === 'create_voucher_draft', 'voucher tool name');
$vArgs = (array) ($vDetail['arguments'] ?? []);
p16_ok(($vArgs['voucher_date'] ?? '') === Jalali::todayGregorian(), 'voucher_date uses Tehran operational today');

$vApproved = $gateway->transitionProposal('approve', $voucherProposalId, $actor, (int) ($vDetail['row_version'] ?? 1), 'p16-v-approve-'.$voucherProposalId);
p16_ok(($vApproved['executed'] ?? true) === false, 'voucher approve does not execute');
$seedVoucherCount = $vouchersBefore + ((int) ($debtorSetup['temp_voucher_id'] ?? 0) > 0 ? 1 : 0);
p16_ok(p16_count($gateway, $actor, "SELECT COUNT(*) FROM acc_vouchers WHERE company_id=$cid") === $seedVoucherCount, 'voucher approve did not insert acc_vouchers');

$vExecuted = $gateway->transitionProposal('execute', $voucherProposalId, $actor, (int) ($vApproved['row_version'] ?? 2), 'p16-v-exec-'.$voucherProposalId);
p16_ok(($vExecuted['executed'] ?? false) === true, 'voucher execute ran');
$voucherId = (int) (($vExecuted['domain_result']['id'] ?? 0));
p16_ok($voucherId > 0, 'voucher execute returned draft id');
$vStatus = (string) (p16_scope($gateway, $actor, static function (PDO $pdo) use ($voucherId): array {
    $st = $pdo->prepare('SELECT status FROM acc_vouchers WHERE id=?');
    $st->execute([$voucherId]);

    return ['s' => (string) $st->fetchColumn()];
})['s'] ?? '');
p16_ok($vStatus === 'draft', 'voucher stays draft not posted');

$bogusActor = $actor;
$bogusActor['company_id'] = $cid + 999_001;
try {
    $gateway->transitionProposal('approve', $voucherProposalId, $bogusActor, 1, 'p16-wrong-co');
    p16_fail('wrong company approve should fail');
} catch (Throwable $e) {
    p16_ok(in_array($e->getMessage(), ['proposal_not_scoped', 'scope_unmapped', 'membership_revoked'], true), 'wrong company fail closed: '.$e->getMessage());
}

$perm = p16_scope($gateway, $actor, static function (PDO $pdo, array $scope): array {
    Tenant::bindServiceContext((int) $scope['workspace_id'], ['ai.use'], (int) $scope['excel_user_id']);
    $out = ShellChatDraftProposal::attempt((int) $scope['workspace_id'], (int) $scope['company_id'], (int) $scope['excel_user_id'], 0, 'برای مشتری «C-100» پیش‌نویس فاکتور فروش بساز: 1 عدد SKU-1 با قیمت واحد 10000 ریال');

    return ['status' => $out['status'] ?? ''];
});
p16_ok(($perm['status'] ?? '') === 'blocked', 'missing sales permission fail closed');

$multiId = (int) ($multiline['proposal_id'] ?? 0);
if ($multiId > 0 && $multiId !== $salesProposalId) {
    p16_cleanup_proposal($gateway, $actor, $multiId, null, null);
}
p16_cleanup_proposal($gateway, $actor, $voucherProposalId, null, $voucherId, (int) ($debtorSetup['temp_voucher_id'] ?? 0) ?: null);

p16_ok(p16_count($gateway, $actor, "SELECT COUNT(*) FROM acc_sales_docs WHERE document_no='INV-1'") === $seed['inv'], 'INV-1 untouched');

echo "SHELL CHAT DRAFT PROPOSAL TEST: PASS\n";
echo "CHAT ONE-LINE SALES: {$oneLineSales}\n";
echo "CHAT GROUNDED SALES: proposal inbox approve-not-write execute-draft replay PASS\n";
echo "CHAT VOUCHER RECEIPT: incomplete blocked grounded approve-not-write execute-draft PASS\n";
exit(0);