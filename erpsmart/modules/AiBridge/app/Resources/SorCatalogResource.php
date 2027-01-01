<?php

namespace Modules\AiBridge\Resources;

use Modules\AiBridge\Fields\SorSelect;
use Modules\AiBridge\Support\SorForms;
use Modules\Core\Contracts\Resources\Tableable;
use Modules\Core\Contracts\Resources\WithResourceRoutes;
use Modules\Core\Fields\CreatedAt;
use Modules\Core\Fields\ID;
use Modules\Core\Fields\Text;
use Modules\Core\Filters\Text as TextFilter;
use Modules\Core\Http\Requests\ResourceRequest;
use Modules\Core\Table\Column;

/**
 * Resource whose fields come from a ShellFormDomain catalog entry.
 */
abstract class SorCatalogResource extends SorReadResource implements Tableable, WithResourceRoutes
{
    public static bool $hasDetailView = true;

    public static string $orderByDir = 'desc';

    protected static string $route = '';

    protected static string $langKey = '';

    /** Read-only columns shown alongside the form fields. */
    protected static array $extraColumns = [];

    public static function name(): string
    {
        return static::$route;
    }

    public static function singularName(): string
    {
        return static::$route;
    }

    public static function label(): string
    {
        return __('workbench::workbench.resources.'.static::$langKey);
    }

    public static function singularLabel(): string
    {
        return static::label();
    }

    public function fields(ResourceRequest $request): array
    {
        $form = static::form();
        $spec = $form ? SorForms::spec($form) : [];
        $fields = [ID::make()->hidden()];
        $i = 0;
        $title = static::$title;
        if (! isset($spec[$title])) {
            $fields[] = $this->primaryColumn(Text::make($title, __('workbench::workbench.columns.'.$title)));
        }
        foreach ($spec as $name => $def) {
            $field = SorForms::field($name, $def);
            if ($name === $title) {
                $this->primaryColumn($field);
            } elseif ($def[0] === 'textarea' || $i > 5) {
                $field->hideFromIndex();
            }
            $fields[] = $field;
            $i++;
        }
        foreach (static::$extraColumns as $column) {
            if (isset($spec[$column])) {
                continue;
            }
            $label = __('workbench::workbench.columns.'.$column);
            $fields[] = $column === 'status' && in_array($form[0] ?? '', ['suite', 'enterprise'], true)
                ? SorSelect::make('status', $label)->choices(array_combine(
                    $s = ['draft', 'submitted', 'approved', 'rejected', 'active', 'closed', 'cancelled', 'pending', 'converted'],
                    array_map([SorForms::class, 'choiceLabel'], $s)
                ))
                : Text::make($column, $label);
        }
        $fields[] = CreatedAt::make()->hidden();

        return $fields;
    }

    public function filters(ResourceRequest $request): array
    {
        return [TextFilter::make(static::$title, static::singularLabel())->withoutNullOperators()];
    }

    private function primaryColumn($field)
    {
        return $field->primary()->tapIndexColumn(fn (Column $column) => $column->primary()->route('/'.static::$route.'/{id}'));
    }
}
