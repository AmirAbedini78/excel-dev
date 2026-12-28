<?php

namespace Modules\AiBridge\Resources;

use Illuminate\Pagination\LengthAwarePaginator;
use Modules\Core\Table\Table;

class SorReadTable extends Table
{
    public bool $withViews = true;

    public bool $withActionsColumn = false;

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
