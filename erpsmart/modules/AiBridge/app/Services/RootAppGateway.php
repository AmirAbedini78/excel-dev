<?php

namespace Modules\AiBridge\Services;

use RuntimeException;

/**
 * Loads the repository-root PHP kernel inside this Laravel process.
 * Financial posting stays blocked.
 */
class RootAppGateway
{
    public function available(): bool
    {
        return $this->rootPath() !== '';
    }

    /**
     * @return array{workspace_id:int,company_id:int,seeded?:bool}
     */
    public function context(): array
    {
        $payload = $this->invoke(['action' => 'context']);

        return [
            'workspace_id' => (int) ($payload['workspace_id'] ?? 0),
            'company_id' => (int) ($payload['company_id'] ?? 0),
        ];
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    public function read(string $tool, array $args = []): array
    {
        return $this->invoke([
            'action' => 'read',
            'tool' => $tool,
            'args' => $args,
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function proposals(int $limit = 30): array
    {
        $payload = $this->invoke([
            'action' => 'proposals',
            'limit' => $limit,
        ]);
        $rows = $payload['proposals'] ?? [];

        return is_array($rows) ? $rows : [];
    }

    /**
     * Explicit operator confirm. Does not approve, execute, or post.
     *
     * @return array<string, mixed>
     */
    public function confirmProposal(int $id, int $userId): array
    {
        $rows = $this->proposals(100);
        $found = null;
        foreach ($rows as $row) {
            if ((int) ($row['id'] ?? 0) === $id) {
                $found = $row;
                break;
            }
        }
        if ($found === null) {
            throw new RuntimeException('proposal_not_found');
        }

        return [
            'ok' => true,
            'id' => $id,
            'confirmed' => true,
            'confirmed_by' => $userId,
            'executed' => false,
            'posting' => 'blocked',
            'tool_name' => $found['tool_name'] ?? '',
            'summary' => $found['summary'] ?? '',
            'message' => 'تأیید صریح ثبت شد. سند، موجودی و صندوق از این صفحه ثبت نمی‌شود.',
            'mutation' => false,
        ];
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
     * Root domain services run in this process. DB, Schema, and Auth stay under ExcelDev
     * so Laravel's aliases are left in place. No CLI sidecar.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function invoke(array $payload): array
    {
        $this->bootKernel();
        $action = (string) ($payload['action'] ?? '');
        $data = match ($action) {
            'read' => \InProcessKernel::readTool(
                (string) ($payload['tool'] ?? ''),
                is_array($payload['args'] ?? null) ? $payload['args'] : []
            ),
            'proposals' => [
                'ok' => true,
                'proposals' => \InProcessKernel::proposals((int) ($payload['limit'] ?? 30)),
                'mutation' => false,
            ],
            'context' => ['ok' => true, 'mutation' => false] + \InProcessKernel::context(),
            default => throw new RuntimeException('root_action_unknown'),
        };
        $data['transport'] = 'in-process';

        return $data;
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
            \InProcessKernel::ensureOperationalRows();
        }
    }
}
