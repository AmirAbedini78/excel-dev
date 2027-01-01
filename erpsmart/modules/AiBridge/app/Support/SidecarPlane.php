<?php

namespace Modules\AiBridge\Support;

use RuntimeException;

/**
 * Sidecar persistence, deterministic @ search, and current-page context.
 * Company-scoped. Never invents SoR rows. Never returns tool arguments.
 */
class SidecarPlane
{
    private const MAX_QUERY = 80;

    private const MAX_PATH = 180;

    private const MAX_ENTITIES = 8;

    /** @var array<string, array{table:string,id:string,code:string,label:string}> */
    private const ENTITY_MAP = [
        'party' => ['table' => 'acc_parties', 'id' => 'id', 'code' => 'code', 'label' => 'name'],
        'item' => ['table' => 'acc_items', 'id' => 'id', 'code' => 'code', 'label' => 'name'],
        'sales_doc' => ['table' => 'acc_sales_docs', 'id' => 'id', 'code' => 'document_no', 'label' => 'document_no'],
    ];

    /**
     * @return array<string, mixed>
     */
    public static function search(string $query): array
    {
        self::requireAiUse();
        $scope = \InProcessKernel::boundScope();
        $wid = (int) ($scope['workspace_id'] ?? 0);
        $cid = (int) ($scope['company_id'] ?? 0);
        $query = self::slice(trim($query), self::MAX_QUERY);

        if ($query === '') {
            return [
                'ok' => true,
                'mutation' => false,
                'query' => '',
                'results' => [],
                'empty' => true,
                'empty_message' => 'عبارت @ خالی است. موجودیتی حدس زده نشد.',
                'invented' => false,
            ];
        }

        $results = array_merge(
            self::searchParties($wid, $cid, $query),
            self::searchItems($wid, $cid, $query)
        );

        return [
            'ok' => true,
            'mutation' => false,
            'query' => $query,
            'results' => $results,
            'empty' => $results === [],
            'empty_message' => $results === []
                ? 'برای این عبارت @ در شرکت جاری طرف‌حساب یا کالایی پیدا نشد. ردیف ساختگی گزارش نمی‌شود.'
                : '',
            'invented' => false,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function conversation(int $id): array
    {
        self::requireAiUse();
        $scope = \InProcessKernel::boundScope();
        $wid = (int) ($scope['workspace_id'] ?? 0);
        $cid = (int) ($scope['company_id'] ?? 0);
        $uid = self::actorId();
        if ($id < 1) {
            throw new RuntimeException('conversation_not_found');
        }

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
        $convCompany = $row['company_id'] !== null ? (int) $row['company_id'] : 0;
        if ($convCompany > 0 && $convCompany !== $cid) {
            throw new RuntimeException('conversation_not_found');
        }

        $jobsSt = pdo()->prepare(
            'SELECT id, prompt, status, result_text, error_text, created_at, completed_at
             FROM ai_jobs
             WHERE workspace_id=? AND requested_by=? AND conversation_id=? AND company_id=?
             ORDER BY id ASC
             LIMIT 40'
        );
        $jobsSt->execute([$wid, $uid, $id, $cid]);
        $messages = [];
        foreach ($jobsSt->fetchAll() ?: [] as $job) {
            $messages[] = [
                'job_id' => (int) $job['id'],
                'status' => (string) $job['status'],
                'prompt' => self::redact((string) ($job['prompt'] ?? '')),
                'result_text' => self::redact((string) ($job['result_text'] ?? '')),
                'error_text' => self::redact((string) ($job['error_text'] ?? '')),
                'created_at' => (string) ($job['created_at'] ?? ''),
                'completed_at' => (string) ($job['completed_at'] ?? ''),
            ];
        }

        return [
            'ok' => true,
            'mutation' => false,
            'conversation_id' => (int) $row['id'],
            'conversation' => [
                'id' => (int) $row['id'],
                'title' => (string) ($row['title'] ?? ''),
                'status' => (string) ($row['status'] ?? ''),
                'company_id' => $convCompany > 0 ? $convCompany : $cid,
            ],
            'messages' => $messages,
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function normalizePageContext(array $input): array
    {
        self::requireAiUse();
        $scope = \InProcessKernel::boundScope();
        $wid = (int) ($scope['workspace_id'] ?? 0);
        $cid = (int) ($scope['company_id'] ?? 0);

        $path = trim((string) ($input['path'] ?? $input['page_path'] ?? ''));
        if ($path === '') {
            throw new RuntimeException('page_context_invalid');
        }
        if (! str_starts_with($path, '/') || str_contains($path, '://') || str_contains($path, '..') || strlen($path) > self::MAX_PATH) {
            throw new RuntimeException('page_context_invalid');
        }
        $path = explode('?', $path, 2)[0];
        $path = explode('#', $path, 2)[0];

        $rawEntities = $input['entities'] ?? [];
        if (! is_array($rawEntities)) {
            $rawEntities = [];
        }
        $inferred = self::inferEntitiesFromPath($path);
        foreach ($inferred as $entity) {
            $rawEntities[] = $entity;
        }

        $entities = [];
        $seen = [];
        foreach (array_slice($rawEntities, 0, self::MAX_ENTITIES) as $raw) {
            if (! is_array($raw)) {
                continue;
            }
            $type = trim((string) ($raw['type'] ?? ''));
            $id = (int) ($raw['id'] ?? 0);
            $key = $type.':'.$id;
            if ($id < 1 || ! isset(self::ENTITY_MAP[$type]) || isset($seen[$key])) {
                continue;
            }
            $resolved = self::resolveEntity($wid, $cid, $type, $id);
            if ($resolved === null) {
                continue;
            }
            $seen[$key] = true;
            $entities[] = $resolved;
        }

        return [
            'accepted' => true,
            'path' => $path,
            'company_id' => $cid,
            'entities' => $entities,
        ];
    }

    /**
     * @param  array<string, mixed>  $pageContext
     */
    public static function attachToJob(int $jobId, array $pageContext): void
    {
        if ($jobId < 1) {
            return;
        }
        self::requireAiUse();
        $scope = \InProcessKernel::boundScope();
        $wid = (int) ($scope['workspace_id'] ?? 0);
        $cid = (int) ($scope['company_id'] ?? 0);
        $uid = self::actorId();

        $st = pdo()->prepare(
            'SELECT id, conversation_id, context_json FROM ai_jobs
             WHERE id=? AND workspace_id=? AND requested_by=? AND company_id=?
             LIMIT 1'
        );
        $st->execute([$jobId, $wid, $uid, $cid]);
        $row = $st->fetch();
        if (! $row) {
            return;
        }

        $context = json_decode((string) ($row['context_json'] ?? ''), true);
        if (! is_array($context)) {
            $context = [];
        }
        $path = trim((string) ($pageContext['path'] ?? ''));
        if ($path !== '') {
            $context['page_context'] = [
                'accepted' => true,
                'path' => $path,
                'company_id' => $cid,
                'entities' => is_array($pageContext['entities'] ?? null) ? $pageContext['entities'] : [],
            ];
        }
        $history = self::conversationHistory($wid, $uid, $cid, (int) ($row['conversation_id'] ?? 0), $jobId);
        if ($history !== []) {
            $context['conversation_history'] = $history;
        }
        $context['sidecar'] = $path !== '' || $history !== [];

        pdo()->prepare('UPDATE ai_jobs SET context_json=?, updated_at=NOW() WHERE id=?')
            ->execute([json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $jobId]);
    }

    public static function mentionQuery(string $message): ?string
    {
        $message = trim($message);
        if ($message === '@') {
            return '';
        }
        if (preg_match('/(?:^|\s)@([^\s@]*)/u', $message, $match) !== 1) {
            return null;
        }

        return self::slice(trim((string) ($match[1] ?? '')), self::MAX_QUERY);
    }

    /**
     * @param  array<string, mixed>  $search
     */
    public static function mentionReply(array $search): string
    {
        $query = (string) ($search['query'] ?? '');
        $rows = is_array($search['results'] ?? null) ? $search['results'] : [];
        if ($query === '') {
            return (string) ($search['empty_message'] ?? 'عبارت @ خالی است. موجودیتی حدس زده نشد.');
        }
        if ($rows === []) {
            return (string) ($search['empty_message'] ?? 'برای این عبارت @ موردی پیدا نشد.');
        }
        $lines = ['جستجوی قطعی @ برای «'.$query.'»: '.count($rows).' ردیف.'];
        foreach (array_slice($rows, 0, 8) as $row) {
            if (! is_array($row)) {
                continue;
            }
            $kind = (string) ($row['type'] ?? '') === 'item' ? 'کالا' : 'طرف‌حساب';
            $code = (string) ($row['code'] ?? '');
            $label = (string) ($row['label'] ?? '');
            $lines[] = '- '.$kind.' '.$code.($label !== '' && $label !== $code ? ' • '.$label : '');
        }
        $lines[] = 'این نتیجه از SoR شرکت جاری است و ردیف ساختگی ندارد.';

        return implode("\n", $lines);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function searchParties(int $wid, int $cid, string $query): array
    {
        $exact = pdo()->prepare(
            'SELECT id, code, name FROM acc_parties
             WHERE workspace_id=? AND company_id=? AND active=1 AND UPPER(code)=UPPER(?)
             ORDER BY id ASC LIMIT 8'
        );
        $exact->execute([$wid, $cid, $query]);
        $rows = $exact->fetchAll() ?: [];
        if ($rows === []) {
            $like = '%'.$query.'%';
            $st = pdo()->prepare(
                'SELECT id, code, name FROM acc_parties
                 WHERE workspace_id=? AND company_id=? AND active=1
                   AND (name LIKE ? OR code LIKE ? OR national_id LIKE ? OR mobile LIKE ?)
                 ORDER BY CASE WHEN UPPER(code)=UPPER(?) THEN 0 ELSE 1 END, name ASC
                 LIMIT 8'
            );
            $st->execute([$wid, $cid, $like, $like, $like, $like, $query]);
            $rows = $st->fetchAll() ?: [];
        }

        return array_map(static fn (array $row): array => [
            'type' => 'party',
            'id' => (int) $row['id'],
            'code' => (string) ($row['code'] ?? ''),
            'label' => (string) ($row['name'] ?? ''),
        ], $rows);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function searchItems(int $wid, int $cid, string $query): array
    {
        $exact = pdo()->prepare(
            'SELECT id, code, name FROM acc_items
             WHERE workspace_id=? AND company_id=? AND active=1 AND UPPER(code)=UPPER(?)
             ORDER BY id ASC LIMIT 8'
        );
        $exact->execute([$wid, $cid, $query]);
        $rows = $exact->fetchAll() ?: [];
        if ($rows === []) {
            $like = '%'.$query.'%';
            $st = pdo()->prepare(
                'SELECT id, code, name FROM acc_items
                 WHERE workspace_id=? AND company_id=? AND active=1
                   AND (name LIKE ? OR code LIKE ? OR barcode LIKE ?)
                 ORDER BY CASE WHEN UPPER(code)=UPPER(?) THEN 0 ELSE 1 END, name ASC
                 LIMIT 8'
            );
            $st->execute([$wid, $cid, $like, $like, $like, $query]);
            $rows = $st->fetchAll() ?: [];
        }

        return array_map(static fn (array $row): array => [
            'type' => 'item',
            'id' => (int) $row['id'],
            'code' => (string) ($row['code'] ?? ''),
            'label' => (string) ($row['name'] ?? ''),
        ], $rows);
    }

    /**
     * @return list<array{type:string,id:int}>
     */
    private static function inferEntitiesFromPath(string $path): array
    {
        if (preg_match('#^/parties/(\d+)$#', $path, $match) === 1) {
            return [['type' => 'party', 'id' => (int) $match[1]]];
        }
        if (preg_match('#^/items/(\d+)$#', $path, $match) === 1) {
            return [['type' => 'item', 'id' => (int) $match[1]]];
        }
        if (preg_match('#^/sales-docs/(\d+)$#', $path, $match) === 1) {
            return [['type' => 'sales_doc', 'id' => (int) $match[1]]];
        }

        return [];
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function resolveEntity(int $wid, int $cid, string $type, int $id): ?array
    {
        $map = self::ENTITY_MAP[$type];
        $sql = 'SELECT '.$map['id'].' AS id, '.$map['code'].' AS code, '.$map['label'].' AS label
                FROM '.$map['table'].'
                WHERE workspace_id=? AND company_id=? AND '.$map['id'].'=? LIMIT 1';
        $st = pdo()->prepare($sql);
        $st->execute([$wid, $cid, $id]);
        $row = $st->fetch();
        if (! $row) {
            return null;
        }

        return [
            'type' => $type,
            'id' => (int) $row['id'],
            'code' => (string) ($row['code'] ?? ''),
            'label' => (string) ($row['label'] ?? ''),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function conversationHistory(int $wid, int $uid, int $cid, int $conversationId, int $excludeJobId): array
    {
        if ($conversationId < 1) {
            return [];
        }
        $st = pdo()->prepare(
            'SELECT prompt, result_text, status FROM ai_jobs
             WHERE workspace_id=? AND requested_by=? AND company_id=? AND conversation_id=? AND id<>?
             ORDER BY id DESC LIMIT 6'
        );
        $st->execute([$wid, $uid, $cid, $conversationId, $excludeJobId]);
        $rows = array_reverse($st->fetchAll() ?: []);
        $out = [];
        foreach ($rows as $row) {
            $out[] = [
                'prompt' => self::slice((string) ($row['prompt'] ?? ''), 500),
                'result_text' => self::slice((string) ($row['result_text'] ?? ''), 1200),
                'status' => (string) ($row['status'] ?? ''),
            ];
        }

        return $out;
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

    private static function slice(string $value, int $limit): string
    {
        if ($limit <= 0) {
            return '';
        }

        return function_exists('mb_substr') ? mb_substr($value, 0, $limit, 'UTF-8') : substr($value, 0, $limit);
    }

    private static function redact(string $value): string
    {
        $value = preg_replace('/\b(sk|rk|api|token|secret|password)[-_]?[A-Za-z0-9]{8,}\b/i', '[redacted]', $value) ?? $value;

        return $value;
    }
}
