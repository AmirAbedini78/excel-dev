<?php

namespace Modules\Inventory\Resources;

use Modules\AiBridge\Resources\SorReadResource;
use Modules\Core\Contracts\Resources\AcceptsCustomFields;
use Modules\Core\Contracts\Resources\Tableable;
use Modules\Core\Contracts\Resources\WithResourceRoutes;
use Modules\Core\Fields\CreatedAt;
use Modules\Core\Fields\Date;
use Modules\Core\Fields\ID;
use Modules\Core\Fields\Text;
use Modules\Core\Fields\UpdatedAt;
use Modules\Core\Filters\Text as TextFilter;
use Modules\Core\Http\Requests\ResourceRequest;
use Modules\Core\Menu\MenuItem;
use Modules\Core\Table\Column;
use Modules\Inventory\Models\InventoryDoc as InventoryDocModel;

class InventoryDoc extends SorReadResource implements AcceptsCustomFields, Tableable, WithResourceRoutes
{
    public static string $model = InventoryDocModel::class;

    public static string $title = 'document_no';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'DocumentText';

    public static bool $fieldsCustomizable = true;

    protected static string $permission = 'inventory.view';

    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/inventory-docs')
                ->icon(static::$icon)
                ->position(20)
                ->singularName(static::singularLabel()),
        ];
    }

    public function fields(ResourceRequest $request): array
    {
        return [
            ID::make()->hidden(),
            Text::make('document_no', __('inventory::inventory.fields.document_no'))
                ->primary()
                ->tapIndexColumn(fn (Column $column) => $column->width('280px')->minWidth('180px')->primary()->route('/inventory-docs/{id}')),
            Text::make('doc_type', __('inventory::inventory.fields.doc_type')),
            Date::make('document_date', __('inventory::inventory.fields.document_date')),
            Text::make('status', __('inventory::inventory.fields.status')),
            CreatedAt::make()->hidden(),
            UpdatedAt::make()->hidden(),
        ];
    }

    public function filters(ResourceRequest $request): array
    {
        return [
            TextFilter::make('document_no', static::singularLabel())->withoutNullOperators(),
        ];
    }

    public static function label(): string
    {
        return __('inventory::inventory.inventorydoc.plural');
    }

    public static function singularLabel(): string
    {
        return __('inventory::inventory.inventorydoc.singular');
    }
}
