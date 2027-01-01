<?php

namespace Modules\PartyCrm\Resources;

use Modules\AiBridge\Resources\SorReadResource;
use Modules\Core\Contracts\Resources\Tableable;
use Modules\Core\Contracts\Resources\WithResourceRoutes;
use Modules\Core\Fields\CreatedAt;
use Modules\Core\Fields\ID;
use Modules\Core\Fields\Numeric;
use Modules\Core\Fields\Text;
use Modules\Core\Fields\UpdatedAt;
use Modules\Core\Filters\Text as TextFilter;
use Modules\Core\Http\Requests\ResourceRequest;
use Modules\Core\Menu\MenuItem;
use Modules\Core\Table\Column;
use Modules\PartyCrm\Models\CrmOpportunity as CrmOpportunityModel;

class CrmOpportunity extends SorReadResource implements Tableable, WithResourceRoutes
{
    public static string $model = CrmOpportunityModel::class;

    public static string $title = 'title';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'Collection';

    public static bool $fieldsCustomizable = false;

    protected static string $permission = 'crm.view';


    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/crm-opportunities')
                ->icon(static::$icon)
                ->position(20)
                ->singularName(static::singularLabel()),
        ];
    }

    public function fields(ResourceRequest $request): array
    {
        return [
            ID::make()->hidden(),
            Text::make('opportunity_no', __('partycrm::partycrm.fields.opportunity_no')),
            Text::make('title', __('partycrm::partycrm.fields.title'))
                ->primary()
                ->tapIndexColumn(fn (Column $column) => $column->width('280px')->minWidth('180px')->primary()->route('/crm-opportunities/{id}')),
            Numeric::make('party_id', __('partycrm::partycrm.fields.party_id')),
            Text::make('stage', __('partycrm::partycrm.fields.stage')),
            Text::make('status', __('partycrm::partycrm.fields.status')),
            Numeric::make('amount_irr', __('partycrm::partycrm.fields.amount_irr')),
            CreatedAt::make()->hidden(),
            UpdatedAt::make()->hidden(),
        ];
    }

    public function filters(ResourceRequest $request): array
    {
        return [
            TextFilter::make('title', static::singularLabel())->withoutNullOperators(),
        ];
    }

    public static function label(): string
    {
        return __('partycrm::partycrm.crmopportunity.plural');
    }

    public static function singularLabel(): string
    {
        return __('partycrm::partycrm.crmopportunity.singular');
    }
}
