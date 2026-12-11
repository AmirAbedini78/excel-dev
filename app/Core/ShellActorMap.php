<?php
/**
 * Explicit ErpSmart user → excel workspace/company/actor binding.
 * No default workspace, no first-company fallback, no cached grant.
 */
final class ShellActorMap
{
    public static function ensureSchema(PDO $pdo): void
    {
        $pdo->exec("CREATE TABLE IF NOT EXISTS shell_actor_bindings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            erpsmart_user_id INT NOT NULL,
            excel_user_id INT NOT NULL,
            workspace_id INT NOT NULL,
            company_id INT NOT NULL,
            status VARCHAR(30) NOT NULL DEFAULT 'active',
            created_at DATETIME NULL,
            updated_at DATETIME NULL,
            UNIQUE KEY uniq_shell_actor (erpsmart_user_id, workspace_id, company_id),
            INDEX idx_shell_actor_excel (excel_user_id, workspace_id, status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    /**
     * @return array<string, mixed>
     */
    public static function resolve(PDO $pdo, int $erpsmartUserId, int $workspaceId, int $companyId): array
    {
        if ($erpsmartUserId < 1 || $workspaceId < 1 || $companyId < 1) {
            throw new RuntimeException('scope_required');
        }
        $row = self::lookup($pdo, $erpsmartUserId, $workspaceId, $companyId);
        if ($row === null) {
            throw new RuntimeException('scope_unmapped');
        }
        self::assertUsable($row);

        return self::scopeFrom($pdo, $row);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function listFor(PDO $pdo, int $erpsmartUserId): array
    {
        if ($erpsmartUserId < 1) {
            throw new RuntimeException('scope_required');
        }
        $st = $pdo->prepare(self::sql().' WHERE b.erpsmart_user_id=? ORDER BY b.workspace_id, b.company_id');
        $st->execute([$erpsmartUserId]);
        $out = [];
        foreach ($st->fetchAll() ?: [] as $row) {
            $usable = true;
            $reason = '';
            try {
                self::assertUsable($row);
            } catch (RuntimeException $e) {
                $usable = false;
                $reason = $e->getMessage();
            }
            $scope = $usable ? self::scopeFrom($pdo, $row) : null;
            $out[] = [
                'erpsmart_user_id' => $erpsmartUserId,
                'excel_user_id' => (int) ($row['excel_user_id'] ?? 0),
                'workspace_id' => (int) ($row['workspace_id'] ?? 0),
                'company_id' => (int) ($row['company_id'] ?? 0),
                'company_name' => (string) ($row['company_name'] ?? ''),
                'workspace_name' => (string) ($row['workspace_name'] ?? ''),
                'binding_status' => (string) ($row['binding_status'] ?? ''),
                'member_status' => (string) ($row['member_status'] ?? ''),
                'usable' => $usable,
                'reason' => $reason,
                'permissions' => $scope['permissions'] ?? [],
            ];
        }

        return $out;
    }

    private static function sql(): string
    {
        return "SELECT b.erpsmart_user_id, b.excel_user_id, b.workspace_id, b.company_id,
                b.status AS binding_status,
                u.status AS user_status,
                w.status AS workspace_status, w.name AS workspace_name,
                c.active AS company_active, c.name AS company_name,
                wm.status AS member_status, wm.role_id, r.role_key
            FROM shell_actor_bindings b
            JOIN users u ON u.id=b.excel_user_id
            JOIN workspaces w ON w.id=b.workspace_id
            JOIN companies c ON c.id=b.company_id AND c.workspace_id=b.workspace_id
            LEFT JOIN workspace_members wm ON wm.workspace_id=b.workspace_id AND wm.user_id=b.excel_user_id
            LEFT JOIN workspace_roles r ON r.id=wm.role_id";
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function lookup(PDO $pdo, int $erpsmartUserId, int $workspaceId, int $companyId): ?array
    {
        $st = $pdo->prepare(self::sql().' WHERE b.erpsmart_user_id=? AND b.workspace_id=? AND b.company_id=? LIMIT 1');
        $st->execute([$erpsmartUserId, $workspaceId, $companyId]);
        $row = $st->fetch();

        return $row ?: null;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private static function assertUsable(array $row): void
    {
        if ((string) ($row['binding_status'] ?? '') !== 'active') {
            throw new RuntimeException('scope_unmapped');
        }
        if ((string) ($row['user_status'] ?? '') !== 'active') {
            throw new RuntimeException('actor_inactive');
        }
        if ((string) ($row['workspace_status'] ?? '') !== 'active') {
            throw new RuntimeException('workspace_inactive');
        }
        if ((int) ($row['company_active'] ?? 0) !== 1) {
            throw new RuntimeException('company_forbidden');
        }
        if ((string) ($row['member_status'] ?? '') !== 'active') {
            throw new RuntimeException('membership_revoked');
        }
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private static function scopeFrom(PDO $pdo, array $row): array
    {
        $roleId = (int) ($row['role_id'] ?? 0);
        $permissions = [];
        if ($roleId > 0) {
            $st = $pdo->prepare(
                'SELECT p.permission_key FROM workspace_role_permissions rp
                 JOIN workspace_permissions p ON p.id=rp.permission_id
                 WHERE rp.role_id=?'
            );
            $st->execute([$roleId]);
            $permissions = array_column($st->fetchAll() ?: [], 'permission_key');
        }

        return [
            'erpsmart_user_id' => (int) $row['erpsmart_user_id'],
            'excel_user_id' => (int) $row['excel_user_id'],
            'workspace_id' => (int) $row['workspace_id'],
            'company_id' => (int) $row['company_id'],
            'role_key' => (string) ($row['role_key'] ?? ''),
            'permissions' => array_values($permissions),
        ];
    }
}
