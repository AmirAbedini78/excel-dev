<?php
/**
 * Single dispatcher for native shell form writes and record actions.
 * Each family delegates to its owning domain service after scope, permission and module checks.
 */
final class ShellFormDomain
{
    public const DRAFT_MODULES = [
        'sales' => 'finance', 'purchase' => 'finance', 'voucher' => 'finance',
        'ar_receipt' => 'finance', 'ap_payment' => 'finance',
        'bom' => 'production', 'plan' => 'production', 'mf_order' => 'production',
        'industrial_bom' => 'finance', 'industrial_order' => 'finance',
        'trade_case' => 'trade', 'trade_shipment' => 'trade', 'trade_cost' => 'trade', 'trade_milestone' => 'trade',
        'workflow' => 'workflows',
        'crm_opportunity' => 'crm', 'crm_activity' => 'crm', 'crm_contact' => 'crm',
        'master_proposal' => 'ai',
    ];

    public const UNAVAILABLE_ENTERPRISE = [];

    public static function module(string $family, string $entity): string
    {
        return match ($family) {
            'master', 'profile', 'treasury' => 'finance',
            'draft' => self::DRAFT_MODULES[$entity] ?? throw new RuntimeException('shell_draft_not_allowed'),
            'workbench', 'legacy_field', 'legacy' => 'core_workbench',
            'suite' => ErpSuiteDomain::spec($entity)['module'],
            'enterprise' => 'enterprise_'.EnterpriseDomain::groupFor($entity),
            default => throw new RuntimeException('unknown_family'),
        };
    }

    public static function permission(string $family, string $entity, string $verb): ?string
    {
        return match ($family) {
            'master' => $verb === 'delete' && !empty(MasterDataDomain::formEntities()[$entity]['no_archive']) ? null : 'accounting.master.manage',
            'profile' => $verb === 'delete' ? null : 'accounting.master.manage',
            'treasury' => $verb === 'create' && $entity === 'cash_accounts' ? 'accounting.treasury.manage' : null,
            'draft' => (
                $verb === 'create'
                || ($verb === 'delete' && in_array($entity, ['sales', 'purchase', 'voucher'], true))
                || ($verb === 'update' && $entity === 'voucher')
            ) ? (ShellDraftDomain::PERMISSIONS[$entity] ?? null) : null,
            'workbench' => WorkbenchDomain::spec($entity)[$verb] ?? null,
            'legacy' => WorkbenchSuiteDomain::spec($entity)[$verb] ?? null,
            'legacy_field' => 'custom_fields.manage',
            'suite' => ErpSuiteDomain::spec($entity)['module'].'.manage',
            'enterprise' => in_array($entity, self::UNAVAILABLE_ENTERPRISE, true) ? null : EnterpriseDomain::permission(EnterpriseDomain::groupFor($entity), 'manage'),
            default => null,
        };
    }

    public static function save(string $family, string $entity, int $wid, int $cid, int $uid, array $input, ?int $id, string $key, array $custom = [], array $registered = [], array $extra = [], int $revision = 0): int
    {
        $permission = self::permission($family, $entity, $id === null ? 'create' : 'update') ?? throw new RuntimeException('permission_denied');
        self::guard($family, $entity, $wid, $cid, $uid, $permission);
        if ($custom && $family !== 'master') {
            throw new RuntimeException('custom_field_not_registered');
        }

        return match ($family) {
            'master' => MasterDataDomain::saveForm($entity, $wid, $cid, $uid, $input, $id, $key, $custom, $registered),
            'profile' => self::saveProfile($wid, $cid, $uid, $input, $id, $key),
            'treasury' => self::saveTreasury($entity, $wid, $cid, $uid, $input, $id, $key),
            'draft' => $id === null
                ? ShellDraftDomain::create($entity, $wid, $cid, $uid, $input, $key)
                : ShellDraftDomain::update($entity, $wid, $cid, $uid, $id, $input),
            'workbench' => WorkbenchDomain::save($entity, $wid, $cid, $uid, $input, $id, $key, $extra),
            'legacy' => WorkbenchSuiteDomain::save($entity, $wid, $cid, $uid, $input, $id, $key),
            'legacy_field' => WorkbenchDomain::saveLegacyField($wid, $cid, $uid, $input, $id, $key),
            'suite' => self::saveSuite($entity, $wid, $cid, $uid, $input, $id, $key),
            'enterprise' => self::saveEnterprise($entity, $wid, $cid, $uid, $input, $id, $key, $revision),
        };
    }

    public static function delete(string $family, string $entity, int $wid, int $cid, int $uid, int $id, int $revision = 0): void
    {
        $permission = self::permission($family, $entity, 'delete') ?? throw new RuntimeException('permission_denied');
        self::guard($family, $entity, $wid, $cid, $uid, $permission);
        match ($family) {
            'master' => MasterDataDomain::archiveForm($entity, $wid, $cid, $uid, $id),
            'draft' => ShellDraftDomain::delete($entity, $wid, $cid, $uid, $id),
            'workbench' => WorkbenchDomain::delete($entity, $wid, $cid, $uid, $id),
            'legacy' => WorkbenchSuiteDomain::delete($entity, $wid, $cid, $uid, $id),
            'legacy_field' => WorkbenchDomain::archiveLegacyField($wid, $cid, $uid, $id),
            'suite' => ErpSuiteDomain::archive($entity, $wid, $cid, $id),
            'enterprise' => EnterpriseDomain::archive($entity, $wid, $cid, $uid, $id, $revision),
            default => throw new RuntimeException('permission_denied'),
        };
    }

    public static function action(string $action, string $entity, int $wid, int $cid, int $uid, int $id, array $input): array
    {
        if ($action === 'posting.propose') {
            if (!in_array($entity, ShellProposalWorkflow::SHELL_EXECUTE_TOOLS, true) || !ShellPostingDomain::has($entity)) {
                throw new RuntimeException('invalid_action');
            }

            return ['id' => ShellPostingDomain::propose($entity, $wid, $cid, $uid, $id, $input)];
        }
        [$module, $permission] = match ($action) {
            'sales.invoice_draft' => ['finance', 'accounting.sales.manage'],
            'treasury.cash_gl' => ['finance', 'accounting.settings.manage'],
            'treasury.cash_gl_company' => ['finance', 'accounting.settings.manage'],
            'treasury.ar_map' => ['finance', 'accounting.settings.manage'],
            'treasury.ap_map' => ['finance', 'accounting.settings.manage'],
            'treasury.ar_receipt_confirm' => ['finance', 'accounting.treasury.manage'],
            'treasury.ap_payment_confirm' => ['finance', 'accounting.treasury.manage'],
            'crm.complete', 'crm.move' => ['crm', 'crm.manage'],
            'trade.clearance' => ['trade', 'trade.manage'],
            'workflow.step', 'workflow.activate', 'workflow.retire', 'workflow.open' => ['workflows', 'workflow.manage'],
            'workflow.decide' => ['workflows', ($input['decision'] ?? '') === 'cancel' ? 'workflow.manage' : 'workflow.approve'],
            'suite.review' => [ErpSuiteDomain::spec($entity)['module'], ErpSuiteDomain::spec($entity)['module'].'.approve'],
            'suite.convert' => ['pos', 'pos.manage'],
            'enterprise.transition' => ['enterprise_'.EnterpriseDomain::groupFor($entity), EnterpriseDomain::permission(EnterpriseDomain::groupFor($entity), in_array($input['target'] ?? '', ['approved', 'rejected'], true) ? 'approve' : 'manage')],
            'enterprise.purchase' => ['enterprise_commerce', 'enterprise.commerce.manage'],
            'p2p.policy' => ['finance', 'accounting.purchase.manage'],
            default => throw new RuntimeException('invalid_action'),
        };
        ShellFormSupport::assertScope($wid, $cid, $uid, $permission);
        self::assertModule($module, $wid);

        switch ($action) {
            case 'sales.invoice_draft':
                return ShellPostingDomain::draftInvoiceFromDelivery($wid, $cid, $uid, $id);
            case 'treasury.cash_gl':
                ArSettlementDomain::setCashAccountGl($wid, $cid, $uid, $id, ShellFormSupport::ref('acc_accounts', $input['gl_account_id'] ?? 0, $wid, $cid, true, 'حساب معین'));
                break;
            case 'treasury.cash_gl_company':
                ArSettlementDomain::setCashGlMap($wid, $cid, $uid, ShellFormSupport::ref('acc_accounts', $input['cash_gl_account_id'] ?? 0, $wid, $cid, true, 'حساب نقد/بانک دفتر کل'));
                break;
            case 'treasury.ar_map':
                ShellFormSupport::ref('acc_accounts', $id, $wid, $cid, true, 'حساب');
                AccountingPostingDomain::setCompanyMap($wid, $cid, $uid, $input);
                break;
            case 'treasury.ap_map':
                ShellFormSupport::ref('acc_accounts', $id, $wid, $cid, true, 'حساب');
                ApPostingDomain::setCompanyMap($wid, $cid, $uid, $input);
                break;
            case 'treasury.ar_receipt_confirm':
                return ArSettlementDomain::approveReceipt($wid, $cid, $uid, $id);
            case 'treasury.ap_payment_confirm':
                return ApSettlementDomain::approvePayment($wid, $cid, $uid, $id);
            case 'trade.clearance':
                TradeDomain::updateClearance($wid, $cid, $uid, [
                    'trade_case_id' => $id,
                    'customs_declaration_no' => $input['customs_declaration_no'] ?? '',
                    'customs_office' => $input['customs_office'] ?? '',
                    'clearance_status' => $input['clearance_status'] ?? '',
                    'customs_entry_date' => $input['customs_entry_date'] ?? '',
                    'customs_release_date' => $input['customs_release_date'] ?? '',
                ]);
                break;
            case 'crm.complete':
                CrmDomain::completeActivity($wid, $cid, $uid, $id);
                break;
            case 'crm.move':
                CrmDomain::moveOpportunity($wid, $cid, $id, (string) ($input['stage'] ?? ''));
                break;
            case 'workflow.step':
                WorkflowDomain::addStep($wid, $cid, $id, [
                    'title' => $input['title'] ?? '',
                    'due_hours' => (int) ($input['due_hours'] ?? 72),
                    'assignee_user_id' => (string) ($input['assignee_user_id'] ?? ''),
                    'requires_note' => !empty($input['requires_note']),
                ]);
                break;
            case 'workflow.activate':
            case 'workflow.retire':
                WorkflowDomain::setDefinitionStatus($wid, $cid, $id, $action === 'workflow.activate' ? 'active' : 'retired');
                break;
            case 'workflow.open':
                $caseId = WorkflowDomain::createCase($wid, $cid, $uid, [
                    'definition_id' => $id,
                    'code' => $input['code'] ?? '',
                    'title' => $input['title'] ?? '',
                    'description' => $input['description'] ?? '',
                ]);

                return ['id' => $caseId];
            case 'workflow.decide':
                return WorkflowDomain::decide($wid, $cid, $uid, $id, (int) ($input['revision'] ?? 0), (string) ($input['decision'] ?? ''), (string) ($input['note'] ?? ''), bin2hex(random_bytes(16)));
            case 'suite.review':
                ErpSuiteDomain::review($entity, $wid, $cid, $id, (string) ($input['decision'] ?? ''));
                break;
            case 'suite.convert':
                if (!Tenant::can('accounting.sales.manage')) {
                    throw new RuntimeException('permission_denied');
                }

                return ErpSuiteDomain::convertCartToSalesDraft($wid, $cid, $id, $uid);
            case 'enterprise.transition':
                EnterpriseDomain::transition($entity, $wid, $cid, $uid, $id, (int) ($input['revision'] ?? 0), (string) ($input['target'] ?? ''), (string) ($input['note'] ?? ''));
                break;
            case 'enterprise.purchase':
                return EnterpriseDomain::createPurchaseDraft($wid, $cid, $uid, $id);
            case 'p2p.policy':
                if ($id !== $cid) {
                    throw new RuntimeException('record_not_in_scope');
                }
                PurchaseMatchingDomain::setCompanyPolicy(
                    $wid,
                    $cid,
                    $uid,
                    !empty($input['enforce_goods_match']),
                    !empty($input['allow_service_manual'])
                );
                break;
        }

        return ['id' => $id];
    }

    private static function guard(string $family, string $entity, int $wid, int $cid, int $uid, string $permission): void
    {
        ShellFormSupport::assertScope($wid, $cid, $uid, $permission);
        self::assertModule(self::module($family, $entity), $wid);
    }

    private static function assertModule(string $module, int $wid): void
    {
        if (!ModuleRegistry::enabled($module, $wid)) {
            $title = ModuleRegistry::definitions()[$module]['title'] ?? $module;
            throw new RuntimeException('ماژول «'.$title.'» در این فضای کاری غیرفعال است.');
        }
    }

    private static function saveTreasury(string $entity, int $wid, int $cid, int $uid, array $input, ?int $id, string $key): int
    {
        if ($entity !== 'cash_accounts' || $id !== null) {
            throw new RuntimeException('permission_denied');
        }

        return ShellFormSupport::once($wid, $cid, $uid, 'treasury.cash_accounts', $key, $input, static fn () => TreasuryCashDomain::create($wid, $cid, $uid, $input));
    }

    private static function saveProfile(int $wid, int $cid, int $uid, array $input, ?int $id, string $key): int
    {
        if ($id !== null) {
            $st = pdo()->prepare('SELECT id FROM acc_company_profiles WHERE id=? AND workspace_id=? AND company_id=? LIMIT 1');
            $st->execute([$id, $wid, $cid]);
            if (!(int) $st->fetchColumn()) {
                throw new RuntimeException('record_not_in_scope');
            }

            return (int) CompanyProfileDomain::save($wid, $cid, $uid, $input, true)['id'];
        }

        return ShellFormSupport::once($wid, $cid, $uid, 'profile.company_profile', $key, $input, static fn () => (int) CompanyProfileDomain::save($wid, $cid, $uid, $input, true)['id']);
    }

    private static function saveSuite(string $entity, int $wid, int $cid, int $uid, array $input, ?int $id, string $key): int
    {
        $spec = ErpSuiteDomain::spec($entity);
        if (!empty($spec['canonical'])) {
            throw new RuntimeException('permission_denied');
        }
        $current = $id ? (ErpSuiteDomain::find($entity, $wid, $cid, $id) ?? throw new RuntimeException('record_not_in_scope')) : [];
        $data = self::typed($spec['fields'], $input, $current);
        if ($id) {
            return ErpSuiteDomain::save($entity, $wid, $cid, $uid, $data, $id);
        }

        return ShellFormSupport::once($wid, $cid, $uid, 'suite.'.$entity, $key, $data, static fn () => ErpSuiteDomain::save($entity, $wid, $cid, $uid, $data));
    }

    private static function saveEnterprise(string $entity, int $wid, int $cid, int $uid, array $input, ?int $id, string $key, int $revision): int
    {
        $spec = EnterpriseDomain::spec($entity);
        $current = $id ? (EnterpriseDomain::find($entity, $wid, $cid, $id) ?? throw new RuntimeException('record_not_in_scope')) : [];
        $fields = ['code' => ['type' => 'text'], 'title' => ['type' => 'text']] + $spec['fields'];
        $data = self::typed($fields, $input, $current);
        if ($id) {
            return EnterpriseDomain::save($entity, $wid, $cid, $uid, $data + ['id' => $id], $id, $revision);
        }

        return ShellFormSupport::once($wid, $cid, $uid, 'enterprise.'.$entity, $key, $data, static fn () => EnterpriseDomain::save($entity, $wid, $cid, $uid, $data));
    }

    private static function typed(array $fields, array $input, array $current): array
    {
        $out = [];
        foreach ($fields as $name => $meta) {
            $value = array_key_exists($name, $input) ? $input[$name] : ($current[$name] ?? null);
            if (is_array($value) || is_object($value)) {
                throw new RuntimeException('مقدار فیلد معتبر نیست.');
            }
            if ($meta['type'] === 'date') {
                $value = ShellFormSupport::date($value, false, (string) ($meta['label'] ?? ''));
            } elseif (in_array($meta['type'], ['money', 'qty', 'percent', 'int'], true) && $value !== null && $value !== '' && is_numeric($value)) {
                $scale = ['money' => 2, 'qty' => 4, 'percent' => 3, 'int' => 0][$meta['type']];
                $value = $scale === 0
                    ? (string) (int) round((float) $value)
                    : rtrim(rtrim(number_format((float) $value, $scale, '.', ''), '0'), '.');
            }
            $out[$name] = $value ?? '';
        }

        return $out;
    }
}
