<?php

namespace Modules\AiBridge\Actions;

use Closure;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Modules\AiBridge\Fields\SorSelect;
use Modules\AiBridge\Support\SorForms;
use Modules\AiBridge\Support\SorModules;
use Modules\AiBridge\Support\SorPostingProposeInput;
use Modules\AiBridge\Support\SorWriter;
use Modules\Core\Actions\Action;
use Modules\Core\Actions\ActionFields;
use Modules\Core\Http\Requests\ResourceRequest;

/**
 * Sole record action dispatched to ShellFormDomain::action.
 */
class SorAction extends Action
{
    private string $action;

    private string $entity = '';

    private array $spec = [];

    private array $fixed = [];

    private ?Closure $navigate = null;

    private ?string $message = null;

    public static function domain(string $key, string $name, string $action, string $permission, string $module, string $entity = '', ?string $also = null): static
    {
        $instance = new static($key);
        $instance->name = $name;
        $instance->action = $action;
        $instance->entity = $entity;
        $instance->sole()->onlyOnDetail()->size('md');
        $allowed = fn ($user = null) => SorWriter::can($permission, $user) && ($also === null || SorWriter::can($also, $user)) && SorModules::enabled($module);
        $instance->canSee(fn () => $allowed());
        $instance->canRun(fn ($request, $model) => $allowed($request->user()) && $request->user()->can('view', $model));

        return $instance;
    }

    public function with(array $spec): static
    {
        $this->spec = $spec;

        return $this;
    }

    public function confirmed(string $message): static
    {
        $this->message = $message;

        return $this;
    }

    public function confirmMessage(): string
    {
        return $this->message ?? parent::confirmMessage();
    }

    public function fixed(array $fixed): static
    {
        $this->fixed = $fixed;

        return $this;
    }

    public function then(Closure $navigate): static
    {
        $this->navigate = $navigate;

        return $this;
    }

    public function fields(ResourceRequest $request): array
    {
        $fields = [];
        foreach ($this->spec as $name => $spec) {
            $field = SorForms::field($name, $spec);
            if ($field instanceof SorSelect) {
                $field->alwaysOptions();
            }
            if (! empty($spec[2]['required'])) {
                $field->rules(['required']);
            }
            $fields[] = $field;
        }

        return $fields;
    }

    public function handle(Collection $models, ActionFields $fields)
    {
        $model = $models->first();
        $input = $this->fixed + $fields->all();
        $input['revision'] = (int) ($model->getAttribute('revision') ?? 0);
        if ($this->action === 'workflow.decide' && ($input['decision'] ?? '') !== 'cancel') {
            $type = \Illuminate\Support\Facades\DB::connection('exceldev')->table('erp_workflow_definitions')
                ->where('id', (int) $model->getAttribute('definition_id'))
                ->where('workspace_id', (int) $model->getAttribute('workspace_id'))
                ->where('company_id', (int) $model->getAttribute('company_id'))
                ->value('effect_type');
            $effect = ['leave_request' => 'hr.approve', 'expense_claim' => 'expenses.approve'][$type] ?? null;
            abort_if($effect !== null && ! SorWriter::can($effect), 403, 'دسترسی لازم برای این عملیات وجود ندارد.');
        }
        try {
            $out = SorWriter::run(function (int $wid, int $cid, int $uid) use ($model, $input) {
                $recordId = (int) $model->getKey();
                if ($this->action === 'posting.propose' && $this->entity !== '') {
                    $input = SorPostingProposeInput::normalize($this->entity, $input, $wid, $cid, $recordId);
                }

                return \ShellFormDomain::action(
                    $this->action, $this->entity, $wid, $cid, $uid, $recordId, $input
                );
            });
        } catch (ValidationException $e) {
            return static::error((string) collect($e->errors())->flatten()->first());
        }
        if ($this->navigate && ($to = ($this->navigate)($out))) {
            return static::navigateTo($to);
        }

        return static::success('عملیات انجام شد.');
    }
}
