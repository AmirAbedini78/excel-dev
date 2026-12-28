<?php

namespace Modules\AiBridge\Resources;

use Illuminate\Pagination\LengthAwarePaginator;
use Modules\AiBridge\Fields\SorSelect;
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

        return parent::transformResult($result);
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
