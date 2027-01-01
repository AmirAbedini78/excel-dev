<?php
/**
 * Validated write path for portal credentials, notes, phonebook, and the file library.
 * Mirrors index.php, V4/V5, and FileLibrary handlers. Secrets stay encrypted at rest.
 */
final class WorkbenchSuiteDomain
{
    public static function entities(): array
    {
        $t = static fn (string $label, int $max, bool $required = false) => ['text', $label, ['max' => $max, 'required' => $required]];
        $n = static fn (string $label, int $max = 4000) => ['textarea', $label, ['max' => $max]];
        $d = static fn (string $label, bool $required = false) => ['date', $label, $required ? ['required' => true] : []];
        $portals = [];
        try {
            foreach (pdo()->query('SELECT portal_key, title FROM portal_definitions WHERE active=1 ORDER BY sort_order, id') as $row) {
                $portals[(string) $row['portal_key']] = (string) $row['title'];
            }
        } catch (Throwable) {
            $portals = [];
        }

        return [
            'portal_credentials' => [
                'create' => 'systems.update',
                'update' => 'systems.update',
                'delete' => 'systems.update',
                'fields' => [
                    'portal_key' => ['choice', 'سامانه', ['required' => true, 'options' => $portals ?: ['my_tax' => 'سامانه مالیاتی']]],
                    'username' => $t('نام کاربری', 255),
                    'password' => ['password', 'رمز', ['max' => 500, 'help' => 'اگر خالی بماند رمز قبلی حفظ می‌شود.']],
                    'notes' => $n('توضیحات', 2000),
                ],
            ],
            'notes' => [
                'create' => 'notes.create',
                'update' => 'notes.update',
                'delete' => 'notes.delete',
                'fields' => [
                    'title' => $t('عنوان', 255),
                    'body' => $n('متن', 20000),
                    'priority' => ['choice', 'اولویت', ['options' => ['normal' => 'عادی', 'important' => 'مهم', 'urgent' => 'فوری'], 'default' => 'normal']],
                    'pinned' => ['choice', 'سنجاق', ['options' => ['0' => 'خیر', '1' => 'بله'], 'default' => '0']],
                    'due_date' => $d('سررسید'),
                ],
            ],
            'phonebook_entries' => [
                'create' => 'phonebook.create',
                'update' => 'phonebook.update',
                'delete' => 'phonebook.delete',
                'fields' => [
                    'person_name' => $t('نام', 190),
                    'person_title' => $t('سمت', 190),
                    'organization_name' => $t('سازمان', 190),
                    'contact_type' => ['choice', 'نوع تماس', ['options' => ['mobile' => 'موبایل', 'phone' => 'تلفن', 'other' => 'سایر'], 'default' => 'mobile']],
                    'phone_number' => $t('تلفن', 80, true),
                    'extension_no' => $t('داخلی', 40),
                    'contacted_date' => $d('تاریخ تماس'),
                    'followup_date' => $d('پیگیری'),
                    'followup_done' => ['choice', 'پیگیری انجام شد', ['options' => ['0' => 'خیر', '1' => 'بله'], 'default' => '0']],
                    'notes' => $n('توضیحات'),
                ],
            ],
            'library_files' => [
                'create' => 'files.upload',
                'update' => 'files.upload',
                'delete' => 'files.delete',
                'fields' => [
                    'title' => $t('عنوان', 255),
                    'folder' => $t('پوشه', 190),
                    'description' => $n('توضیح', 2000),
                ],
            ],
        ];
    }

    public static function spec(string $entity): array
    {
        return self::entities()[$entity] ?? throw new RuntimeException('بخش قابل ویرایش نیست.');
    }

    public static function save(string $entity, int $wid, int $cid, int $uid, array $input, ?int $id = null, string $key = ''): int
    {
        $spec = self::spec($entity);
        $permission = $id === null ? $spec['create'] : $spec['update'];
        if ($permission === null) {
            throw new RuntimeException('permission_denied');
        }
        ShellFormSupport::assertScope($wid, $cid, $uid, $permission);

        return match ($entity) {
            'portal_credentials' => self::savePortal($wid, $cid, $uid, $input, $id, $key),
            'notes' => self::saveNote($wid, $cid, $uid, $input, $id, $key),
            'phonebook_entries' => self::savePhonebook($wid, $cid, $uid, $input, $id, $key),
            'library_files' => self::saveLibrary($wid, $cid, $uid, $input, $id, $key),
            default => throw new RuntimeException('بخش قابل ویرایش نیست.'),
        };
    }

    public static function delete(string $entity, int $wid, int $cid, int $uid, int $id): void
    {
        $permission = self::spec($entity)['delete'] ?? throw new RuntimeException('permission_denied');
        ShellFormSupport::assertScope($wid, $cid, $uid, $permission);
        match ($entity) {
            'portal_credentials' => self::deletePortal($wid, $cid, $id),
            'notes' => self::deleteNote($wid, $id),
            'phonebook_entries' => self::deletePhonebook($wid, $cid, $id),
            'library_files' => self::deleteLibrary($wid, $id),
            default => throw new RuntimeException('بخش قابل ویرایش نیست.'),
        };
    }

    public static function revealPortalPassword(int $wid, int $cid, int $uid, int $id): string
    {
        ShellFormSupport::assertScope($wid, $cid, $uid, 'systems.view');
        if (! Tenant::can('systems.secrets') && ! Tenant::can('systems.view')) {
            throw new RuntimeException('permission_denied');
        }
        $row = self::portalRow($wid, $cid, $id);
        $plain = decrypt_value((string) ($row['password_enc'] ?? ''));

        return $plain;
    }

    public static function uploadLibrary(int $wid, int $cid, int $uid, array $file, array $meta = [], string $key = ''): int
    {
        ShellFormSupport::assertScope($wid, $cid, $uid, 'files.upload');
        $payload = [
            'name' => (string) ($file['name'] ?? ''),
            'size' => (int) ($file['size'] ?? 0),
            'title' => (string) ($meta['title'] ?? ''),
            'folder' => (string) ($meta['folder'] ?? ''),
        ];

        return ShellFormSupport::once($wid, $cid, $uid, 'legacy.library_files', $key !== '' ? $key : ('lib-'.bin2hex(random_bytes(8))), $payload, function () use ($file, $meta) {
            $stored = FileLibrary::storeLocal(
                (string) ($file['tmp_name'] ?? ''),
                (string) ($file['name'] ?? ''),
                (int) ($file['size'] ?? 0)
            );
            $id = (int) ($stored['id'] ?? 0);
            if ($id < 1) {
                throw new RuntimeException('ذخیره فایل انجام نشد.');
            }
            $title = ShellFormSupport::text($meta['title'] ?? ($stored['title'] ?? ''), 255);
            $folder = ShellFormSupport::text($meta['folder'] ?? '', 190);
            $description = ShellFormSupport::text($meta['description'] ?? '', 2000);
            if ($title !== '' || $folder !== '' || $description !== '') {
                pdo()->prepare('UPDATE library_files SET title=?, folder=?, description=?, updated_at=NOW() WHERE id=? AND workspace_id=?')
                    ->execute([$title !== '' ? $title : ($stored['title'] ?? ''), $folder !== '' ? $folder : null, $description !== '' ? $description : null, $id, Tenant::id()]);
            }

            return $id;
        });
    }

    private static function savePortal(int $wid, int $cid, int $uid, array $input, ?int $id, string $key): int
    {
        $spec = self::spec('portal_credentials');
        $creating = $id === null;
        $data = self::normalize($spec['fields'], $input, $creating);
        $password = array_key_exists('password', $input) ? (string) $input['password'] : '';
        if (mb_strlen($password, 'UTF-8') > 500) {
            throw new RuntimeException('رمز بیش از حد طولانی است.');
        }

        if ($creating) {
            $portalKey = (string) ($data['portal_key'] ?? '');
            self::assertPortal($portalKey);
            $username = (string) ($data['username'] ?? '');
            $existing = self::portalByKey($wid, $cid, $portalKey);
            if (! $existing && $username === '' && $password === '') {
                throw new RuntimeException('نام کاربری یا رمز را وارد کنید.');
            }
            $payload = ['portal_key' => $portalKey, 'username' => $username, 'notes' => (string) ($data['notes'] ?? ''), 'password_set' => $password !== ''];

            return ShellFormSupport::once($wid, $cid, $uid, 'legacy.portal_credentials', $key, $payload, function () use ($wid, $cid, $portalKey, $username, $password, $data, $existing) {
                $enc = $password !== '' ? encrypt_value($password) : (string) ($existing['password_enc'] ?? '');
                $notes = (string) ($data['notes'] ?? '');
                if ($existing) {
                    pdo()->prepare('UPDATE portal_credentials SET username=?, password_enc=?, notes=?, updated_at=NOW() WHERE id=? AND workspace_id=? AND company_id=?')
                        ->execute([$username, $enc, $notes, (int) $existing['id'], $wid, $cid]);
                    $id = (int) $existing['id'];
                } else {
                    pdo()->prepare('INSERT INTO portal_credentials (workspace_id, company_id, portal_key, username, password_enc, notes, created_at, updated_at) VALUES (?,?,?,?,?,?,NOW(),NOW())')
                        ->execute([$wid, $cid, $portalKey, $username, $enc, $notes]);
                    $id = (int) pdo()->lastInsertId();
                }
                Audit::log('portal.save', 'portal_credentials', $id, 'ذخیره دسترسی سامانه‌ها', null, ['portal_key' => $portalKey, 'username' => $username]);

                return $id;
            });
        }

        $current = self::portalRow($wid, $cid, $id);
        $username = array_key_exists('username', $data) ? (string) $data['username'] : (string) ($current['username'] ?? '');
        $notes = array_key_exists('notes', $data) ? (string) $data['notes'] : (string) ($current['notes'] ?? '');
        $enc = $password !== '' ? encrypt_value($password) : (string) ($current['password_enc'] ?? '');
        pdo()->prepare('UPDATE portal_credentials SET username=?, password_enc=?, notes=?, updated_at=NOW() WHERE id=? AND workspace_id=? AND company_id=?')
            ->execute([$username, $enc, $notes, $id, $wid, $cid]);
        Audit::log('portal.save', 'portal_credentials', $id, 'ذخیره دسترسی سامانه‌ها', ['username' => $current['username'] ?? ''], ['username' => $username]);

        return $id;
    }

    private static function saveNote(int $wid, int $cid, int $uid, array $input, ?int $id, string $key): int
    {
        $creating = $id === null;
        $data = self::normalize(self::spec('notes')['fields'], $input, $creating);
        $title = (string) ($data['title'] ?? '');
        $body = (string) ($data['body'] ?? '');
        if ($creating && $title === '' && $body === '') {
            throw new RuntimeException('عنوان یا متن نوت را وارد کنید.');
        }
        if (! $creating && (array_key_exists('title', $data) || array_key_exists('body', $data))) {
            $current = self::noteRow($wid, (int) $id);
            $title = array_key_exists('title', $data) ? $title : (string) ($current['title'] ?? '');
            $body = array_key_exists('body', $data) ? $body : (string) ($current['body'] ?? '');
            if ($title === '' && $body === '') {
                throw new RuntimeException('عنوان یا متن نوت را وارد کنید.');
            }
        }
        $priority = (string) ($data['priority'] ?? 'normal');
        $pinned = self::flag($data['pinned'] ?? $input['pinned'] ?? 0);
        $due = $data['due_date'] ?? null;

        if ($creating) {
            $payload = ['title' => $title, 'body' => $body, 'priority' => $priority, 'pinned' => $pinned, 'due_date' => $due];

            return ShellFormSupport::once($wid, $cid, $uid, 'legacy.notes', $key, $payload, function () use ($wid, $uid, $title, $body, $priority, $pinned, $due, $input) {
                pdo()->prepare('INSERT INTO notes (workspace_id, user_id, title, body, pinned, priority, due_date, is_completed, created_at, updated_at) VALUES (?,?,?,?,?,?,?,0,NOW(),NOW())')
                    ->execute([$wid, $uid, $title, $body, $pinned, $priority, $due]);
                $id = (int) pdo()->lastInsertId();
                self::maybeAttach('notes', $id, $input);
                Audit::log('note.create', 'notes', $id, 'ایجاد نوت / کار');
                RuntimeCache::clearWorkspace($wid);

                return $id;
            });
        }

        $current = self::noteRow($wid, $id);
        $title = array_key_exists('title', $data) ? (string) $data['title'] : (string) ($current['title'] ?? '');
        $body = array_key_exists('body', $data) ? (string) $data['body'] : (string) ($current['body'] ?? '');
        $priority = array_key_exists('priority', $data) ? (string) $data['priority'] : (string) ($current['priority'] ?? 'normal');
        $pinned = array_key_exists('pinned', $data) || array_key_exists('pinned', $input) ? self::flag($data['pinned'] ?? $input['pinned'] ?? 0) : (int) ($current['pinned'] ?? 0);
        $due = array_key_exists('due_date', $data) ? $data['due_date'] : ($current['due_date'] ?? null);
        pdo()->prepare('UPDATE notes SET title=?, body=?, pinned=?, priority=?, due_date=?, updated_at=NOW() WHERE id=? AND workspace_id=?')
            ->execute([$title, $body, $pinned, $priority, $due, $id, $wid]);
        self::maybeAttach('notes', $id, $input);
        Audit::log('note.update', 'notes', $id, 'ویرایش نوت', $current, ['title' => $title, 'priority' => $priority]);
        RuntimeCache::clearWorkspace($wid);

        return $id;
    }

    private static function savePhonebook(int $wid, int $cid, int $uid, array $input, ?int $id, string $key): int
    {
        $creating = $id === null;
        $data = self::normalize(self::spec('phonebook_entries')['fields'], $input, $creating);
        if ($creating) {
            $phone = (string) ($data['phone_number'] ?? '');
            if ($phone === '') {
                throw new RuntimeException('شماره تماس الزامی است.');
            }
            $row = [
                'person_name' => (string) ($data['person_name'] ?? ''),
                'person_title' => (string) ($data['person_title'] ?? ''),
                'organization_name' => (string) ($data['organization_name'] ?? ''),
                'contact_type' => (string) ($data['contact_type'] ?? 'mobile'),
                'phone_number' => $phone,
                'extension_no' => (string) ($data['extension_no'] ?? ''),
                'contacted_date' => $data['contacted_date'] ?? date('Y-m-d'),
                'followup_date' => $data['followup_date'] ?? null,
                'followup_done' => self::flag($data['followup_done'] ?? 0),
                'notes' => (string) ($data['notes'] ?? ''),
            ];

            return ShellFormSupport::once($wid, $cid, $uid, 'legacy.phonebook_entries', $key, $row, function () use ($wid, $cid, $uid, $row, $input) {
                pdo()->prepare('INSERT INTO phonebook_entries (workspace_id, client_company_id, person_name, person_title, organization_name, contact_type, phone_number, extension_no, contacted_date, followup_date, followup_done, notes, created_by, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,NOW(),NOW())')
                    ->execute([$wid, $cid, $row['person_name'], $row['person_title'], $row['organization_name'], $row['contact_type'], $row['phone_number'], $row['extension_no'], $row['contacted_date'] ?: date('Y-m-d'), $row['followup_date'], $row['followup_done'], $row['notes'], $uid]);
                $id = (int) pdo()->lastInsertId();
                self::maybeAttach('phonebook_entries', $id, $input);
                Audit::log('phonebook.create', 'phonebook_entries', $id, 'ثبت تماس / پیگیری');
                RuntimeCache::clearWorkspace($wid);

                return $id;
            });
        }

        $current = self::phoneRow($wid, $cid, $id);
        $merged = [];
        foreach (['person_name', 'person_title', 'organization_name', 'contact_type', 'phone_number', 'extension_no', 'contacted_date', 'followup_date', 'notes'] as $col) {
            $merged[$col] = array_key_exists($col, $data) ? $data[$col] : ($current[$col] ?? null);
        }
        $merged['followup_done'] = array_key_exists('followup_done', $data) || array_key_exists('followup_done', $input)
            ? self::flag($data['followup_done'] ?? $input['followup_done'] ?? 0)
            : (int) ($current['followup_done'] ?? 0);
        if (trim((string) $merged['phone_number']) === '') {
            throw new RuntimeException('شماره تماس الزامی است.');
        }
        pdo()->prepare('UPDATE phonebook_entries SET person_name=?, person_title=?, organization_name=?, contact_type=?, phone_number=?, extension_no=?, contacted_date=?, followup_date=?, followup_done=?, notes=?, updated_at=NOW() WHERE id=? AND workspace_id=? AND client_company_id=?')
            ->execute([$merged['person_name'], $merged['person_title'], $merged['organization_name'], $merged['contact_type'], $merged['phone_number'], $merged['extension_no'], $merged['contacted_date'], $merged['followup_date'], $merged['followup_done'], $merged['notes'], $id, $wid, $cid]);
        self::maybeAttach('phonebook_entries', $id, $input);
        Audit::log('phonebook.update', 'phonebook_entries', $id, 'ویرایش تماس', $current, ['phone' => $merged['phone_number']]);
        RuntimeCache::clearWorkspace($wid);

        return $id;
    }

    private static function saveLibrary(int $wid, int $cid, int $uid, array $input, ?int $id, string $key): int
    {
        if ($id === null) {
            if (! empty($input['tmp_name']) || ! empty($input['local_path'])) {
                return self::uploadLibrary($wid, $cid, $uid, [
                    'tmp_name' => (string) ($input['tmp_name'] ?? $input['local_path']),
                    'name' => (string) ($input['original_name'] ?? $input['name'] ?? 'file.txt'),
                    'size' => (int) ($input['size'] ?? (is_file((string) ($input['tmp_name'] ?? $input['local_path'] ?? '')) ? filesize((string) ($input['tmp_name'] ?? $input['local_path'])) : 0)),
                ], $input, $key);
            }
            throw new RuntimeException('برای بارگذاری کتابخانه فایل را انتخاب کنید.');
        }
        $current = self::libraryRow($wid, $id);
        $data = self::normalize(self::spec('library_files')['fields'], $input, false);
        $title = array_key_exists('title', $data) ? (string) $data['title'] : (string) ($current['title'] ?? '');
        $folder = array_key_exists('folder', $data) ? (string) $data['folder'] : (string) ($current['folder'] ?? '');
        $description = array_key_exists('description', $data) ? (string) $data['description'] : (string) ($current['description'] ?? '');
        pdo()->prepare("UPDATE library_files SET title=?, folder=?, description=?, updated_at=NOW() WHERE id=? AND workspace_id=? AND status='active'")
            ->execute([$title, $folder !== '' ? $folder : null, $description !== '' ? $description : null, $id, $wid]);

        return $id;
    }

    private static function deletePortal(int $wid, int $cid, int $id): void
    {
        self::portalRow($wid, $cid, $id);
        $st = pdo()->prepare('DELETE FROM portal_credentials WHERE id=? AND workspace_id=? AND company_id=?');
        $st->execute([$id, $wid, $cid]);
        if ($st->rowCount() !== 1) {
            throw new RuntimeException('record_not_in_scope');
        }
        Audit::log('portal.delete', 'portal_credentials', $id, 'پاک‌کردن دسترسی سامانه‌ها');
    }

    private static function deleteNote(int $wid, int $id): void
    {
        self::noteRow($wid, $id);
        pdo()->prepare('DELETE FROM notes WHERE id=? AND workspace_id=?')->execute([$id, $wid]);
        pdo()->prepare("DELETE FROM file_attachments WHERE workspace_id=? AND entity_key='notes' AND record_id=?")->execute([$wid, $id]);
        Audit::log('note.delete', 'notes', $id, 'حذف نوت');
        RuntimeCache::clearWorkspace($wid);
    }

    private static function deletePhonebook(int $wid, int $cid, int $id): void
    {
        self::phoneRow($wid, $cid, $id);
        $st = pdo()->prepare('DELETE FROM phonebook_entries WHERE id=? AND workspace_id=? AND client_company_id=?');
        $st->execute([$id, $wid, $cid]);
        if ($st->rowCount() !== 1) {
            throw new RuntimeException('record_not_in_scope');
        }
        pdo()->prepare("DELETE FROM file_attachments WHERE workspace_id=? AND entity_key='phonebook_entries' AND record_id=?")->execute([$wid, $id]);
        Audit::log('phonebook.delete', 'phonebook_entries', $id, 'حذف تماس');
        RuntimeCache::clearWorkspace($wid);
    }

    private static function deleteLibrary(int $wid, int $id): void
    {
        self::libraryRow($wid, $id);
        FileLibrary::delete($id);
    }

    private static function portalRow(int $wid, int $cid, int $id): array
    {
        $st = pdo()->prepare('SELECT * FROM portal_credentials WHERE id=? AND workspace_id=? AND company_id=? LIMIT 1');
        $st->execute([$id, $wid, $cid]);

        return $st->fetch() ?: throw new RuntimeException('record_not_in_scope');
    }

    private static function portalByKey(int $wid, int $cid, string $key): ?array
    {
        $st = pdo()->prepare('SELECT * FROM portal_credentials WHERE workspace_id=? AND company_id=? AND portal_key=? LIMIT 1');
        $st->execute([$wid, $cid, $key]);
        $row = $st->fetch();

        return $row ?: null;
    }

    private static function noteRow(int $wid, int $id): array
    {
        $st = pdo()->prepare('SELECT * FROM notes WHERE id=? AND workspace_id=? LIMIT 1');
        $st->execute([$id, $wid]);

        return $st->fetch() ?: throw new RuntimeException('record_not_in_scope');
    }

    private static function phoneRow(int $wid, int $cid, int $id): array
    {
        $st = pdo()->prepare('SELECT * FROM phonebook_entries WHERE id=? AND workspace_id=? AND client_company_id=? LIMIT 1');
        $st->execute([$id, $wid, $cid]);

        return $st->fetch() ?: throw new RuntimeException('record_not_in_scope');
    }

    private static function libraryRow(int $wid, int $id): array
    {
        $st = pdo()->prepare("SELECT * FROM library_files WHERE id=? AND workspace_id=? AND status='active' LIMIT 1");
        $st->execute([$id, $wid]);

        return $st->fetch() ?: throw new RuntimeException('record_not_in_scope');
    }

    private static function assertPortal(string $key): void
    {
        $st = pdo()->prepare('SELECT 1 FROM portal_definitions WHERE portal_key=? AND active=1 LIMIT 1');
        $st->execute([$key]);
        if (! $st->fetchColumn()) {
            throw new RuntimeException('سامانه نامعتبر است.');
        }
    }

    /** @param  array<string, mixed>  $input */
    private static function maybeAttach(string $entity, int $id, array $input): void
    {
        $ids = $input['attachment_file_ids'] ?? [];
        if (! is_array($ids)) {
            $ids = [$ids];
        }
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if ($ids && Tenant::can('files.attach')) {
            FileLibrary::attach($entity, $id, $ids);
        }
    }

    private static function flag($value): int
    {
        if (is_bool($value)) {
            return $value ? 1 : 0;
        }
        $raw = strtolower(trim((string) $value));

        return in_array($raw, ['1', 'true', 'yes', 'on', 'بله'], true) ? 1 : 0;
    }

    /**
     * @param  array<string, array>  $fields
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private static function normalize(array $fields, array $input, bool $creating): array
    {
        $out = [];
        foreach ($fields as $name => [$kind, $label, $opt]) {
            if ($kind === 'password') {
                continue;
            }
            $present = array_key_exists($name, $input);
            if (! $present && ! $creating) {
                continue;
            }
            $value = $input[$name] ?? ($opt['default'] ?? null);
            if ($kind === 'choice' && in_array($name, ['pinned', 'followup_done'], true)) {
                $out[$name] = (string) self::flag($value);

                continue;
            }
            $out[$name] = match ($kind) {
                'text', 'textarea' => ShellFormSupport::text($value, (int) ($opt['max'] ?? 190), ! empty($opt['required']), $label),
                'date' => ShellFormSupport::date($value, ! empty($opt['required']), $label),
                'choice' => ShellFormSupport::choice($value, array_map('strval', array_keys($opt['options'] ?? [])), (string) ($opt['default'] ?? array_key_first($opt['options'] ?? ['' => ''])), $label),
                default => throw new RuntimeException('unknown_field_kind'),
            };
        }

        return $out;
    }
}
