<?php
/**
 * Shared validation and idempotency for shell-originated domain form writes.
 * Every caller passes the mapped actor scope; the scope must match the bound service context.
 */
final class ShellFormSupport
{
    public static function ensureSchema(PDO $db): void
    {
        $db->exec("CREATE TABLE IF NOT EXISTS shell_form_writes (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            workspace_id INT NOT NULL,
            company_id INT NOT NULL,
            excel_user_id INT NOT NULL,
            operation VARCHAR(120) NOT NULL,
            idempotency_key VARCHAR(120) NOT NULL,
            payload_hash CHAR(64) NOT NULL,
            record_id BIGINT NULL,
            created_at DATETIME NOT NULL,
            UNIQUE KEY uniq_shell_form_write (workspace_id,company_id,excel_user_id,operation,idempotency_key)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public static function assertScope(int $wid, int $cid, int $uid, string $permission): void
    {
        if ($wid < 1 || $cid < 1 || $uid < 1 || Tenant::id() !== $wid || Tenant::actorId() !== $uid) {
            throw new RuntimeException('scope_required');
        }
        if (!Tenant::can($permission)) {
            throw new RuntimeException('permission_denied');
        }
        $st = pdo()->prepare('SELECT 1 FROM companies WHERE workspace_id=? AND id=? AND active=1 LIMIT 1');
        $st->execute([$wid, $cid]);
        if (!$st->fetchColumn()) {
            throw new RuntimeException('scope_required');
        }
    }

    public static function text($value, int $limit = 190, bool $required = false, string $label = ''): string
    {
        if (is_array($value) || is_object($value)) {
            throw new RuntimeException('مقدار متنی معتبر نیست.');
        }
        $value = trim((string) ($value ?? ''));
        if ($required && $value === '') {
            throw new RuntimeException(($label ?: 'فیلد').' الزامی است.');
        }
        if (mb_strlen($value, 'UTF-8') > $limit) {
            throw new RuntimeException(($label ?: 'متن').' بیش از حد طولانی است.');
        }

        return $value;
    }

    public static function number($value, float $min = 0, ?float $max = null, string $label = ''): float
    {
        if ($value === null || $value === '') {
            if ($min > 0) {
                throw new RuntimeException(($label ?: 'مقدار').' الزامی است.');
            }

            return 0.0;
        }
        $raw = Jalali::enDigits(str_replace([',', '٬'], '', (string) $value));
        if (!is_numeric($raw)) {
            throw new RuntimeException(($label ?: 'مقدار').' باید عدد باشد.');
        }
        $n = (float) $raw;
        if ($n < $min || ($max !== null && $n > $max)) {
            throw new RuntimeException(($label ?: 'مقدار').' خارج از بازه مجاز است.');
        }

        return $n;
    }

    public static function date($value, bool $required = false, string $label = ''): ?string
    {
        $raw = self::text($value, 40);
        if ($raw === '') {
            if ($required) {
                throw new RuntimeException(($label ?: 'تاریخ').' الزامی است.');
            }

            return null;
        }
        $raw = Jalali::enDigits($raw);
        // Date-only contract: reject time or timezone suffixes that would invite a calendar shift.
        if (preg_match('/[T\s:+Z]|[+-]\d{2}:?\d{2}$/i', $raw) || strlen($raw) > 10) {
            throw new RuntimeException(($label ?: 'تاریخ').' معتبر نیست.');
        }
        $parsed = AccountingRepository::date($raw);
        if (!$parsed || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $parsed, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            throw new RuntimeException(($label ?: 'تاریخ').' معتبر نیست.');
        }

        return $parsed;
    }

    public static function choice($value, array $allowed, string $default = '', string $label = ''): string
    {
        $v = self::text($value, 255);
        if ($v === '') {
            $v = $default;
        }
        if (!in_array($v, $allowed, true)) {
            throw new RuntimeException(($label ?: 'گزینه').' معتبر نیست.');
        }

        return $v;
    }

    public static function ref(string $table, $value, int $wid, int $cid, bool $required = false, string $label = ''): ?int
    {
        $id = (int) ($value ?? 0);
        if ($id < 1) {
            if ($required) {
                throw new RuntimeException(($label ?: 'مرجع').' الزامی است.');
            }

            return null;
        }
        if (!preg_match('/^[a-z0-9_]+$/', $table)) {
            throw new RuntimeException('invalid_reference');
        }
        $st = pdo()->prepare("SELECT 1 FROM `$table` WHERE id=? AND workspace_id=? AND company_id=? LIMIT 1");
        $st->execute([$id, $wid, $cid]);
        if (!$st->fetchColumn()) {
            throw new RuntimeException(($label ?: 'مرجع').' متعلق به شرکت فعال نیست.');
        }

        return $id;
    }

    /**
     * Normalize a field spec map. On update only submitted keys are returned.
     */
    public static function normalize(array $fields, array $input, int $wid, int $cid, bool $creating): array
    {
        $out = [];
        foreach ($fields as $name => [$kind, $label, $opt]) {
            $present = array_key_exists($name, $input);
            $required = !empty($opt['required']);
            if (!$present && !$creating) {
                continue;
            }
            $value = $input[$name] ?? ($opt['default'] ?? null);
            $out[$name] = match ($kind) {
                'text', 'textarea' => self::text($value, (int) ($opt['max'] ?? 190), $required, $label),
                'number' => self::number($value, (float) ($opt['min'] ?? 0), isset($opt['max']) ? (float) $opt['max'] : null, $label),
                'int' => (int) self::number($value, (float) ($opt['min'] ?? 0), isset($opt['max']) ? (float) $opt['max'] : null, $label),
                'date' => self::date($value, $required, $label),
                'choice' => self::choice($value, array_map('strval', array_keys($opt['options'])), (string) array_key_first($opt['options']), $label),
                'ref' => self::ref((string) $opt['table'], $value, $wid, $cid, $required, $label),
                default => throw new RuntimeException('unknown_field_kind'),
            };
        }

        return $out;
    }

    /**
     * Only registered cf_ columns that physically exist on the table.
     *
     * @param  array<string, mixed>  $values
     * @param  list<string>  $registered
     */
    public static function customColumns(string $table, array $values, array $registered): array
    {
        if (!$values) {
            return [];
        }
        $st = pdo()->prepare('SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?');
        $st->execute([$table]);
        $columns = $st->fetchAll(PDO::FETCH_COLUMN);
        $out = [];
        foreach ($values as $column => $value) {
            $column = (string) $column;
            if (!preg_match('/^cf_[a-z0-9_]+$/', $column) || !in_array($column, $registered, true) || !in_array($column, $columns, true)) {
                throw new RuntimeException('custom_field_not_registered');
            }
            if (is_array($value)) {
                $value = json_encode($value, JSON_UNESCAPED_UNICODE);
            } elseif (is_bool($value)) {
                $value = $value ? 1 : 0;
            } elseif ($value === '') {
                $value = null;
            }
            $out[$column] = $value;
        }

        return $out;
    }

    /**
     * Run a create once per idempotency key. A replay with the same payload returns the first record.
     */
    public static function once(int $wid, int $cid, int $uid, string $operation, string $key, array $payload, callable $create): int
    {
        $key = trim($key);
        if ($key === '' || !preg_match('/^[A-Za-z0-9_.:-]{8,120}$/', $key)) {
            throw new RuntimeException('idempotency_key_required');
        }
        ksort($payload);
        $hash = hash('sha256', json_encode($payload, JSON_UNESCAPED_UNICODE));
        $db = pdo();
        $lock = 'sfw_'.substr(hash('sha256', "$wid:$cid:$uid:$operation:$key"), 0, 40);
        $got = $db->prepare('SELECT GET_LOCK(?, 10)');
        $got->execute([$lock]);
        if ((int) $got->fetchColumn() !== 1) {
            throw new RuntimeException('write_in_progress');
        }
        try {
            $st = $db->prepare('SELECT id,payload_hash,record_id FROM shell_form_writes WHERE workspace_id=? AND company_id=? AND excel_user_id=? AND operation=? AND idempotency_key=?');
            $st->execute([$wid, $cid, $uid, $operation, $key]);
            $row = $st->fetch();
            if ($row) {
                if (!hash_equals((string) $row['payload_hash'], $hash)) {
                    throw new RuntimeException('idempotency_conflict');
                }
                if ((int) $row['record_id'] > 0) {
                    return (int) $row['record_id'];
                }
                throw new RuntimeException('write_outcome_unknown');
            }
            $db->prepare('INSERT INTO shell_form_writes (workspace_id,company_id,excel_user_id,operation,idempotency_key,payload_hash,created_at) VALUES (?,?,?,?,?,?,NOW())')
                ->execute([$wid, $cid, $uid, $operation, $key, $hash]);
            $slot = (int) $db->lastInsertId();
            try {
                $id = (int) $create();
            } catch (Throwable $e) {
                $db->prepare('DELETE FROM shell_form_writes WHERE id=?')->execute([$slot]);
                throw $e;
            }
            $db->prepare('UPDATE shell_form_writes SET record_id=? WHERE id=?')->execute([$id, $slot]);

            return $id;
        } finally {
            $db->prepare('SELECT RELEASE_LOCK(?)')->execute([$lock]);
        }
    }

    public static function transaction(callable $fn)
    {
        $db = pdo();
        $owns = !$db->inTransaction();
        if ($owns) {
            $db->beginTransaction();
        }
        try {
            $out = $fn($db);
            if ($owns) {
                $db->commit();
            }

            return $out;
        } catch (Throwable $e) {
            if ($owns && $db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    public static function insert(string $table, array $data): int
    {
        $cols = array_keys($data);
        $sql = "INSERT INTO `$table` (`".implode('`,`', $cols).'`,created_at,updated_at) VALUES ('.implode(',', array_fill(0, count($cols), '?')).',NOW(),NOW())';
        try {
            pdo()->prepare($sql)->execute(array_values($data));
        } catch (PDOException $e) {
            self::rethrow($e);
        }

        return (int) pdo()->lastInsertId();
    }

    public static function update(string $table, array $data, string $where, array $whereArgs): void
    {
        if (!$data) {
            return;
        }
        $sets = implode(',', array_map(fn ($c) => "`$c`=?", array_keys($data)));
        try {
            pdo()->prepare("UPDATE `$table` SET $sets,updated_at=NOW() WHERE $where")->execute([...array_values($data), ...$whereArgs]);
        } catch (PDOException $e) {
            self::rethrow($e);
        }
    }

    private static function rethrow(PDOException $e): never
    {
        if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
            throw new RuntimeException('رکوردی با همین کد یا نام در این شرکت وجود دارد.');
        }
        throw $e;
    }
}
