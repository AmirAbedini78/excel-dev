<?php

namespace Modules\AiBridge\Resources;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Modules\AiBridge\Fields\SorSelect;
use Modules\AiBridge\Support\ShellCompanyScope;
use Modules\AiBridge\Support\SorForms;
use Modules\AiBridge\Support\SorRelations;
use Modules\Core\Table\Table;

class SorReadTable extends Table
{
    public bool $withViews = true;

    public bool $withActionsColumn = false;

    protected function transformResult(LengthAwarePaginator $result): LengthAwarePaginator
    {
        $rows = $result->getCollection();
        foreach ($this->getQueryableUserColumns() as $column) {
            $field = $column->field;
            if ($field instanceof SorSelect && $field->relationTable) {
                SorRelations::preload($field->relationTable, $rows->map(fn ($m) => $m->getAttribute($field->attribute))->all());
            }
        }
        $this->hydrateSettlement($rows);
        $this->hydrateJalaliDates($rows);

        return parent::transformResult($result);
    }

    /**
     * Table JSON copies model attributes, not field resolveUsing.
     * Fill remaining/open amounts so the index matches the detail page.
     */
    private function hydrateSettlement(Collection $rows): void
    {
        if ($rows->isEmpty()) {
            return;
        }
        $table = (string) $rows->first()->getTable();
        if (! in_array($table, ['erp_ar_receipts', 'erp_ap_payments', 'acc_sales_docs', 'acc_purchase_docs'], true)) {
            return;
        }
        $scope = ShellCompanyScope::current();
        if (! $scope || ! SorForms::boot()) {
            return;
        }
        $wid = (int) $scope['workspace_id'];
        $cid = (int) $scope['company_id'];
        foreach ($rows as $model) {
            $id = (int) $model->getKey();
            if (in_array($table, ['erp_ar_receipts', 'erp_ap_payments'], true)) {
                $kind = $table === 'erp_ar_receipts' ? 'ar' : 'ap';
                $view = \ShellPostingDomain::cashSettlementView(
                    $kind,
                    $wid,
                    $cid,
                    $id,
                    (string) $model->getAttribute('status'),
                    (string) $model->getAttribute('amount')
                );
                $model->setAttribute('unallocated_amount', $view['unallocated']);
                $model->setAttribute('settlement_label', $view['settlement_label']);
                continue;
            }
            $kind = $table === 'acc_sales_docs' ? 'ar' : 'ap';
            $type = (string) $model->getAttribute('doc_type');
            if ($kind === 'ar' && $type !== 'invoice') {
                $model->setAttribute('open_amount', null);
                $model->setAttribute('settlement_label', '—');
                continue;
            }
            if ($kind === 'ap' && ! str_starts_with($type, 'purchase_invoice_')) {
                $model->setAttribute('open_amount', null);
                $model->setAttribute('settlement_label', '—');
                continue;
            }
            $view = \ShellPostingDomain::invoiceSettlementView($kind, $wid, $cid, $id);
            $model->setAttribute('open_amount', $view['open_amount']);
            $model->setAttribute('settlement_label', $view['settlement_label']);
        }
    }

    private function hydrateJalaliDates(Collection $rows): void
    {
        if ($rows->isEmpty()) {
            return;
        }
        $table = (string) $rows->first()->getTable();
        if ($table !== 'acc_checks' || ! SorForms::boot() || ! class_exists('Jalali')) {
            return;
        }
        foreach ($rows as $model) {
            $raw = (string) $model->getAttribute('due_date');
            if ($raw !== '') {
                $model->setAttribute('due_date', \Jalali::fromGregorian($raw));
            }
        }
    }

    protected function tapResult(LengthAwarePaginator $response): void
    {
        $response->getCollection()->transform(function ($row) {
            if (! is_array($row)) {
                return $row;
            }

            $row['authorizations'] = array_merge($row['authorizations'] ?? [], [
                'create' => false,
                'update' => false,
                'delete' => false,
                'bulkDelete' => false,
            ]);

            if (isset($row['_edit_disabled']) && is_array($row['_edit_disabled'])) {
                foreach ($row['_edit_disabled'] as $attribute => $disabled) {
                    $row['_edit_disabled'][$attribute] = true;
                }
            }

            return $row;
        });
    }
}
