<?php
/**
 * Shell proposal transitions on ai_action_proposals.
 * Approve and execute are separate. Model text is not an input.
 * Execute in this slice is limited to master-data proposals.
 */
final class ShellProposalWorkflow
{
    /** @var list<string> */
    public const SHELL_EXECUTE_TOOLS = [
        'propose_master_data_operation',
    ];

    public static function ensureSchema(PDO $pdo): void
    {
        $pdo->exec("CREATE TABLE IF NOT EXISTS ai_action_proposals (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            workspace_id INT NOT NULL,
            company_id INT NULL,
            job_id BIGINT NOT NULL,
            tool_name VARCHAR(120) NOT NULL,
            idempotency_key VARCHAR(190) NULL,
            arguments_json JSON NOT NULL,
            summary VARCHAR(500) NOT NULL,
            risk_level VARCHAR(20) NOT NULL DEFAULT 'medium',
            requires_approval TINYINT(1) NOT NULL DEFAULT 1,
            status VARCHAR(30) NOT NULL DEFAULT 'proposed',
            result_json JSON NULL,
            error_text MEDIUMTEXT NULL,
            proposed_at DATETIME NULL,
            approved_by INT NULL,
            approved_at DATETIME NULL,
            rejected_by INT NULL,
            rejected_at DATETIME NULL,
            executed_by INT NULL,
            executed_at DATETIME NULL,
            row_version INT NOT NULL DEFAULT 1,
            UNIQUE KEY uniq_ai_action_idempotency (workspace_id, job_id, idempotency_key),
            INDEX idx_ai_action_company (workspace_id, company_id, status, proposed_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        if (self::missingColumn($pdo, 'ai_action_proposals', 'row_version')) {
            $pdo->exec('ALTER TABLE ai_action_proposals ADD COLUMN row_version INT NOT NULL DEFAULT 1');
        }

        $pdo->exec("CREATE TABLE IF NOT EXISTS shell_proposal_transitions (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            workspace_id INT NOT NULL,
            company_id INT NOT NULL,
            proposal_id BIGINT NOT NULL,
            action VARCHAR(20) NOT NULL,
            idempotency_key VARCHAR(190) NOT NULL,
            actor_user_id INT NOT NULL,
            from_version INT NOT NULL,
            to_version INT NOT NULL,
            result_json JSON NOT NULL,
            created_at DATETIME NOT NULL,
            UNIQUE KEY uniq_shell_transition (workspace_id, proposal_id, action, idempotency_key),
            INDEX idx_shell_transition_proposal (proposal_id, id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    /**
     * @param  array<string, mixed>  $scope
     * @return array<string, mixed>
     */
    public static function detail(PDO $pdo, array $scope, int $proposalId): array
    {
        self::requirePermission($scope, 'ai.use');
        $row = self::fetch($pdo, $scope, $proposalId, false);
        if ($row === null) {
            throw new RuntimeException('proposal_not_scoped');
        }

        return self::present($pdo, $row, false);
    }

    /**
     * @param  array<string, mixed>  $scope
     * @return array<string, mixed>
     */
    public static function transition(
        PDO $pdo,
        array $scope,
        string $action,
        int $proposalId,
        int $expectedVersion,
        string $idempotencyKey
    ): array {
        if (!in_array($action, ['approve', 'reject', 'execute'], true)) {
            throw new RuntimeException('invalid_transition');
        }
        $idempotencyKey = trim($idempotencyKey);
        if ($idempotencyKey === '' || strlen($idempotencyKey) > 190) {
            throw new RuntimeException('idempotency_required');
        }
        if ($expectedVersion < 1) {
            throw new RuntimeException('version_required');
        }
        $permission = $action === 'execute' ? 'accounting.master.manage' : 'ai.actions.approve';
        self::requirePermission($scope, 'ai.actions.approve');
        if ($action === 'execute') {
            self::requirePermission($scope, $permission);
        }
        self::bindScope($scope);
        if (class_exists('Audit')) {
            Audit::ensureSchema();
        }

        $previousSession = $_SESSION['user_id'] ?? null;
        $_SESSION['user_id'] = (int) $scope['excel_user_id'];
        $owns = !$pdo->inTransaction();
        if ($owns) {
            $pdo->beginTransaction();
        }
        try {
            $replay = self::findReplay($pdo, $scope, $proposalId, $action, $idempotencyKey);
            if ($replay !== null) {
                if ($owns) {
                    $pdo->commit();
                }

                return $replay;
            }

            $lock = self::mysql($pdo) ? ' FOR UPDATE' : '';
            $st = $pdo->prepare(
                'SELECT * FROM ai_action_proposals WHERE id=? AND workspace_id=? AND company_id=? LIMIT 1'.$lock
            );
            $st->execute([$proposalId, (int) $scope['workspace_id'], (int) $scope['company_id']]);
            $row = $st->fetch();
            if (!$row) {
                throw new RuntimeException('proposal_not_scoped');
            }
            $version = (int) ($row['row_version'] ?? 1);
            if ($version !== $expectedVersion) {
                throw new RuntimeException('version_conflict');
            }

            $now = date('Y-m-d H:i:s');
            $actor = (int) $scope['excel_user_id'];
            $next = $version + 1;
            $result = ['action' => $action, 'proposal_id' => $proposalId, 'mutation' => false];

            $updated = null;
            if ($action === 'reject') {
                if ((string) $row['status'] !== 'proposed') {
                    throw new RuntimeException('invalid_transition');
                }
                $updated = $pdo->prepare(
                    "UPDATE ai_action_proposals
                     SET status='rejected', rejected_by=?, rejected_at=?, row_version=?
                     WHERE id=? AND workspace_id=? AND company_id=? AND status='proposed' AND row_version=?"
                );
                $updated->execute([$actor, $now, $next, $proposalId, (int) $scope['workspace_id'], (int) $scope['company_id'], $version]);
                $result['status'] = 'rejected';
                $result['executed'] = false;
                $result['posting'] = 'none';
            } elseif ($action === 'approve') {
                if ((string) $row['status'] !== 'proposed') {
                    throw new RuntimeException('invalid_transition');
                }
                $updated = $pdo->prepare(
                    "UPDATE ai_action_proposals
                     SET status='approved', approved_by=?, approved_at=?, row_version=?
                     WHERE id=? AND workspace_id=? AND company_id=? AND status='proposed' AND row_version=?"
                );
                $updated->execute([$actor, $now, $next, $proposalId, (int) $scope['workspace_id'], (int) $scope['company_id'], $version]);
                $result['status'] = 'approved';
                $result['executed'] = false;
                $result['posting'] = 'none';
            } else {
                if ((string) $row['status'] !== 'approved') {
                    throw new RuntimeException('invalid_transition');
                }
                $tool = (string) $row['tool_name'];
                if (!in_array($tool, self::SHELL_EXECUTE_TOOLS, true)) {
                    throw new RuntimeException('shell_domain_not_in_slice');
                }
                $args = json_decode((string) $row['arguments_json'], true);
                if (!is_array($args)) {
                    throw new RuntimeException('invalid_transition');
                }
                $executed = AiToolRegistry::executeProposal($row, $actor);
                $encoded = json_encode($executed, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $updated = $pdo->prepare(
                    "UPDATE ai_action_proposals
                     SET status='executed', result_json=?, executed_by=?, executed_at=?, row_version=?
                     WHERE id=? AND workspace_id=? AND company_id=? AND status='approved' AND row_version=?"
                );
                $updated->execute([
                    $encoded,
                    $actor,
                    $now,
                    $next,
                    $proposalId,
                    (int) $scope['workspace_id'],
                    (int) $scope['company_id'],
                    $version,
                ]);
                $result['status'] = 'executed';
                $result['executed'] = true;
                $result['posting'] = 'master_data';
                $result['mutation'] = true;
                $result['domain_result'] = $executed;
            }

            if ($updated === null || $updated->rowCount() < 1) {
                throw new RuntimeException('version_conflict');
            }
            $result['row_version'] = $next;
            $result['actor_user_id'] = $actor;
            $result['replay'] = false;
            $result['idempotency_key'] = $idempotencyKey;
            self::storeTransition($pdo, $scope, $proposalId, $action, $idempotencyKey, $actor, $version, $next, $result, $now);
            self::audit($scope, $action, $proposalId, $result);
            if ($owns && $pdo->inTransaction()) {
                $pdo->commit();
            }

            return $result;
        } catch (Throwable $e) {
            if ($owns && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        } finally {
            if ($previousSession === null) {
                unset($_SESSION['user_id']);
            } else {
                $_SESSION['user_id'] = $previousSession;
            }
        }
    }

    /**
     * @param  array<string, mixed>  $scope
     */
    private static function requirePermission(array $scope, string $permission): void
    {
        $permissions = $scope['permissions'] ?? [];
        if (!is_array($permissions) || !in_array($permission, $permissions, true)) {
            throw new RuntimeException('permission_denied');
        }
    }

    /**
     * @param  array<string, mixed>  $scope
     */
    private static function bindScope(array $scope): void
    {
        if (class_exists('Tenant')) {
            Tenant::bindServiceContext((int) $scope['workspace_id'], array_values((array) $scope['permissions']), (int) ($scope['excel_user_id'] ?? 0));
        }
    }

    /**
     * @param  array<string, mixed>  $scope
     * @return array<string, mixed>|null
     */
    private static function fetch(PDO $pdo, array $scope, int $proposalId, bool $lock): ?array
    {
        $sql = 'SELECT * FROM ai_action_proposals WHERE id=? AND workspace_id=? AND company_id=? LIMIT 1';
        if ($lock && self::mysql($pdo)) {
            $sql .= ' FOR UPDATE';
        }
        $st = $pdo->prepare($sql);
        $st->execute([$proposalId, (int) $scope['workspace_id'], (int) $scope['company_id']]);
        $row = $st->fetch();

        return $row ?: null;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private static function present(PDO $pdo, array $row, bool $replay): array
    {
        $args = json_decode((string) ($row['arguments_json'] ?? ''), true);
        if (!is_array($args)) {
            $args = [];
        }
        $tool = (string) ($row['tool_name'] ?? '');
        $shell = in_array($tool, self::SHELL_EXECUTE_TOOLS, true);
        $st = $pdo->prepare(
            'SELECT action, actor_user_id, from_version, to_version, created_at
             FROM shell_proposal_transitions WHERE proposal_id=? ORDER BY id'
        );
        $st->execute([(int) $row['id']]);

        return [
            'ok' => true,
            'id' => (int) $row['id'],
            'workspace_id' => (int) $row['workspace_id'],
            'company_id' => (int) $row['company_id'],
            'tool_name' => $tool,
            'summary' => (string) ($row['summary'] ?? ''),
            'status' => (string) ($row['status'] ?? ''),
            'risk_level' => (string) ($row['risk_level'] ?? ''),
            'row_version' => (int) ($row['row_version'] ?? 1),
            'arguments' => $args,
            'effect' => [
                'entity' => $args['entity'] ?? null,
                'operation' => $args['operation'] ?? null,
                'record_id' => $args['record_id'] ?? null,
                'data' => $args['data'] ?? null,
                'shell_execute' => $shell ? 'after_approve' : 'blocked_until_domain_slice',
                'posting' => $shell ? 'on_execute_only' : 'shell_execute_blocked',
                'mutation' => false,
            ],
            'trace' => $st->fetchAll() ?: [],
            'result' => json_decode((string) ($row['result_json'] ?? ''), true) ?: null,
            'approved_by' => $row['approved_by'] ?? null,
            'approved_at' => $row['approved_at'] ?? null,
            'rejected_by' => $row['rejected_by'] ?? null,
            'rejected_at' => $row['rejected_at'] ?? null,
            'executed_by' => $row['executed_by'] ?? null,
            'executed_at' => $row['executed_at'] ?? null,
            'replay' => $replay,
            'mutation' => false,
        ];
    }

    /**
     * @param  array<string, mixed>  $scope
     * @return array<string, mixed>|null
     */
    private static function findReplay(PDO $pdo, array $scope, int $proposalId, string $action, string $key): ?array
    {
        $st = $pdo->prepare(
            'SELECT actor_user_id, result_json FROM shell_proposal_transitions
             WHERE workspace_id=? AND proposal_id=? AND action=? AND idempotency_key=? LIMIT 1'
        );
        $st->execute([(int) $scope['workspace_id'], $proposalId, $action, $key]);
        $found = $st->fetch();
        if (!$found) {
            return null;
        }
        if ((int) $found['actor_user_id'] !== (int) $scope['excel_user_id']) {
            throw new RuntimeException('idempotency_actor_conflict');
        }
        $decoded = json_decode((string) $found['result_json'], true);
        if (!is_array($decoded)) {
            $decoded = ['ok' => true];
        }
        $decoded['replay'] = true;
        $decoded['mutation'] = false;

        return $decoded;
    }

    /**
     * @param  array<string, mixed>  $scope
     * @param  array<string, mixed>  $result
     */
    private static function storeTransition(
        PDO $pdo,
        array $scope,
        int $proposalId,
        string $action,
        string $key,
        int $actor,
        int $from,
        int $to,
        array $result,
        string $now
    ): void {
        $pdo->prepare(
            'INSERT INTO shell_proposal_transitions
            (workspace_id, company_id, proposal_id, action, idempotency_key, actor_user_id, from_version, to_version, result_json, created_at)
            VALUES (?,?,?,?,?,?,?,?,?,?)'
        )->execute([
            (int) $scope['workspace_id'],
            (int) $scope['company_id'],
            $proposalId,
            $action,
            $key,
            $actor,
            $from,
            $to,
            json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $now,
        ]);
    }

    /**
     * @param  array<string, mixed>  $scope
     * @param  array<string, mixed>  $result
     */
    private static function audit(array $scope, string $action, int $proposalId, array $result): void
    {
        if (!class_exists('Audit')) {
            return;
        }
        Audit::log(
            'shell.proposal.'.$action,
            'ai_action_proposals',
            $proposalId,
            'انتقال پیشنهاد از پوسته',
            null,
            null,
            [
                'action' => $action,
                'actor_user_id' => (int) $scope['excel_user_id'],
                'erpsmart_user_id' => (int) $scope['erpsmart_user_id'],
                'status' => $result['status'] ?? '',
                'replay' => false,
            ]
        );
    }

    private static function missingColumn(PDO $pdo, string $table, string $column): bool
    {
        if (!self::mysql($pdo)) {
            return false;
        }
        $st = $pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?'
        );
        $st->execute([$table, $column]);

        return (int) $st->fetchColumn() === 0;
    }

    private static function mysql(PDO $pdo): bool
    {
        return $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
    }
}
