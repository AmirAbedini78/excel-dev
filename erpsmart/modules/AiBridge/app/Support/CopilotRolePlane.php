<?php

namespace Modules\AiBridge\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Session;
use RuntimeException;
use Throwable;

/**
 * Experience-only Business Copilot roles on the shell.
 * Selecting a role never grants Spatie or root permissions.
 * Supervisor autonomy stays inactive. Intelligent Home is not built.
 */
class CopilotRolePlane
{
    public const DEFAULT = 'assistant';

    /** @var list<string> */
    public const SELECTABLE = ['assistant', 'analyst', 'operator'];

    public const SUPERVISOR = 'supervisor';

    /**
     * @return array<string, mixed>
     */
    public static function overview(): array
    {
        self::requireAiUse();

        $role = self::current();
        $permissions = self::permissionSnapshot();

        return self::payload($role, $permissions, $permissions);
    }

    /**
     * @return array<string, mixed>
     */
    public static function select(string $requested): array
    {
        self::requireAiUse();

        $normalized = strtolower(trim($requested));
        if ($normalized === self::SUPERVISOR || $normalized === 'autonomous_supervisor') {
            throw new RuntimeException('copilot_role_supervisor_blocked');
        }
        if (! in_array($normalized, self::SELECTABLE, true)) {
            throw new RuntimeException('copilot_role_unknown');
        }

        $before = self::permissionSnapshot();
        self::store($normalized);
        $after = self::permissionSnapshot();
        if ($before !== $after) {
            self::store(self::DEFAULT);
            throw new RuntimeException('copilot_role_permission_mutated');
        }

        return self::payload($normalized, $before, $after);
    }

    public static function current(): string
    {
        $stored = self::readStored();
        if (! in_array($stored, self::SELECTABLE, true)) {
            return self::DEFAULT;
        }

        return $stored;
    }

    public static function cacheKey(): string
    {
        [$userId, $workspaceId, $companyId] = self::actorKeyParts();

        return 'shell.copilot_role.'.$userId.'.'.$workspaceId.'.'.$companyId;
    }

    public static function forgetStored(): void
    {
        try {
            $key = self::cacheKey();
            Cache::forget($key);
            Session::forget($key);
        } catch (Throwable) {
        }
    }

    public static function isAnalystIntent(string $message): bool
    {
        return (bool) preg_match('/یافته|ریسک|مقایسه|علت|اثر|پیش‌بینی|پیشبینی|forecast|تحلیل جلالی|تحلیل/u', $message);
    }

    /**
     * Surface already-generated deterministic findings. Never invents numbers.
     *
     * @return array{0:string,1:array<string,mixed>}
     */
    public static function analystFindingsReply(): array
    {
        self::requireAiUse();
        $generated = AssistantPlaneReader::generateFindings();
        $findings = [];
        foreach ((array) ($generated['findings'] ?? []) as $row) {
            if (is_array($row)) {
                $findings[] = $row;
            }
        }
        $lines = [
            'نقش تحلیل‌گر فقط یافته‌های قطعی موجود را نشان می‌دهد. عدد یا پیش‌بینی تازه ساخته نمی‌شود.',
            'llm_round تا دور مدل واقعی نادرست می‌ماند.',
        ];
        if ($findings === []) {
            $lines[] = (string) ($generated['findings_empty_message'] ?? 'یافته قطعی فعالی نیست.');
        } else {
            foreach (array_slice($findings, 0, 8) as $finding) {
                $title = trim((string) ($finding['title'] ?? $finding['label'] ?? $finding['code'] ?? ''));
                $detail = trim((string) ($finding['summary'] ?? $finding['detail'] ?? $finding['message'] ?? ''));
                $bit = $title !== '' ? $title : 'یافته قطعی';
                if ($detail !== '') {
                    $bit .= ' — '.$detail;
                }
                $lines[] = $bit;
            }
        }
        if (! empty($generated['forecast_target_month_display'])) {
            $lines[] = 'ماه هدف پیش‌بینی قطعی: '.$generated['forecast_target_month_display']
                .'. ماه جاری ناقص نقطه آموزش نیست.';
        }

        return [implode("\n", $lines), [
            'ok' => true,
            'mutation' => false,
            'llm_round' => false,
            'proposal_created' => false,
            'findings' => $findings,
            'finding_count' => count($findings),
            'findings_empty' => $findings === [],
            'note' => (string) ($generated['note'] ?? ''),
            'forecast_target_month' => $generated['forecast_target_month'] ?? null,
            'provider' => 'deterministic',
        ]];
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @return array<string, mixed>
     */
    private static function payload(string $role, array $before, array $after): array
    {
        return [
            'ok' => true,
            'mutation' => false,
            'posting' => 'none',
            'llm_round' => false,
            'proposal_created' => false,
            'grants_permission' => false,
            'experience_only' => true,
            'role' => $role,
            'default_role' => self::DEFAULT,
            'roles' => self::roleCatalog($role),
            'selectable_roles' => self::SELECTABLE,
            'supervisor' => [
                'id' => self::SUPERVISOR,
                'label' => 'ناظر خودمختار',
                'selectable' => false,
                'active' => false,
                'status' => 'NEXT',
                'note' => 'خودمختاری Supervisor بعداً است و از این پوسته فعال نمی‌شود.',
            ],
            'intelligent_home' => false,
            'intelligent_home_claimed' => false,
            'mvp_b_semantic_acceptance' => false,
            'live_model' => false,
            'operator' => [
                'proposal_required' => true,
                'approve_is_not_execute' => true,
                'execute_from_chat' => false,
                'inbox' => '/ai-proposals',
            ],
            'note' => 'نقش فقط تجربه گفتگو را عوض می‌کند و مجوز Spatie یا ریشه اضافه نمی‌کند. Operator همچنان پیشنهاد می‌سازد؛ تأیید در /ai-proposals اجرا نیست. خانه هوشمند ساخته نشده است.',
            'empty_message' => 'برای انتخاب نقش copilot یک شرکت نگاشت‌شده انتخاب کنید.',
            'permission_snapshot' => $after,
            'permissions_unchanged' => $before === $after,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function roleCatalog(string $current): array
    {
        $roles = [
            [
                'id' => 'assistant',
                'label' => 'دستیار',
                'meaning' => 'پیدا کردن، باز کردن، توضیح دادن و خلاصه‌سازی داده.',
                'selectable' => true,
                'active' => $current === 'assistant',
            ],
            [
                'id' => 'analyst',
                'label' => 'تحلیل‌گر',
                'meaning' => 'مقایسه، علت، اثر، ریسک و پیش‌بینی قطعی موجود. عدد تازه ساخته نمی‌شود.',
                'selectable' => true,
                'active' => $current === 'analyst',
            ],
            [
                'id' => 'operator',
                'label' => 'اپراتور محافظت‌شده',
                'meaning' => 'آماده‌سازی عملیات واقعی فقط از مسیر پیشنهاد، تأیید انسانی و اجرای جدا.',
                'selectable' => true,
                'active' => $current === 'operator',
            ],
            [
                'id' => 'supervisor',
                'label' => 'ناظر خودمختار',
                'meaning' => 'پایش مداوم و اقدام محدود در چارچوب Policy. بعداً.',
                'selectable' => false,
                'active' => false,
                'status' => 'NEXT',
            ],
        ];

        return $roles;
    }

    /**
     * @return array{spatie:list<string>,root:list<string>,super_admin:bool}
     */
    private static function permissionSnapshot(): array
    {
        $user = request()->user();
        $spatie = [];
        $super = false;
        if ($user !== null) {
            $super = method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin();
            if (method_exists($user, 'getPermissionNames')) {
                try {
                    $spatie = array_values(array_map('strval', $user->getPermissionNames()->all()));
                } catch (Throwable) {
                    $spatie = [];
                }
            }
        }
        sort($spatie);

        $root = [];
        try {
            $scope = \InProcessKernel::boundScope();
            $root = array_values(array_map('strval', (array) ($scope['permissions'] ?? [])));
        } catch (Throwable) {
            $root = [];
        }
        sort($root);

        return [
            'spatie' => $spatie,
            'root' => $root,
            'super_admin' => $super,
        ];
    }

    private static function store(string $role): void
    {
        $key = self::cacheKey();
        Cache::forever($key, $role);
        Session::put($key, $role);
    }

    private static function readStored(): string
    {
        $key = self::cacheKey();
        $cached = Cache::get($key);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }
        $session = Session::get($key);

        return is_string($session) ? $session : self::DEFAULT;
    }

    /**
     * @return array{0:int,1:int,2:int}
     */
    private static function actorKeyParts(): array
    {
        $userId = (int) (request()->user()?->id ?? 0);
        $scope = [];
        try {
            $scope = \InProcessKernel::boundScope();
        } catch (Throwable) {
            $scope = [];
        }
        $workspaceId = (int) ($scope['workspace_id'] ?? 0);
        $companyId = (int) ($scope['company_id'] ?? \AccountingRepository::companyId() ?? 0);
        if ($userId < 1 || $workspaceId < 1 || $companyId < 1) {
            throw new RuntimeException('scope_required');
        }

        return [$userId, $workspaceId, $companyId];
    }

    private static function requireAiUse(): void
    {
        \InProcessKernel::context();
        \Tenant::requirePermission('ai.use');
        $id = (int) \Tenant::actorId();
        if ($id < 1) {
            throw new RuntimeException('scope_required');
        }
    }
}
