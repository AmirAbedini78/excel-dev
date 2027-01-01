<?php
/**
 * Full idempotent schema gate. Request boot must not call migrate.
 * Operator CLI / authenticated migrate_v2.php are the only apply paths.
 */
final class SchemaGate
{
    public const ERROR_CODE = 'schema_not_ready';

    public const OPERATOR_COMMAND = 'php scripts/schema_operator_migrate.php';

    public static function isReady(): bool
    {
        return class_exists('RuntimeCache')
            && RuntimeCache::schemaReady(RuntimeCache::SCHEMA_VERSION)
            && RuntimeCache::schemaPatchReady();
    }

    public static function operatorHintFa(): string
    {
        return 'ساختار پایگاه داده آماده نیست. مهاجرت روی درخواست HTTP اجرا نمی‌شود. '
            .'اپراتور باید فرمان صریح را اجرا کند: '.self::OPERATOR_COMMAND
            .' — phpMyAdmin مسیر مهاجرت نیست.';
    }

    public static function failClosedHtml(): never
    {
        if (!headers_sent()) {
            http_response_code(503);
            header('Retry-After: 120');
            header('Content-Type: text/html; charset=utf-8');
        }
        $hint = htmlspecialchars(self::operatorHintFa(), ENT_QUOTES, 'UTF-8');
        $cmd = htmlspecialchars(self::OPERATOR_COMMAND, ENT_QUOTES, 'UTF-8');
        echo '<!DOCTYPE html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><title>ساختار پایگاه آماده نیست</title></head>';
        echo '<body><h1>سامانه متوقف شد: مهاجرت schema ناقص یا اجرا نشده است</h1>';
        echo '<p>'.$hint.'</p>';
        echo '<p>فرمان اپراتور: <code dir="ltr">'.$cmd.'</code></p>';
        echo '<p>رابط ۸۰۸۸ برای مهاجرت روزانه استفاده نمی‌شود. پس از مهاجرت موفق، صفحه را دوباره باز کنید.</p>';
        echo '</body></html>';
        exit;
    }

    public static function failClosedCli(): never
    {
        fwrite(STDERR, self::ERROR_CODE."\n".self::operatorHintFa()."\n");
        exit(1);
    }

    /**
     * @param 'html'|'cli'|'kernel' $surface
     */
    public static function assertReadyForBoot(string $surface = 'html'): void
    {
        if (self::isReady()) {
            return;
        }
        if ($surface === 'kernel') {
            throw new RuntimeException(self::ERROR_CODE);
        }
        if ($surface === 'cli' || PHP_SAPI === 'cli') {
            self::failClosedCli();
        }
        self::failClosedHtml();
    }

    public static function shellTablesReady(PDO $pdo): bool
    {
        $n = (int) $pdo->query(
            "SELECT COUNT(*) FROM information_schema.TABLES
             WHERE TABLE_SCHEMA=DATABASE()
               AND TABLE_NAME IN ('shell_actor_bindings','shell_proposal_transitions','shell_form_writes')"
        )->fetchColumn();

        return $n === 3;
    }

    public static function assertShellReadyForKernel(PDO $pdo): void
    {
        if (!self::shellTablesReady($pdo)) {
            throw new RuntimeException(self::ERROR_CODE);
        }
    }

    /**
     * Full gate: RC1 cumulative migrate (bootstrap order) plus shell tables.
     * Safe to run twice. Does not seed operational fixtures.
     *
     * @return list<array{step:string,ok:bool,ms:int,error?:string}>
     */
    public static function runFullMigrate(PDO $pdo): array
    {
        $root = defined('APP_ROOT') ? APP_ROOT : dirname(__DIR__, 2);
        require_once $root.'/scripts/lib/rc1_cumulative_migrate.php';
        rc1_cumulative_migrate_autoload($root);
        require_once $root.'/app/Core/ShellActorMap.php';
        require_once $root.'/app/Core/ShellProposalWorkflow.php';
        require_once $root.'/app/Core/ShellFormSupport.php';

        if (class_exists('RuntimeCache')) {
            RuntimeCache::forgetSchema();
        }

        $steps = rc1_run_cumulative_migrate($pdo);
        $failed = false;
        foreach ($steps as $step) {
            if (empty($step['ok'])) {
                $failed = true;
                break;
            }
        }
        if ($failed) {
            return $steps;
        }

        $shell = [
            'ShellActorMap::ensureSchema' => static fn () => ShellActorMap::ensureSchema($pdo),
            'ShellProposalWorkflow::ensureSchema' => static fn () => ShellProposalWorkflow::ensureSchema($pdo),
            'ShellFormSupport::ensureSchema' => static fn () => ShellFormSupport::ensureSchema($pdo),
            'RuntimeCache::markSchema' => static fn () => RuntimeCache::markSchema(RuntimeCache::SCHEMA_VERSION),
        ];
        foreach ($shell as $name => $fn) {
            $t0 = microtime(true);
            try {
                $fn();
                $steps[] = ['step' => $name, 'ok' => true, 'ms' => (int) ((microtime(true) - $t0) * 1000)];
            } catch (Throwable $e) {
                if (class_exists('RuntimeCache')) {
                    RuntimeCache::forgetSchema();
                }
                $steps[] = [
                    'step' => $name,
                    'ok' => false,
                    'ms' => (int) ((microtime(true) - $t0) * 1000),
                    'error' => $e->getMessage(),
                ];
                break;
            }
        }

        return $steps;
    }

    /**
     * @param list<array{step:string,ok:bool,ms:int,error?:string}> $steps
     */
    public static function stepsOk(array $steps): bool
    {
        if ($steps === []) {
            return false;
        }
        foreach ($steps as $step) {
            if (empty($step['ok'])) {
                return false;
            }
        }

        return self::isReady();
    }
}
