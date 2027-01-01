<?php

namespace Modules\AiBridge\Support;

use Illuminate\Support\Facades\Auth;
use Modules\AiBridge\Resources\SorReadResource;
use Modules\Core\Facades\Innoclapps;
use Modules\Core\Menu\MenuItem;

/**
 * Groups SoR resources and pages into domain menus.
 * Child line tables are reached from their parent detail page.
 */
class SorNavigation
{
    private const GROUPS = [
        'workbench' => ['Calendar', [
            ['/workbench/calendar', 'calendar', 'dashboard.view'],
            'daily-plans', 'monthly-plans',
            ['/workbench/kanban', 'kanban', 'kanban.view'],
            'work-companies', 'portal-systems', 'legacy-fields', 'legacy-notes', 'legacy-phonebook', 'legacy-library',
            ['/workbench/choices', 'choices', 'choices.manage'],
            ['/workbench/shares', 'shares', 'shares.view'],
        ]],
        'master' => ['Collection', ['parties', 'items', 'item-groups', 'acc-units', 'cost-centers', 'acc-projects', 'acc-warehouses', 'chart-accounts', 'fiscal-years', 'company-profiles',
            ['/workbench/profile', 'profile', 'accounting.view']]],
        'accounting' => ['Scale', ['vouchers', 'trial-balance-lines',
            ['/purchase-by-party', 'purchase_by_party', 'accounting.reports.view'],
            'period-closes', 'tax-submissions', 'fixed-assets', 'employees', 'payroll-runs',
            ['/costing-reports', 'costing', 'accounting.reports.view'], ['/bi-reports', 'bi', 'accounting.reports.view'],
            ['/accounting-settings', 'accounting_settings', 'accounting.settings.manage']]],
        'inventory' => ['ArchiveBox', ['inventory-positions', 'inventory-docs', 'inventory-receipts', 'inventory-reservations', 'stock-movements']],
        'sales' => ['CurrencyDollar', [
            'sales-docs', 'sales-deliveries',
            ['/crm-customers', 'crm_customers', 'crm.view'],
            ['/crm-pipeline', 'crm_pipeline', 'crm.view'],
            ['/crm-followups', 'crm_followups', 'crm.view'],
            'crm-opportunities', 'crm-activities', 'crm-party-contacts',
        ]],
        'purchasing' => ['Inbox', [['/procurement', 'procurement', 'purchasing.view'], 'purchase-docs', 'vendor-bills', ['/p2p-match', 'p2p', 'purchasing.view']]],
        'treasury' => ['Banknotes', ['cash-accounts', 'cash-transactions', 'acc-checks', 'ar-receipts', 'ap-payments']],
        'production' => ['WrenchScrewdriver', [['/manufacturing', 'manufacturing', 'production.view'], 'production-boms', 'production-plans', 'mf-production-orders',
            'mf-work-ops', 'mf-material-issues', 'mf-qc-events', 'mf-scrap-events', 'mf-fg-receipts', 'acc-boms', 'acc-production-orders']],
        'trade' => ['Truck', [['/trading', 'trading', 'trade.view'], 'trade-cases']],
        'workflow' => ['ArrowPathRoundedSquare', [['/workflow-studio', 'workflow_studio', 'workflow.view'], 'workflow-definitions', 'workflow-cases']],
        'enterprise' => ['Briefcase', [['/workbench/enterprise', 'enterprise_hub', '*enterprise'], ['/operations-center', 'operations', 'operations.view']]],
        'assistant' => ['Sparkles', [['/assistant', 'assistant_home', 'ai.use'], ['/assistant/snapshot', 'snapshot', 'ai.use'], ['/assistant/capabilities', 'capabilities', 'ai.use'],
            'ai-proposals', 'ai-conversations', 'ai-jobs', 'ai-rag-sources', ['/settings/ai', 'ai_settings', 'ai.use']]],
        'admin' => ['Cog', [['/workbench/modules', 'modules', 'settings.manage'], ['/settings/shell-mapping', 'shell_mapping', 'settings.manage'], ['/settings/workspace-access', 'workspace_access', 'settings.manage'], ['/workbench/performance', 'performance', 'cache.manage']]],
    ];

    public static function items(): array
    {
        $user = Auth::user();
        if (! $user) {
            return [];
        }
        $admin = $user->isSuperAdmin();
        $can = fn (string $p) => $admin || $user->can($p);
        $resources = [];
        $enterprise = false;
        foreach (Innoclapps::registeredResources() as $r) {
            if ($r instanceof SorReadResource) {
                $name = $r::name();
                $resources[$name] = $r;
                if (! $enterprise && (str_starts_with($name, 'suite-') || str_starts_with($name, 'ext-')) && $can($r::viewPermission())) {
                    $enterprise = true;
                }
            }
        }

        $out = [];
        // Domain groups follow the native CrmSmart items, whose positions top out at 55.
        $position = 60;
        foreach (self::GROUPS as $key => [$icon, $entries]) {
            $children = [];
            foreach ($entries as $entry) {
                if (is_array($entry)) {
                    [$route, $label, $permission] = $entry;
                    if ($permission === '*enterprise' ? $enterprise : $can($permission)) {
                        $children[] = MenuItem::make(__('aibridge::nav.pages.'.$label), $route)->icon($icon);
                    }

                    continue;
                }
                $r = $resources[$entry] ?? null;
                unset($resources[$entry]);
                if ($r && ! $r::isChild() && $can($r::viewPermission())) {
                    $children[] = MenuItem::make($r::label(), '/'.$entry)->icon($r::$icon ?: $icon);
                }
            }
            if ($children) {
                $out[] = MenuItem::group(__('aibridge::nav.groups.'.$key), $children, $icon)
                    ->id('sor-'.$key)->defaultCollapsed()->position($position++);
            }
        }

        return $out;
    }
}
