<?php

namespace Modules\Assistant\Resources;

use Modules\AiBridge\Resources\SorReadResource;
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
use Modules\Assistant\Models\AiProposal as AiProposalModel;

class AiProposal extends SorReadResource implements Tableable, WithResourceRoutes
{
    public static string $model = AiProposalModel::class;

    public static string $title = 'summary';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'Inbox';

    public static bool $fieldsCustomizable = false;

    protected static string $permission = 'ai.use';

    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/ai-proposals')
                ->icon(static::$icon)
                ->position(20)
                ->singularName(static::singularLabel()),
        ];
    }

    public function fields(ResourceRequest $request): array
    {
        return [
            ID::make()->hidden(),
            Text::make('summary', __('assistant::assistant.fields.summary'))
                ->primary()
                ->tapIndexColumn(fn (Column $column) => $column->width('280px')->minWidth('180px')->primary()->route('/ai-proposals/{id}')),
            Text::make('tool_name', __('assistant::assistant.fields.tool_name')),
            Text::make('status', __('assistant::assistant.fields.status')),
            Text::make('risk_level', __('assistant::assistant.fields.risk_level')),
            Numeric::make('row_version', __('assistant::assistant.fields.row_version')),
            Text::make('proposed_at', __('assistant::assistant.fields.proposed_at')),
        ];
    }

    public function filters(ResourceRequest $request): array
    {
        return [
            TextFilter::make('summary', static::singularLabel())->withoutNullOperators(),
        ];
    }

    public static function label(): string
    {
        return __('assistant::assistant.aiproposal.plural');
    }

    public static function singularLabel(): string
    {
        return __('assistant::assistant.aiproposal.singular');
    }
}
