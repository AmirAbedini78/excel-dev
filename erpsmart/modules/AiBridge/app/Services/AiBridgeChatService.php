<?php

namespace Modules\AiBridge\Services;

use Throwable;

/**
 * Shell chat over the in-process root kernel.
 * Does not approve proposals or mutate GL, stock, or cash.
 */
class AiBridgeChatService
{
    /** @var array{erpsmart_user_id:int,workspace_id:int,company_id:int}|null */
    private ?array $actor = null;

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

    /**
     * @return array<string, mixed>
     */
    public function connection(): array
    {
        $mode = $this->storedMode();

        return [
            'engine_mode' => $mode,
            'modes' => ['host_api', 'remote_worker', 'auto'],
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
            'worker_configured' => trim((string) env('EXCELDEV_AI_WORKER_URL', '')) !== '',
            'sor_configured' => $this->root->available() || $this->sor->configured(),
            'root_in_process' => $this->root->available(),
            'transport' => $this->root->available() ? 'in-process' : 'unmounted',
            'mcp_default' => (string) config('aibridge.mcp_default', 'off'),
            'mutations' => 'forbidden_on_bridge',
            'contract' => CapabilityCatalog::CONTRACT_VERSION,
            'engine' => $this->engineDisplay(),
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

        try {
            settings(['aibridge_engine_mode' => $mode]);
        } catch (Throwable) {
            // Settings store is optional; env default still applies.
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function reply(string $message): array
    {
        $message = trim($message);
        $connection = $this->connection();
        $tools = $this->tools();
        $toolResult = null;

        if (preg_match('/ثبت قطعی|ثبت سند|اجرا کن|execute|post voucher|پرداخت نقد|تغییر موجودی/u', $message)) {
            return [
                'ok' => true,
                'reply' => 'این دستور داده کسب‌وکار را عوض می‌کند. دستیار فقط پیشنهاد می‌سازد؛ تأیید پیشنهاد اجرا نیست و ثبت از این صفحه انجام نمی‌شود.',
                'tools' => $tools,
                'connection' => $connection,
                'tool_result' => ['ok' => false, 'error' => 'proposal_required', 'llm_round' => false],
                'mutation' => false,
                'llm_round' => false,
                'proposal_required' => true,
            ];
        }

        if ($message === '' || preg_match('/^(سلام|راهنما|help)\b/u', $message)) {
            $reply = $this->greeting($connection, $tools);
            if ($message !== '' && ! $this->root->available() && $this->sor->configured()) {
                [$hostReply, $hostResult] = $this->hostChat($message);
                if (! empty($hostResult['ok']) && is_string($hostReply) && trim($hostReply) !== '') {
                    $reply = $hostReply;
                    $toolResult = $hostResult;
                }
            }
        } elseif (preg_match('/وضعیت|اتصال|status/u', $message)) {
            $reply = $this->describeConnection($connection);
        } elseif (preg_match('/ابزار|tools|فهرست/u', $message)) {
            $reply = $this->describeTools($tools);
        } elseif (preg_match('/صندوق|پیشنهاد|inbox|proposal/u', $message)) {
            [$reply, $toolResult] = $this->proposals();
        } elseif (preg_match('/جستجو|search/u', $message)) {
            [$reply, $toolResult] = $this->search($message);
        } elseif (preg_match('/تراز|trial_balance/u', $message)) {
            [$reply, $toolResult] = $this->readTool('trial_balance', []);
        } elseif (preg_match('/موجودی|inventory_position/u', $message)) {
            [$reply, $toolResult] = $this->readTool('inventory_position', ['limit' => 20]);
        } elseif (preg_match('/انبار|warehouse/u', $message)) {
            [$reply, $toolResult] = $this->readTool('search_warehouses', ['query' => '']);
        } elseif (preg_match('/فاکتور|صورتحساب|فروش|recent_sales/u', $message)) {
            [$reply, $toolResult] = $this->readTool('recent_sales', ['limit' => 15]);
        } elseif (preg_match('/خزانه|حساب بانک|چک/u', $message)) {
            [$reply, $toolResult] = $this->readTool('check_analytics', [
                'direction' => 'all',
                'status' => 'all',
                'due_scope' => 'all',
                'limit' => 20,
            ]);
        } elseif (preg_match('/طرف.?حساب|مشتری|تأمین|تامین|search_parties/u', $message)) {
            [$reply, $toolResult] = $this->readTool('search_parties', ['query' => '%']);
        } elseif (preg_match('/کالا|search_items/u', $message)) {
            [$reply, $toolResult] = $this->readTool('search_items', ['query' => '%']);
        } elseif (preg_match('/نمای شرکت|اسنپ‌شات|snapshot|company_snapshot/u', $message)) {
            [$reply, $toolResult] = $this->readTool('company_snapshot', []);
        } else {
            $matched = $this->matchToolName($message, $tools);
            if ($matched) {
                [$reply, $toolResult] = $this->readTool($matched, $this->argsFromMessage($message));
            } elseif ($this->root->available()) {
                $reply = "این دستور را نشناختم.\n".$this->describeTools($tools);
            } elseif ($this->sor->configured()) {
                [$reply, $toolResult] = $this->hostChat($message);
            } else {
                $reply = "این دستور را نشناختم.\n".$this->describeTools($tools);
            }
        }

        return [
            'ok' => true,
            'reply' => $reply,
            'tools' => $tools,
            'connection' => $connection,
            'tool_result' => $toolResult,
            'mutation' => false,
            'llm_round' => (bool) (is_array($toolResult) ? ($toolResult['llm_round'] ?? false) : false),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $tools
     */
    public function greeting(array $connection, array $tools): string
    {
        $names = implode('، ', array_map(static fn (array $tool): string => (string) $tool['name'], $tools));

        return "دستیار داخل ErpSmart باز است و ابزارهای ریشه همین مخزن را اجرا می‌کند.\n"
            .$this->describeConnection($connection)
            ."\nابزارهای خواندنی: {$names}\n"
            .'پاسخ‌های واژه‌ای این صفحه دور مدل نیستند. تأیید پیشنهاد اجرا نیست. اجرای سند، موجودی و صندوق از این برش بسته است.';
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

        return 'حالت موتور: '.$connection['engine_mode']
            .' (host_api / remote_worker / auto). '
            .implode('؛ ', $providers)
            .'. کارگر راه دور: '.($connection['worker_configured'] ? 'تنظیم‌شده' : 'تنظیم‌نشده')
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

        return implode("\n", $lines);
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

                return ["صندوق پیشنهادهای این شرکت: {$count} مورد. تأیید هنوز اجرا نیست.", ['ok' => true, 'proposals' => $rows, 'execute' => false, 'llm_round' => false]];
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
                $payload = $this->root->read($tool, $args, $this->actor);

                return [$this->summarizeRead($tool, $payload['result'] ?? null), $payload];
            } catch (Throwable $e) {
                return ["اجرای {$tool} ناموفق بود: ".$e->getMessage(), ['ok' => false, 'error' => $e->getMessage(), 'tool' => $tool]];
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
        foreach ($tools as $tool) {
            $name = (string) ($tool['name'] ?? '');
            if ($name !== '' && str_contains($message, $name)) {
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

    /**
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function hostChat(string $message): array
    {
        if (! $this->sor->configured()) {
            return [$this->unconfigured('host_chat'), ['ok' => false, 'error' => 'sor_unconfigured']];
        }

        try {
            $payload = $this->sor->call('host_chat', [], [
                'message' => $message,
            ], 'POST', 45);
            $reply = trim((string) ($payload['reply'] ?? ''));
            if (! empty($payload['ok']) && $reply !== '') {
                $payload['llm_round'] = true;

                return [$reply, $payload];
            }

            $err = (string) ($payload['error'] ?? 'host_chat_failed');

            return ['پاسخ مدل میزبان نرسید: '.$err, $payload];
        } catch (Throwable $e) {
            return ['تماس با مدل میزبان ناموفق بود: '.$e->getMessage(), ['ok' => false, 'error' => $e->getMessage()]];
        }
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
            return 'تراز آزمایشی خوانده شد: '.count($rows).' حساب. سندی ثبت نشد.'.$shown;
        }
        if ($tool === 'recent_sales') {
            return 'صورتحساب‌های فروش خوانده شد: '.count($rows).' سند. فاکتوری صادر نشد.'.$shown;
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

        return "ابزار خواندنی {$tool} از هسته ریشه اجرا شد. ".count($rows).' ردیف. تغییری ثبت نشده است.'.$shown;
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

        try {
            $stored = settings('aibridge_engine_mode');
        } catch (Throwable) {
            return $fallback;
        }

        if (is_string($stored) && in_array($stored, ['host_api', 'remote_worker', 'auto'], true)) {
            return $stored;
        }

        return $fallback;
    }

    private function secretPresent(string $key): bool
    {
        return trim((string) env($key, '')) !== '';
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
