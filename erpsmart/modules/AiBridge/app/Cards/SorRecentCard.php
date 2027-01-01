<?php

namespace Modules\AiBridge\Cards;

use Illuminate\Http\Request;
use Modules\AiBridge\Support\SorForms;
use Modules\Core\Card\TableCard;
use Throwable;

/**
 * Latest company-scoped rows of one SoR resource. Never cached across scopes.
 */
class SorRecentCard extends TableCard
{
    public function __construct(private string $resourceClass) {}

    public function resolve(Request $request): mixed
    {
        return $this->value($request);
    }

    public function uriKey(): string
    {
        return 'sor-recent-'.$this->resourceClass::name();
    }

    public function name(): string
    {
        return 'آخرین '.$this->resourceClass::label();
    }

    public function emptyText(): ?string
    {
        return 'رکوردی برای شرکت فعال ثبت نشده است.';
    }

    public function fields(): array
    {
        return [
            ['key' => 'display_name', 'label' => $this->resourceClass::singularLabel()],
            ['key' => 'state', 'label' => 'وضعیت'],
        ];
    }

    public function items(Request $request): iterable
    {
        $resource = new $this->resourceClass;
        try {
            $rows = $resource->newQuery()->orderByDesc('id')->limit(8)->get();
        } catch (Throwable) {
            return [];
        }

        return $rows->map(function ($row) use ($resource) {
            $state = $row->getAttribute('workflow_status') ?? $row->getAttribute('stage') ?? $row->getAttribute('status') ?? '';

            return [
                'id' => $row->getKey(),
                'display_name' => (string) ($row->getAttribute($resource::$title) ?? '#'.$row->getKey()),
                'state' => SorForms::choiceLabel((string) $state),
                'path' => $resource->viewRouteFor($row),
            ];
        })->values();
    }
}
