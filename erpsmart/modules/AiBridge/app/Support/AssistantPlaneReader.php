<?php

namespace Modules\AiBridge\Support;

use RuntimeException;

/**
 * Read-only Assistant plane over the in-process root kernel.
 * Never returns provider secrets. Never posts GL, stock, or cash.
 */
class AssistantPlaneReader
{
    /**
     * @return array<string, mixed>
     */
    public static function overview(): array
    {
        self::requireAiUse();

        try {
            $generated = \AiForecastRiskEngine::generate();
        } catch (\Throwable $e) {
            $generated = [
                'findings' => [],
                'finding_count' => 0,
                'findings_empty' => true,
                'findings_empty_message' => 'تولید یافته قطعی ناموفق بود.',
                'forecast_metrics' => [],
                'jalali_today' => class_exists('Jalali') ? \Jalali::today() : '',
                'jalali_today_display' => class_exists('Jalali') ? \Jalali::faDigits(\Jalali::today()) : '',
                'note' => $e->getMessage(),
            ];
        }

        return [
            'ok' => true,
            'mutation' => false,
            'llm_round' => false,
            'proposal_created' => false,
            'conversations' => self::conversations(),
            'jobs' => self::jobs(),
            'suggestions' => self::suggestions(),
            'suggestions_empty_message' => 'پیشنهاد فعالی نیست.',
            'findings' => $generated['findings'] ?? [],
            'finding_count' => (int) ($generated['finding_count'] ?? 0),
            'findings_empty' => (bool) ($generated['findings_empty'] ?? true),
            'findings_empty_message' => (string) ($generated['findings_empty_message'] ?? 'یافته قطعی فعالی نیست.'),
            'forecast' => self::forecastSummary($generated),
            'feedback' => self::feedback(),
            'feedback_write' => false,
            'feedback_write_reason' => 'نوشتن بازخورد در کد اصلی PHP رابط کاربری نداشت؛ این صفحه فقط می‌خواند.',
            'queue_audit' => self::queueAudit(),
            'queue_audit_empty_message' => 'ممیزی صف برای کارهای این کاربر ثبت نشده است.',
            'semantic_routes' => self::semanticRoutes(),
            'semantic_routes_empty_message' => 'مسیر معنایی ثبت‌شده‌ای برای این فضای کاری نیست.',
            'semantic_planner_version' => class_exists('AiToolRegistry') ? \AiToolRegistry::AI_ROUTE_PLANNER_VERSION : 'adaptive-read-v1',
            'semantic_contract_version' => class_exists('AiToolRegistry') ? \AiToolRegistry::AI_ROUTE_CONTRACT_VERSION : 'erp-read-v86.1',
            'rag_sources' => self::ragSources(),
            'rag_retrieve_allowed' => self::ragRetrieveAllowed(),
            'rag_empty_message' => self::ragEmptyMessage(),
            'mcp_default' => 'off',
            'mcp_enabled' => self::mcpEnabled(),
            'mcp_http_path' => '/mcp_api.php',
            'engine' => self::engine(),
        ];
    }

    /**
     * Deterministic findings from SoR. No live model. Does not create proposals.
     *
     * @return array<string, mixed>
     */
    public static function generateFindings(): array
    {
        self::requireAiUse();

        return \AiForecastRiskEngine::generate();
    }

    /**
     * ACL retrieve for tax/contract/manual evidence. Never answers live ERP facts.
     *
     * @return array<string, mixed>
     */
    public static function ragRetrieve(string $query): array
    {
        self::requireAiUse();
        $scope = \InProcessKernel::boundScope();

        return \AiRagRetriever::retrieve(pdo(), $query, $scope);
    }

    /**
     * @return array<string, mixed>
     */
    public static function conversation(int $id): array
    {
        self::requireAiUse();
        $wid = (int) \Tenant::id();
        $uid = self::actorId();
        $st = pdo()->prepare(
            'SELECT id, title, status, company_id, created_at, updated_at
             FROM ai_conversations
             WHERE id=? AND workspace_id=? AND user_id=?
             LIMIT 1'
        );
        $st->execute([$id, $wid, $uid]);
        $row = $st->fetch();
        if (! $row) {
            throw new RuntimeException('conversation_not_found');
        }

        $jobsSt = pdo()->prepare(
            'SELECT id, prompt, status, result_text, error_text, created_at, completed_at
             FROM ai_jobs
             WHERE workspace_id=? AND requested_by=? AND conversation_id=?
             ORDER BY id ASC
             LIMIT 40'
        );
        $jobsSt->execute([$wid, $uid, $id]);
        $jobs = $jobsSt->fetchAll() ?: [];
        $messages = [];
        foreach ($jobs as $job) {
            $messages[] = [
                'job_id' => (int) $job['id'],
                'status' => (string) $job['status'],
                'prompt' => self::redact((string) ($job['prompt'] ?? '')),
                'result_text' => self::redact((string) ($job['result_text'] ?? '')),
                'error_text' => self::redact((string) ($job['error_text'] ?? '')),
                'created_at' => (string) ($job['created_at'] ?? ''),
                'created_at_jalali' => self::jalaliStamp((string) ($job['created_at'] ?? '')),
                'completed_at' => (string) ($job['completed_at'] ?? ''),
                'completed_at_jalali' => self::jalaliStamp((string) ($job['completed_at'] ?? '')),
            ];
        }

        return [
            'ok' => true,
            'mutation' => false,
            'conversation' => $row,
            'messages' => $messages,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function job(int $id): array
    {
        self::requireAiUse();
        $live = self::liveJob($id);
        if ($live === null) {
            throw new RuntimeException('job_not_found');
        }

        $proposals = [];
        foreach ((array) ($live['proposals'] ?? []) as $proposal) {
            $proposals[] = [
                'id' => (int) ($proposal['id'] ?? 0),
                'tool_name' => (string) ($proposal['tool_name'] ?? ''),
                'summary' => (string) ($proposal['summary'] ?? ''),
                'status' => (string) ($proposal['status'] ?? ''),
                'risk_level' => (string) ($proposal['risk_level'] ?? ''),
                'execute' => false,
            ];
        }

        return [
            'ok' => true,
            'mutation' => false,
            'execute' => false,
            'job' => [
                'id' => (int) $live['id'],
                'status' => (string) $live['status'],
                'worker_name' => (string) ($live['worker_name'] ?? ''),
                'company_name' => (string) ($live['company_name'] ?? ''),
                'created_at' => (string) ($live['created_at'] ?? ''),
                'created_at_jalali' => self::jalaliStamp((string) ($live['created_at'] ?? '')),
                'started_at' => (string) ($live['started_at'] ?? ''),
                'started_at_jalali' => self::jalaliStamp((string) ($live['started_at'] ?? '')),
                'completed_at' => (string) ($live['completed_at'] ?? ''),
                'completed_at_jalali' => self::jalaliStamp((string) ($live['completed_at'] ?? '')),
                'updated_at' => (string) ($live['updated_at'] ?? ''),
                'updated_at_jalali' => self::jalaliStamp((string) ($live['updated_at'] ?? '')),
                'queue_audit' => self::queueAuditForJob((int) $live['id']),
                'live' => [
                    'stage' => (string) (($live['live']['stage'] ?? '') ?: $live['status']),
                    'message' => self::redact((string) ($live['live']['message'] ?? '')),
                    'trace' => array_values(array_map(static function ($event): array {
                        $event = (array) $event;

                        return [
                            'stage' => (string) ($event['stage'] ?? ''),
                            'message' => self::redact((string) ($event['message'] ?? '')),
                        ];
                    }, (array) ($live['live']['trace'] ?? []))),
                ],
                'mode' => (string) ($live['mode'] ?? ''),
                'model' => (string) ($live['model'] ?? ''),
                'tools_used' => (array) ($live['tools_used'] ?? []),
                'risk' => (string) ($live['risk'] ?? ''),
                'proposal_status' => (string) ($live['proposal_status'] ?? ''),
                'latency_ms' => $live['latency_ms'] ?? null,
                'result_text' => self::redact((string) ($live['result_text'] ?? '')),
                'error_text' => self::redact((string) ($live['error_text'] ?? '')),
                'terminal' => (bool) ($live['terminal'] ?? false),
                'awaiting_human_approval' => (bool) ($live['awaiting_human_approval'] ?? false),
                'proposals' => $proposals,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function engine(): array
    {
        $choice = ['provider' => '', 'model' => ''];
        $models = [];
        $mode = 'auto';
        try {
            $choice = \AiEnginePreferences::current();
            $models = \AiEnginePreferences::models();
            $mode = \AiEnginePreferences::engineMode();
        } catch (\Throwable) {
        }

        return [
            'provider' => (string) ($choice['provider'] ?? ''),
            'model' => (string) ($choice['model'] ?? ''),
            'models' => $models,
            'engine_mode' => $mode,
            'secrets' => 'hidden',
        ];
    }

    private static function requireAiUse(): void
    {
        \InProcessKernel::context();
        \Tenant::requirePermission('ai.use');
        self::actorId();
    }

    private static function actorId(): int
    {
        $id = (int) \Tenant::actorId();
        if ($id < 1) {
            throw new RuntimeException('scope_required');
        }

        return $id;
    }

    /**
     * Shell-scoped live job state. Does not use the root-app session.
     *
     * @return array<string, mixed>|null
     */
    private static function liveJob(int $id): ?array
    {
        $st = pdo()->prepare(
            'SELECT j.id, j.status, j.result_text, j.result_json, j.error_text,
                    j.created_at, j.started_at, j.completed_at, j.updated_at,
                    n.node_name worker_name, c.name company_name
             FROM ai_jobs j
             LEFT JOIN ai_worker_nodes n ON n.id=j.worker_node_id
             LEFT JOIN companies c ON c.id=j.company_id
             WHERE j.id=? AND j.workspace_id=? AND j.requested_by=?
             LIMIT 1'
        );
        $st->execute([$id, (int) \Tenant::id(), self::actorId()]);
        $row = $st->fetch();
        if (! $row) {
            return null;
        }
        $meta = json_decode((string) ($row['result_json'] ?? ''), true);
        if (! is_array($meta)) {
            $meta = [];
        }
        $live = (array) ($meta['live'] ?? []);
        $trace = (array) ($live['trace'] ?? ($meta['trace'] ?? []));
        $status = (string) $row['status'];
        if (empty($live['stage'])) {
            $live['stage'] = $status;
        }
        if (empty($live['message'])) {
            $live['message'] = match ($status) {
                'queued' => 'در صف پردازش',
                'leased' => 'Worker تخصیص داده شد',
                'running' => 'در حال پردازش',
                'succeeded' => 'پردازش با موفقیت پایان یافت',
                'failed' => 'پردازش ناموفق بود',
                default => $status,
            };
        }
        $live['trace'] = array_slice(self::sanitizeTrace($trace), -30);
        $proposals = \AiRepository::proposalsForJob((int) $row['id']);
        $hard = (array) ($meta['commercial_hardening'] ?? []);
        $risk = (string) ($hard['risk_class'] ?? '');
        $proposalStatus = '';
        foreach ($proposals as $proposal) {
            $proposal = (array) $proposal;
            if ($risk === '') {
                $risk = (string) ($proposal['risk_level'] ?? '');
            }
            $proposalStatus = (string) ($proposal['status'] ?? $proposalStatus);
        }
        if ($proposalStatus === '' && ! empty($meta['awaiting_human_approval'])) {
            $proposalStatus = 'awaiting_human_approval';
        }
        $latency = null;
        if (isset($hard['end_to_end_seconds']) && is_numeric($hard['end_to_end_seconds'])) {
            $latency = (int) round(((float) $hard['end_to_end_seconds']) * 1000);
        } elseif (! empty($row['created_at']) && ! empty($row['completed_at'])) {
            $start = strtotime((string) $row['created_at']);
            $end = strtotime((string) $row['completed_at']);
            if ($start && $end && $end >= $start) {
                $latency = (int) (($end - $start) * 1000);
            }
        }

        return [
            'id' => (int) $row['id'],
            'status' => $status,
            'worker_name' => (string) ($row['worker_name'] ?? ''),
            'company_name' => (string) ($row['company_name'] ?? ''),
            'result_text' => (string) ($row['result_text'] ?? ''),
            'error_text' => (string) ($row['error_text'] ?? ''),
            'created_at' => (string) ($row['created_at'] ?? ''),
            'started_at' => (string) ($row['started_at'] ?? ''),
            'completed_at' => (string) ($row['completed_at'] ?? ''),
            'updated_at' => (string) ($row['updated_at'] ?? ''),
            'live' => $live,
            'mode' => (string) ($meta['mode'] ?? ''),
            'model' => (string) ($meta['model'] ?? ''),
            'tools_used' => \AiRepository::safeToolNames($meta['tools_used'] ?? []),
            'risk' => $risk,
            'proposal_status' => $proposalStatus,
            'latency_ms' => $latency,
            'awaiting_human_approval' => (bool) ($meta['awaiting_human_approval'] ?? false),
            'proposals' => $proposals,
            'terminal' => in_array($status, ['succeeded', 'failed'], true),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function conversations(): array
    {
        $st = pdo()->prepare(
            'SELECT id, title, status, company_id, updated_at
             FROM ai_conversations
             WHERE workspace_id=? AND user_id=?
             ORDER BY updated_at DESC, id DESC
             LIMIT 20'
        );
        $st->execute([(int) \Tenant::id(), self::actorId()]);

        return $st->fetchAll() ?: [];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function jobs(): array
    {
        $st = pdo()->prepare(
            'SELECT j.id, j.status, j.job_type, j.conversation_id, j.result_json, j.created_at
             FROM ai_jobs j
             WHERE j.workspace_id=? AND j.requested_by=?
             ORDER BY j.id DESC
             LIMIT 20'
        );
        $st->execute([(int) \Tenant::id(), self::actorId()]);
        $rows = [];
        foreach ($st->fetchAll() ?: [] as $job) {
            $meta = json_decode((string) ($job['result_json'] ?? ''), true);
            $live = is_array($meta) ? (array) ($meta['live'] ?? []) : [];
            $rows[] = [
                'id' => (int) $job['id'],
                'status' => (string) ($job['status'] ?? ''),
                'job_type' => (string) ($job['job_type'] ?? ''),
                'conversation_id' => (int) ($job['conversation_id'] ?? 0),
                'stage' => (string) (($live['stage'] ?? '') ?: ($job['status'] ?? '')),
                'message' => self::redact((string) ($live['message'] ?? '')),
                'model' => is_array($meta) ? (string) ($meta['model'] ?? '') : '',
                'mode' => is_array($meta) ? (string) ($meta['mode'] ?? '') : '',
                'tools_used' => is_array($meta) ? \AiRepository::safeToolNames($meta['tools_used'] ?? []) : [],
                'created_at' => (string) ($job['created_at'] ?? ''),
                'created_at_jalali' => self::jalaliStamp((string) ($job['created_at'] ?? '')),
            ];
        }

        return $rows;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function suggestions(): array
    {
        $wid = (int) \Tenant::id();
        $cid = (int) (\InProcessKernel::context()['company_id'] ?? 0);
        $st = pdo()->prepare(
            "SELECT s.id, s.title, s.body, s.suggestion_type, s.score, s.status, s.company_id, s.evidence_json, c.name company_name
             FROM ai_suggestions s
             LEFT JOIN companies c ON c.id=s.company_id AND c.workspace_id=s.workspace_id
             WHERE s.workspace_id=? AND (s.user_id IS NULL OR s.user_id=?) AND s.status='new'
               AND (s.company_id IS NULL OR s.company_id=?)
             ORDER BY COALESCE(s.due_at,'2999-12-31'), s.id DESC
             LIMIT 20"
        );
        $st->execute([$wid, self::actorId(), $cid]);
        $rows = [];
        foreach ($st->fetchAll() ?: [] as $row) {
            $evidence = json_decode((string) ($row['evidence_json'] ?? ''), true);
            $severity = is_array($evidence) ? (string) ($evidence['severity'] ?? '') : '';
            $rows[] = [
                'id' => (int) $row['id'],
                'title' => (string) ($row['title'] ?? ''),
                'body' => (string) ($row['body'] ?? ''),
                'suggestion_type' => (string) ($row['suggestion_type'] ?? ''),
                'score' => $row['score'],
                'severity' => $severity,
                'company_id' => $row['company_id'] !== null ? (int) $row['company_id'] : null,
                'company_name' => (string) ($row['company_name'] ?? ''),
                'status' => (string) ($row['status'] ?? ''),
            ];
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $generated
     * @return array<string, mixed>
     */
    private static function forecastSummary(array $generated): array
    {
        $metrics = (array) ($generated['forecast_metrics'] ?? []);
        $sales = (array) ($metrics['sales_forecast'] ?? []);
        $purchase = (array) ($metrics['purchase_forecast'] ?? []);

        return [
            'jalali_today' => (string) ($generated['jalali_today'] ?? ''),
            'jalali_today_display' => (string) ($generated['jalali_today_display'] ?? ''),
            'current_jalali_month' => (string) ($generated['current_jalali_month'] ?? ''),
            'current_jalali_month_display' => (string) ($generated['current_jalali_month_display'] ?? ''),
            'current_month_complete' => (bool) ($generated['current_month_complete'] ?? false),
            'training_excludes_current_month' => true,
            'incomplete_current_month_used_as_training' => false,
            'forecast_target_month' => (string) ($generated['forecast_target_month'] ?? ''),
            'forecast_target_month_display' => (string) ($generated['forecast_target_month_display'] ?? ''),
            'sales_series' => (array) ($metrics['sales_series'] ?? []),
            'purchase_series' => (array) ($metrics['purchase_series'] ?? []),
            'sales_forecast' => $sales,
            'purchase_forecast' => $purchase,
            'note' => (string) ($generated['note'] ?? ''),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function feedback(): array
    {
        $st = pdo()->prepare(
            'SELECT id, job_id, proposal_id, suggestion_id, rating, feedback_type, comment, created_at
             FROM ai_feedback
             WHERE workspace_id=? AND user_id=?
             ORDER BY id DESC
             LIMIT 20'
        );
        $st->execute([(int) \Tenant::id(), self::actorId()]);
        $rows = [];
        foreach ($st->fetchAll() ?: [] as $row) {
            $rows[] = [
                'id' => (int) $row['id'],
                'job_id' => (int) ($row['job_id'] ?? 0),
                'proposal_id' => (int) ($row['proposal_id'] ?? 0),
                'suggestion_id' => (int) ($row['suggestion_id'] ?? 0),
                'rating' => $row['rating'],
                'feedback_type' => (string) ($row['feedback_type'] ?? ''),
                'comment' => self::redact((string) ($row['comment'] ?? '')),
                'created_at' => (string) ($row['created_at'] ?? ''),
                'created_at_jalali' => self::jalaliStamp((string) ($row['created_at'] ?? '')),
            ];
        }

        return $rows;
    }

    /**
     * Read-only list of remembered semantic routes for the bound workspace.
     *
     * @return list<array<string, mixed>>
     */
    private static function semanticRoutes(): array
    {
        try {
            $listed = \InProcessKernel::semanticRouteList();
        } catch (\Throwable) {
            return [];
        }
        $rows = [];
        foreach ((array) ($listed['routes'] ?? []) as $row) {
            if (! is_array($row)) {
                continue;
            }
            $row['last_used_at_jalali'] = SemanticRoutePlane::jalaliStamp((string) ($row['last_used_at'] ?? ''));
            $row['created_at_jalali'] = SemanticRoutePlane::jalaliStamp((string) ($row['created_at'] ?? ''));
            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * Queue-job audit for the current mapped actor. Does not return prompt, args, or secrets.
     *
     * @return list<array<string, mixed>>
     */
    private static function queueAudit(): array
    {
        $wid = (int) \Tenant::id();
        $uid = self::actorId();
        $st = pdo()->prepare(
            "SELECT a.id, a.action, a.entity_key, a.record_id, a.summary, a.created_at
             FROM audit_logs a
             INNER JOIN ai_jobs j ON j.id=a.record_id AND j.workspace_id=a.workspace_id
             WHERE a.workspace_id=? AND a.action='ai.job.queued' AND a.entity_key='ai_jobs'
               AND j.requested_by=?
             ORDER BY a.id DESC
             LIMIT 20"
        );
        $st->execute([$wid, $uid]);
        $rows = [];
        foreach ($st->fetchAll() ?: [] as $row) {
            $rows[] = [
                'id' => (int) ($row['id'] ?? 0),
                'action' => (string) ($row['action'] ?? ''),
                'entity_key' => (string) ($row['entity_key'] ?? ''),
                'job_id' => (int) ($row['record_id'] ?? 0),
                'summary' => self::redact((string) ($row['summary'] ?? '')),
                'created_at' => (string) ($row['created_at'] ?? ''),
                'created_at_jalali' => self::jalaliStamp((string) ($row['created_at'] ?? '')),
            ];
        }

        return $rows;
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function queueAuditForJob(int $jobId): ?array
    {
        if ($jobId < 1) {
            return null;
        }
        $st = pdo()->prepare(
            "SELECT a.id, a.action, a.entity_key, a.record_id, a.summary, a.created_at
             FROM audit_logs a
             INNER JOIN ai_jobs j ON j.id=a.record_id AND j.workspace_id=a.workspace_id
             WHERE a.workspace_id=? AND a.action='ai.job.queued' AND a.entity_key='ai_jobs'
               AND a.record_id=? AND j.requested_by=?
             ORDER BY a.id DESC
             LIMIT 1"
        );
        $st->execute([(int) \Tenant::id(), $jobId, self::actorId()]);
        $row = $st->fetch();
        if (! $row) {
            return null;
        }

        return [
            'id' => (int) ($row['id'] ?? 0),
            'action' => (string) ($row['action'] ?? ''),
            'job_id' => (int) ($row['record_id'] ?? 0),
            'summary' => self::redact((string) ($row['summary'] ?? '')),
            'created_at' => (string) ($row['created_at'] ?? ''),
            'created_at_jalali' => self::jalaliStamp((string) ($row['created_at'] ?? '')),
        ];
    }

    private static function jalaliStamp(string $canonical): string
    {
        return SemanticRoutePlane::jalaliStamp($canonical);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function ragSources(): array
    {
        try {
            $scope = \InProcessKernel::boundScope();
        } catch (\Throwable) {
            return [];
        }

        return \AiRagRetriever::sourcesForScope(pdo(), $scope);
    }

    private static function ragRetrieveAllowed(): bool
    {
        try {
            $scope = \InProcessKernel::boundScope();
        } catch (\Throwable) {
            return false;
        }

        return in_array('ai.rag.retrieve', (array) ($scope['permissions'] ?? []), true);
    }

    private static function ragEmptyMessage(): string
    {
        if (! self::ragRetrieveAllowed()) {
            return \AiRagRetriever::EMPTY_NO_PERMISSION;
        }
        if (self::ragSources() === []) {
            return \AiRagRetriever::EMPTY_NO_SOURCES;
        }

        return '';
    }

    private static function mcpEnabled(): bool
    {
        try {
            return class_exists('McpFacade') && \McpFacade::isEnabled();
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * @param  list<mixed>  $trace
     * @return list<array{stage:string,message:string}>
     */
    private static function sanitizeTrace(array $trace): array
    {
        $out = [];
        foreach ($trace as $event) {
            $event = (array) $event;
            $out[] = [
                'stage' => (string) ($event['stage'] ?? ''),
                'message' => self::redact((string) ($event['message'] ?? '')),
            ];
        }

        return $out;
    }

    private static function redact(string $text): string
    {
        $text = preg_replace('/((?:api[_-]?key|token|secret|password|authorization)\s*[:=]\s*)\S+/i', '$1[redacted]', $text) ?? $text;

        return preg_replace('/\b(sk-|xai-|AIza)[A-Za-z0-9_\-]{8,}\b/', '[redacted]', $text) ?? $text;
    }
}
