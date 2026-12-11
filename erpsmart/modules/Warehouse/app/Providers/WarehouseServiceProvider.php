<?php

namespace Modules\Warehouse\Providers;

use Closure;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Validation\Rule;
use Modules\Core\Http\Requests\CreateResourceRequest;
use Modules\Core\Support\ModuleServiceProvider;

class WarehouseServiceProvider extends ModuleServiceProvider
{
    protected array $resources = [
        \Modules\Warehouse\Resources\Warehouse::class,
    ];

    /**
     * Bootstrap any module services.
     */
    public function boot(): void
    {
        $this->registerCommands();
        $this->registerNotesViaResourceValidation();
        $this->registerActivitiesViaResourceValidation();
    }

    /**
     * Register any module services.
     */
    public function register(): void
    {
        $this->registerResources();
        $this->app->register(RouteServiceProvider::class);
    }

    /**
     * Allow the Core Notes resource to accept Warehouse as via_resource.
     *
     * NotesCreate posts to /api/notes?via_resource=warehouses&via_resource_id={id}.
     */
    protected function registerNotesViaResourceValidation(): void
    {
        if (! function_exists('add_filter')) {
            return;
        }

        add_filter('http.request.create_resource_request.notes.rules', function (array $rules, CreateResourceRequest $request) {
            $viaResource = $request->query('via_resource', $request->input('via_resource'));

            if ($viaResource !== 'warehouses') {
                return $rules;
            }

            $rules['via_resource'] = ['required_with:via_resource_id', Rule::in(['warehouses'])];
            $rules['via_resource_id'] = ['required_with:via_resource', 'integer', Rule::exists('warehouses', 'id')];

            return $rules;
        }, 50, 2);
    }
    /**
     * Allow the Activities resource to accept Warehouse as via_resource.
     *
     * RelatedActivityCreate posts to /api/activities?via_resource=warehouses&via_resource_id={id}
     * and may include warehouses: [{id}] depending on the Resource form payload.
     */
    protected function registerActivitiesViaResourceValidation(): void
    {
        if (! function_exists('add_filter')) {
            return;
        }

        add_filter('http.request.create_resource_request.activities.rules', function (array $rules, CreateResourceRequest $request) {
            $viaResource = $request->query('via_resource', $request->input('via_resource'));

            if ($viaResource !== 'warehouses') {
                return $rules;
            }

            $rules['via_resource'] = ['required_with:via_resource_id', Rule::in(['warehouses'])];
            $rules['via_resource_id'] = ['required_with:via_resource', 'integer', Rule::exists('warehouses', 'id')];
            $rules['warehouses'] = ['nullable', 'array'];
            $rules['warehouses.*'] = ['integer', Rule::exists('warehouses', 'id')];

            return $rules;
        }, 50, 2);
    }

    /**
     * Configure the module.
     */
    protected function setup(): void
    {
        // Warehouse frontend is currently bundled through the root resources/js/app.js file.
        // Do not register a separate module Vite entry until the module build pipeline is finalized.
    }

    /**
     * Register module commands.
     */
    protected function registerCommands(): void
    {
        // $this->commands([]);
    }

    /**
     * Schedule module tasks.
     */
    protected function scheduleTasks(Schedule $schedule): void
    {
        // $schedule->safeCommand('inspire')->hourly();
    }

    /**
     * Provide the data to share on the front-end.
     */
    protected function scriptData(): Closure|array
    {
        return [
            'warehouse' => [],
        ];
    }

    /**
     * Provide the module name.
     */
    protected function moduleName(): string
    {
        return 'Warehouse';
    }

    /**
     * Provide the module name in lowercase.
     */
    protected function moduleNameLower(): string
    {
        return 'warehouse';
    }
}
