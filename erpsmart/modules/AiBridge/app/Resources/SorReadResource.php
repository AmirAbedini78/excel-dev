<?php

namespace Modules\AiBridge\Resources;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Modules\AiBridge\Actions\SorAction;
use Modules\AiBridge\Cards\SorRecentCard;
use Modules\AiBridge\Fields\SorSelect;
use Modules\AiBridge\Support\ShellCompanyScope;
use Modules\AiBridge\Support\SorIranMoney;
use Modules\AiBridge\Support\SorForms;
use Modules\AiBridge\Support\SorModel;
use Modules\AiBridge\Support\SorModules;
use Modules\AiBridge\Support\SorRelations;
use Modules\AiBridge\Support\SorWriter;
use Modules\Core\Contracts\Resources\Exportable;
use Modules\Core\Criteria\ExportRequestCriteria;
use Modules\Core\Criteria\RequestCriteria;
use Modules\Core\Facades\Fields;
use Modules\Core\Facades\Innoclapps;
use Modules\Core\Fields\CustomFieldFactory;
use Modules\Core\Fields\CustomFieldSchemaTarget;
use Modules\Core\Fields\Date;
use Modules\Core\Fields\Field;
use Modules\Core\Fields\FieldsCollection;
use Modules\Core\Fields\Numeric;
use Modules\Core\Fields\Text;
use Modules\Core\Filters\Date as DateFilter;
use Modules\Core\Filters\Select as SelectFilter;
use Modules\Core\Filters\Text as TextFilter;
use Modules\Core\Http\Requests\ResourceRequest;
use Modules\Core\Models\CustomField;
use Modules\Core\Models\Model;
use Modules\Core\Resource\Resource;
use Modules\Core\Table\Column;
use Modules\Core\Table\Table;

/**
 * SoR-backed ErpSmart resource.
 * Reads go through the company-scoped SorModel. Writes go only through ShellFormDomain.
 */
abstract class SorReadResource extends Resource implements Exportable
{
    protected static string $permission = 'ai.use';

    /** When set, ?parent_id= on the table request filters line rows to that parent document. */
    protected static string $parentFilterColumn = '';

    /** Extra relation columns shown for documents that previously omitted them. */
    private const EXTRA_RELATIONS = [
        'acc_cash_transactions' => ['cash_account_id' => 'صندوق/بانک', 'party_id' => 'طرف حساب'],
        'acc_checks' => ['party_id' => 'طرف حساب', 'cash_account_id' => 'صندوق/بانک'],
        'acc_inventory_docs' => ['source_warehouse_id' => 'انبار مبدأ', 'target_warehouse_id' => 'انبار مقصد'],
        'acc_inventory_receipts' => ['supplier_id' => 'تأمین‌کننده', 'purchase_doc_id' => 'سند خرید'],
        'erp_p2p_vendor_bills' => ['supplier_id' => 'تأمین‌کننده', 'canonical_doc_id' => 'فاکتور خرید پیش‌نویس'],
        'erp_workflow_cases' => ['definition_id' => 'فرآیند'],
        'acc_trade_cases' => ['supplier_id' => 'تأمین‌کننده'],
        'acc_sales_deliveries' => ['warehouse_id' => 'انبار'],
        'acc_production_orders' => ['bom_id' => 'BOM'],
        'acc_accounts' => ['parent_id' => 'حساب والد'],
        'acc_cash_accounts' => ['gl_account_id' => 'حساب معین'],
    ];

    private const DASHBOARD = ['acc_sales_docs', 'acc_purchase_docs', 'acc_vouchers', 'ai_action_proposals', 'monthly_plans', 'crm_opportunities'];

    public static function tableName(): string
    {
        return (new static::$model)->getTable();
    }

    public static function viewPermission(): string
    {
        return static::$permission;
    }

    public static function isChild(): bool
    {
        return static::$parentFilterColumn !== '';
    }

    /** Report-style resources that share a writable table stay read-only. */
    protected static bool $reportOnly = false;

    public static function form(): ?array
    {
        if (static::$reportOnly) {
            return null;
        }

        return SorForms::for(static::tableName());
    }

    public function table(Builder $query, ResourceRequest $request, string $identifier): Table
    {
        if (! $this->authorized($request)) {
            $query->whereRaw('1 = 0');
        }

        $this->constrainSorQuery($query);

        $table = SorReadTable::make($query, $request, $identifier)
            ->orderBy(static::$orderBy === 'id' ? 'id' : static::$orderBy, static::$orderByDir);
        $name = static::tableName();
        if (in_array($name, ['erp_ar_receipts', 'erp_ap_payments'], true)) {
            $table->select(['status', 'amount']);
        } elseif (in_array($name, ['acc_sales_docs', 'acc_purchase_docs'], true)) {
            $table->select(['doc_type']);
        }

        return $table;
    }

    public function displayQuery(): Builder
    {
        $query = parent::displayQuery();
        $this->constrainSorQuery($query);

        return $query;
    }

    public function exportQuery(ResourceRequest $request, ?FieldsCollection $fields = null): Builder
    {
        $query = $this->newQueryWithAuthorizedRecordsCriteria();
        if (! $this->authorized($request)) {
            $query->whereRaw('1 = 0');
        }
        $this->constrainSorQuery($query);

        if ($request->filters) {
            $query->criteria($this->createFiltersCriteria($request));
        } elseif ($query->getModel()->usesTimestamps() || $request->input('date_range_field')) {
            $query->criteria(new ExportRequestCriteria($request->input('period'), $request->input('date_range_field')));
        }
        if ($request->missing(RequestCriteria::ORDER_KEY)) {
            $this->applyDefaultOrder($query, $request);
        }
        return $this->applyWith($query, $fields ?? $this->fieldsForExport());
    }

    /**
     * Line tables without company_id inherit company scope from the parent document.
     */
    protected function constrainSorQuery(Builder $query): void
    {
        $model = $query->getModel();
        if ($model instanceof SorModel) {
            $model::applyCompanyScope($query);
        } else {
            ShellCompanyScope::constrain($query);
        }

        $rootPermission = \Modules\AiBridge\Support\ShellPermission::rootViewPermission(static::$permission);
        ShellCompanyScope::constrainRootAccess($query, $rootPermission, '');

        $this->constrainParentFilter($query);
    }

    /**
     * Detail pages pass parent_id so line tables stay on the open document.
     */
    protected function constrainParentFilter(\Illuminate\Database\Eloquent\Builder $query): void
    {
        $column = static::$parentFilterColumn;
        $id = (int) request()->query('parent_id', 0);
        if ($column === '' || $id < 1 || ! preg_match('/^[a-z][a-z0-9_]*$/', $column)) {
            return;
        }

        $query->where($query->getModel()->getTable().'.'.$column, $id);
    }

    public function jsonResource(): string
    {
        return SorJsonResource::class;
    }

    public function registerPermissions(): void
    {
        $permission = static::$permission;
        $resource = $this;

        Innoclapps::permissions(function ($manager) use ($resource, $permission) {
            $manager->group(['name' => $resource->name(), 'as' => $resource->label()], function ($manager) use ($permission, $resource) {
                $manager->view('view', [
                    'as' => $resource->label(),
                    'permissions' => [
                        $permission => $resource->label(),
                    ],
                ]);
            });
        });
    }

    protected function registerMenuItems(): void
    {
        // SoR entries are grouped by SorNavigation.
    }

    protected function authorized(ResourceRequest $request): bool
    {
        return \Modules\AiBridge\Support\ShellPermission::denial($request->user(), static::$permission) === null;
    }

    protected function registerFields(): void
    {
        Fields::group($this->name(), function () {
            $resourceFields = $this->fields(app(ResourceRequest::class)->setResource($this->name()));
            $form = static::form();
            $custom = $this->customFields()->map(function (CustomField $field) use ($form) {
                $instance = CustomFieldFactory::createInstance($field)->disableInlineEdit();
                if (($form[0] ?? null) !== 'master' || $instance->isMultiOptionable()) {
                    $instance->excludeFromCreate()->excludeFromUpdate();
                    if ($instance->isMultiOptionable() && ($form[0] ?? null) === 'master') {
                        $instance->help('فیلد سفارشی چندگزینه‌ای برای موجودیت‌های سیستم حسابداری هنوز پشتیبانی نمی‌شود.');
                    }
                }

                return $instance;
            })->all();

            return array_merge($this->decorateFields($resourceFields, $form), $custom);
        });
    }

    protected function decorateFields(array $fields, ?array $form): array
    {
        $table = static::tableName();
        $spec = $form ? SorForms::spec($form) : [];
        $canCreate = $form && SorForms::permission($form, 'create') !== null;
        $canUpdate = $form && SorForms::permission($form, 'update') !== null;
        $draft = ($form[0] ?? null) === 'draft';

        $byName = [];
        foreach ($fields as $field) {
            $byName[$field->attribute] = $field;
        }

        $out = [];
        foreach ($fields as $field) {
            $name = $field->attribute;
            if (isset($spec[$name])) {
                $replacement = SorForms::field($name, $spec[$name]);
                if ($field->label && ! $draft) {
                    $replacement->label($field->label);
                }
                $replacement->primary($field->isPrimary());
                $replacement->tapIndexColumnCallbacks = array_merge($field->tapIndexColumnCallbacks, $replacement->tapIndexColumnCallbacks);
                $replacement->indexColumnCallback = $field->indexColumnCallback;
                if (! $field->showOnIndex) {
                    $replacement->hideFromIndex();
                }
                $field = $replacement;
            } elseif ($target = SorRelations::targetFor($table, $name)) {
                $replacement = SorSelect::make($name, $field->label)->relation($target);
                $replacement->primary($field->isPrimary());
                $replacement->tapIndexColumnCallbacks = array_merge($field->tapIndexColumnCallbacks, $replacement->tapIndexColumnCallbacks);
                if (! $field->showOnIndex) {
                    $replacement->hideFromIndex();
                }
                $field = $replacement;
            }
            $out[] = $field;
        }

        $extra = [];
        foreach ($spec as $name => $def) {
            if (isset($byName[$name])) {
                continue;
            }
            $field = SorForms::field($name, $def);
            if ($draft) {
                $field->excludeFromExport()->excludeFromSettings()->searchable(false);
                $field->excludeFromIndexQuery = true;
                if ($def[0] === 'ref' && ($form[1] ?? '') !== 'master_proposal') {
                    $field->excludeFromIndex();
                    $field->excludeFromIndexQuery = false;
                } elseif ($canUpdate) {
                    $field->onlyOnForms();
                } else {
                    $field->onlyOnCreate();
                }
            } else {
                $field->onlyOnForms();
            }
            $extra[] = $field;
        }
        foreach (self::EXTRA_RELATIONS[$table] ?? [] as $name => $label) {
            if (! isset($byName[$name]) && ! isset($spec[$name]) && ($target = SorRelations::targetFor($table, $name))) {
                $extra[] = SorSelect::make($name, $label)->relation($target);
            }
        }
        foreach (self::settlementFields($table) as $field) {
            $extra[] = $field;
        }

        // Keep timestamps at the end.
        $tail = [];
        $head = [];
        foreach ($out as $field) {
            if (in_array($field->attribute, ['created_at', 'updated_at'], true)) {
                $tail[] = $field;
            } else {
                $head[] = $field;
            }
        }
        $out = array_merge($head, $extra, $tail);

        if (($form[0] ?? null) === 'workbench' && ($scope = ShellCompanyScope::current())) {
            foreach (\WorkbenchDomain::legacyFields($scope['workspace_id'], $form[1]) as $legacy) {
                $key = $legacy['field_key'];
                $options = array_values(array_filter(array_map('trim', preg_split('/[,،\n]/u', (string) $legacy['options']))));
                $kind = match ($legacy['field_type']) {
                    'date' => 'date',
                    'select' => $options ? 'choice' : 'text',
                    default => 'text',
                };
                $field = SorForms::field('legacy_'.$key, [$kind, $legacy['label'], ['options' => array_combine($options, $options) ?: []]]);
                $field->resolveUsing(function ($model) use ($key) {
                    $data = json_decode((string) $model->getAttribute('extra_json'), true);

                    return is_array($data) ? ($data[$key] ?? null) : null;
                });
                $field->onlyOnForms()->excludeFromExport()->excludeFromSettings()->searchable(false);
                $field->excludeFromIndexQuery = true;
                $out[] = $field;
            }
        }

        foreach ($out as $i => $field) {
            if ($field instanceof Numeric && SorIranMoney::isMoneyAttribute($field->attribute)) {
                $out[$i] = SorIranMoney::applyLedgerMoneyDisplay($field);
            }
        }

        foreach ($out as $field) {
            $name = $field->attribute;
            $writable = isset($spec[$name]) || str_starts_with($name, 'legacy_');
            $field->disableInlineEdit();
            if (! $writable || ! $canCreate) {
                $field->excludeFromCreate();
            }
            if (! $writable || ! $canUpdate || (($form[0] ?? '') === 'legacy_field' && in_array($name, ['field_key', 'entity_key'], true))
                || (static::tableName() === 'portal_credentials' && $name === 'portal_key')) {
                $field->excludeFromUpdate();
            }
            if ($writable && ! empty($spec[$name][2]['required'])) {
                $field->creationRules(['required']);
            }
            if (static::tableName() === 'portal_credentials' && in_array($name, ['password', 'password_enc'], true)) {
                $field->resolveUsing(fn () => '');
                $field->hideFromIndex()->excludeFromExport()->excludeFromSettings()->searchable(false);
                $field->excludeFromIndexQuery = true;
            }
        }

        if (in_array($table, ['erp_ar_receipts', 'erp_ap_payments'], true)) {
            foreach ($out as $field) {
                if ($field->attribute === 'status') {
                    $field->displayUsing(function ($model) {
                        $status = (string) $model->getAttribute('status');

                        return [
                            'draft' => 'پیش‌نویس',
                            'approved' => 'تأییدشده',
                            'posted' => 'ثبت‌شده',
                            'reversed' => 'برگشت‌شده',
                        ][$status] ?? $status;
                    });
                }
            }
        }

        return $out;
    }

    /** Remaining unallocated cash and invoice open amounts; posted cash is never labeled PAID. */
    private static function settlementFields(string $table): array
    {
        $scope = ShellCompanyScope::current();
        $ready = $scope && SorForms::boot();
        $wid = (int) ($scope['workspace_id'] ?? 0);
        $cid = (int) ($scope['company_id'] ?? 0);
        $fields = [];
        if (in_array($table, ['erp_ar_receipts', 'erp_ap_payments'], true)) {
            $kind = $table === 'erp_ar_receipts' ? 'ar' : 'ap';
            $fields[] = Numeric::make('unallocated_amount', 'مانده تخصیص‌نیافته')
                ->resolveUsing(function ($model) use ($kind, $ready, $wid, $cid) {
                    if (! $ready) {
                        return null;
                    }
                    $view = \ShellPostingDomain::cashSettlementView($kind, $wid, $cid, (int) $model->getKey(), (string) $model->getAttribute('status'), (string) $model->getAttribute('amount'));

                    return $view['unallocated'];
                });
            $fields[] = Text::make('settlement_label', 'وضعیت تسویه')
                ->resolveUsing(function ($model) use ($kind, $ready, $wid, $cid) {
                    if (! $ready) {
                        return '—';
                    }
                    $view = \ShellPostingDomain::cashSettlementView($kind, $wid, $cid, (int) $model->getKey(), (string) $model->getAttribute('status'), (string) $model->getAttribute('amount'));

                    return $view['settlement_label'];
                });
        } elseif (in_array($table, ['acc_sales_docs', 'acc_purchase_docs'], true)) {
            $kind = $table === 'acc_sales_docs' ? 'ar' : 'ap';
            $fields[] = Numeric::make('open_amount', 'مانده باز')
                ->resolveUsing(function ($model) use ($kind, $ready, $wid, $cid) {
                    if (! $ready) {
                        return null;
                    }
                    if ($kind === 'ar' && (string) $model->getAttribute('doc_type') !== 'invoice') {
                        return null;
                    }
                    if ($kind === 'ap' && ! str_starts_with((string) $model->getAttribute('doc_type'), 'purchase_invoice_')) {
                        return null;
                    }
                    $view = \ShellPostingDomain::invoiceSettlementView($kind, $wid, $cid, (int) $model->getKey());

                    return $view['open_amount'];
                });
            $fields[] = Text::make('settlement_label', 'وضعیت تسویه')
                ->resolveUsing(function ($model) use ($kind, $ready, $wid, $cid) {
                    if (! $ready) {
                        return '—';
                    }
                    if ($kind === 'ar' && (string) $model->getAttribute('doc_type') !== 'invoice') {
                        return '—';
                    }
                    if ($kind === 'ap' && ! str_starts_with((string) $model->getAttribute('doc_type'), 'purchase_invoice_')) {
                        return '—';
                    }
                    $view = \ShellPostingDomain::invoiceSettlementView($kind, $wid, $cid, (int) $model->getKey());

                    return $view['settlement_label'];
                });
        }
        foreach ($fields as $field) {
            $name = $field->attribute;
            $field->disableInlineEdit()->excludeFromCreate()->excludeFromUpdate()->searchable(false);
            $field->excludeFromIndexQuery = true;
            $field->tapIndexColumn(function (Column $column) use ($field, $name) {
                $column->queryAs(DB::raw('NULL as `'.$name.'`'))->sortable(false);
                $column->fillRowDataUsing(function (array &$row, $model) use ($field, $name) {
                    $row[$name] = $field->resolve($model);
                });
            });
        }

        return $fields;
    }

    public function create(Model $model, ResourceRequest $request): Model
    {
        $id = $this->persist($model, $request, null);
        $model->setAttribute($model->getKeyName(), $id);
        $model->exists = true;
        $model->syncOriginal();

        return $model;
    }

    public function update(Model $model, ResourceRequest $request): Model
    {
        $this->persist($model, $request, (int) $model->getKey());
        $model->syncOriginal();

        return $model;
    }

    public function delete(Model $model, ResourceRequest $request): bool
    {
        $form = $this->authorizeWrite('delete', $request);
        $id = (int) $model->getKey();
        $revision = (int) ($request->input('revision') ?: $model->getAttribute('revision'));
        SorWriter::run(function (int $wid, int $cid, int $uid) use ($form, $id, $revision) {
            \ShellFormDomain::delete($form[0], $form[1], $wid, $cid, $uid, $id, $revision);

            return ['id' => $id];
        });

        return true;
    }

    public function forceDelete(Model $model, ResourceRequest $request): void
    {
        abort(403);
    }

    public function restore(Model $model, ResourceRequest $request): void
    {
        abort(403);
    }

    private function authorizeWrite(string $verb, ResourceRequest $request): array
    {
        $form = static::form();
        if ($form === null || ! $this->authorized($request) || ! SorWriter::allowed($form, $verb, $request->user())) {
            abort(403, 'دسترسی لازم برای این عملیات وجود ندارد.');
        }

        return $form;
    }

    private function persist(Model $model, ResourceRequest $request, ?int $id): int
    {
        $form = $this->authorizeWrite($id === null ? 'create' : 'update', $request);
        $spec = SorForms::spec($form);
        $input = [];
        $custom = [];
        $extra = [];
        $registered = $this->customFields()->pluck('field_id')->all();

        foreach (array_keys($request->all()) as $key) {
            if (str_starts_with((string) $key, 'cf_') && ! in_array($key, $registered, true)) {
                throw ValidationException::withMessages([$key => 'فیلد سفارشی ثبت نشده است.']);
            }
        }

        $scratch = clone $model;
        foreach ($request->toFields() as $field) {
            $name = $field->attribute;
            $value = $request->input($field->requestAttribute());
            if ($field->isCustomField()) {
                if ($field->isMultiOptionable()) {
                    throw ValidationException::withMessages([
                        $name => 'فیلد سفارشی چندگزینه‌ای برای موجودیت‌های سیستم حسابداری هنوز پشتیبانی نمی‌شود.',
                    ]);
                }
                $scratch->setAttribute($name, null);
                $field->fill($scratch, $name, $request, $field->requestAttribute());
                $custom[$name] = $scratch->getAttributes()[$name] ?? null;
            } elseif (isset($spec[$name])) {
                if ($form[0] === 'enterprise' && $spec[$name][0] !== 'text' && in_array($spec[$name][0], ['number', 'int'], true)
                    && empty($spec[$name][2]['required']) && (float) $value === 0.0
                    && ($id === null || $model->getAttribute($name) === null)) {
                    $value = null;
                }
                $input[$name] = $value;
            } elseif (str_starts_with($name, 'legacy_')) {
                $extra[substr($name, 7)] = $value;
            }
        }
        if ($form[0] === 'draft' && SorForms::lineSpec($form[1])) {
            $input['lines'] = (array) $request->input('lines', []);
        }
        $key = (string) $request->input('idempotency_key', '');
        $revision = (int) ($request->input('revision') ?: $model->getAttribute('revision'));

        $out = SorWriter::run(function (int $wid, int $cid, int $uid) use ($form, $input, $spec, $id, $key, $custom, $registered, $extra, $revision) {
            $input = SorIranMoney::normalizeDocumentInput($input, $spec, $wid, $cid);
            if (isset($input['lines']) && is_array($input['lines'])) {
                $input['lines'] = SorIranMoney::normalizeLinesInput($input['lines'], $form[1], $wid, $cid);
            }

            return [
                'id' => \ShellFormDomain::save($form[0], $form[1], $wid, $cid, $uid, $input, $id, $key, $custom, $registered, $extra, $revision),
            ];
        });

        return (int) $out['id'];
    }

    public function actions(ResourceRequest $request): array
    {
        $table = static::tableName();
        $form = static::form();
        $A = SorAction::class;
        $record = $request instanceof \Modules\Core\Http\Requests\ActionRequest ? null : $this->for;
        $status = $record?->getAttribute('status');
        $when = fn (string ...$states) => $record === null || in_array($status, $states, true);

        $actions = [];
        if ($table === 'acc_trade_cases') {
            $actions[] = $A::domain('sor-trade-clearance', 'به‌روزرسانی ترخیص', 'trade.clearance', 'trade.manage', 'trade')
                ->with([
                    'customs_declaration_no' => ['text', 'شماره اظهارنامه', []],
                    'customs_office' => ['text', 'گمرک', []],
                    'clearance_status' => ['choice', 'وضعیت ترخیص', ['required' => true, 'options' => [
                        'not_started' => 'شروع‌نشده',
                        'docs_pending' => 'مدارک ناقص',
                        'submitted' => 'ارسال‌شده',
                        'assessed' => 'ارزیابی‌شده',
                        'duties_pending' => 'حقوق گمرکی معوق',
                        'release_pending' => 'منتظر ترخیص',
                        'released' => 'ترخیص‌شده',
                        'hold' => 'توقف',
                    ]]],
                    'customs_entry_date' => ['date', 'ورود گمرکی', []],
                    'customs_release_date' => ['date', 'تاریخ ترخیص', []],
                ])
                ->confirmed('این اقدام فقط وضعیت گمرک/ترخیص را به‌روز می‌کند و دفتر ارز یا گمرک را ثبت نمی‌کند.');
        }
        if ($table === 'crm_activities' && $when('planned')) {
            $actions[] = $A::domain('sor-crm-complete', 'تکمیل فعالیت', 'crm.complete', 'crm.manage', 'crm');
        }
        if ($table === 'crm_opportunities') {
            $actions[] = $A::domain('sor-crm-move', 'تغییر مرحله', 'crm.move', 'crm.manage', 'crm')
                ->with(['stage' => ['choice', 'مرحله', ['required' => true, 'options' => SorForms::crmStages()]]]);
        }
        if ($table === 'erp_workflow_definitions') {
            if ($when('draft')) {
                $users = [];
                if (($scope = ShellCompanyScope::current()) && SorForms::boot()) {
                    $users = array_column(\WorkflowDomain::activeUsers($scope['workspace_id']), 'name', 'id');
                }
                $actions[] = $A::domain('sor-wf-step', 'افزودن مرحله', 'workflow.step', 'workflow.manage', 'workflows')->with(array_filter([
                    'title' => ['text', 'عنوان مرحله', ['required' => true]],
                    'due_hours' => ['int', 'مهلت (ساعت)', ['required' => true, 'default' => 72]],
                    'assignee_user_id' => $users ? ['choice', 'مسئول', ['options' => $users]] : null,
                    'requires_note' => ['choice', 'توضیح الزامی', ['options' => ['0' => 'خیر', '1' => 'بله'], 'default' => '0']],
                ]));
                $actions[] = $A::domain('sor-wf-activate', 'فعال‌سازی', 'workflow.activate', 'workflow.manage', 'workflows');
            }
            if ($when('active')) {
                $actions[] = $A::domain('sor-wf-open', 'ایجاد پرونده', 'workflow.open', 'workflow.manage', 'workflows')->with([
                    'code' => ['text', 'کد پرونده', ['required' => true, 'help' => 'حروف لاتین، عدد، خط تیره']],
                    'title' => ['text', 'عنوان', ['required' => true]],
                    'description' => ['textarea', 'توضیحات', []],
                ])->then(fn ($o) => '/workflow-cases/'.$o['id']);
                $actions[] = $A::domain('sor-wf-retire', 'بازنشسته‌سازی', 'workflow.retire', 'workflow.manage', 'workflows');
            }
        }
        if ($table === 'erp_workflow_cases' && $when('open')) {
            foreach (['approve' => ['تأیید مرحله', 'workflow.approve'], 'reject' => ['رد', 'workflow.approve'], 'cancel' => ['لغو پرونده', 'workflow.manage']] as $d => [$label, $perm]) {
                $actions[] = $A::domain('sor-wf-'.$d, $label, 'workflow.decide', $perm, 'workflows')
                    ->fixed(['decision' => $d])->with(['note' => ['textarea', 'توضیح', ['required' => $d === 'reject']]]);
            }
        }
        if (($form[0] ?? null) === 'suite') {
            $def = \ErpSuiteDomain::spec($form[1]);
            if (! empty($def['approval']) && $when('pending')) {
                foreach (['approved' => 'تأیید', 'rejected' => 'رد'] as $d => $label) {
                    $actions[] = $A::domain('sor-suite-'.$d, $label, 'suite.review', $def['approval'], $def['module'], $form[1])->fixed(['decision' => $d]);
                }
            }
            if ($form[1] === 'carts' && $when('draft')) {
                $actions[] = $A::domain('sor-suite-convert', 'تبدیل به پیش‌فاکتور پیش‌نویس', 'suite.convert', 'pos.manage', 'pos', 'carts', 'accounting.sales.manage')
                    ->then(fn ($o) => '/sales-docs/'.$o['id']);
            }
        }
        if (($form[0] ?? null) === 'enterprise') {
            $group = \EnterpriseDomain::groupFor($form[1]);
            $targets = $record ? \EnterpriseDomain::nextStatusesFor($form[1], (string) $status) : ['draft', 'active', 'submitted', 'approved', 'rejected', 'closed', 'cancelled'];
            foreach ($targets as $target) {
                $verb = in_array($target, ['approved', 'rejected'], true) ? 'approve' : 'manage';
                $actions[] = $A::domain('sor-ext-'.$target, 'تغییر وضعیت به '.SorForms::choiceLabel($target), 'enterprise.transition', \EnterpriseDomain::permission($group, $verb), 'enterprise_'.$group, $form[1])
                    ->fixed(['target' => $target])->with(['note' => ['textarea', 'شرح', ['required' => $target === 'rejected']]]);
            }
            if ($form[1] === 'vendor_offers' && $when('approved', 'active')) {
                $actions[] = $A::domain('sor-ext-purchase', 'ایجاد سفارش خرید پیش‌نویس', 'enterprise.purchase', 'enterprise.commerce.manage', 'enterprise_commerce', 'vendor_offers', 'accounting.purchase.manage')
                    ->then(fn ($o) => '/purchase-docs/'.$o['id']);
            }
        }

        array_push($actions, ...self::postingActions($table, $record, $when));

        return $actions;
    }

    /**
     * Operational actions. Posting only opens a proposal; approval and execution happen in the proposal inbox.
     */
    private static function postingActions(string $table, $record, callable $when): array
    {
        $A = SorAction::class;
        $scope = ShellCompanyScope::current();
        $ready = $scope && SorForms::boot();
        $status = $record?->getAttribute('workflow_status') ?? $record?->getAttribute('status');
        $type = (string) $record?->getAttribute('doc_type');
        $today = ['required' => true, 'default' => class_exists('Jalali') ? \Jalali::todayGregorian() : now('Asia/Tehran')->toDateString()];
        $warehouse = ['ref', 'انبار', ['table' => 'acc_warehouses', 'required' => true]];
        $gl = ['ref', 'حساب دارایی دفتر کل', ['table' => 'acc_accounts', 'required' => true, 'filter' => "active=1 AND allow_posting=1 AND account_type='asset'"]];
        $propose = function (string $tool, array $spec = [], ?string $also = null) use ($A, $record, $scope, $ready) {
            if ($record && $ready) {
                try {
                    $row = ['id' => $record->getKey()] + $record->getAttributes();
                    if (! \ShellPostingDomain::eligible($tool, $scope['workspace_id'], $scope['company_id'], $row)) {
                        return null;
                    }
                } catch (\Throwable) {
                    return null;
                }
            }
            [, $label, $permissions, $module] = \ShellPostingDomain::OPERATIONS[$tool];

            return $A::domain('sor-'.str_replace('_', '-', $tool), 'پیشنهاد '.$label, 'posting.propose', $permissions[0], $module, $tool, $also ?? 'ai.use')
                ->with($spec)
                ->confirmed('این عملیات فقط پیشنهاد می‌سازد. اجرا تنها پس از تأیید در صندوق پیشنهاد و با دکمه اجرا انجام می‌شود.')
                ->then(fn ($o) => '/ai-proposals/'.$o['id']);
        };
        $actions = [];
        if ($table === 'acc_sales_docs') {
            $actions = [
                (! $record || $status === 'draft') ? $propose('shell_confirm_sales_order') : null,
                (! $record || in_array($status, ['approved', 'final'], true)) ? $propose('shell_reserve_sales_stock', ['warehouse_id' => $warehouse, 'notes' => ['text', 'شرح', []]]) : null,
                (! $record || in_array($status, ['approved', 'final'], true)) ? $propose('shell_deliver_sales_stock', ['warehouse_id' => $warehouse, 'delivery_date' => ['date', 'تاریخ تحویل', $today], 'notes' => ['text', 'شرح', []]]) : null,
                (! $record || in_array($status, ['draft', 'approved'], true)) ? $propose('shell_post_sales_invoice') : null,
            ];
        } elseif ($table === 'acc_sales_deliveries' && $when('posted')) {
            $actions[] = $A::domain('sor-sales-invoice-draft', 'صدور پیش‌نویس فاکتور از تحویل', 'sales.invoice_draft', 'accounting.sales.manage', 'finance')
                ->then(fn ($o) => '/sales-docs/'.$o['id']);
        } elseif ($table === 'acc_purchase_docs') {
            if (! $record || str_starts_with($type, 'purchase_invoice_')) {
                $wf = 'draft';
                if ($record && $ready) {
                    $wf = \ApPostingDomain::workflowStatus($scope['workspace_id'], $scope['company_id'], (int) $record->getKey())['status'];
                }
                $actions[] = (! $record || $wf === 'draft') ? $propose('shell_validate_purchase_invoice') : null;
                $actions[] = (! $record || $wf === 'validated') ? $propose('shell_approve_purchase_invoice') : null;
                $actions[] = (! $record || $wf === 'approved') ? $propose('shell_post_purchase_invoice') : null;
                $actions[] = (! $record || $wf === 'posted') ? $propose('shell_reverse_ap_invoice', [
                    'reversal_date' => ['date', 'تاریخ برگشت', $today],
                ]) : null;
            }
            if (! $record || in_array($type, ['purchase_order_goods', 'purchase_invoice_goods'], true)) {
                $actions[] = $propose('shell_inventory_receipt', [
                    'warehouse_id' => $warehouse,
                    'receipt_date' => ['date', 'تاریخ رسید', $today],
                    'purchase_line_id' => ['int', 'شناسه ردیف خرید', ['help' => 'اختیاری؛ برای سفارش تک‌ردیفی خالی بگذارید.']],
                    'accepted_qty' => ['number', 'مقدار پذیرفته‌شده', ['help' => 'اختیاری؛ خالی یعنی کل مانده دریافت.']],
                    'rejected_qty' => ['number', 'مقدار رد‌شده', ['help' => 'اختیاری؛ پیش‌فرض ۰.']],
                    'lines' => ['textarea', 'ردیف‌های دریافت (JSON)', ['help' => 'اختیاری؛ جایگزین مقادیر بالا. نمونه: [{"purchase_line_id":1,"accepted_qty":"6.0000","rejected_qty":"0"}]']],
                    'notes' => ['text', 'شرح', []],
                ], 'inventory.view');
            }
            if (! $record || $type === 'purchase_order_goods') {
                $actions[] = (! $record || $status === 'draft') ? $propose('shell_p2p_approve_order') : null;
                $actions[] = (! $record || in_array($status, ['approved', 'final'], true)) ? $propose('shell_p2p_submit_bill', [
                    'invoice_no' => ['text', 'شماره فاکتور تأمین‌کننده', ['required' => true, 'max' => 120]],
                    'invoice_date' => ['date', 'تاریخ فاکتور', $today],
                    'purchase_line_id' => ['int', 'شناسه ردیف خرید', ['help' => 'اختیاری؛ برای سفارش تک‌ردیفی خالی بگذارید.']],
                    'bill_line_quantity' => ['number', 'مقدار صورتحساب این ردیف', ['help' => 'اختیاری؛ خالی یعنی کل مقدار صورتحساب‌نشده.']],
                    'lines' => ['textarea', 'ردیف‌های صورتحساب (JSON)', ['help' => 'اختیاری؛ نمونه: {"12":{"quantity":"4.0000","unit_price":"1000.00"}}']],
                ]) : null;
            }
        } elseif ($table === 'erp_p2p_vendor_bills') {
            $actions[] = $when('pending') ? $propose('shell_p2p_approve_bill') : null;
            $actions[] = $when('pending') ? $propose('shell_p2p_reject_bill', [
                'reason' => ['text', 'دلیل رد', ['required' => true, 'max' => 1000]],
            ]) : null;
            $actions[] = $when('rejected') ? $propose('shell_p2p_amend_bill', [
                'invoice_date' => ['date', 'تاریخ فاکتور', $today],
                'amend_note' => ['text', 'شرح اصلاح', ['required' => true, 'max' => 1000]],
            ]) : null;
        } elseif ($table === 'erp_mf_production_orders') {
            $actions[] = (! $record || $status === 'draft') ? $propose('shell_mf_approve_order') : null;
            $actions[] = (! $record || $status === 'approved') ? $propose('shell_mf_release_order') : null;
            $actions[] = (! $record || in_array($status, ['released', 'in_progress', 'qc'], true)) ? $propose('shell_mf_issue_materials') : null;
            $actions[] = (! $record || in_array($status, ['released', 'in_progress', 'qc'], true)) ? $propose('shell_mf_record_qc', [
                'decision' => ['choice', 'تصمیم', ['required' => true, 'options' => ['accept' => 'پذیرش', 'reject' => 'رد']]],
                'quantity' => ['number', 'مقدار', ['required' => true]],
                'reason' => ['text', 'دلیل', ['max' => 500]],
            ]) : null;
            $actions[] = (! $record || ! in_array($status, ['draft', 'approved', 'closed', null, ''], true)) ? $propose('shell_mf_record_scrap', [
                'quantity' => ['number', 'مقدار', ['required' => true]],
                'reason' => ['text', 'دلیل', ['required' => true, 'max' => 500]],
                'component_item_id' => ['ref', 'جزء', ['table' => 'acc_items']],
            ]) : null;
            $actions[] = (! $record || in_array($status, ['qc', 'in_progress', 'finished'], true)) ? $propose('shell_mf_receive_fg', [
                'quantity' => ['number', 'مقدار', ['help' => 'خالی = مقدار پذیرفته‌شده دریافت‌نشده']],
            ]) : null;
            $actions[] = (! $record || in_array($status, ['finished', 'qc'], true)) ? $propose('shell_mf_close_order') : null;
            $actions[] = (! $record || ! in_array($status, ['draft', 'approved', 'closed', null, ''], true)) ? $propose('shell_mf_record_work_op', [
                'op_type' => ['text', 'نوع عملیات', ['max' => 40, 'default' => 'work']],
                'minutes' => ['number', 'دقیقه', []],
                'output_qty' => ['number', 'مقدار خروجی', []],
                'notes' => ['text', 'شرح', ['max' => 500]],
            ]) : null;
        } elseif ($table === 'erp_production_boms') {
            $actions[] = (! $record || $status === 'draft') ? $propose('shell_approve_bom') : null;
        } elseif ($table === 'acc_vouchers' && $when('draft')) {
            $actions[] = $propose('shell_post_voucher');
        } elseif ($table === 'acc_fiscal_years' && $when('open')) {
            $actions[] = $propose('shell_close_fiscal_year');
        } elseif ($table === 'erp_ar_receipts') {
            // ActionRequest nulls $record, and $when() is then true for every state.
            // Keep post, reverse, and allocate registered so POST .../actions/.../run can resolve.
            if ($when('draft')) {
                $actions[] = $A::domain('sor-treasury-ar-receipt-confirm', 'تأیید رسید دریافت', 'treasury.ar_receipt_confirm', 'accounting.treasury.manage', 'finance')
                    ->confirmed('این تأیید فقط وضعیت رسید را عوض می‌کند و دفتر را ثبت نمی‌کند.');
            }
            if ($when('approved')) {
                $actions[] = $propose('shell_post_ar_receipt', [], 'accounting.treasury.manage');
            }
            if ($when('posted')) {
                $actions[] = $propose('shell_reverse_ar_receipt', [
                    'reversal_date' => ['date', 'تاریخ برگشت', $today],
                ]);
                $partyId = (int) $record?->getAttribute('party_id');
                $wid = (int) ($scope['workspace_id'] ?? 0);
                $cid = (int) ($scope['company_id'] ?? 0);
                $invoiceFilter = $record && $partyId > 0 && $wid > 0 && $cid > 0
                    ? "party_id=$partyId AND doc_type='invoice' AND id IN (SELECT invoice_doc_id FROM erp_ar_postings WHERE workspace_id=$wid AND company_id=$cid)"
                    : "doc_type='invoice'";
                $remain = '';
                $remainLeft = null;
                if ($record && $ready) {
                    try {
                        $remainLeft = \ArSettlementDomain::unallocatedReceiptAmount($scope['workspace_id'], $scope['company_id'], (int) $record->getKey());
                        $remain = \PurchaseMatchingDomain::fixed($remainLeft, 2);
                    } catch (\Throwable) {
                        $remain = '';
                        $remainLeft = null;
                    }
                }
                if ($remainLeft === null || $remainLeft > 0) {
                    $actions[] = $propose('shell_allocate_ar_receipt', [
                        'invoice_doc_id' => ['ref', 'فاکتور فروش ثبت‌شده', ['table' => 'acc_sales_docs', 'required' => true, 'filter' => $invoiceFilter]],
                        'amount' => ['number', 'مبلغ تخصیص', ['required' => true, 'help' => $remain !== '' ? 'مانده تخصیص‌نیافته رسید: '.$remain : 'سقف مانده تخصیص‌نیافته رسید و مانده باز فاکتور']],
                    ]);
                }
            }
        } elseif ($table === 'erp_ap_payments') {
            if ($when('draft')) {
                $actions[] = $A::domain('sor-treasury-ap-payment-confirm', 'تأیید پرداخت تأمین‌کننده', 'treasury.ap_payment_confirm', 'accounting.treasury.manage', 'finance')
                    ->confirmed('این تأیید فقط وضعیت پرداخت را عوض می‌کند و دفتر را ثبت نمی‌کند.');
            }
            if ($when('approved')) {
                $actions[] = $propose('shell_post_ap_payment', [], 'accounting.treasury.manage');
            }
            if ($when('posted')) {
                $partyId = (int) $record?->getAttribute('party_id');
                $wid = (int) ($scope['workspace_id'] ?? 0);
                $cid = (int) ($scope['company_id'] ?? 0);
                $invoiceFilter = $record && $partyId > 0 && $wid > 0 && $cid > 0
                    ? "party_id=$partyId AND doc_type IN ('purchase_invoice_goods','purchase_invoice_service') AND id IN (SELECT invoice_doc_id FROM erp_ap_postings WHERE workspace_id=$wid AND company_id=$cid AND reversal_voucher_id IS NULL)"
                    : "doc_type IN ('purchase_invoice_goods','purchase_invoice_service')";
                $remain = '';
                $remainLeft = null;
                if ($record && $ready) {
                    try {
                        $remainLeft = \ApSettlementDomain::unallocatedPaymentAmount($scope['workspace_id'], $scope['company_id'], (int) $record->getKey());
                        $remain = \PurchaseMatchingDomain::fixed($remainLeft, 2);
                    } catch (\Throwable) {
                        $remain = '';
                        $remainLeft = null;
                    }
                }
                if ($remainLeft === null || $remainLeft > 0) {
                    $actions[] = $propose('shell_allocate_ap_payment', [
                        'invoice_doc_id' => ['ref', 'فاکتور خرید ثبت‌شده', ['table' => 'acc_purchase_docs', 'required' => true, 'filter' => $invoiceFilter]],
                        'amount' => ['number', 'مبلغ تخصیص', ['required' => true, 'help' => $remain !== '' ? 'مانده تخصیص‌نیافته پرداخت: '.$remain : 'سقف مانده تخصیص‌نیافته پرداخت و مانده باز فاکتور']],
                    ]);
                }
            }
        } elseif ($table === 'acc_checks') {
            // ActionRequest nulls $record; keep registered so POST .../actions/.../run can resolve.
            $terminal = $record && $status !== 'open' && $status !== null && $status !== '';
            if (! $terminal) {
                $direction = (string) ($record?->getAttribute('direction') ?? '');
                $opts = [];
                if (class_exists('TreasuryDomain')) {
                    if ($direction !== '') {
                        $allowed = \TreasuryDomain::allowedTargetStatuses($direction, 'open');
                        $opts = array_intersect_key(\TreasuryDomain::CHECK_STATUS_LABELS, array_flip($allowed));
                    } elseif (! $record) {
                        $opts = array_diff_key(\TreasuryDomain::CHECK_STATUS_LABELS, ['open' => '']);
                    }
                }
                if (! $record || $opts !== []) {
                    $choices = $opts !== [] ? $opts : ['received' => 'وصول', 'paid' => 'پرداخت', 'bounced' => 'برگشتی', 'canceled' => 'باطل'];
                    $actions[] = $propose('shell_transition_check', [
                        'target_status' => ['choice', 'وضعیت هدف', ['required' => true, 'options' => $choices]],
                        'notes' => ['text', 'توضیحات', ['max' => 500]],
                    ]);
                }
            }
        } elseif ($table === 'acc_stock_movements') {
            // ActionRequest nulls $record; eligible() still hides the action on detail when not reversible.
            $actions[] = $propose('shell_reverse_inventory_movement', [
                'notes' => ['text', 'شرح برگشت', ['max' => 1000]],
            ], 'inventory.view');
        } elseif ($table === 'acc_cash_accounts' && (! $record || $record->getAttribute('active'))) {
            $actions[] = $propose('shell_create_check', [
                'direction' => ['choice', 'نوع چک', ['required' => true, 'options' => ['receivable' => 'دریافتنی', 'payable' => 'پرداختنی']]],
                'check_no' => ['text', 'شماره چک', ['required' => true, 'max' => 100]],
                'amount' => ['number', 'مبلغ', ['required' => true]],
                'due_date' => ['date', 'سررسید', $today],
                'party_id' => ['ref', 'طرف حساب', ['table' => 'acc_parties']],
                'notes' => ['text', 'توضیحات', ['max' => 500]],
            ]);
            $actions[] = $A::domain('sor-cash-gl', 'نگاشت به حساب دفتر کل', 'treasury.cash_gl', 'accounting.settings.manage', 'finance')->with(['gl_account_id' => $gl]);
            $actions[] = $A::domain('sor-cash-gl-company', 'نگاشت پیش‌فرض صندوق شرکت', 'treasury.cash_gl_company', 'accounting.settings.manage', 'finance')->with(['cash_gl_account_id' => ['ref', 'حساب نقد/بانک دفتر کل', ['table' => 'acc_accounts', 'required' => true, 'filter' => "active=1 AND allow_posting=1 AND account_type='asset'"]]])->confirmed('این نگاشت فقط fallback شرکت است. نگاشت هر حساب خزانه اولویت دارد.');
        } elseif ($table === 'acc_accounts' && $record && $record->getAttribute('active') && $ready && ShellCompanyScope::rootCan('accounting.settings.manage')) {
            $acc = fn (string $label, bool $required, ?string $accType = null) => ['ref', $label, ['table' => 'acc_accounts', 'required' => $required, 'filter' => "active=1 AND allow_posting=1 AND account_type='".($accType ?? $record->getAttribute('account_type'))."'"]];
            if (in_array($record->getAttribute('account_type'), ['income', 'revenue'], true)) {
                $actions[] = $A::domain('sor-ar-map', 'تنظیم نگاشت حساب‌های دریافتنی (این حساب درآمد)', 'treasury.ar_map', 'accounting.settings.manage', 'finance')->with([
                    'receivable_account_id' => $acc('حساب دریافتنی', true, 'asset'),
                    'revenue_account_id' => $acc('حساب درآمد', true),
                    'tax_account_id' => $acc('حساب مالیات فروش', false, 'liability'),
                ])->confirmed('نگاشت فعلی حساب‌های دریافتنی شرکت جایگزین می‌شود.');
            }
            if (in_array($record->getAttribute('account_type'), ['expense', 'asset'], true)) {
                $actions[] = $A::domain('sor-ap-map', 'تنظیم نگاشت حساب‌های پرداختنی (این حساب خرید/موجودی)', 'treasury.ap_map', 'accounting.settings.manage', 'finance')->with([
                    'payable_account_id' => $acc('حساب پرداختنی', true, 'liability'),
                    'purchase_account_id' => $acc('حساب خرید/موجودی', true),
                    'clearing_account_id' => ['ref', 'حساب واسط', ['table' => 'acc_accounts', 'filter' => "active=1 AND allow_posting=1 AND account_type IN ('liability','asset','expense')"]],
                    'input_vat_account_id' => ['ref', 'حساب مالیات ورودی', ['table' => 'acc_accounts', 'filter' => "active=1 AND allow_posting=1 AND account_type IN ('asset','liability')"]],
                    'ppv_account_id' => ['ref', 'حساب انحراف قیمت خرید', ['table' => 'acc_accounts', 'filter' => "active=1 AND allow_posting=1 AND account_type IN ('expense','income','revenue')"]],
                ])->confirmed('نگاشت فعلی حساب‌های پرداختنی شرکت جایگزین می‌شود.');
            }
        }

        return array_values(array_filter($actions));
    }

    public function resolveFilters(ResourceRequest $request)
    {
        $filters = parent::resolveFilters($request);
        $existing = $filters->pluck('field')->all();
        foreach ($this->fieldsForIndex() as $field) {
            $name = $field->attribute;
            if (in_array($name, $existing, true) || $field->isCustomField() || $field->excludeFromIndexQuery) {
                continue;
            }
            if ($field instanceof SorSelect) {
                if ($field->relationTable) {
                    $filters->push(SelectFilter::make($name, $field->label)->options(fn () => SorRelations::options($field->relationTable, $field->relationFilter === '1=0' ? '1=0' : '1=1')));
                } elseif ($field->choices) {
                    $opts = [];
                    foreach ($field->choices as $v => $l) {
                        $opts[] = ['value' => (string) $v, 'label' => (string) $l];
                    }
                    $filters->push(SelectFilter::make($name, $field->label)->options($opts));
                }
            } elseif (in_array($name, ['status', 'workflow_status', 'stage', 'doc_type'], true) && $field instanceof Text) {
                $filters->push(TextFilter::make($name, $field->label));
            } elseif ($field instanceof Date && ! in_array($name, ['created_at', 'updated_at'], true)) {
                $filters->push(DateFilter::make($name, $field->label));
            }
        }

        return $filters;
    }

    public function cards(): array
    {
        $table = static::tableName();
        if (! in_array($table, self::DASHBOARD, true)) {
            return [];
        }
        $class = static::class;

        return [
            (new SorRecentCard($class))->onlyOnDashboard()->canSee(fn () => Auth::check()
                && (Auth::user()->isSuperAdmin() || Auth::user()->can(static::$permission))
                && ShellCompanyScope::current() !== null),
        ];
    }

    public function authorizedToCreateRecord(): bool
    {
        if (static::$reportOnly || static::form() === null) {
            return false;
        }

        return $this->capabilities()['create'];
    }

    public function capabilities(): array
    {
        $form = static::form();
        $user = Auth::user();
        $denial = \Modules\AiBridge\Support\ShellPermission::denial($user, static::$permission);
        $view = $denial === null;
        $caps = [
            'create' => false,
            'update' => false,
            'delete' => false,
            'export' => $view,
            'view' => $view,
            'denial' => $denial,
            'message' => $denial ? \Modules\AiBridge\Support\ShellPermission::message($denial) : null,
            'family' => $form[0] ?? null,
        ];
        if ($form && $view && SorForms::boot()) {
            foreach (['create', 'update', 'delete'] as $verb) {
                $caps[$verb] = SorWriter::allowed($form, $verb, $user);
            }
            $module = \ShellFormDomain::module($form[0], $form[1]);
            if (! SorModules::enabled($module)) {
                $caps['disabled_module'] = SorModules::title($module);
            }
            $caps['entity'] = $form[1];
            $caps['has_lines'] = $form[0] === 'draft' && SorForms::lineSpec($form[1]) !== [];
        }

        return $caps;
    }

    public function jsonSerialize(): array
    {
        return [
            'name' => $this->name(),
            'singularName' => $this->singularName(),
            'label' => $this->label(),
            'singularLabel' => $this->singularLabel(),
            'icon' => static::$icon,
            'detailPage' => $this->getDetailPage(),
            'globallySearchable' => static::$globallySearchable,
            'fieldsCustomizable' => CustomFieldSchemaTarget::exposesFieldsMenu($this),
            'acceptsUniqueCustomFields' => false,
            'hasDetailView' => static::$hasDetailView,
            'authorizedToCreate' => $this->authorizedToCreateRecord(),
            'authorizedToImport' => false,
            'authorizedToExport' => Gate::allows('export', static::$model),
            'usesSoftDeletes' => false,
        ];
    }

    /**
     * Domain-computed values are not physical SoR columns.
     * ResourceTable still SELECTs index attributes, so the query uses a stub
     * and the model accessor fills the displayed amount.
     */
    protected function computedNumeric(string $attribute, string $label): Numeric
    {
        if (! preg_match('/^[a-z_]+$/', $attribute)) {
            throw new \InvalidArgumentException('computed_attribute_invalid');
        }

        return Numeric::make($attribute, $label)
            ->searchable(false)
            ->tapIndexColumn(function (Column $column) use ($attribute) {
                $column->queryAs(DB::raw('0 as `'.$attribute.'`'))
                    ->sortable(false)
                    ->appends($attribute);
            });
    }

    /**
     * Domain-computed dates are not physical SoR columns.
     * Canonical value stays Gregorian Y-m-d; Date field display uses Jalali.
     */
    protected function computedDate(string $attribute, string $label): Date
    {
        if (! preg_match('/^[a-z_]+$/', $attribute)) {
            throw new \InvalidArgumentException('computed_attribute_invalid');
        }

        return Date::make($attribute, $label)
            ->searchable(false)
            ->tapIndexColumn(function (Column $column) use ($attribute) {
                $column->queryAs(DB::raw('NULL as `'.$attribute.'`'))
                    ->sortable(false)
                    ->appends($attribute);
            });
    }
}
