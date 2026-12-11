<?php

namespace Modules\AiBridge\Database\State;

use App\Models\BuilderDefinition;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

/**
 * Seeds a DRAFT Builder definition for Master Data Lookup (read-oriented).
 * Does not publish / does not write runtime module files / does not touch GL.
 */
class EnsureAiBridgeBuilderDefinitionIsPresent
{
    /**
     * @return array{created:bool,slug:string,status:string,id:?int,message:string}
     */
    public function __invoke(): array
    {
        $operations = $this->seedDraft(
            'root-operations',
            'عملیات ریشه',
            'RootOperations',
            'root-operations',
            module_path('AiBridge', 'resources/fixtures/root-operations.definition.json')
        );
        $slug = (string) config('aibridge.builder_definition_slug', 'ai-master-data-lookup');

        if (! class_exists(BuilderDefinition::class) || ! Schema::hasTable('builder_definitions')) {
            return [
                'created' => false,
                'slug' => $slug,
                'status' => 'unavailable',
                'id' => null,
                'message' => 'builder_definitions table not present',
                'operations' => $operations,
            ];
        }

        try {
            $existing = BuilderDefinition::query()->where('slug', $slug)->first();
            if ($existing) {
                return [
                    'created' => false,
                    'slug' => $slug,
                    'status' => (string) $existing->status,
                    'id' => (int) $existing->id,
                    'message' => 'already_present',
                    'operations' => $operations,
                ];
            }

            $definition = $this->definitionJson();
            $model = BuilderDefinition::create([
                'uuid' => (string) Str::uuid(),
                'name' => 'AI Master Data Lookup',
                'slug' => $slug,
                'module_name' => 'AiBridge',
                'entity_name' => 'MasterDataLookup',
                'resource_name' => 'master-data-lookups',
                'status' => BuilderDefinition::STATUS_DRAFT,
                'schema_version' => 1,
                'definition_json' => $definition,
                'checksum' => hash('sha256', json_encode($definition, JSON_UNESCAPED_UNICODE)),
            ]);

            return [
                'created' => true,
                'slug' => $slug,
                'status' => BuilderDefinition::STATUS_DRAFT,
                'id' => (int) $model->id,
                'message' => 'draft_seeded_not_published',
                'operations' => $operations,
            ];
        } catch (Throwable $e) {
            return [
                'created' => false,
                'slug' => $slug,
                'status' => 'error',
                'id' => null,
                'message' => $e->getMessage(),
                'operations' => $operations,
            ];
        }
    }

    /**
     * @return array{created:bool,slug:string,status:string,id:?int,message:string}
     */
    private function seedDraft(string $slug, string $name, string $entity, string $resource, string $fixture): array
    {
        if (! class_exists(BuilderDefinition::class) || ! Schema::hasTable('builder_definitions')) {
            return [
                'created' => false,
                'slug' => $slug,
                'status' => 'unavailable',
                'id' => null,
                'message' => 'builder_definitions table not present',
            ];
        }

        try {
            $existing = BuilderDefinition::query()->where('slug', $slug)->first();
            if ($existing) {
                return [
                    'created' => false,
                    'slug' => $slug,
                    'status' => (string) $existing->status,
                    'id' => (int) $existing->id,
                    'message' => 'already_present',
                ];
            }

            $decoded = is_file($fixture) ? json_decode((string) file_get_contents($fixture), true) : null;
            $definition = is_array($decoded) ? $decoded : ['schemaVersion' => 1, 'aibridge' => ['read_only' => true]];
            $model = BuilderDefinition::create([
                'uuid' => (string) Str::uuid(),
                'name' => $name,
                'slug' => $slug,
                'module_name' => 'AiBridge',
                'entity_name' => $entity,
                'resource_name' => $resource,
                'status' => BuilderDefinition::STATUS_DRAFT,
                'schema_version' => 1,
                'definition_json' => $definition,
                'checksum' => hash('sha256', json_encode($definition, JSON_UNESCAPED_UNICODE)),
            ]);

            return [
                'created' => true,
                'slug' => $slug,
                'status' => BuilderDefinition::STATUS_DRAFT,
                'id' => (int) $model->id,
                'message' => 'draft_seeded_not_published',
            ];
        } catch (Throwable $e) {
            return [
                'created' => false,
                'slug' => $slug,
                'status' => 'error',
                'id' => null,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function definitionJson(): array
    {
        $path = module_path('AiBridge', 'resources/fixtures/master-data-lookup.definition.json');
        if (is_file($path)) {
            $decoded = json_decode((string) file_get_contents($path), true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return [
            'schemaVersion' => 1,
            'module' => [
                'name' => 'AiMasterDataLookup',
                'namespace' => 'Modules\\AiBridge',
                'singularLabel' => 'MasterDataLookup',
                'pluralLabel' => 'MasterDataLookups',
                'table' => 'aibridge_master_data_lookups',
                'routeName' => 'aibridge-master-data',
                'resourceName' => 'master-data-lookups',
                'icon' => 'Search',
            ],
            'resource' => [
                'modelClass' => 'Modules\\AiBridge\\Models\\MasterDataLookup',
                'titleField' => 'name',
                'orderBy' => 'name',
                'hasDetailView' => true,
                'globalSearchAction' => 'float',
            ],
            'fields' => [
                [
                    'name' => 'id',
                    'type' => 'id',
                    'label' => 'ID',
                    'visibility' => ['index' => false, 'detail' => false, 'create' => false, 'update' => false],
                ],
                [
                    'name' => 'entity',
                    'type' => 'select',
                    'label' => 'Entity',
                    'options' => ['customer', 'supplier', 'product'],
                    'required' => true,
                    'visibility' => ['index' => true, 'detail' => true, 'create' => true, 'update' => true],
                ],
                [
                    'name' => 'code',
                    'type' => 'text',
                    'label' => 'Code',
                    'visibility' => ['index' => true, 'detail' => true, 'create' => false, 'update' => false],
                ],
                [
                    'name' => 'name',
                    'type' => 'text',
                    'label' => 'Name',
                    'primary' => true,
                    'required' => true,
                    'visibility' => ['index' => true, 'detail' => true, 'create' => false, 'update' => false],
                ],
            ],
            'capabilities' => [
                'tableable' => true,
                'hasDetailView' => true,
                'importable' => false,
                'exportable' => true,
                'bulkDelete' => false,
                'softDeletes' => false,
                'approvals' => false,
            ],
            'aibridge' => [
                'read_only' => true,
                'sor_tool' => 'master_data_search',
                'publish_blocked_reason' => 'Lookup is SoR-backed; do not materialize as writable Laravel table without domain migration plan.',
            ],
        ];
    }
}
