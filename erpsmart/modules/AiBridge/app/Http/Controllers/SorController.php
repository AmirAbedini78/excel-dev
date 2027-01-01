<?php

namespace Modules\AiBridge\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\AiBridge\Resources\SorReadResource;
use Modules\AiBridge\Support\ShellCompanyScope;
use Modules\AiBridge\Support\SorIranMoney;
use Modules\AiBridge\Support\SorForms;
use Modules\AiBridge\Support\SorModules;
use Modules\AiBridge\Support\SorRelations;
use Modules\AiBridge\Support\SorWriter;
use Modules\Core\Facades\Innoclapps;
use RuntimeException;

class SorController extends Controller
{
    private const PAGES = [
        'calendar' => 'dashboard.view',
        'kanban' => 'kanban.view',
        'choices' => 'choices.manage',
        'shares' => 'shares.view',
        'performance' => 'cache.manage',
        'modules' => 'settings.manage',
        'profile' => 'accounting.view',
    ];

    public function capabilities(string $resource): JsonResponse
    {
        $r = Innoclapps::resourceByName($resource);
        abort_unless($r instanceof SorReadResource, 404);

        return response()->json(['ok' => true] + $r->capabilities());
    }

    public function revealPortal(int $id): JsonResponse
    {
        abort_unless(request()->user(), 401, 'برای مشاهده رمز باید وارد شوید.');
        $this->guard('systems.view');
        abort_unless(SorWriter::can('systems.secrets') || SorWriter::can('systems.view'), 403, 'دسترسی لازم برای مشاهده رمز وجود ندارد.');
        $password = SorWriter::run(fn (int $wid, int $cid, int $uid) => [
            'password' => \WorkbenchSuiteDomain::revealPortalPassword($wid, $cid, $uid, $id),
        ]);

        return response()->json(['ok' => true, 'password' => (string) ($password['password'] ?? '')]);
    }

    public function uploadLibrary(Request $request): JsonResponse
    {
        $this->guard('files.upload');
        $file = $request->file('file');
        abort_unless($file, 422, 'برای بارگذاری کتابخانه فایل را انتخاب کنید.');
        $out = SorWriter::run(fn (int $wid, int $cid, int $uid) => [
            'id' => \WorkbenchSuiteDomain::uploadLibrary($wid, $cid, $uid, [
                'tmp_name' => $file->getPathname(),
                'name' => $file->getClientOriginalName(),
                'size' => (int) $file->getSize(),
            ], [
                'title' => (string) $request->input('title', ''),
                'folder' => (string) $request->input('folder', ''),
                'description' => (string) $request->input('description', ''),
            ], (string) $request->input('idempotency_key', 'lib-'.bin2hex(random_bytes(8)))),
        ]);

        return response()->json(['ok' => true, 'id' => (int) $out['id']]);
    }

    public function p2pPolicy(): JsonResponse
    {
        $user = request()->user();
        abort_unless($user && ($user->isSuperAdmin() || $user->can('purchasing.view') || $user->can('accounting.purchase.manage')), 403);
        $policy = SorWriter::run(fn (int $wid, int $cid) => \PurchaseMatchingDomain::readPolicy($wid, $cid));

        return response()->json([
            'ok' => true,
            'policy' => $policy,
            'can_save' => SorWriter::can('accounting.purchase.manage'),
        ]);
    }

    public function saveP2pPolicy(Request $request): JsonResponse
    {
        abort_unless(SorWriter::can('accounting.purchase.manage'), 403);
        $in = $request->all();
        SorWriter::run(function (int $wid, int $cid, int $uid) use ($in) {
            \ShellFormDomain::action('p2p.policy', 'erp_p2p_company_policy', $wid, $cid, $uid, $cid, $in);

            return [];
        });

        return response()->json(['ok' => true, 'policy' => SorWriter::run(fn (int $wid, int $cid) => \PurchaseMatchingDomain::readPolicy($wid, $cid))]);
    }

    public function lines(string $resource, Request $request): JsonResponse
    {
        $r = $this->resource($resource);
        $form = $r::form();
        $canCreate = $form && $form[0] === 'draft' && SorWriter::allowed($form, 'create');
        $canUpdate = $form && $form[0] === 'draft' && SorWriter::allowed($form, 'update');
        abort_unless($form && $form[0] === 'draft' && ($canCreate || $canUpdate), 403);
        $fields = [];
        foreach (SorForms::lineSpec($form[1]) as $name => [$kind, $label, $opts]) {
            $fields[] = [
                'attribute' => $name,
                'kind' => $kind,
                'label' => $label,
                'required' => ! empty($opts['required']),
                'default' => $opts['default'] ?? null,
                'iranLedgerMoney' => ! empty($opts['iran_ledger_money']) || SorIranMoney::isMoneyAttribute($name),
                'options' => $kind === 'ref' ? SorRelations::options($opts['table'], $opts['filter'] ?? null) : [],
            ];
        }
        $existing = [];
        $recordId = (int) $request->query('id', 0);
        if ($recordId > 0 && $form[1] === 'voucher' && $canUpdate) {
            $existing = SorWriter::run(function (int $wid, int $cid) use ($recordId) {
                $st = pdo()->prepare('SELECT status FROM acc_vouchers WHERE id=? AND workspace_id=? AND company_id=? LIMIT 1');
                $st->execute([$recordId, $wid, $cid]);
                $status = $st->fetchColumn();
                if ($status === false) {
                    throw new RuntimeException('record_not_in_scope');
                }
                if ((string) $status !== 'draft') {
                    throw new RuntimeException('فقط پیش‌نویس سند حسابداری قابل ویرایش است.');
                }
                $lq = pdo()->prepare('SELECT account_id,party_id,cost_center_id,project_id,debit,credit,description FROM acc_voucher_lines WHERE workspace_id=? AND voucher_id=? ORDER BY line_no,id');
                $lq->execute([$wid, $recordId]);
                $display = SorIranMoney::companyDisplay(['workspace_id' => $wid, 'company_id' => $cid]);
                $rows = [];
                foreach ($lq->fetchAll() as $line) {
                    $rows[] = [
                        'account_id' => $line['account_id'] !== null ? (int) $line['account_id'] : null,
                        'party_id' => $line['party_id'] !== null ? (int) $line['party_id'] : null,
                        'cost_center_id' => $line['cost_center_id'] !== null ? (int) $line['cost_center_id'] : null,
                        'project_id' => $line['project_id'] !== null ? (int) $line['project_id'] : null,
                        'debit' => SorIranMoney::storedIrrToDisplayAmount($line['debit'], $display, 'debit'),
                        'credit' => SorIranMoney::storedIrrToDisplayAmount($line['credit'], $display, 'credit'),
                        'description' => (string) ($line['description'] ?? ''),
                    ];
                }

                return ['lines' => $rows];
            });
        }

        return response()->json([
            'ok' => true,
            'fields' => $fields,
            'minimum' => $form[1] === 'voucher' ? 2 : 1,
            'lines' => $existing['lines'] ?? [],
        ]);
    }

    public function page(string $page, Request $request): JsonResponse
    {
        if ($page === 'enterprise') {
            abort_if(ShellCompanyScope::current() === null, 403, 'شرکت فعال انتخاب نشده است.');
            abort_unless(SorForms::boot(), 503);

            return response()->json(['ok' => true, 'groups' => $this->enterpriseGroups(), 'can' => false]);
        }
        $this->guard(self::PAGES[$page]);
        $data = SorWriter::run(function (int $wid, int $cid, int $uid) use ($page, $request) {
            \ShellFormSupport::assertScope($wid, $cid, $uid, self::PAGES[$page]);

            return match ($page) {
                'calendar' => \WorkbenchDomain::calendar($wid, $cid, (int) $request->query('year', 0), (int) $request->query('month', 0)),
                'kanban' => ['columns' => \WorkbenchDomain::kanban($wid, $cid), 'statuses' => \WorkbenchDomain::kanbanStatuses()],
                'choices' => ['sets' => \WorkbenchDomain::choiceSets($wid)],
                'shares' => $this->shares($wid, $cid),
                'performance' => $this->performance($wid),
                'modules' => ['modules' => array_values(\ModuleRegistry::shellStates($wid)), 'can_toggle' => \ModuleRegistry::shellPlatformAdmin()],
                'profile' => [
                    'profile' => \BusinessProfileDomain::getCompanyProfile($wid, $cid),
                    'profiles' => array_map(fn ($p) => $p['label_fa'], \BusinessProfileDomain::listProfiles()),
                ],
            };
        });
        if ($page === 'calendar') {
            $visible = ['daily' => SorWriter::can('daily.view'), 'monthly' => SorWriter::can('monthly.view')];
            foreach ($data['days'] as &$day) {
                $day['events'] = array_values(array_filter($day['events'], fn ($e) => $visible[$e['source']] ?? false));
            }
            unset($day);
        }
        $data['can'] = match ($page) {
            'kanban' => SorWriter::can('kanban.update'),
            'shares' => SorWriter::can('shares.manage'),
            'profile' => SorWriter::can('accounting.settings.manage'),
            'modules' => ! empty($data['can_toggle']) && $request->user()->isSuperAdmin(),
            default => true,
        };

        return response()->json(['ok' => true] + $data);
    }

    public function act(string $page, string $action, Request $request): JsonResponse
    {
        $permission = [
            'kanban' => 'kanban.update',
            'choices' => 'choices.manage',
            'shares' => 'shares.manage',
            'performance' => 'cache.manage',
            'modules' => 'settings.manage',
            'profile' => 'accounting.settings.manage',
        ][$page];
        $this->guard($permission);
        if ($page === 'modules') {
            abort_unless($request->user()->isSuperAdmin(), 403);
        }
        $in = $request->all();
        SorWriter::run(function (int $wid, int $cid, int $uid) use ($page, $action, $permission, $in) {
            \ShellFormSupport::assertScope($wid, $cid, $uid, $permission);
            $id = (int) ($in['id'] ?? 0);
            switch ("$page.$action") {
                case 'kanban.move':
                    \WorkbenchDomain::moveKanban($wid, $cid, $uid, $id, (string) ($in['status'] ?? ''));
                    break;
                case 'choices.add':
                case 'choices.restore':
                case 'choices.toggle':
                case 'choices.up':
                case 'choices.down':
                    \WorkbenchDomain::manageChoice($wid, $cid, $uid, $action, $in);
                    break;
                case 'shares.code':
                    \Sharing::workspaceCode($wid);
                    break;
                case 'shares.create':
                    \Sharing::create((string) ($in['code'] ?? ''), [$cid], ! empty($in['daily']), ! empty($in['monthly']), ! empty($in['phonebook']), (int) ($in['target'] ?? 0));
                    break;
                case 'shares.revoke':
                    $st = pdo()->prepare('SELECT 1 FROM workspace_company_shares WHERE id=? AND source_workspace_id=? AND company_id=?');
                    $st->execute([$id, $wid, $cid]);
                    if (! $st->fetchColumn()) {
                        throw new RuntimeException('record_not_in_scope');
                    }
                    \Sharing::revoke($id);
                    break;
                case 'shares.reject':
                    \Sharing::revokeIncoming($id);
                    break;
                case 'performance.clear':
                    \RuntimeCache::clearWorkspace($wid);
                    break;
                case 'performance.warm':
                    \RuntimeCache::warmWorkspace($wid);
                    break;
                case 'modules.toggle':
                    \ModuleRegistry::setEnabled((string) ($in['key'] ?? ''), ! empty($in['enabled']), true);
                    break;
                case 'profile.save':
                    \BusinessProfileDomain::setCompanyProfile($wid, $cid, $uid, (string) ($in['profile_code'] ?? ''), (string) ($in['display_currency'] ?? 'IRR'));
                    break;
                default:
                    throw new RuntimeException('invalid_action');
            }

            return [];
        });

        return response()->json(['ok' => true]);
    }

    private function shares(int $wid, int $cid): array
    {
        $st = pdo()->prepare('SELECT share_code FROM workspaces WHERE id=?');
        $st->execute([$wid]);
        $out = [];
        foreach (\Sharing::outgoing() as $s) {
            if ((int) $s['company_id'] === $cid) {
                $out[] = ['id' => (int) $s['id'], 'target' => $s['target_workspace_name'], 'daily' => (bool) $s['share_daily'], 'monthly' => (bool) $s['share_monthly'], 'phonebook' => (bool) $s['share_phonebook']];
            }
        }
        $in = [];
        foreach (\Sharing::incomingData() as $d) {
            $s = $d['share'];
            $in[] = [
                'id' => (int) $s['id'], 'source' => $s['source_workspace_name'], 'company' => $s['company_name'],
                'daily' => array_map(fn ($r) => ['date' => $r['plan_date'], 'title' => $r['work_description'], 'status' => $r['status']], array_slice($d['daily'], 0, 30)),
                'monthly' => array_map(fn ($r) => ['date' => $r['legal_deadline'], 'title' => $r['work_type'], 'status' => $r['status']], array_slice($d['monthly'], 0, 30)),
                'phonebook' => count($d['phonebook']),
            ];
        }

        return [
            'code' => (string) $st->fetchColumn(),
            'targets' => array_map(fn ($t) => ['id' => (int) $t['id'], 'name' => $t['name']], \Sharing::availableTargets()),
            'outgoing' => $out,
            'incoming' => $in,
        ];
    }

    private function performance(int $wid): array
    {
        $s = \RuntimeCache::stats($wid);

        return [
            'backend' => $s['backend'], 'entries' => $s['entries'], 'bytes' => $s['bytes'], 'expired' => $s['expired'],
            'schema' => $s['schema']['version'] ?? null, 'opcache' => $s['opcache'], 'php' => $s['php'],
        ];
    }

    private function enterpriseGroups(): array
    {
        $groups = [];
        $states = SorModules::states();
        $add = function (string $module, string $title, string $name, string $label, string $permission) use (&$groups, $states) {
            if (! SorWriter::can($permission)) {
                return;
            }
            $groups[$module] ??= ['key' => $module, 'title' => $title, 'enabled' => (bool) ($states[$module]['enabled'] ?? false), 'items' => []];
            $groups[$module]['items'][] = ['path' => '/'.$name, 'label' => $label];
        };
        foreach (Innoclapps::registeredResources() as $r) {
            if (! $r instanceof SorReadResource) {
                continue;
            }
            $form = $r::form();
            if ($r::isChild()) {
                continue;
            }
            if (($form[0] ?? null) === 'suite') {
                $m = \ErpSuiteDomain::spec($form[1])['module'];
                $add($m, $states[$m]['title'] ?? $m, $r::name(), $r::label(), $r::viewPermission());
            } elseif (($form[0] ?? null) === 'enterprise') {
                $g = \EnterpriseDomain::groupFor($form[1]);
                $add('enterprise_'.$g, \EnterpriseDomain::groups()[$g]['title'], $r::name(), $r::label(), $r::viewPermission());
            }
        }

        return array_values($groups);
    }

    private function guard(string $permission): void
    {
        abort_if(ShellCompanyScope::current() === null, 403, 'شرکت فعال انتخاب نشده است.');
        abort_unless(SorWriter::can($permission), 403, 'دسترسی لازم برای این بخش وجود ندارد.');
    }

    private function resource(string $name): SorReadResource
    {
        $r = Innoclapps::resourceByName($name);
        abort_unless($r instanceof SorReadResource, 404);
        $this->authorize('viewAny', $r::$model);

        return $r;
    }
}
