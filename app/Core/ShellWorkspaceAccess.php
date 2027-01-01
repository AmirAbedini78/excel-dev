<?php
/**
 * Root workspace member access for the ErpSmart shell.
 * Same rules as V4Module access. Writes only root access tables.
 * Never writes ErpSmart users, never writes identity mapping rows, never picks a workspace.
 */
final class ShellWorkspaceAccess
{
    /**
     * @param  array<string, mixed>  $actor
     * @return array<string, mixed>
     */
    public static function catalog(PDO $pdo, array $actor): array
    {
        $ctx = self::context($pdo, $actor);
        self::requireView($ctx);

        $wid = (int) $ctx['workspace_id'];
        $st = $pdo->prepare(
            'SELECT wm.id, wm.user_id, wm.role_id, wm.status, wm.joined_at,
                    u.name, u.email, u.status AS user_status,
                    wr.name AS role_name, wr.role_key
             FROM workspace_members wm
             JOIN users u ON u.id=wm.user_id
             LEFT JOIN workspace_roles wr ON wr.id=wm.role_id
             WHERE wm.workspace_id=?
             ORDER BY wm.id'
        );
        $st->execute([$wid]);
        $members = [];
        foreach ($st->fetchAll() ?: [] as $row) {
            $joined = (string) ($row['joined_at'] ?? '');
            $dateOnly = $joined !== '' ? substr($joined, 0, 10) : '';
            $members[] = [
                'id' => (int) $row['id'],
                'user_id' => (int) $row['user_id'],
                'role_id' => (int) ($row['role_id'] ?? 0),
                'name' => (string) $row['name'],
                'email' => (string) $row['email'],
                'role_name' => (string) ($row['role_name'] ?? ''),
                'role_key' => (string) ($row['role_key'] ?? ''),
                'status' => (string) $row['status'],
                'user_status' => (string) ($row['user_status'] ?? ''),
                'joined_at' => $joined,
                'joined_at_jalali' => $dateOnly !== '' ? (string) (IranLocalizationDate::gregorianDateToJalali($dateOnly) ?? '') : '',
                'is_self' => (int) $row['user_id'] === (int) $ctx['excel_user_id'],
            ];
        }

        $st = $pdo->prepare('SELECT id, name, role_key, is_system FROM workspace_roles WHERE workspace_id=? ORDER BY is_system DESC, id');
        $st->execute([$wid]);
        $roles = [];
        $rolePerm = [];
        $rp = $pdo->prepare(
            'SELECT p.permission_key FROM workspace_role_permissions rp
             JOIN workspace_permissions p ON p.id=rp.permission_id
             WHERE rp.role_id=?'
        );
        foreach ($st->fetchAll() ?: [] as $role) {
            $rid = (int) $role['id'];
            $rp->execute([$rid]);
            $rolePerm[$rid] = array_column($rp->fetchAll() ?: [], 'permission_key');
            $roles[] = [
                'id' => $rid,
                'name' => (string) $role['name'],
                'role_key' => (string) $role['role_key'],
                'is_system' => (int) $role['is_system'] === 1,
                'permissions' => $rolePerm[$rid],
            ];
        }

        $permissions = [];
        foreach ($pdo->query('SELECT permission_key, title, group_key, sort_order FROM workspace_permissions ORDER BY group_key, sort_order')->fetchAll() ?: [] as $perm) {
            $permissions[] = [
                'permission_key' => (string) $perm['permission_key'],
                'title' => (string) $perm['title'],
                'group_key' => (string) $perm['group_key'],
            ];
        }

        $ws = $pdo->prepare('SELECT id, name, slug, plan_key, subscription_status FROM workspaces WHERE id=? LIMIT 1');
        $ws->execute([$wid]);
        $workspace = $ws->fetch() ?: [];

        return [
            'ok' => true,
            'mutation' => false,
            'workspace' => [
                'id' => $wid,
                'name' => (string) ($workspace['name'] ?? ''),
                'slug' => (string) ($workspace['slug'] ?? ''),
                'plan_key' => (string) ($workspace['plan_key'] ?? ''),
                'subscription_status' => (string) ($workspace['subscription_status'] ?? ''),
                'is_main' => self::isMain($pdo, $wid),
            ],
            'actor' => [
                'excel_user_id' => (int) $ctx['excel_user_id'],
                'role_key' => (string) $ctx['role_key'],
                'is_owner' => (bool) $ctx['is_owner'],
                'can_manage' => (bool) $ctx['can_manage'],
            ],
            'members' => $members,
            'roles' => $roles,
            'permissions' => $permissions,
            'empty' => $members === [],
            'empty_message' => 'هنوز عضوی در این محیط کاری ثبت نشده است.',
            'main_locked_message' => self::isMain($pdo, $wid)
                ? 'عضویت محیط کاری اصلی قفل است و از این صفحه قابل دعوت یا تغییر نیست.'
                : '',
        ];
    }

    /**
     * @param  array<string, mixed>  $actor
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function addMember(PDO $pdo, array $actor, array $input): array
    {
        $ctx = self::context($pdo, $actor);
        self::requireManage($ctx);
        $wid = (int) $ctx['workspace_id'];
        if (self::isMain($pdo, $wid)) {
            throw new RuntimeException('access_main_invite_locked');
        }

        $email = mb_strtolower(trim((string) ($input['email'] ?? '')));
        $name = trim((string) ($input['name'] ?? ''));
        $role = (int) ($input['role_id'] ?? 0);
        if ($email === '' || $name === '' || $role < 1) {
            throw new RuntimeException('access_member_incomplete');
        }

        $targetRole = self::roleInWorkspace($pdo, $role, $wid);
        if ($targetRole['role_key'] === 'owner' && ! $ctx['is_owner']) {
            throw new RuntimeException('access_owner_assign_forbidden');
        }

        $st = $pdo->prepare('SELECT id FROM users WHERE email=? LIMIT 1');
        $st->execute([$email]);
        $uid = (int) $st->fetchColumn();
        $wrote = ['workspace_members'];
        if ($uid < 1) {
            $pw = (string) ($input['password'] ?? '');
            if (strlen($pw) < 8) {
                throw new RuntimeException('access_password_required');
            }
            $pdo->prepare(
                "INSERT INTO users (name,email,password_hash,role,status,is_platform_admin,created_at,updated_at)
                 VALUES (?,?,?,'accountant','active',0,NOW(),NOW())"
            )->execute([$name, $email, password_hash($pw, PASSWORD_DEFAULT)]);
            $uid = (int) $pdo->lastInsertId();
            $wrote = ['users', 'workspace_members'];
        }

        $pdo->prepare(
            "INSERT INTO workspace_members (workspace_id,user_id,role_id,status,joined_at,created_at,updated_at)
             VALUES (?,?,?,'active',NOW(),NOW(),NOW())
             ON DUPLICATE KEY UPDATE role_id=VALUES(role_id),status='active',updated_at=NOW()"
        )->execute([$wid, $uid, $role]);

        Audit::logForWorkspace($wid, 'member.add', 'workspace_members', $uid, 'افزودن کاربر', null, [
            'email' => $email,
            'role_key' => $targetRole['role_key'],
        ]);

        return [
            'ok' => true,
            'mutation' => true,
            'wrote_tables' => $wrote,
            'user_id' => $uid,
            'message' => 'کاربر فقط به همین محیط کاری اضافه شد.',
        ] + self::catalog($pdo, $actor);
    }

    /**
     * @param  array<string, mixed>  $actor
     * @return array<string, mixed>
     */
    public static function updateMember(PDO $pdo, array $actor, int $memberId, int $roleId): array
    {
        $ctx = self::context($pdo, $actor);
        self::requireManage($ctx);
        $wid = (int) $ctx['workspace_id'];
        if ($memberId < 1 || $roleId < 1) {
            throw new RuntimeException('access_member_invalid');
        }

        $member = self::memberInWorkspace($pdo, $memberId, $wid);
        $targetRole = self::roleInWorkspace($pdo, $roleId, $wid);
        if (($member['role_key'] === 'owner' || $targetRole['role_key'] === 'owner') && ! $ctx['is_owner']) {
            throw new RuntimeException('access_owner_change_forbidden');
        }
        if (self::isMain($pdo, $wid) && (int) $member['user_id'] !== (int) $ctx['excel_user_id']) {
            throw new RuntimeException('access_main_membership_locked');
        }

        $pdo->prepare('UPDATE workspace_members SET role_id=?, updated_at=NOW() WHERE id=? AND workspace_id=?')
            ->execute([$roleId, $memberId, $wid]);

        Audit::logForWorkspace($wid, 'member.role', 'workspace_members', $memberId, 'تغییر نقش کاربر', null, [
            'email' => $member['email'],
            'from' => $member['role_key'],
            'to' => $targetRole['role_key'],
        ]);

        return [
            'ok' => true,
            'mutation' => true,
            'wrote_tables' => ['workspace_members'],
            'message' => 'نقش کاربر به «'.$targetRole['name'].'» تغییر کرد.',
        ] + self::catalog($pdo, $actor);
    }

    /**
     * @param  array<string, mixed>  $actor
     * @return array<string, mixed>
     */
    public static function removeMember(PDO $pdo, array $actor, int $memberId): array
    {
        $ctx = self::context($pdo, $actor);
        self::requireManage($ctx);
        $wid = (int) $ctx['workspace_id'];
        if ($memberId < 1) {
            throw new RuntimeException('access_member_invalid');
        }
        if (self::isMain($pdo, $wid)) {
            throw new RuntimeException('access_main_remove_locked');
        }

        $member = self::memberInWorkspace($pdo, $memberId, $wid);
        if ((int) $member['user_id'] === (int) $ctx['excel_user_id']) {
            throw new RuntimeException('access_self_remove_forbidden');
        }
        if ($member['role_key'] === 'owner' && ! $ctx['is_owner']) {
            throw new RuntimeException('access_owner_remove_forbidden');
        }

        $pdo->prepare("UPDATE workspace_members SET status='removed', updated_at=NOW() WHERE id=? AND workspace_id=?")
            ->execute([$memberId, $wid]);
        Audit::logForWorkspace($wid, 'member.remove', 'workspace_members', $memberId, 'حذف عضویت', [
            'email' => $member['email'],
            'role_key' => $member['role_key'],
        ], null);

        return [
            'ok' => true,
            'mutation' => true,
            'wrote_tables' => ['workspace_members'],
            'message' => 'عضویت کاربر از همین Workspace حذف شد.',
        ] + self::catalog($pdo, $actor);
    }

    /**
     * @param  array<string, mixed>  $actor
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function saveRole(PDO $pdo, array $actor, array $input): array
    {
        $ctx = self::context($pdo, $actor);
        self::requireManage($ctx);
        $wid = (int) $ctx['workspace_id'];
        $roleId = (int) ($input['role_id'] ?? 0);

        if ($roleId < 1) {
            $name = trim((string) ($input['name'] ?? ''));
            $key = trim((string) ($input['role_key'] ?? ''));
            $key = (string) preg_replace('/[^a-zA-Z0-9_]+/', '_', strtolower($key));
            if ($name === '' || $key === '') {
                throw new RuntimeException('access_role_fields_required');
            }
            $pdo->prepare(
                'INSERT INTO workspace_roles (workspace_id,name,role_key,is_system,created_at,updated_at) VALUES (?,?,?,0,NOW(),NOW())'
            )->execute([$wid, $name, $key]);
            $roleId = (int) $pdo->lastInsertId();
            Audit::logForWorkspace($wid, 'role.create', 'workspace_roles', $roleId, 'ساخت نقش سفارشی');

            return [
                'ok' => true,
                'mutation' => true,
                'wrote_tables' => ['workspace_roles'],
                'role_id' => $roleId,
                'message' => 'نقش ساخته شد؛ حالا دسترسی‌های آن را انتخاب کنید.',
            ] + self::catalog($pdo, $actor);
        }

        $st = $pdo->prepare('SELECT * FROM workspace_roles WHERE id=? AND workspace_id=?');
        $st->execute([$roleId, $wid]);
        $role = $st->fetch();
        if (! $role) {
            throw new RuntimeException('access_role_invalid');
        }
        $keys = $input['permissions'] ?? [];
        if (! is_array($keys)) {
            $keys = [];
        }
        if ((string) $role['role_key'] === 'owner') {
            $keys = array_column($pdo->query('SELECT permission_key FROM workspace_permissions')->fetchAll() ?: [], 'permission_key');
        }

        $pdo->beginTransaction();
        try {
            $pdo->prepare('DELETE FROM workspace_role_permissions WHERE role_id=?')->execute([$roleId]);
            $ins = $pdo->prepare('INSERT IGNORE INTO workspace_role_permissions (role_id,permission_id) SELECT ?,id FROM workspace_permissions WHERE permission_key=?');
            foreach (array_unique($keys) as $key) {
                $ins->execute([$roleId, (string) $key]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        Audit::logForWorkspace($wid, 'role.permissions', 'workspace_roles', $roleId, 'تغییر دسترسی نقش', null, ['permissions' => $keys]);

        return [
            'ok' => true,
            'mutation' => true,
            'wrote_tables' => ['workspace_role_permissions'],
            'role_id' => $roleId,
            'message' => 'دسترسی‌های نقش ذخیره شد.',
        ] + self::catalog($pdo, $actor);
    }

    /**
     * @param  array<string, mixed>  $actor
     * @return array<string, mixed>
     */
    private static function context(PDO $pdo, array $actor): array
    {
        $workspaceId = (int) ($actor['workspace_id'] ?? 0);
        $excelUserId = (int) ($actor['excel_user_id'] ?? 0);
        if ($workspaceId < 1 || $excelUserId < 1) {
            throw new RuntimeException('scope_required');
        }

        $st = $pdo->prepare(
            'SELECT wm.role_id, wm.status, wr.role_key, u.status AS user_status, u.is_platform_admin
             FROM workspace_members wm
             JOIN users u ON u.id=wm.user_id
             LEFT JOIN workspace_roles wr ON wr.id=wm.role_id
             WHERE wm.workspace_id=? AND wm.user_id=? LIMIT 1'
        );
        $st->execute([$workspaceId, $excelUserId]);
        $row = $st->fetch();
        if (! $row || (string) $row['status'] !== 'active' || (string) $row['user_status'] !== 'active') {
            throw new RuntimeException('membership_revoked');
        }

        $permissions = [];
        foreach ((array) ($actor['permissions'] ?? []) as $permission) {
            $permission = trim((string) $permission);
            if ($permission !== '') {
                $permissions[] = $permission;
            }
        }
        if ($permissions === [] && (int) ($row['role_id'] ?? 0) > 0) {
            $rp = $pdo->prepare(
                'SELECT p.permission_key FROM workspace_role_permissions rp
                 JOIN workspace_permissions p ON p.id=rp.permission_id
                 WHERE rp.role_id=?'
            );
            $rp->execute([(int) $row['role_id']]);
            $permissions = array_column($rp->fetchAll() ?: [], 'permission_key');
        }

        $platform = (int) ($row['is_platform_admin'] ?? 0) === 1;
        $roleKey = (string) ($row['role_key'] ?? '');

        return [
            'workspace_id' => $workspaceId,
            'excel_user_id' => $excelUserId,
            'role_key' => $roleKey,
            'permissions' => $permissions,
            'is_platform_admin' => $platform,
            'is_owner' => $platform || $roleKey === 'owner',
            'can_view' => $platform || in_array('members.view', $permissions, true),
            'can_manage' => $platform || in_array('members.manage', $permissions, true),
        ];
    }

    /**
     * @param  array<string, mixed>  $ctx
     */
    private static function requireView(array $ctx): void
    {
        if (empty($ctx['can_view'])) {
            throw new RuntimeException('permission_denied');
        }
    }

    /**
     * @param  array<string, mixed>  $ctx
     */
    private static function requireManage(array $ctx): void
    {
        if (empty($ctx['can_manage'])) {
            throw new RuntimeException('permission_denied');
        }
    }

    private static function isMain(PDO $pdo, int $workspaceId): bool
    {
        $st = $pdo->prepare("SELECT id FROM workspaces WHERE slug='workspace-main' LIMIT 1");
        $st->execute();
        $main = (int) $st->fetchColumn();

        return $main > 0 && $workspaceId === $main;
    }

    /**
     * @return array{id:int,role_key:string,name:string}
     */
    private static function roleInWorkspace(PDO $pdo, int $roleId, int $workspaceId): array
    {
        $st = $pdo->prepare('SELECT id, role_key, name FROM workspace_roles WHERE id=? AND workspace_id=? LIMIT 1');
        $st->execute([$roleId, $workspaceId]);
        $row = $st->fetch();
        if (! $row) {
            throw new RuntimeException('access_role_invalid');
        }

        return [
            'id' => (int) $row['id'],
            'role_key' => (string) $row['role_key'],
            'name' => (string) $row['name'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function memberInWorkspace(PDO $pdo, int $memberId, int $workspaceId): array
    {
        $st = $pdo->prepare(
            'SELECT wm.*, wr.role_key, u.email
             FROM workspace_members wm
             LEFT JOIN workspace_roles wr ON wr.id=wm.role_id
             LEFT JOIN users u ON u.id=wm.user_id
             WHERE wm.id=? AND wm.workspace_id=? LIMIT 1'
        );
        $st->execute([$memberId, $workspaceId]);
        $row = $st->fetch();
        if (! $row) {
            throw new RuntimeException('access_member_missing');
        }

        return $row;
    }
}
