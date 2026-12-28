<?php

namespace Modules\PartyCrm\Resources;

use Modules\AiBridge\Resources\SorReadResource;
use Modules\Core\Contracts\Resources\Tableable;
use Modules\Core\Contracts\Resources\WithResourceRoutes;
use Modules\Core\Fields\Boolean;
use Modules\Core\Fields\CreatedAt;
use Modules\Core\Fields\ID;
use Modules\Core\Fields\Numeric;
use Modules\Core\Fields\Text;
use Modules\Core\Fields\UpdatedAt;
use Modules\Core\Filters\Text as TextFilter;
use Modules\Core\Http\Requests\ResourceRequest;
use Modules\Core\Menu\MenuItem;
use Modules\Core\Table\Column;
use Modules\PartyCrm\Models\CrmPartyContact as CrmPartyContactModel;

class CrmPartyContact extends SorReadResource implements Tableable, WithResourceRoutes
{
    public static string $model = CrmPartyContactModel::class;

    public static string $title = 'full_name';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'Collection';

    public static bool $fieldsCustomizable = false;

    protected static string $permission = 'crm.view';


    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/crm-party-contacts')
                ->icon(static::$icon)
                ->position(20)
                ->singularName(static::singularLabel()),
        ];
    }

    public function fields(ResourceRequest $request): array
    {
        return [
            ID::make()->hidden(),
            Text::make('full_name', __('partycrm::partycrm.fields.full_name'))
                ->primary()
                ->tapIndexColumn(fn (Column $column) => $column->width('280px')->minWidth('180px')->primary()->route('/crm-party-contacts/{id}')),
            Numeric::make('party_id', __('partycrm::partycrm.fields.party_id')),
            Text::make('job_title', __('partycrm::partycrm.fields.job_title')),
            Text::make('mobile', __('partycrm::partycrm.fields.mobile')),
            Boolean::make('is_primary', __('partycrm::partycrm.fields.is_primary')),
            CreatedAt::make()->hidden(),
            UpdatedAt::make()->hidden(),
        ];
    }

    public function filters(ResourceRequest $request): array
    {
        return [
            TextFilter::make('full_name', static::singularLabel())->withoutNullOperators(),
        ];
    }

    public static function label(): string
    {
        return __('partycrm::partycrm.crmpartycontact.plural');
    }

    public static function singularLabel(): string
    {
        return __('partycrm::partycrm.crmpartycontact.singular');
    }
}
