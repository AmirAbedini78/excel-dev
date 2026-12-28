<?php

namespace Modules\PartyCrm\Resources;

use Modules\AiBridge\Resources\SorReadResource;
use Modules\Core\Contracts\Resources\Tableable;
use Modules\Core\Contracts\Resources\WithResourceRoutes;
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
use Modules\PartyCrm\Models\CrmActivity as CrmActivityModel;

class CrmActivity extends SorReadResource implements Tableable, WithResourceRoutes
{
    public static string $model = CrmActivityModel::class;

    public static string $title = 'subject';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'Collection';

    public static bool $fieldsCustomizable = false;

    protected static string $permission = 'crm.view';


    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/crm-activities')
                ->icon(static::$icon)
                ->position(20)
                ->singularName(static::singularLabel()),
        ];
    }

    public function fields(ResourceRequest $request): array
    {
        return [
            ID::make()->hidden(),
            Text::make('activity_no', __('partycrm::partycrm.fields.activity_no')),
            Text::make('subject', __('partycrm::partycrm.fields.subject'))
                ->primary()
                ->tapIndexColumn(fn (Column $column) => $column->width('280px')->minWidth('180px')->primary()->route('/crm-activities/{id}')),
            Numeric::make('party_id', __('partycrm::partycrm.fields.party_id')),
            Text::make('activity_type', __('partycrm::partycrm.fields.activity_type')),
            Text::make('status', __('partycrm::partycrm.fields.status')),
            Date::make('activity_date', __('partycrm::partycrm.fields.activity_date')),
            CreatedAt::make()->hidden(),
            UpdatedAt::make()->hidden(),
        ];
    }

    public function filters(ResourceRequest $request): array
    {
        return [
            TextFilter::make('subject', static::singularLabel())->withoutNullOperators(),
        ];
    }

    public static function label(): string
    {
        return __('partycrm::partycrm.crmactivity.plural');
    }

    public static function singularLabel(): string
    {
        return __('partycrm::partycrm.crmactivity.singular');
    }
}
