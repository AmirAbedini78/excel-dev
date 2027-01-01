<?php

namespace Modules\AiBridge\Services;

use Throwable;

/**
 * Shell chat over the root excel-dev queue and engine.
 * Keyword replies are labeled fallback. Mutations stay proposals; approval is not execute.
 */
class AiBridgeChatService
{
    /** @var array{erpsmart_user_id:int,workspace_id:int,company_id:int}|null */
    private ?array $actor = null;

    /** @var array<string, mixed>|null */
    private ?array $pageContext = null;

    private string $copilotRole = 'assistant';

    public function __construct(
        private CapabilityCatalog $catalog,
        private SorBridgeClient $sor,
        private RootAppGateway $root,
    ) {}

    /**
     * @param  array{erpsmart_user_id:int,workspace_id:int,company_id:int}  $actor
     */
    public function useActor(array $actor): void
    {
        $this->actor = $actor;
    }

    public function useCopilotRole(string $role): void
    {
        $normalized = strtolower(trim($role));
        $this->copilotRole = in_array($normalized, \Modules\AiBridge\Support\CopilotRolePlane::SELECTABLE, true)
            ? $normalized
            : \Modules\AiBridge\Support\CopilotRolePlane::DEFAULT;
    }

    /**
     * @return array<string, mixed>
     */
    public function connection(): array
    {
        $stored = $this->storedMode();
        $storedStrategy = $this->storedProviderStrategy();
        $readiness = [
            'configured_mode' => $stored,
            'resolved_mode' => $stored,
            'provider_strategy' => $storedStrategy,
            'cloud_closed' => $storedStrategy === 'local_only',
            'cloud_ready' => false,
            'cloud_status' => $storedStrategy === 'local_only'
                ? 'سیاست فقط‌محلی مسیر ابر را بسته است. مدل محلی (Ollama) روی میزبان PHP اجرا نمی‌شود. دور مدل زنده اجرا نمی‌شود.'
                : 'کلید ابر در runtime تنظیم نشده است؛ مسیر ابر آماده نیست. مدل محلی (Ollama) روی میزبان PHP اجرا نمی‌شود.',
            'local_available' => false,
            'local_status' => 'مدل محلی (Ollama) روی میزبان PHP اجرا نمی‌شود.',
            'host_api_credentials' => $this->secretPresent('GEMINI_API_KEY') || $this->secretPresent('XAI_API_KEY') || $this->secretPresent('GROK_API_KEY'),
            'worker_url_configured' => $this->workerUrlConfigured(),
            'worker_healthy' => false,
            'worker_ready' => false,
            'worker_heartbeat_at' => null,
        ];
        if ($this->root->available()) {
            try {
                $actor = $this->actor ?? \Modules\AiBridge\Support\ShellCompanyScope::actor() ?? $this->singleMappedActor();
                $workspaceId = $actor !== null ? (int) ($actor['workspace_id'] ?? 0) : 0;
                $readiness = $this->root->engineReadiness($workspaceId > 0 ? $workspaceId : null);
            } catch (Throwable) {
            }
        }

        $configured = (string) ($readiness['configured_mode'] ?? $stored);
        $resolved = (string) ($readiness['resolved_mode'] ?? $configured);
        $urlConfigured = ! empty($readiness['worker_url_configured']);
        $healthy = ! empty($readiness['worker_healthy']);
        $ready = $urlConfigured && $healthy;
        $strategy = (string) ($readiness['provider_strategy'] ?? $storedStrategy);
        $keyPresent = $this->secretPresent('GEMINI_API_KEY') || $this->secretPresent('XAI_API_KEY') || $this->secretPresent('GROK_API_KEY');
        $cloudClosed = $strategy === 'local_only' || ! empty($readiness['cloud_closed']);
        $cloudReady = ! $cloudClosed && $keyPresent && ! empty($readiness['cloud_ready'] ?? $keyPresent);
        $localStatus = (string) ($readiness['local_status'] ?? 'مدل محلی (Ollama) روی میزبان PHP اجرا نمی‌شود.');
        if ($cloudClosed) {
            $cloudStatus = 'سیاست فقط‌محلی مسیر ابر را بسته است. '.$localStatus.' دور مدل زنده اجرا نمی‌شود.';
        } elseif (in_array($strategy, ['cloud_first', 'cloud_only'], true) && ! $keyPresent) {
            $cloudStatus = 'سیاست ابری است اما کلید ابر در runtime تنظیم نشده؛ آماده نیست. '.$localStatus;
        } elseif (! $keyPresent) {
            $cloudStatus = 'کلید ابر در runtime تنظیم نشده است؛ مسیر ابر آماده نیست. '.$localStatus;
        } else {
            $cloudStatus = (string) ($readiness['cloud_status'] ?? 'کلید ابر در runtime دیده شد؛ آمادگی مدل فقط پس از دور واقعی اعلام می‌شود. '.$localStatus);
        }

        return [
            'engine_mode' => $configured,
            'stored_mode' => $stored,
            'configured_mode' => $configured,
            'resolved_mode' => $resolved,
            'modes' => ['host_api', 'remote_worker', 'auto'],
            'provider_strategy' => $strategy,
            'stored_provider_strategy' => $storedStrategy,
            'provider_strategies' => ['local_only', 'local_first', 'cloud_first', 'cloud_only'],
            'cloud_closed' => $cloudClosed,
            'cloud_ready' => $cloudReady,
            'cloud_status' => $cloudStatus,
            'local_available' => false,
            'local_status' => $localStatus,
            'providers' => [
                [
                    'id' => 'gemini',
                    'label' => 'Gemini',
                    'configured' => $this->secretPresent('GEMINI_API_KEY'),
                ],
                [
                    'id' => 'xai',
                    'label' => 'xAI / Grok',
                    'configured' => $this->secretPresent('XAI_API_KEY') || $this->secretPresent('GROK_API_KEY'),
                ],
            ],
            'worker_url_configured' => $urlConfigured,
            'worker_configured' => $urlConfigured,
            'worker_healthy' => $healthy,
            'worker_ready' => $ready,
            'worker_heartbeat_at' => $readiness['worker_heartbeat_at'] ?? null,
            'host_api_credentials' => ! empty($readiness['host_api_credentials']),
            'sor_configured' => $this->root->available() || $this->sor->configured(),
            'root_in_process' => $this->root->available(),
            'transport' => $this->root->available() ? 'in-process' : 'unmounted',
            'mcp_default' => (string) config('aibridge.mcp_default', 'off'),
            'mcp_enabled' => $this->mcpEnabled(),
            'mcp_http_path' => '/mcp_api.php',
            'mutations' => 'forbidden_on_bridge',
            'contract' => CapabilityCatalog::CONTRACT_VERSION,
            'engine' => $this->engineDisplay(),
            'queue' => 'ai_jobs',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function engineDisplay(): array
    {
        if (! $this->root->available()) {
            return ['provider' => '', 'model' => '', 'models' => [], 'secrets' => 'hidden'];
        }
        try {
            $actor = $this->actor ?? \Modules\AiBridge\Support\ShellCompanyScope::actor() ?? $this->singleMappedActor();
            if ($actor === null) {
                return ['provider' => '', 'model' => '', 'models' => [], 'secrets' => 'hidden'];
            }

            return $this->root->scoped($actor, static fn (): array => \Modules\AiBridge\Support\AssistantPlaneReader::engine() + ['mutation' => false]);
        } catch (Throwable) {
            return ['provider' => '', 'model' => '', 'models' => [], 'secrets' => 'hidden'];
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function tools(): array
    {
        return $this->catalog->tools();
    }

    public function storeMode(string $mode): void
    {
        if (! in_array($mode, ['host_api', 'remote_worker', 'auto'], true)) {
            return;
        }
        if (! $this->root->available()) {
            throw new \RuntimeException('root_not_mounted');
        }

        $this->root->storeEngineMode($mode);
    }

    public function storeProviderStrategy(string $strategy): void
    {
        if (! in_array($strategy, ['local_only', 'local_first', 'cloud_first', 'cloud_only'], true)) {
            throw new \InvalidArgumentException('ai_provider_strategy_invalid');
        }
        if (! $this->root->available()) {
            throw new \RuntimeException('root_not_mounted');
        }

        $this->root->storeProviderStrategy($strategy);
    }

    /**
     * Keyword / tool routing used by the no-model fallback. Tool names win over catalog words.
     *
     * @param  list<array<string, mixed>>  $tools
     * @return array{kind:string,tool:?string}
     */
    public function matchIntent(string $message, array $tools): array
    {
        $message = trim($message);
        if ($message === '') {
            return ['kind' => 'greeting', 'tool' => null];
        }
        if (preg_match('/ثبت قطعی|ثبت سند|اجرا کن|execute|post voucher|پرداخت نقد|تغییر موجودی/u', $message)) {
            return ['kind' => 'mutation', 'tool' => null];
        }
        if (\Modules\AiBridge\Support\SidecarPlane::mentionQuery($message) !== null) {
            return ['kind' => 'mention', 'tool' => null];
        }

        $matched = $this->matchToolName($message, $tools);
        if ($matched !== null) {
            return ['kind' => 'read', 'tool' => $matched];
        }
        if (preg_match('/تراز|trial.?balance/u', $message)) {
            return ['kind' => 'read', 'tool' => 'trial_balance'];
        }
        if (preg_match('/مانده|party_ledger|گردش حساب|دفتر طرف/u', $message)) {
            return ['kind' => 'party_ledger', 'tool' => 'party_ledger'];
        }
        if (preg_match('/موجودی|inventory_position/u', $message)) {
            return ['kind' => 'read', 'tool' => 'inventory_position'];
        }
        if (preg_match('/انبار|warehouse/u', $message)) {
            return ['kind' => 'read', 'tool' => 'search_warehouses'];
        }
        if ($this->isJalaliAnalysisIntent($message)) {
            return ['kind' => 'read', 'tool' => 'document_analytics'];
        }
        if (preg_match('/فاکتور|صورتحساب|فروش|recent_sales/u', $message)) {
            return ['kind' => 'read', 'tool' => 'recent_sales'];
        }
        if (preg_match('/خزانه|حساب بانک|چک/u', $message)) {
            return ['kind' => 'read', 'tool' => 'check_analytics'];
        }
        if (preg_match('/جستجو|search/u', $message)) {
            return ['kind' => 'search', 'tool' => null];
        }
        if (preg_match('/طرف.?حساب|مشتری|تأمین|تامین|search_parties/u', $message)) {
            return ['kind' => 'read', 'tool' => 'search_parties'];
        }
        if (preg_match('/کالا|search_items/u', $message)) {
            return ['kind' => 'read', 'tool' => 'search_items'];
        }
        if (preg_match('/نمای شرکت|اسنپ‌شات|snapshot|company_snapshot/u', $message)) {
            return ['kind' => 'read', 'tool' => 'company_snapshot'];
        }
        if (preg_match('/صندوق پیشنهاد|inbox|proposal|پیشنهاد/u', $message)) {
            return ['kind' => 'proposals', 'tool' => null];
        }
        if (preg_match('/^(?:ابزارها|فهرست(?:\s*ابزارها)?|tools|کاتالوگ)(?:\s|$)/u', $message)
            || preg_match('/فهرست ابزار|کاتالوگ ابزار|لیست ابزار/u', $message)) {
            return ['kind' => 'catalog', 'tool' => null];
        }
        if ($this->isDocumentIntent($message)) {
            return ['kind' => 'rag', 'tool' => null];
        }
        if (preg_match('/^(سلام|راهنما|help)\b/u', $message)) {
            return ['kind' => 'greeting', 'tool' => null];
        }
        if (preg_match('/وضعیت|اتصال|status/u', $message)) {
            return ['kind' => 'status', 'tool' => null];
        }
        if (preg_match('/سود(?:آور)?|سود و زیان|زیان خالص|جریان.?نقد|نقدینگی|ورشکستگی|cash.?flow|bankruptcy|\bprofit\b|\bloss\b/iu', $message)) {
            return ['kind' => 'refuse_financial_guess', 'tool' => null];
        }

        return ['kind' => 'engine', 'tool' => null];
    }

    /**
     * @return array<string, mixed>
     */
    public function reply(string $message, ?int $conversationId = null, ?array $pageContext = null): array
    {
        $message = trim($message);
        $this->pageContext = $this->normalizeIncomingPageContext($pageContext);
        $connection = $this->connection();
        $tools = $this->tools();
        $intent = $this->matchIntent($message, $tools);

        if ($this->actor !== null && $this->root->available() && \ShellChatDraftProposal::isCandidate($message)) {
            $queuedForDraft = $this->enqueueIfPossible($message, $conversationId);
            $jobId = (int) ($queuedForDraft['job_id'] ?? 0);
            try {
                $draft = $this->root->scoped($this->actor, static function (array $scope) use ($message, $jobId): array {
                    return \ShellChatDraftProposal::attempt(
                        (int) $scope['workspace_id'],
                        (int) $scope['company_id'],
                        (int) $scope['excel_user_id'],
                        $jobId,
                        $message
                    );
                });
            } catch (\Throwable $e) {
                $draft = ['status' => 'blocked', 'error' => $e->getMessage(), 'reply' => 'پیشنهاد پیش‌نویس ناموفق بود: '.$e->getMessage()];
            }
            if (($draft['status'] ?? '') === 'proposed') {
                $engineNote = $this->describeJob($queuedForDraft, $connection);

                return $this->payload(
                    trim(($engineNote !== '' ? $engineNote."\n" : '').($draft['reply'] ?? '')),
                    $tools,
                    $connection,
                    ['ok' => true, 'proposal_created' => true, 'proposal_id' => $draft['proposal_id'] ?? null, 'tool' => $draft['tool'] ?? null, 'llm_round' => false],
                    false,
                    [
                        'proposal_created' => true,
                        'proposal_id' => $draft['proposal_id'] ?? null,
                        'job_id' => $jobId > 0 ? $jobId : ($queuedForDraft['job_id'] ?? null),
                        'conversation_id' => $queuedForDraft['conversation_id'] ?? null,
                        'job' => $queuedForDraft['job'] ?? null,
                        'fallback' => true,
                        'engine_path' => 'ai_jobs',
                        'engine_note' => $engineNote,
                    ]
                );
            }
            if (in_array($draft['status'] ?? '', ['ambiguous', 'blocked'], true)) {
                return $this->payload(
                    (string) ($draft['reply'] ?? 'برای ساخت پیشنهاد، اطلاعات grounded کافی نبود.'),
                    $tools,
                    $connection,
                    ['ok' => false, 'error' => 'proposal_required', 'reason' => $draft['reason'] ?? $draft['error'] ?? 'ambiguous', 'llm_round' => false],
                    false,
                    ['proposal_required' => true, 'proposal_created' => false]
                );
            }
        }

        if ($intent['kind'] === 'mutation') {
            $mutationReply = 'این دستور داده کسب‌وکار را عوض می‌کند. دستیار فقط پیشنهاد می‌سازد؛ تأیید پیشنهاد در /ai-proposals اجرا نیست و ثبت از این صفحه انجام نمی‌شود.';
            if ($this->copilotRole === 'operator') {
                $mutationReply .= ' نقش اپراتور مجوز اجرا یا ثبت دفتر/موجودی/صندوق از چت نمی‌دهد.';
            }

            return $this->payload(
                $mutationReply,
                $tools,
                $connection,
                ['ok' => false, 'error' => 'proposal_required', 'llm_round' => false],
                false,
                ['proposal_required' => true, 'execute_from_chat' => false]
            );
        }

        if ($this->actor !== null && $this->messageHasTimezoneDatetime($message)) {
            return $this->payload(
                $this->refuseTimezoneDatetime(),
                $tools,
                $connection,
                ['ok' => false, 'error' => 'analytics_datetime_tz_rejected', 'llm_round' => false],
                false,
                ['fallback' => true]
            );
        }
        if ($this->actor !== null && $this->messageHasClockDatetime($message)) {
            return $this->payload(
                $this->refuseClockDatetime(),
                $tools,
                $connection,
                ['ok' => false, 'error' => 'analytics_datetime_rejected', 'llm_round' => false],
                false,
                ['fallback' => true]
            );
        }

        $queued = $this->enqueueIfPossible($message, $conversationId);
        $engineNote = $this->describeJob($queued, $connection);
        $llmRound = $this->jobHadLiveModelRound($queued);

        if (
            $this->copilotRole === 'analyst'
            && $this->actor !== null
            && $this->root->available()
            && ! $llmRound
            && in_array($intent['kind'], ['engine', 'greeting', 'search'], true)
            && \Modules\AiBridge\Support\CopilotRolePlane::isAnalystIntent($message)
        ) {
            try {
                $analystResult = $this->root->scoped(
                    $this->actor,
                    static function (): array {
                        [$reply, $result] = \Modules\AiBridge\Support\CopilotRolePlane::analystFindingsReply();

                        return ['reply' => $reply] + $result;
                    }
                );
                $analystReply = (string) ($analystResult['reply'] ?? '');
                unset($analystResult['transport'], $analystResult['reply']);

                return $this->payload(
                    trim(($engineNote !== '' ? $engineNote."\n" : '').$analystReply),
                    $tools,
                    $connection,
                    $analystResult,
                    false,
                    [
                        'job_id' => $queued['job_id'] ?? null,
                        'conversation_id' => $queued['conversation_id'] ?? null,
                        'job' => $queued['job'] ?? null,
                        'fallback' => true,
                        'engine_path' => $queued === null ? 'unscoped' : 'ai_jobs',
                        'engine_note' => $engineNote,
                        'proposal_created' => false,
                    ]
                );
            } catch (\Throwable $e) {
                return $this->payload(
                    'خواندن یافته‌های قطعی برای نقش تحلیل‌گر ناموفق بود: '.$e->getMessage(),
                    $tools,
                    $connection,
                    ['ok' => false, 'error' => $e->getMessage(), 'llm_round' => false],
                    false,
                    ['fallback' => true, 'proposal_created' => false]
                );
            }
        }

        if ($intent['kind'] === 'mention') {
            [$mentionReply, $mentionResult] = $this->mentionSearch($message);

            return $this->payload(
                trim(($engineNote !== '' ? $engineNote."\n" : '').$mentionReply),
                $tools,
                $connection,
                $mentionResult,
                false,
                [
                    'job_id' => $queued['job_id'] ?? null,
                    'conversation_id' => $queued['conversation_id'] ?? null,
                    'job' => $queued['job'] ?? null,
                    'fallback' => true,
                    'engine_path' => $queued === null ? 'unscoped' : 'ai_jobs',
                    'engine_note' => $engineNote,
                    'proposal_created' => false,
                    'mention' => true,
                ]
            );
        }

        if ($llmRound) {
            $reply = trim((string) ($queued['result_text'] ?? ''));
            $grounded = $this->groundedIfNeeded($intent, $message);
            if ($grounded !== null) {
                $reply = trim($reply."\n\n".$grounded[0]);
            }

            return $this->payload($reply, $tools, $connection, $grounded[1] ?? $queued, true, [
                'job_id' => $queued['job_id'] ?? null,
                'conversation_id' => $queued['conversation_id'] ?? null,
                'job' => $queued['job'] ?? null,
                'fallback' => false,
                'engine_path' => 'ai_jobs',
            ]);
        }

        [$reply, $toolResult, $fallback] = $this->fallbackReply($intent, $message, $connection, $tools, $engineNote, $queued);

        return $this->payload($reply, $tools, $connection, $toolResult, false, [
            'job_id' => $queued['job_id'] ?? null,
            'conversation_id' => $queued['conversation_id'] ?? null,
            'job' => $queued['job'] ?? null,
            'fallback' => $fallback,
            'engine_path' => $queued === null ? 'unscoped' : 'ai_jobs',
            'engine_note' => $engineNote,
        ]);
    }

    /**
     * @param  list<array<string, mixed>>  $tools
     */
    public function greeting(array $connection, array $tools): string
    {
        $names = implode('، ', array_map(static fn (array $tool): string => (string) $tool['name'], $tools));
        $ready = (string) ($connection['cloud_status'] ?? '');
        if ($ready === '') {
            $ready = ! empty($connection['host_api_credentials'])
                ? 'کلید Host API در فرایند PHP دیده شد.'
                : 'کلید ارائه‌دهنده در فرایند PHP تنظیم نشده است؛ دور مدل زنده تا وجود کلید یا worker سالم اجرا نمی‌شود.';
        }

        return "دستیار به صف ai_jobs و موتور ریشه وصل است.\n"
            .$this->describeConnection($connection)
            ."\n{$ready}\n"
            ."ابزارهای خواندنی: {$names}\n"
            .'پیشنهادهای جهش در /ai-proposals دیده می‌شوند. تأیید پیشنهاد اجرا نیست. '
            .'اگر مدل در دسترس نباشد، پاسخ grounded فقط به‌عنوان fallback برچسب می‌خورد.';
    }

    /**
     * @param  array<string, mixed>  $connection
     */
    private function describeConnection(array $connection): string
    {
        $providers = [];
        foreach ($connection['providers'] as $provider) {
            $providers[] = $provider['label'].': '.($provider['configured'] ? 'تنظیم‌شده' : 'تنظیم‌نشده');
        }

        $sor = ! empty($connection['root_in_process'])
            ? 'هسته PHP ریشه داخل همین فرایند لاراول وصل است.'
            : ($connection['sor_configured']
                ? 'هسته درون‌فرایندی پیدا نشد؛ خواندن از مسیر HTTP انجام می‌شود.'
                : 'هسته ریشه پیدا نشد. مسیر app/Core کنار پوسته یا مونت /opt/excel-dev لازم است.');

        $strategy = (string) ($connection['provider_strategy'] ?? 'local_first');

        return 'حالت موتور: '.$connection['engine_mode']
            .' (host_api / remote_worker / auto)'
            .(isset($connection['resolved_mode']) && $connection['resolved_mode'] !== $connection['engine_mode']
                ? '؛ مؤثر: '.$connection['resolved_mode']
                : '')
            .'. سیاست درگاه: '.$strategy
            .'. '
            .implode('؛ ', $providers)
            .'. کارگر راه دور: '.$this->describeWorker($connection)
            .".\n".$sor;
    }

    /**
     * @param  list<array<string, mixed>>  $tools
     */
    private function describeTools(array $tools): string
    {
        if ($tools === []) {
            return 'ابزار خواندنی در کاتالوگ نیست.';
        }

        $lines = ['ابزارهای خواندنی:'];
        foreach ($tools as $tool) {
            $lines[] = '- '.$tool['name'].': '.($tool['description'] ?? '');
        }
        $lines[] = '- proposals_inbox: صندوق پیشنهادها، فقط مشاهده.';
        $cut = $this->catalog->readCut();
        $lines[] = (string) ($cut['note'] ?? 'برش اعلام‌شده ابزار خواندنی.');
        $excluded = $cut['excluded_read_tools'] ?? [];
        if (is_array($excluded) && $excluded !== []) {
            $lines[] = 'ابزارهای خواندنی خارج از allowlist پوسته: '.implode('، ', $excluded);
        }
        $writes = $cut['write_tools'] ?? [];
        if (is_array($writes) && $writes !== []) {
            $lines[] = 'ابزار نوشتنی/پیشنهادی خارج از allowlist خواندن: '.implode('، ', $writes);
        }

        return implode("\n", $lines);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function enqueueIfPossible(string $message, ?int $conversationId): ?array
    {
        if ($message === '' || ! $this->root->available()) {
            return null;
        }
        if ($this->actor === null) {
            return ['ok' => false, 'error' => 'scope_required', 'llm_round' => false];
        }

        try {
            $queued = $this->root->queueChat($message, $this->actor, $conversationId, $this->pageContext ?? []);
            $status = (string) ($queued['status'] ?? '');
            if (! in_array($status, ['succeeded', 'failed'], true) && ! empty($queued['job_id'])) {
                $queued = $this->waitForJob((int) $queued['job_id'], $queued);
            }

            return $queued;
        } catch (Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage(), 'llm_round' => false];
        }
    }

    /**
     * @param  array<string, mixed>  $queued
     * @return array<string, mixed>
     */
    private function waitForJob(int $jobId, array $queued): array
    {
        if ($this->actor === null) {
            return $queued;
        }
        for ($i = 0; $i < 3; $i++) {
            usleep(400000);
            try {
                $snap = $this->root->jobSnapshot($jobId, $this->actor);
                $job = $snap['job'] ?? [];
                $status = (string) ($job['status'] ?? '');
                $queued['status'] = $status;
                $queued['result_text'] = (string) ($job['result_text'] ?? '');
                $queued['error_text'] = (string) ($job['error_text'] ?? '');
                $queued['job'] = $job;
                if (in_array($status, ['succeeded', 'failed'], true)) {
                    $queued['result_json'] = json_encode([
                        'mode' => (string) ($job['mode'] ?? ''),
                        'model' => (string) ($job['model'] ?? ''),
                        'tools_used' => (array) ($job['tools_used'] ?? []),
                        'risk' => (string) ($job['risk'] ?? ''),
                        'proposal_status' => (string) ($job['proposal_status'] ?? ''),
                        'latency_ms' => $job['latency_ms'] ?? null,
                        'live' => (array) ($job['live'] ?? []),
                    ], JSON_UNESCAPED_UNICODE);

                    return $queued;
                }
            } catch (Throwable) {
                break;
            }
        }

        return $queued;
    }

    /**
     * @param  array<string, mixed>|null  $queued
     * @param  array<string, mixed>  $connection
     */
    private function describeJob(?array $queued, array $connection): string
    {
        if ($queued === null) {
            return 'صف موتور در این فرایند صدا زده نشد.';
        }
        if (($queued['error'] ?? '') === 'scope_required') {
            return 'برای صف ai_jobs، workspace_id و company_id نگاشت‌شده لازم است.';
        }
        if (! empty($queued['error']) && empty($queued['job_id'])) {
            return 'ثبت کار در صف ناموفق بود: '.$queued['error'];
        }

        $jobId = (int) ($queued['job_id'] ?? 0);
        $status = (string) ($queued['status'] ?? '');
        $error = (string) ($queued['error_text'] ?? $queued['error'] ?? '');
        $mode = (string) ($connection['engine_mode'] ?? 'auto');

        if ($status === 'succeeded') {
            return "کار #{$jobId} با وضعیت succeeded تمام شد.";
        }
        if ($status === 'failed') {
            return 'کار #'.$jobId.' ناموفق بود: '.$this->honestEngineError($error !== '' ? $error : 'failed');
        }
        if (in_array($status, ['queued', 'leased', 'running', ''], true) && $jobId > 0) {
            $why = ! empty($connection['cloud_closed'])
                ? (string) ($connection['cloud_status'] ?? 'سیاست فقط‌محلی مسیر ابر را بسته است.')
                : (empty($connection['host_api_credentials']) && empty($connection['worker_ready'])
                    ? 'کلید Host API در PHP نیست و worker سالم ثبت نشده است.'
                    : 'کار هنوز در صف است.');

            return "درخواست در ai_jobs ثبت شد (کار #{$jobId}، حالت {$mode}، وضعیت ".($status !== '' ? $status : 'queued')."). {$why} دور مدل زنده اجرا نشد.";
        }

        return $this->honestEngineError($error !== '' ? $error : 'engine_unavailable');
    }

    private function honestEngineError(string $error): string
    {
        $error = strtolower($error);
        if (str_contains($error, 'rate') || str_contains($error, '429')) {
            return 'ارائه‌دهنده محدودیت نرخ (429) برگرداند. دور مدل کامل نشد.';
        }
        if (str_contains($error, 'timeout') || str_contains($error, 'timed out') || str_contains($error, 'curl_failed')) {
            return 'تماس با مدل زمان‌بر شد یا قطع شد (timeout). دور مدل کامل نشد.';
        }
        if (str_contains($error, 'unconfigured')) {
            return 'کلید ارائه‌دهنده تنظیم نشده است. دور مدل زنده اجرا نشد.';
        }
        if (str_contains($error, 'forbidden')) {
            return 'ارائه‌دهنده دسترسی را رد کرد. دور مدل زنده اجرا نشد.';
        }
        if (str_contains($error, 'local_only') || str_contains($error, 'blocked')) {
            return 'سیاست فقط‌محلی مسیر ابر را بسته است. مدل محلی روی میزبان PHP اجرا نمی‌شود. دور مدل زنده اجرا نشد.';
        }
        if (str_contains($error, 'local_llm_forbidden')) {
            return 'مدل محلی روی میزبان PHP اجرا نمی‌شود. دور مدل زنده اجرا نشد.';
        }

        return 'موتور پاسخ مدل نداد ('.$error.'). دور مدل زنده اجرا نشد.';
    }

    /**
     * @param  array<string, mixed>|null  $queued
     */
    private function jobHadLiveModelRound(?array $queued): bool
    {
        if ($queued === null || ($queued['status'] ?? '') !== 'succeeded') {
            return false;
        }
        $text = trim((string) ($queued['result_text'] ?? ''));
        if ($text === '') {
            return false;
        }
        $meta = json_decode((string) ($queued['result_json'] ?? ''), true);
        if (! is_array($meta)) {
            $meta = [];
        }
        $model = strtolower((string) ($meta['model'] ?? (($queued['job']['model'] ?? '') ?: '')));
        $mode = (string) ($meta['mode'] ?? (($queued['job']['mode'] ?? '') ?: ''));
        if ($model === 'none' || $mode === 'degraded' || str_contains($mode, 'fallback')) {
            return false;
        }

        return $model !== '' || $mode === 'host_api_chat';
    }

    /**
     * @param  array{kind:string,tool:?string}  $intent
     * @return array{0: string, 1: array<string, mixed>}|null
     */
    private function groundedIfNeeded(array $intent, string $message): ?array
    {
        if ($intent['kind'] === 'read' && is_string($intent['tool'])) {
            return $this->readTool($intent['tool'], $this->argsForTool($intent['tool'], $message));
        }
        if ($intent['kind'] === 'party_ledger') {
            return $this->partyBalance($message);
        }

        return null;
    }

    /**
     * @param  array{kind:string,tool:?string}  $intent
     * @param  array<string, mixed>  $connection
     * @param  list<array<string, mixed>>  $tools
     * @param  array<string, mixed>|null  $queued
     * @return array{0: string, 1: array<string, mixed>|null, 2: bool}
     */
    private function fallbackReply(array $intent, string $message, array $connection, array $tools, string $engineNote, ?array $queued): array
    {
        $prefix = $engineNote !== '' ? $engineNote."\n" : '';
        $label = "پاسخ fallback واژه‌ای/grounded است و دور مدل زبانی محسوب نمی‌شود.\n";

        if ($intent['kind'] === 'greeting' || $message === '') {
            return [$this->greeting($connection, $tools)."\n".$prefix.$label, $queued, true];
        }
        if ($intent['kind'] === 'status') {
            return [$prefix.$this->describeConnection($connection)."\n".$label, $queued, true];
        }
        if ($intent['kind'] === 'catalog') {
            return [$prefix.$this->describeTools($tools)."\n".$label, $queued, true];
        }
        if ($intent['kind'] === 'rag') {
            [$reply, $toolResult] = $this->ragReply($message);

            return [$prefix.$reply."\n".$label, $toolResult, true];
        }
        if ($intent['kind'] === 'proposals') {
            [$reply, $toolResult] = $this->proposals();

            return [$prefix.$reply."\n".$label, $toolResult, true];
        }
        if ($intent['kind'] === 'search') {
            [$reply, $toolResult] = $this->search($message);

            return [$prefix.$reply."\n".$label, $toolResult, true];
        }
        if ($intent['kind'] === 'party_ledger') {
            [$reply, $toolResult] = $this->partyBalance($message);

            return [$prefix.$reply."\n".$label, $toolResult, true];
        }
        if ($intent['kind'] === 'refuse_financial_guess') {
            return [$prefix.$this->refuseFinancialGuess()."\n".$label, ['ok' => false, 'error' => 'financial_guess_refused', 'llm_round' => false], true];
        }
        if ($intent['kind'] === 'read' && is_string($intent['tool'])) {
            [$reply, $toolResult] = $this->readTool($intent['tool'], $this->argsForTool($intent['tool'], $message));

            return [$prefix.$reply."\n".$label, $toolResult, true];
        }

        return [$prefix."این پیام در صف موتور ثبت شد، اما دور مدل زنده اجرا نشد.\n".$label.$this->describeTools($tools), $queued, true];
    }

    /**
     * @return array<string, mixed>
     */
    private function argsForTool(string $tool, string $message): array
    {
        if (in_array($tool, ['search_parties', 'search_items', 'search_warehouses', 'search_cash_accounts'], true)) {
            $query = trim((string) preg_replace('/ابزار|'.preg_quote($tool, '/').'|جستجو|search/u', ' ', $message));
            $query = trim(preg_replace('/\s+/u', ' ', $query) ?? '');

            return ['query' => $query === '' ? '%' : $query];
        }
        if ($tool === 'inventory_position' || $tool === 'recent_sales') {
            return ['limit' => 20];
        }
        if ($tool === 'document_analytics') {
            try {
                return $this->jalaliAnalyticsArgs($message);
            } catch (\RuntimeException $e) {
                return ['_chat_error' => $e->getMessage()];
            }
        }
        if ($tool === 'check_analytics') {
            return ['direction' => 'all', 'status' => 'all', 'due_scope' => 'all', 'limit' => 20];
        }
        if ($tool === 'party_ledger' && preg_match('/party_id[:= ]+(\d+)/u', $message, $match)) {
            return ['party_id' => (int) $match[1]];
        }

        return $this->argsFromMessage($message);
    }

    /**
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function partyBalance(string $message): array
    {
        if ($this->actor === null) {
            return ['برای مانده طرف‌حساب، workspace_id و company_id نگاشت‌شده لازم است.', ['ok' => false, 'error' => 'scope_required', 'llm_round' => false]];
        }
        if (preg_match('/party_id[:= ]+(\d+)/u', $message, $match)) {
            return $this->readTool('party_ledger', ['party_id' => (int) $match[1]]);
        }

        $query = trim((string) preg_replace('/مانده|گردش|دفتر|حساب|مشتری|طرف.?حساب|party_ledger|ledger|balance|ابزار/u', ' ', $message));
        $query = trim(preg_replace('/\s+/u', ' ', $query) ?? '');
        if ($query === '') {
            $query = '%';
        }

        [$searchReply, $searchPayload] = $this->readTool('search_parties', ['query' => $query]);
        $rows = [];
        $result = $searchPayload['result'] ?? null;
        if (is_array($result) && array_is_list($result)) {
            $rows = $result;
        } elseif (is_array($result) && isset($result['rows']) && is_array($result['rows'])) {
            $rows = $result['rows'];
        }
        if (count($rows) === 1 && isset($rows[0]['id'])) {
            [$ledgerReply, $ledgerPayload] = $this->readTool('party_ledger', ['party_id' => (int) $rows[0]['id']]);
            $ledgerPayload['routed'] = ['search_parties', 'party_ledger'];

            return [$searchReply."\n".$ledgerReply, $ledgerPayload];
        }
        if ($rows === []) {
            return [$searchReply, $searchPayload];
        }

        return [$searchReply."\nبرای مانده، یک طرف‌حساب را دقیق‌تر مشخص کنید تا party_ledger خوانده شود.", $searchPayload];
    }

    /**
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function proposals(): array
    {
        if ($this->root->available()) {
            try {
                if ($this->actor === null) {
                    return ['برای صندوق، workspace_id و company_id نگاشت‌شده لازم است.', ['ok' => false, 'error' => 'scope_required', 'llm_round' => false]];
                }
                $rows = $this->root->proposals(20, $this->actor);
                $count = count($rows);

                return ["صندوق پیشنهادهای این شرکت: {$count} مورد. تأیید هنوز اجرا نیست. مسیر واقعی: /ai-proposals.", ['ok' => true, 'proposals' => $rows, 'execute' => false, 'llm_round' => false]];
            } catch (Throwable $e) {
                return ['خواندن صندوق ناموفق بود: '.$e->getMessage(), ['ok' => false, 'error' => $e->getMessage()]];
            }
        }

        if (! $this->sor->configured()) {
            return [$this->unconfigured('proposals_inbox'), ['ok' => false, 'error' => 'root_not_mounted']];
        }

        try {
            $payload = $this->sor->call('proposals_inbox', ['limit' => 20]);
            $rows = $payload['proposals'] ?? [];
            $count = is_array($rows) ? count($rows) : 0;

            return ["صندوق پیشنهادها (فقط خواندن): {$count} مورد. تأیید و اجرا از این پل ممنوع است.", $payload];
        } catch (Throwable $e) {
            return ['خواندن صندوق ناموفق بود: '.$e->getMessage(), ['ok' => false, 'error' => $e->getMessage()]];
        }
    }

    /**
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function search(string $message): array
    {
        $entity = 'customer';
        if (preg_match('/تامین|supplier/u', $message)) {
            $entity = 'supplier';
        } elseif (preg_match('/کالا|محصول|product/u', $message)) {
            $entity = 'product';
        }

        $query = trim((string) preg_replace('/جستجو(?:ی)?|search|مشتری|تامین(?:‌|\\s)?کننده|کالا|محصول|customer|supplier|product/u', ' ', $message));
        $query = trim(preg_replace('/\s+/u', ' ', $query) ?? '');

        if ($query === '') {
            return ['عبارت جستجو را بنویسید. مثال: جستجوی مشتری علی', ['ok' => false, 'error' => 'query_required']];
        }

        if ($this->root->available()) {
            try {
                $tool = $entity === 'product' ? 'search_items' : 'search_parties';
                if ($this->actor === null) {
                    return ['برای جستجو، workspace_id و company_id نگاشت‌شده لازم است.', ['ok' => false, 'error' => 'scope_required', 'llm_round' => false]];
                }
                $payload = $this->root->read($tool, ['query' => $query], $this->actor);
                $rows = is_array($payload['result'] ?? null) ? $payload['result'] : [];
                $names = [];
                foreach ($rows as $row) {
                    if (is_array($row) && ($row['name'] ?? '') !== '') {
                        $names[] = (string) $row['name'];
                    }
                }
                $shown = $names === [] ? 'بدون ردیف' : implode('، ', array_slice($names, 0, 8));

                return ["جستجوی {$entity} برای «{$query}»: ".count($rows)." ردیف. {$shown}", $payload];
            } catch (Throwable $e) {
                return ['جستجو ناموفق بود: '.$e->getMessage(), ['ok' => false, 'error' => $e->getMessage()]];
            }
        }

        if (! $this->sor->configured()) {
            return [$this->unconfigured('master_data_search')." موجودیت {$entity}، عبارت «{$query}».", ['ok' => false, 'error' => 'root_not_mounted', 'entity' => $entity, 'query' => $query]];
        }

        try {
            $payload = $this->sor->call('master_data_search', [
                'entity' => $entity,
                'query' => $query,
                'limit' => 20,
            ], [], 'GET');
            $count = (int) ($payload['count'] ?? (is_array($payload['rows'] ?? null) ? count($payload['rows']) : 0));

            return ["جستجوی {$entity} برای «{$query}»: {$count} ردیف (فقط خواندن).", $payload];
        } catch (Throwable $e) {
            return ['جستجو ناموفق بود: '.$e->getMessage(), ['ok' => false, 'error' => $e->getMessage()]];
        }
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function readTool(string $tool, array $args): array
    {
        if ($this->root->available()) {
            try {
                if ($this->actor === null) {
                    return ["برای {$tool}، workspace_id و company_id نگاشت‌شده لازم است.", ['ok' => false, 'error' => 'scope_required', 'tool' => $tool, 'llm_round' => false]];
                }
                $chatError = (string) ($args['_chat_error'] ?? '');
                if ($chatError !== '') {
                    if ($chatError === 'analytics_datetime_tz_rejected') {
                        return [$this->refuseTimezoneDatetime(), ['ok' => false, 'error' => $chatError, 'tool' => $tool, 'llm_round' => false]];
                    }
                    if ($chatError === 'analytics_datetime_rejected') {
                        return [$this->refuseClockDatetime(), ['ok' => false, 'error' => $chatError, 'tool' => $tool, 'llm_round' => false]];
                    }

                    return [$this->refuseInvalidCalendarDate(), ['ok' => false, 'error' => $chatError, 'tool' => $tool, 'llm_round' => false]];
                }
                if ($tool === 'party_ledger' && (int) ($args['party_id'] ?? 0) < 1) {
                    return $this->partyBalance('مانده');
                }
                $payload = $this->root->read($tool, $args, $this->actor);

                return [$this->summarizeRead($tool, $payload['result'] ?? null), $payload];
            } catch (Throwable $e) {
                $code = $e->getMessage();
                if ($code === 'scope_required') {
                    return ["برای {$tool}، workspace_id و company_id نگاشت‌شده لازم است.", ['ok' => false, 'error' => 'scope_required', 'tool' => $tool, 'llm_round' => false]];
                }
                if ($code === 'analytics_datetime_tz_rejected') {
                    return [$this->refuseTimezoneDatetime(), ['ok' => false, 'error' => 'analytics_datetime_tz_rejected', 'tool' => $tool, 'llm_round' => false]];
                }
                if ($code === 'analytics_datetime_rejected') {
                    return [$this->refuseClockDatetime(), ['ok' => false, 'error' => 'analytics_datetime_rejected', 'tool' => $tool, 'llm_round' => false]];
                }
                if (in_array($code, ['analytics_jalali_date_invalid', 'analytics_custom_date_invalid', 'analytics_custom_dates_required'], true)) {
                    return [$this->refuseInvalidCalendarDate(), ['ok' => false, 'error' => $code, 'tool' => $tool, 'llm_round' => false]];
                }
                if ($code === 'permission_denied') {
                    return [$this->refusePermissionDenied(), ['ok' => false, 'error' => 'permission_denied', 'tool' => $tool, 'llm_round' => false]];
                }

                return ["اجرای {$tool} ناموفق بود: ".$code, ['ok' => false, 'error' => $code, 'tool' => $tool]];
            }
        }

        if (! $this->sor->configured()) {
            return [$this->unconfigured($tool), ['ok' => false, 'error' => 'root_not_mounted', 'tool' => $tool]];
        }

        try {
            $payload = $this->sor->call('read_tool', [
                'tool' => $tool,
            ], [
                'tool' => $tool,
                'args' => $args,
            ], 'POST');

            if (empty($payload['ok'])) {
                $err = (string) ($payload['error'] ?? 'tool_failed');
                if ($err === 'analytics_datetime_tz_rejected') {
                    return [$this->refuseTimezoneDatetime(), ['ok' => false, 'error' => 'analytics_datetime_tz_rejected', 'tool' => $tool, 'llm_round' => false]];
                }
                if ($err === 'analytics_datetime_rejected') {
                    return [$this->refuseClockDatetime(), ['ok' => false, 'error' => 'analytics_datetime_rejected', 'tool' => $tool, 'llm_round' => false]];
                }
                if (in_array($err, ['analytics_jalali_date_invalid', 'analytics_custom_date_invalid', 'analytics_custom_dates_required'], true)) {
                    return [$this->refuseInvalidCalendarDate(), ['ok' => false, 'error' => $err, 'tool' => $tool, 'llm_round' => false]];
                }
                if ($err === 'permission_denied') {
                    return [$this->refusePermissionDenied(), ['ok' => false, 'error' => 'permission_denied', 'tool' => $tool, 'llm_round' => false]];
                }

                return ["اجرای {$tool} ناموفق بود: {$err}", $payload];
            }

            return [$this->summarizeRead($tool, $payload['result'] ?? null), $payload];
        } catch (Throwable $e) {
            return ["اجرای {$tool} ناموفق بود: ".$e->getMessage(), ['ok' => false, 'error' => $e->getMessage(), 'tool' => $tool]];
        }
    }

    /**
     * @param  list<array<string, mixed>>  $tools
     */
    private function matchToolName(string $message, array $tools): ?string
    {
        $names = [];
        foreach ($tools as $tool) {
            $name = (string) ($tool['name'] ?? '');
            if ($name !== '') {
                $names[] = $name;
            }
        }
        usort($names, static fn (string $a, string $b): int => strlen($b) <=> strlen($a));
        foreach ($names as $name) {
            if (str_contains($message, $name)) {
                return $name;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function argsFromMessage(string $message): array
    {
        if (preg_match('/query[:=]\s*(\S+)/u', $message, $match)) {
            return ['query' => $match[1]];
        }

        return [];
    }

    private function summarizeRead(string $tool, mixed $result): string
    {
        $rows = [];
        if (is_array($result) && array_is_list($result)) {
            $rows = $result;
        } elseif (is_array($result) && isset($result['rows']) && is_array($result['rows'])) {
            $rows = $result['rows'];
        }

        $names = [];
        foreach (array_slice($rows, 0, 6) as $row) {
            if (! is_array($row)) {
                continue;
            }
            $label = (string) ($row['name'] ?? $row['document_no'] ?? $row['check_no'] ?? $row['code'] ?? '');
            if ($label !== '') {
                $names[] = $label;
            }
        }
        $shown = $names === [] ? '' : ' '.implode('، ', $names);

        if ($tool === 'trial_balance') {
            $scope = $this->documentScopeLine('تراز آزمایشی (اسناد ثبت‌شده؛ پیش‌نویس و سند ثبت‌نشده در این محدوده نیست)');

            return $scope."\nتراز آزمایشی خوانده شد: ".count($rows).' حساب.'
                .' تراز بودن به‌معنای سلامت مالی کامل، سودآوری یا جریان نقد نیست؛ سود و جریان نقد از این پاسخ حدس زده نمی‌شود.'
                .' سندی ثبت نشد.'.$shown;
        }
        if ($tool === 'party_ledger') {
            $balance = is_array($result) ? ($result['balance'] ?? 0) : 0;
            $party = is_array($result) ? ($result['party_id'] ?? '') : '';

            return "دفتر طرف‌حساب {$party} خوانده شد. مانده {$balance}. ".count($rows).' ردیف. سندی ثبت نشد.';
        }
        if ($tool === 'recent_sales') {
            $scope = $this->documentScopeLine('صورتحساب/فاکتور فروش (خواندن فقط؛ پیش‌نویس تأییدشده نیست و از این مسیر ثبت قطعی نمی‌شود)');

            return $scope."\nصورتحساب‌های فروش خوانده شد: ".count($rows).' سند. فاکتوری صادر نشد.'.$shown;
        }
        if ($tool === 'document_analytics') {
            return $this->summarizeJalaliAnalytics($result);
        }
        if ($tool === 'inventory_position') {
            return 'موجودی خوانده شد: '.count($rows).' کالا. حرکتی در انبار ثبت نشد.'.$shown;
        }
        if ($tool === 'check_analytics') {
            $count = (int) ($result['total_count'] ?? count($rows));
            $amount = $result['total_amount'] ?? 0;

            return "چک‌ها خوانده شد: {$count} فقره، جمع مبلغ {$amount}. صندوق تغییر نکرد.";
        }
        if ($tool === 'search_cash_accounts') {
            return 'حساب‌های خزانه خوانده شد: '.count($rows).' حساب.'.$shown;
        }
        if ($tool === 'search_warehouses') {
            return 'انبارها خوانده شد: '.count($rows).' انبار.'.$shown;
        }
        if ($tool === 'search_parties') {
            return 'طرف‌حساب‌ها خوانده شد: '.count($rows).' ردیف.'.$shown;
        }

        return "ابزار خواندنی {$tool} از هسته ریشه اجرا شد. ".count($rows).' ردیف. تغییری ثبت نشده است.'.$shown;
    }

    private function refuseFinancialGuess(): string
    {
        return 'این دستیار سود، زیان، جریان نقد یا وضعیت ورشکستگی را حدس نمی‌زند و عدد سود/زیان یا پیش‌بینی نقدینگی ارائه نمی‌دهد.'
            .' برای داده grounded از ابزارهای خواندنی (مثلاً تراز آزمایشی) استفاده کنید؛ تعمیم به سلامت مالی کامل مجاز نیست.';
    }

    private function refuseTimezoneDatetime(): string
    {
        return 'تاریخ یا datetime با منطقه زمانی (مثل Z یا +03:30) رد می‌شود و به تاریخ تقویمی تبدیل خاموش نمی‌شود.'
            .' تاریخ جلالی یا میلادی را به‌صورت روز تقویمی بدون ساعت و بدون TZ بفرستید.';
    }

    private function refuseClockDatetime(): string
    {
        return 'datetime با ساعت رد می‌شود و به تاریخ تقویمی تبدیل خاموش نمی‌شود.'
            .' تاریخ جلالی یا میلادی را به‌صورت روز تقویمی بدون ساعت بفرستید.';
    }

    private function refuseInvalidCalendarDate(): string
    {
        return 'تاریخ جلالی یا میلادی نامعتبر است و به بازه دیگری تبدیل نشد. ذخیره و API تاریخ canonical Y-m-d می‌ماند.';
    }

    private function refusePermissionDenied(): string
    {
        return \Modules\AiBridge\Support\ShellPermission::message('permission_denied');
    }

    private function messageHasTimezoneDatetime(string $message): bool
    {
        $normalized = $this->latinDigits($message);

        return (bool) preg_match(
            '/\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}(?::\d{2})?(?:\.\d+)?(?:Z|[+-]\d{2}:?\d{2}|\s*[+-]\d{2}:?\d{2})/i',
            $normalized
        );
    }

    private function messageHasClockDatetime(string $message): bool
    {
        $normalized = $this->latinDigits($message);

        return (bool) preg_match(
            '/\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}(?::\d{2})?(?:\.\d+)?/i',
            $normalized
        );
    }

    private function isJalaliAnalysisIntent(string $message): bool
    {
        $text = $this->latinDigits($message);
        if (preg_match('/document_analytics/u', $message)) {
            return true;
        }
        if (preg_match('/تحلیل.?جلالی|ماه.?جاری.?جلالی|جلالی.?ماه.?جاری|تحلیل.?ماه.?جاری/u', $message)) {
            return true;
        }
        if (preg_match('/(?:فروش|خرید).*(?:ماه.?جاری|ماه.?جلالی|ماه.?قبل|ماه.?گذشته|سال.?جاری)|(?:ماه.?جاری|ماه.?قبل|ماه.?گذشته|سال.?جاری).*(?:فروش|خرید)/u', $message)) {
            return true;
        }
        if (preg_match('/(?:فروش|خرید|تحلیل).*(?:فروردین|اردیبهشت|خرداد|تیر|مرداد|شهریور|مهر|آبان|آذر|دی|بهمن|اسفند)|(?:فروردین|اردیبهشت|خرداد|تیر|مرداد|شهریور|مهر|آبان|آذر|دی|بهمن|اسفند).*(?:فروش|خرید|تحلیل|جلالی)/u', $message)) {
            return true;
        }
        if ($this->extractJalaliDates($text) !== []
            && preg_match('/فروش|خرید|تحلیل|جلالی|بازه|تاریخ/u', $message)) {
            return true;
        }

        return false;
    }

    /**
     * @return array<string, mixed>
     */
    private function jalaliAnalyticsArgs(string $message): array
    {
        $text = $this->latinDigits($message);
        $kind = preg_match('/خرید/u', $text) && ! preg_match('/فروش/u', $text) ? 'purchases' : 'sales';
        $args = [
            'kind' => $kind,
            'period' => 'current_jalali_month',
            'group_by' => 'none',
            'limit' => 20,
        ];

        $jalaliDates = $this->extractJalaliDates($text);
        if ($jalaliDates !== []) {
            $canonical = [];
            foreach ($jalaliDates as $jalaliDate) {
                $mapped = $this->canonicalFromJalaliInput($jalaliDate);
                if ($mapped === null) {
                    throw new \RuntimeException('analytics_jalali_date_invalid');
                }
                $canonical[] = $mapped;
            }
            $args['period'] = 'custom';
            $args['date_from'] = $canonical[0];
            $args['date_to'] = $canonical[count($canonical) - 1];
            if ($args['date_from'] > $args['date_to']) {
                [$args['date_from'], $args['date_to']] = [$args['date_to'], $args['date_from']];
            }

            return $args;
        }

        $named = $this->namedJalaliMonth($text);
        if ($named !== null) {
            $args['period'] = 'custom_jalali_month';
            $args['jalali_year'] = $named[0];
            $args['jalali_month'] = $named[1];

            return $args;
        }
        if (preg_match('/ماه.?قبل|ماه.?گذشته|previous_jalali_month/u', $text)) {
            $args['period'] = 'previous_jalali_month';

            return $args;
        }
        if (preg_match('/سال.?جاری|current_jalali_year/u', $text) && ! preg_match('/ماه/u', $text)) {
            $args['period'] = 'current_jalali_year';

            return $args;
        }
        if (preg_match('/date_from[:= ]+(\d{4}-\d{2}-\d{2})(?!\S)/u', $text, $from) && preg_match('/date_to[:= ]+(\d{4}-\d{2}-\d{2})(?!\S)/u', $text, $to)) {
            $args['period'] = 'custom';
            $args['date_from'] = $from[1];
            $args['date_to'] = $to[1];
        }

        return $args;
    }

    /**
     * @return list<string>
     */
    private function extractJalaliDates(string $text): array
    {
        if (! preg_match_all('/(?<!\d)((?:13|14)\d{2})[\/.\-](\d{1,2})[\/.\-](\d{1,2})(?!\d)/u', $text, $matches, PREG_SET_ORDER)) {
            return [];
        }
        $dates = [];
        foreach ($matches as $match) {
            $dates[] = sprintf('%04d/%02d/%02d', (int) $match[1], (int) $match[2], (int) $match[3]);
        }

        return $dates;
    }

    private function canonicalFromJalaliInput(string $jalaliDate): ?string
    {
        if ($this->root->available()) {
            try {
                $this->root->kernel();
                if (class_exists('AccountingRepository')) {
                    $mapped = \AccountingRepository::date($jalaliDate);

                    return is_string($mapped) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $mapped) === 1 ? $mapped : null;
                }
                if (class_exists('Jalali')) {
                    $mapped = \Jalali::parse($jalaliDate);

                    return is_string($mapped) && $mapped !== '' ? $mapped : null;
                }
            } catch (Throwable) {
            }
        }

        return null;
    }

    /**
     * @return array{0:int,1:int}|null
     */
    private function namedJalaliMonth(string $message): ?array
    {
        $months = [
            'فروردین' => 1, 'اردیبهشت' => 2, 'خرداد' => 3, 'تیر' => 4,
            'مرداد' => 5, 'شهریور' => 6, 'مهر' => 7, 'آبان' => 8,
            'آذر' => 9, 'دی' => 10, 'بهمن' => 11, 'اسفند' => 12,
        ];
        $names = implode('|', array_keys($months));
        if (! preg_match('/('.$names.')(?:\s*ماه)?(?:\s*((?:13|14)\d{2}))?/u', $message, $match)) {
            return null;
        }
        $month = $months[$match[1]] ?? 0;
        if ($month < 1) {
            return null;
        }
        $year = isset($match[2]) && $match[2] !== '' ? (int) $match[2] : $this->currentJalaliYear();
        if ($year < 1300 || $year > 1499) {
            return null;
        }

        return [$year, $month];
    }

    private function currentJalaliYear(): int
    {
        if ($this->root->available()) {
            try {
                $this->root->kernel();
                if (class_exists('Jalali')) {
                    return (int) explode('/', \Jalali::today())[0];
                }
            } catch (Throwable) {
            }
        }

        return 1405;
    }

    private function summarizeJalaliAnalytics(mixed $result): string
    {
        if (! is_array($result)) {
            return 'تحلیل جلالی از هسته ریشه خوانده شد، اما نتیجه ساخت‌یافته برنگشت. سود یا جریان نقد حدس زده نشد.';
        }

        $kind = (string) ($result['kind'] ?? 'sales');
        $period = is_array($result['period'] ?? null) ? $result['period'] : [];
        $periodLabel = $this->displayDigits((string) ($period['label'] ?? 'ماه جاری جلالی'));
        $jalaliStart = $this->displayJalaliDate((string) ($period['jalali_start'] ?? ''));
        $jalaliEnd = $this->displayJalaliDate((string) ($period['jalali_end'] ?? ''));
        $scopeKind = $kind === 'purchases'
            ? 'اسناد خرید در بازه جلالی (خواندن فقط؛ پیش‌نویس تأییدشده نیست و از این مسیر ثبت قطعی نمی‌شود)'
            : 'اسناد فروش در بازه جلالی (خواندن فقط؛ پیش‌نویس تأییدشده نیست و از این مسیر ثبت قطعی نمی‌شود)';
        $summary = is_array($result['summary'] ?? null) ? $result['summary'] : [];
        $count = (int) ($summary['document_count'] ?? 0);
        $net = $summary['net_total'] ?? 0;
        $recent = [];
        if (isset($result['recent']) && is_array($result['recent'])) {
            $recent = $result['recent'];
        }

        $lines = [
            $this->documentScopeLine($scopeKind),
            'تحلیل جلالی grounded دوره «'.$periodLabel.'».',
        ];
        if ($jalaliStart !== '' || $jalaliEnd !== '') {
            $lines[] = 'بازه نمایشی جلالی: '.$jalaliStart.' تا '.$jalaliEnd.'. ذخیره تاریخ canonical Y-m-d می‌ماند.';
        }
        if ($count < 1) {
            $lines[] = 'در این دوره جلالی سندی در محدوده شرکت پیدا نشد. ماه خالی است؛ جمع ساختگی به‌عنوان فروش یا سود گزارش نمی‌شود.';
        } else {
            $lines[] = 'تعداد سند '.$this->displayDigits((string) $count).'؛ جمع خالص اسناد همین بازه '.$this->displayDigits((string) $net).' ریال. این عدد سود شرکت یا جریان نقد نیست.';
            foreach (array_slice($recent, 0, 8) as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $doc = (string) ($row['document_no'] ?? '');
                $jalali = $this->displayJalaliDate((string) ($row['jalali_date'] ?? ''));
                if ($jalali === '' && ! empty($row['document_date'])) {
                    $jalali = $this->displayJalaliDate($this->jalaliFromCanonical((string) $row['document_date']));
                }
                $amount = $this->displayDigits((string) ($row['net_total'] ?? ''));
                $status = (string) ($row['workflow_status'] ?? '');
                $party = (string) ($row['party_name'] ?? '');
                $bits = array_filter([$doc, $jalali !== '' ? 'تاریخ '.$jalali : '', $party, $amount !== '' ? $amount.' ریال' : '', $status]);
                if ($bits !== []) {
                    $lines[] = '- '.implode('، ', $bits);
                }
            }
        }
        $lines[] = 'سود و جریان نقد از این تحلیل حدس زده نمی‌شود. سندی ثبت نشد.';

        return implode("\n", $lines);
    }

    private function jalaliFromCanonical(string $canonical): string
    {
        if ($this->root->available()) {
            try {
                $this->root->kernel();
                if (class_exists('Jalali')) {
                    return (string) \Jalali::fromGregorian($canonical);
                }
            } catch (Throwable) {
            }
        }

        return '';
    }

    private function displayJalaliDate(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1) {
            $value = $this->jalaliFromCanonical($value);
        }

        return $this->displayDigits($value);
    }

    private function displayDigits(string $value): string
    {
        if ($this->root->available()) {
            try {
                $this->root->kernel();
                if (class_exists('Jalali')) {
                    return \Jalali::faDigits($value);
                }
            } catch (Throwable) {
            }
        }

        return strtr($value, ['0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹']);
    }

    private function latinDigits(string $value): string
    {
        return strtr($value, ['۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9', '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']);
    }

    private function documentScopeLine(string $documentKind): string
    {
        $company = $this->mappedCompanyLabel();

        return 'محدوده سند: '.$documentKind.' شرکت '.$company.'.';
    }

    private function mappedCompanyLabel(): string
    {
        if ($this->actor === null) {
            return 'نامشخص (workspace/company نگاشت‌شده لازم است)';
        }
        $name = $this->resolveMappedCompanyName();
        if ($name !== '') {
            return '«'.$name.'»';
        }

        return 'نگاشت‌شده (شناسه شرکت '.(int) $this->actor['company_id'].')';
    }

    private function resolveMappedCompanyName(): string
    {
        if ($this->actor === null || ! $this->root->available()) {
            return '';
        }
        $userId = (int) ($this->actor['erpsmart_user_id'] ?? 0);
        $workspaceId = (int) ($this->actor['workspace_id'] ?? 0);
        $companyId = (int) ($this->actor['company_id'] ?? 0);
        if ($userId < 1 || $workspaceId < 1 || $companyId < 1) {
            return '';
        }
        try {
            foreach ($this->root->bindings($userId) as $row) {
                if ((int) ($row['workspace_id'] ?? 0) === $workspaceId && (int) ($row['company_id'] ?? 0) === $companyId) {
                    return trim((string) ($row['company_name'] ?? ''));
                }
            }
        } catch (Throwable) {
        }

        return '';
    }

    private function unconfigured(string $tool): string
    {
        return "ابزار «{$tool}» در کاتالوگ هست، اما هسته PHP ریشه مخزن در این فرایند پیدا نشد.";
    }

    private function storedMode(): string
    {
        $fallback = (string) config('aibridge.engine_mode', 'auto');
        if (! in_array($fallback, ['host_api', 'remote_worker', 'auto'], true)) {
            $fallback = 'auto';
        }

        if ($this->root->available()) {
            try {
                $this->root->kernel();
                if (function_exists('setting')) {
                    $stored = setting('ai_engine_mode', '');
                    if (is_string($stored) && in_array($stored, ['host_api', 'remote_worker', 'auto'], true)) {
                        return $stored;
                    }
                    if (class_exists('AiHostApiEngine')) {
                        return \AiHostApiEngine::configuredModeRaw();
                    }
                }
            } catch (Throwable) {
            }
        }

        return $fallback;
    }

    private function storedProviderStrategy(): string
    {
        $fallback = 'local_first';
        if ($this->root->available()) {
            try {
                $this->root->kernel();
                if (class_exists('AiHostApiEngine')) {
                    return \AiHostApiEngine::configuredProviderStrategy();
                }
                if (function_exists('setting')) {
                    $stored = setting('ai_provider_strategy', '');
                    if (is_string($stored) && in_array($stored, ['local_only', 'local_first', 'cloud_first', 'cloud_only'], true)) {
                        return $stored;
                    }
                }
            } catch (Throwable) {
            }
        }

        return $fallback;
    }

    private function workerUrlConfigured(): bool
    {
        return trim((string) config('aibridge.worker_url', env('EXCELDEV_AI_WORKER_URL', ''))) !== '';
    }

    /**
     * @param  array<string, mixed>  $connection
     */
    private function describeWorker(array $connection): string
    {
        if (empty($connection['worker_url_configured'])) {
            return 'تنظیم نشده؛ آماده نیست';
        }
        if (! empty($connection['worker_healthy'])) {
            $heartbeat = trim((string) ($connection['worker_heartbeat_at'] ?? ''));

            return $heartbeat !== '' ? 'سالم؛ آخرین heartbeat '.$heartbeat : 'سالم';
        }
        $heartbeat = trim((string) ($connection['worker_heartbeat_at'] ?? ''));
        if ($heartbeat !== '') {
            return 'آماده نیست؛ آخرین heartbeat '.$heartbeat;
        }

        return 'آماده نیست؛ heartbeat ثبت نشده';
    }

    private function secretPresent(string $key): bool
    {
        $fromEnv = trim((string) env($key, ''));
        if ($fromEnv !== '') {
            return true;
        }
        $fromGetenv = getenv($key);

        return is_string($fromGetenv) && trim($fromGetenv) !== '';
    }

    /**
     * @param  list<array<string, mixed>>  $tools
     * @param  array<string, mixed>  $connection
     * @param  array<string, mixed>|null  $toolResult
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function payload(string $reply, array $tools, array $connection, mixed $toolResult, bool $llmRound, array $extra = []): array
    {
        $obs = $this->observability($connection, $toolResult, $extra, $llmRound);

        $merged = array_merge([
            'ok' => true,
            'reply' => $reply,
            'tools' => $tools,
            'connection' => $connection,
            'tool_result' => $toolResult,
            'mutation' => false,
            'proposal_created' => (bool) ($extra['proposal_created'] ?? false),
            'llm_round' => $llmRound,
            'copilot_role' => $this->copilotRole,
            'grants_permission' => false,
            'experience_only' => true,
            'intelligent_home' => false,
            'supervisor_active' => false,
            'execute_from_chat' => false,
            'mode' => $obs['mode'],
            'model' => $obs['model'],
            'tools_used' => $obs['tools_used'],
            'trace' => $obs['trace'],
            'risk' => $obs['risk'],
            'proposal_status' => $obs['proposal_status'],
            'latency_ms' => $obs['latency_ms'],
            'observability' => $obs,
        ], $extra);
        if ($this->pageContext !== null) {
            $merged['page_context'] = $this->pageContext;
            $merged['page_context_accepted'] = true;
        }

        return $this->sanitizeBrowserPayload($merged);
    }

    /**
     * @param  array<string, mixed>|null  $pageContext
     * @return array<string, mixed>|null
     */
    private function normalizeIncomingPageContext(?array $pageContext): ?array
    {
        if ($pageContext === null || $pageContext === [] || $this->actor === null || ! $this->root->available()) {
            return null;
        }

        $normalized = $this->root->scoped($this->actor, static function () use ($pageContext): array {
            return \Modules\AiBridge\Support\SidecarPlane::normalizePageContext($pageContext);
        });
        unset($normalized['transport'], $normalized['ok'], $normalized['mutation']);

        return $normalized;
    }

    /**
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function mentionSearch(string $message): array
    {
        $query = \Modules\AiBridge\Support\SidecarPlane::mentionQuery($message);
        if ($query === null) {
            $query = '';
        }
        if ($this->actor === null || ! $this->root->available()) {
            return ['برای جستجوی @، workspace_id و company_id نگاشت‌شده لازم است.', [
                'ok' => false,
                'error' => 'scope_required',
                'llm_round' => false,
                'results' => [],
                'invented' => false,
            ]];
        }
        try {
            $search = $this->root->scoped($this->actor, static function () use ($query): array {
                return \Modules\AiBridge\Support\SidecarPlane::search($query);
            });

            return [
                \Modules\AiBridge\Support\SidecarPlane::mentionReply($search),
                [
                    'ok' => true,
                    'mention' => true,
                    'query' => (string) ($search['query'] ?? $query),
                    'results' => $search['results'] ?? [],
                    'empty' => (bool) ($search['empty'] ?? false),
                    'invented' => false,
                    'llm_round' => false,
                ],
            ];
        } catch (Throwable $e) {
            return ['جستجوی @ ناموفق بود: '.$e->getMessage(), [
                'ok' => false,
                'error' => $e->getMessage(),
                'results' => [],
                'invented' => false,
                'llm_round' => false,
            ]];
        }
    }

    /**
     * Browser payload: tool names only. Arguments never leave the server.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function sanitizeBrowserPayload(array $payload): array
    {
        $payload['llm_round'] = (bool) ($payload['llm_round'] ?? false);
        if (isset($payload['tools_used'])) {
            $payload['tools_used'] = $this->safeToolNames($payload['tools_used']);
        }
        if (isset($payload['observability']) && is_array($payload['observability'])) {
            $payload['observability']['tools_used'] = $this->safeToolNames($payload['observability']['tools_used'] ?? []);
            unset($payload['observability']['arguments'], $payload['observability']['tool_arguments']);
        }
        if (array_key_exists('tool_result', $payload)) {
            $payload['tool_result'] = $this->stripToolArguments($payload['tool_result']);
        }
        unset($payload['arguments'], $payload['tool_arguments'], $payload['tool_args']);

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $connection
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function observability(array $connection, mixed $toolResult, array $extra, bool $llmRound): array
    {
        $job = is_array($extra['job'] ?? null) ? $extra['job'] : [];
        if ($job === [] && is_array($toolResult) && isset($toolResult['job']) && is_array($toolResult['job'])) {
            $job = $toolResult['job'];
        }
        $mode = (string) ($job['mode'] ?? '');
        $model = (string) ($job['model'] ?? '');
        if ($mode === '') {
            $mode = $llmRound
                ? (string) ($connection['resolved_mode'] ?? $connection['engine_mode'] ?? 'auto')
                : 'fallback';
        }
        if ($model === '') {
            $model = $llmRound ? (string) (($connection['engine']['model'] ?? '') ?: '') : 'none';
        }
        $toolsUsed = $this->safeToolNames($job['tools_used'] ?? []);
        if ($toolsUsed === [] && is_array($toolResult)) {
            $maybe = [];
            if (! empty($toolResult['tool']) && is_string($toolResult['tool'])) {
                $maybe[] = $toolResult['tool'];
            }
            if (! empty($toolResult['routed']) && is_array($toolResult['routed'])) {
                $maybe = array_merge($maybe, $toolResult['routed']);
            }
            $toolsUsed = $this->safeToolNames($maybe);
        }
        $trace = [];
        foreach ((array) (($job['live']['trace'] ?? []) ?: []) as $event) {
            $event = (array) $event;
            $trace[] = [
                'stage' => (string) ($event['stage'] ?? ''),
                'message' => (string) ($event['message'] ?? ''),
            ];
        }
        $proposalStatus = (string) ($job['proposal_status'] ?? '');
        if ($proposalStatus === '' && ! empty($extra['proposal_created'])) {
            $proposalStatus = 'proposed';
        }
        if ($proposalStatus === '' && ! empty($extra['proposal_required'])) {
            $proposalStatus = 'proposal_required';
        }
        if ($proposalStatus === '') {
            $proposalStatus = 'none';
        }
        $risk = (string) ($job['risk'] ?? '');
        if ($risk === '') {
            $risk = ! empty($extra['proposal_created']) || ! empty($extra['proposal_required']) ? 'high' : 'low';
        }
        $latency = $job['latency_ms'] ?? null;
        if ($latency === null && is_array($toolResult) && isset($toolResult['latency_ms'])) {
            $latency = $toolResult['latency_ms'];
        }

        return [
            'mode' => $mode,
            'model' => $model !== '' ? $model : 'none',
            'tools_used' => $toolsUsed,
            'trace' => $trace,
            'risk' => $risk,
            'proposal_status' => $proposalStatus,
            'latency_ms' => is_numeric($latency) ? (int) $latency : null,
            'llm_round' => $llmRound,
        ];
    }

    /**
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function ragReply(string $message): array
    {
        if ($this->actor === null || ! $this->root->available()) {
            return ['برای بازیابی اسناد، workspace_id و company_id نگاشت‌شده لازم است.', [
                'ok' => false,
                'error' => 'scope_required',
                'llm_round' => false,
                'evidence_kind' => 'DOCUMENT_EVIDENCE',
                'citations' => [],
            ]];
        }
        try {
            $this->root->kernel();
            if (class_exists('AiRagRetriever') && \AiRagRetriever::isLiveFactQuestion($message)) {
                return [\AiRagRetriever::LIVE_FACT_REFUSAL, [
                    'ok' => false,
                    'error' => 'rag_refuses_live_erp_fact',
                    'llm_round' => false,
                    'rag_used_for_live_fact' => false,
                    'citations' => [],
                    'evidence_kind' => 'DOCUMENT_EVIDENCE',
                ]];
            }
            $result = $this->root->scoped($this->actor, static function () use ($message): array {
                return \Modules\AiBridge\Support\AssistantPlaneReader::ragRetrieve($message);
            });
        } catch (Throwable $e) {
            return ['بازیابی اسناد ناموفق بود: '.$e->getMessage(), [
                'ok' => false,
                'error' => $e->getMessage(),
                'llm_round' => false,
                'citations' => [],
            ]];
        }

        $citations = is_array($result['citations'] ?? null) ? $result['citations'] : [];
        $lines = ['شواهد سند (DOCUMENT_EVIDENCE) — جدا از واقعیت زنده ERP:'];
        if ($citations === []) {
            $lines[] = (string) ($result['empty_message'] ?? 'منبع بازیابی برای این شرکت ثبت نشده است.');
        } else {
            foreach ($citations as $hit) {
                $hit = (array) $hit;
                $label = (string) (($hit['citation']['label'] ?? '') ?: ('[doc:'.($hit['document_id'] ?? '').']'));
                $title = (string) ($hit['title'] ?? '');
                $excerpt = (string) ($hit['excerpt'] ?? '');
                $lines[] = $label.' '.$title;
                if ($excerpt !== '') {
                    $lines[] = $excerpt;
                }
            }
        }
        $lines[] = 'این استناد مانده جاری، جمع فروش، مبلغ فاکتور، تراز یا وضعیت سند نیست.';

        $result['llm_round'] = false;
        $result['tools_used'] = [];
        $result['rag'] = true;

        return [implode("\n", $lines), $result];
    }

    private function isDocumentIntent(string $message): bool
    {
        if (preg_match('/مانده|تراز|موجودی|فروش|خرید|فاکتور|صورتحساب|وضعیت سند|وضعیت فاکتور|جلالی|تحلیل/u', $message)) {
            return false;
        }

        return (bool) preg_match(
            '/مالیات|ارزش افزوده|قرارداد|آیین.?نامه|دستورالعمل|سند دانش|منبع بازیابی|\brag\b|manual|policy|tax|contract|راهنمای/iu',
            $message
        );
    }

    private function mcpEnabled(): bool
    {
        if (! $this->root->available()) {
            return false;
        }
        try {
            $this->root->kernel();

            return class_exists('McpFacade') && \McpFacade::isEnabled();
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * @return list<string>
     */
    private function safeToolNames(mixed $value): array
    {
        if ($this->root->available()) {
            try {
                $this->root->kernel();
                if (class_exists('AiRepository')) {
                    return \AiRepository::safeToolNames($value);
                }
            } catch (Throwable) {
            }
        }
        if (! is_array($value)) {
            return [];
        }
        $safe = [];
        foreach ($value as $name) {
            if (! is_string($name)) {
                continue;
            }
            $name = trim($name);
            if (! preg_match('/^[a-z][a-z0-9_]{0,79}$/D', $name)) {
                continue;
            }
            $safe[$name] = true;
            if (count($safe) >= 32) {
                break;
            }
        }

        return array_keys($safe);
    }

    private function stripToolArguments(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }
        $out = [];
        foreach ($value as $key => $item) {
            $name = is_string($key) ? strtolower($key) : $key;
            if (in_array($name, ['arguments', 'args', 'tool_arguments', 'tool_args', 'parameters'], true)) {
                continue;
            }
            $out[$key] = $this->stripToolArguments($item);
        }

        return $out;
    }

    /**
     * Display-only mapping when the session has no remembered company and the user has one usable binding.
     *
     * @return array{erpsmart_user_id:int,workspace_id:int,company_id:int}|null
     */
    private function singleMappedActor(): ?array
    {
        $userId = (int) (auth()->id() ?? 0);
        if ($userId < 1) {
            return null;
        }
        $usable = [];
        foreach ($this->root->bindings($userId) as $row) {
            if (! empty($row['usable'])) {
                $usable[] = $row;
            }
        }
        if (count($usable) !== 1) {
            return null;
        }

        return [
            'erpsmart_user_id' => $userId,
            'workspace_id' => (int) $usable[0]['workspace_id'],
            'company_id' => (int) $usable[0]['company_id'],
        ];
    }
}
