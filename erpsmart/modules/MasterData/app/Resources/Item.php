<?php

namespace Modules\MasterData\Resources;

use Modules\AiBridge\Resources\SorReadResource;
use Modules\Core\Contracts\Resources\AcceptsCustomFields;
use Modules\Core\Contracts\Resources\Tableable;
use Modules\Core\Contracts\Resources\WithResourceRoutes;
use Modules\Core\Fields\Boolean;
use Modules\Core\Fields\CreatedAt;
use Modules\Core\Fields\Date;
use Modules\Core\Fields\ID;
use Modules\Core\Fields\Numeric;
use Modules\Core\Fields\Text;
use Modules\Core\Fields\UpdatedAt;
use Modules\Core\Filters\Text as TextFilter;
use Modules\Core\Http\Requests\ResourceRequest;
use Modules\Core\Menu\MenuItem;
use Modules\Core\Table\Column;
use Modules\MasterData\Models\Item as ItemModel;

class Item extends SorReadResource implements AcceptsCustomFields, Tableable, WithResourceRoutes
{
    public static string $model = ItemModel::class;

    public static string $title = 'name';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'Cube';

    public static bool $fieldsCustomizable = true;

    protected static string $permission = 'accounting.master.view';

    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/items')
                ->icon(static::$icon)
                ->position(20)
                ->singularName(static::singularLabel()),
        ];
    }

    public function fields(ResourceRequest $request): array
    {
        return [
            ID::make()->hidden(),
            Text::make('code', __('masterdata::masterdata.fields.code')),
            Text::make('name', __('masterdata::masterdata.fields.name'))
                ->primary()
                ->tapIndexColumn(fn (Column $column) => $column->width('280px')->minWidth('180px')->primary()->route('/items/{id}')),
            Text::make('item_type', __('masterdata::masterdata.fields.item_type')),
            Text::make('barcode', __('masterdata::masterdata.fields.barcode')),
            Numeric::make('purchase_price_1', __('masterdata::masterdata.fields.purchase_price_1')),
            Numeric::make('min_stock', __('masterdata::masterdata.fields.min_stock')),
            Numeric::make('max_stock', __('masterdata::masterdata.fields.max_stock')),
            Boolean::make('active', __('masterdata::masterdata.fields.active')),
            CreatedAt::make()->hidden(),
            UpdatedAt::make()->hidden(),
        ];
    }

    public function filters(ResourceRequest $request): array
    {
        return [
            TextFilter::make('name', static::singularLabel())->withoutNullOperators(),
        ];
    }

    public static function label(): string
    {
        return __('masterdata::masterdata.item.plural');
    }

    public static function singularLabel(): string
    {
        return __('masterdata::masterdata.item.singular');
    }

    public function table(\Illuminate\Database\Eloquent\Builder $query, \Modules\Core\Http\Requests\ResourceRequest $request, string $identifier): \Modules\Core\Table\Table
    {
        $this->constrainToDomain($query);

        return parent::table($query, $request, $identifier);
    }

    public function displayQuery(): \Illuminate\Database\Eloquent\Builder
    {
        $query = parent::displayQuery();
        $this->constrainToDomain($query);

        return $query;
    }

    protected function constrainToDomain(\Illuminate\Database\Eloquent\Builder $query): void
    {
        $recordId = (int) request()->route('resourceId');
        $ids = $recordId > 0
            ? (\Modules\AiBridge\Support\MasterDataDomainRead::itemExists($recordId) ? [$recordId] : [])
            : \Modules\AiBridge\Support\MasterDataDomainRead::itemIds();

        if ($ids === []) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->whereIn($query->getModel()->getTable().'.id', $ids);
    }
}
