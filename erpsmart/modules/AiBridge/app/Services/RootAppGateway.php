<?php

namespace Modules\AiBridge\Services;

use RuntimeException;

/**
 * Loads the repository-root PHP kernel inside this Laravel process.
 * Request boot does not seed companies, parties, items, or proposals.
 * Reads and proposal transitions use an explicit actor binding.
 */
class RootAppGateway
{
    public function available(): bool
    {
        return $this->rootPath() !== '';
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function bindings(int $erpsmartUserId): array
    {
        $this->bootKernel();
        try {
            return \ShellActorMap::listFor(pdo(), $erpsmartUserId);
        } finally {
            \InProcessKernel::clearScope();
        }
    }

    /**
     * @param  array{erpsmart_user_id:int,workspace_id:int,company_id:int}  $actor
     * @return array<string, mixed>
     */
    public function context(array $actor): array
    {
        return $this->call($actor, static function (array $scope): array {
            return ['ok' => true, 'mutation' => false] + \InProcessKernel::context();
        });
    }

    /**
     * @param  array{erpsmart_user_id:int,workspace_id:int,company_id:int}  $actor
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    public function read(string $tool, array $args, array $actor): array
    {
        return $this->call($actor, static function (array $scope) use ($tool, $args): array {
            return \InProcessKernel::readTool($tool, $args);
        });
    }

    /**
     * @param  array{erpsmart_user_id:int,workspace_id:int,company_id:int}  $actor
     * @return list<array<string, mixed>>
     */
    public function proposals(int $limit, array $actor): array
    {
        $payload = $this->call($actor, static function (array $scope) use ($limit): array {
            return [
                'ok' => true,
                'proposals' => \InProcessKernel::proposals($limit),
                'mutation' => false,
            ];
        });
        $rows = $payload['proposals'] ?? [];

        return is_array($rows) ? $rows : [];
    }

    /**
     * @param  array{erpsmart_user_id:int,workspace_id:int,company_id:int}  $actor
     * @return array<string, mixed>
     */
    public function proposalDetail(int $id, array $actor): array
    {
        return $this->call($actor, static function (array $scope) use ($id): array {
            return \ShellProposalWorkflow::detail(pdo(), $scope, $id);
        });
    }

    /**
     * @param  array{erpsmart_user_id:int,workspace_id:int,company_id:int}  $actor
     * @return array<string, mixed>
     */
    public function transitionProposal(string $action, int $id, array $actor, int $expectedVersion, string $idempotencyKey): array
    {
        return $this->call($actor, static function (array $scope) use ($action, $id, $expectedVersion, $idempotencyKey): array {
            return \ShellProposalWorkflow::transition(pdo(), $scope, $action, $id, $expectedVersion, $idempotencyKey);
        });
    }

    /**
     * The old confirm label persisted nothing. It is not approve and not execute.
     *
     * @return array<string, mixed>
     */
    public function confirmProposal(int $id, int $userId): array
    {
        throw new RuntimeException('confirm_is_not_a_transition');
    }

    public function rootPath(): string
    {
        $candidates = [
            (string) config('aibridge.root_path', ''),
            (string) env('EXCELDEV_ROOT', ''),
            '/opt/excel-dev',
            dirname(base_path()),
        ];
        foreach ($candidates as $path) {
            $path = rtrim($path, '/\\');
            if ($path !== '' && is_file($path.'/app/Core/InProcessKernel.php')) {
                return $path;
            }
        }

        return '';
    }

    /**
     * @param  array{erpsmart_user_id:int,workspace_id:int,company_id:int}  $actor
     * @param  callable(array<string, mixed>): array<string, mixed>  $fn
     * @return array<string, mixed>
     */
    private function call(array $actor, callable $fn): array
    {
        $this->bootKernel();
        try {
            $scope = \ShellActorMap::resolve(
                pdo(),
                (int) ($actor['erpsmart_user_id'] ?? 0),
                (int) ($actor['workspace_id'] ?? 0),
                (int) ($actor['company_id'] ?? 0)
            );
            \InProcessKernel::useScope($scope);
            $data = $fn($scope);
            $data['transport'] = 'in-process';

            return $data;
        } finally {
            \InProcessKernel::clearScope();
        }
    }

    private function bootKernel(): void
    {
        $root = $this->rootPath();
        $kernel = $root.'/app/Core/InProcessKernel.php';
        if ($root === '' || ! is_file($kernel)) {
            throw new RuntimeException('root_not_mounted');
        }
        require_once $kernel;
        if (! \InProcessKernel::booted()) {
            \InProcessKernel::boot($root);
        }
    }
}
