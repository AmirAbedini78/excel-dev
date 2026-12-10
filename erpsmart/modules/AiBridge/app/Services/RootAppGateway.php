<?php

namespace Modules\AiBridge\Services;

use RuntimeException;
use Throwable;

/**
 * Calls the repository-root PHP kernel in-process.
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
     * Same repository, separate PHP process so Laravel's DB/Schema/Auth aliases stay intact.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function invoke(array $payload): array
    {
        $root = $this->rootPath();
        if ($root === '' || ! function_exists('proc_open')) {
            throw new RuntimeException('root_not_mounted');
        }
        $php = trim((string) env('EXCELDEV_PHP_CLI', 'php'));
        if ($php === '') {
            $php = 'php';
        }
        $script = $root.DIRECTORY_SEPARATOR.'tools'.DIRECTORY_SEPARATOR.'root_shell_call.php';
        $process = proc_open(
            [$php, $script],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            $root
        );
        if (! is_resource($process)) {
            throw new RuntimeException('root_process_failed');
        }
        fwrite($pipes[0], json_encode($payload, JSON_UNESCAPED_UNICODE));
        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $code = proc_close($process);
        $data = json_decode(is_string($stdout) ? $stdout : '', true);
        if (! is_array($data)) {
            $detail = trim((is_string($stderr) ? $stderr : '').' '.(is_string($stdout) ? $stdout : ''));
            throw new RuntimeException('root_process_invalid:'.mb_substr($detail, 0, 200));
        }
        if ($code !== 0 || empty($data['ok'])) {
            throw new RuntimeException((string) ($data['message'] ?? $data['error'] ?? 'root_process_failed'));
        }

        return $data;
    }
}
