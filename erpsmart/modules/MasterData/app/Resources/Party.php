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
use Modules\MasterData\Models\Party as PartyModel;

class Party extends SorReadResource implements AcceptsCustomFields, Tableable, WithResourceRoutes
{
    public static string $model = PartyModel::class;

    public static string $title = 'name';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'Users';

    public static bool $fieldsCustomizable = true;

    protected static string $permission = 'accounting.master.view';

    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/parties')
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
                ->tapIndexColumn(fn (Column $column) => $column->width('280px')->minWidth('180px')->primary()->route('/parties/{id}')),
            Text::make('party_type', __('masterdata::masterdata.fields.party_type')),
            Text::make('national_id', __('masterdata::masterdata.fields.national_id')),
            Text::make('economic_code', __('masterdata::masterdata.fields.economic_code')),
            Text::make('mobile', __('masterdata::masterdata.fields.mobile')),
            Text::make('phone', __('masterdata::masterdata.fields.phone')),
            Numeric::make('credit_limit', __('masterdata::masterdata.fields.credit_limit')),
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
        return __('masterdata::masterdata.party.plural');
    }

    public static function singularLabel(): string
    {
        return __('masterdata::masterdata.party.singular');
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
            ? (\Modules\AiBridge\Support\MasterDataDomainRead::partyExists($recordId) ? [$recordId] : [])
            : \Modules\AiBridge\Support\MasterDataDomainRead::partyIds();

        if ($ids === []) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->whereIn($query->getModel()->getTable().'.id', $ids);
    }
}
