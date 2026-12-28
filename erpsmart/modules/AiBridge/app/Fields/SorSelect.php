<?php

namespace Modules\AiBridge\Fields;

use Modules\AiBridge\Support\SorRelations;
use Modules\Core\Fields\Select;
use Modules\Core\Table\Column;

/**
 * Select whose options are resolved only for form requests.
 * Index cells and exports show the label instead of the stored key.
 */
class SorSelect extends Select
{
    public ?string $relationTable = null;

    public ?string $relationFilter = null;

    public array $choices = [];

    public bool $alwaysOptions = false;

    public function relation(string $table, ?string $filter = null): static
    {
        $this->relationTable = $table;
        $this->relationFilter = $filter;
        $this->searchable(false);
        $this->resolveUsing(fn ($model, $attribute) => (int) $model->getAttribute($attribute) ?: null);

        return $this->labelled();
    }

    public function choices(array $choices): static
    {
        $this->choices = $choices;

        return $this->labelled();
    }

    public function alwaysOptions(): static
    {
        $this->alwaysOptions = true;

        return $this;
    }

    public function labelFor(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if ($this->relationTable) {
            return SorRelations::label($this->relationTable, $value);
        }

        return (string) ($this->choices[$value] ?? $value);
    }

    public function resolveOptions(): array
    {
        $path = request()->path();
        if (! $this->alwaysOptions && ! str_ends_with($path, 'create-fields') && ! str_ends_with($path, 'update-fields')) {
            return [];
        }
        $current = null;
        if (! $this->alwaysOptions && str_ends_with($path, 'update-fields') && ($id = (int) request()->route('resourceId'))) {
            $name = (string) request()->route('resource');
            $key = 'shell.record.'.$name.$id;
            if (! request()->attributes->has($key)) {
                $resource = \Modules\Core\Facades\Innoclapps::resourceByName($name);
                request()->attributes->set($key, $resource?->newQuery()->find($id));
            }
            $current = request()->attributes->get($key)?->getAttribute($this->attribute);
        }
        if ($this->relationTable) {
            return SorRelations::options($this->relationTable, $this->relationFilter, (int) $current);
        }
        if ($current !== null && $current !== '' && ! isset($this->choices[$current])) {
            $this->choices[$current] = $current;
        }
        $out = [];
        foreach ($this->choices as $value => $label) {
            $out[] = ['value' => (string) $value, 'label' => (string) $label];
        }

        return $out;
    }

    public function indexComponent(): ?string
    {
        return 'index-text-field';
    }

    private function labelled(): static
    {
        $this->displayUsing(fn ($model, $value) => $this->labelFor($value));
        $this->tapIndexColumn(fn (Column $column) => $column->fillRowDataUsing(function (array &$row, $model) {
            $row[$this->attribute] = $this->labelFor($model->getAttribute($this->attribute));
        }));

        return $this;
    }
}
