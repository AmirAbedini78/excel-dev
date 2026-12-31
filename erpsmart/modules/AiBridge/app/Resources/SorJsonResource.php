<?php

namespace Modules\AiBridge\Resources;

use Modules\AiBridge\Fields\SorSelect;
use Modules\AiBridge\Support\SorIranMoney;
use Modules\AiBridge\Support\SorRelations;
use Modules\Core\Facades\Innoclapps;
use Modules\Core\Resource\JsonResource;

/**
 * Keeps raw keys for form hydration and adds display labels for the detail page.
 */
class SorJsonResource extends JsonResource
{
    public function toArray($request): array
    {
        return $this->withCommonData(parent::toArray($request), $request);
    }

    protected function withCommonData(array $data, $request): array
    {
        $resource = Innoclapps::resourceByModel($this->resource);
        if ($resource && ! is_null($this->actions)) {
            $previous = $resource->for;
            $resource->for($this->resource);
            $this->actions = $resource->resolveActions($request);
            $resource->for($previous);
        }
        $data = parent::withCommonData($data, $request);
        if (! $resource || ! $this->userCanViewCurrentResource()) {
            return $data;
        }

        $labels = [];
        $links = [];
        $fields = [];
        foreach ($resource->fieldsForDetail() as $field) {
            $name = $field->attribute;
            if (in_array($name, ['id', 'created_at', 'updated_at'], true)) {
                continue;
            }
            $fields[] = ['attribute' => $name, 'label' => $field->label, 'primary' => $name === $resource::$title];
            if ($field instanceof SorSelect) {
                $value = $field->resolve($this->resource);
                $labels[$name] = $field->labelFor($value);
                if ($field->relationTable && $value) {
                    $links[$name] = SorRelations::route($field->relationTable, (int) $value);
                }
            } elseif ($field->isCustomField() && $field->isOptionable() && ! $field->isMultiOptionable()) {
                $labels[$name] = $field->resolveForDisplay($this->resource);
            } elseif ($field instanceof \Modules\Core\Fields\Numeric
                && (($field->meta()['iranLedgerMoney'] ?? false) || SorIranMoney::isMoneyAttribute($name))) {
                $labels[$name] = $field->resolveForDisplay($this->resource);
            }
        }
        $data['_labels'] = (object) $labels;
        $data['_links'] = (object) $links;
        $data['_fields'] = $fields;

        return $data;
    }
}
