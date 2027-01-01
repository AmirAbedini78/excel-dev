<?php

namespace Modules\Assistant\Resources;

use Modules\AiBridge\Resources\SorReadResource;
use Modules\Assistant\Models\AiJob as AiJobModel;
use Modules\Core\Contracts\Resources\AcceptsCustomFields;
use Modules\Core\Contracts\Resources\Tableable;
use Modules\Core\Contracts\Resources\WithResourceRoutes;
use Modules\Core\Fields\CreatedAt;
use Modules\Core\Fields\ID;
use Modules\Core\Fields\Text;
use Modules\Core\Fields\UpdatedAt;
use Modules\Core\Filters\Text as TextFilter;
use Modules\Core\Http\Requests\ResourceRequest;
use Modules\Core\Menu\MenuItem;
use Modules\Core\Table\Column;

class AiJob extends SorReadResource implements AcceptsCustomFields, Tableable, WithResourceRoutes
{
    public static string $model = AiJobModel::class;

    public static string $title = 'job_type';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'Collection';

    public static bool $fieldsCustomizable = true;

    protected static string $permission = 'ai.use';


    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/ai-jobs')
                ->icon(static::$icon)
                ->position(20)
                ->singularName(static::singularLabel()),
        ];
    }

    public function fields(ResourceRequest $request): array
    {
        return [
            ID::make()->hidden(),
            Text::make('job_type', __('assistant::assistant.fields.job_type'))
                ->primary()
                ->tapIndexColumn(fn (Column $column) => $column->width('280px')->minWidth('180px')->primary()->route('/ai-jobs/{id}')),
            Text::make('status', __('assistant::assistant.fields.status')),
            Text::make('required_capability', __('assistant::assistant.fields.required_capability')),
            CreatedAt::make()->hidden(),
            UpdatedAt::make()->hidden(),
        ];
    }

    public function filters(ResourceRequest $request): array
    {
        return [
            TextFilter::make('status', static::singularLabel())->withoutNullOperators(),
        ];
    }

    public static function label(): string
    {
        return __('assistant::assistant.aijob.plural');
    }

    public static function singularLabel(): string
    {
        return __('assistant::assistant.aijob.singular');
    }
}
