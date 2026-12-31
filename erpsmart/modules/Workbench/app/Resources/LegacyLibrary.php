<?php

namespace Modules\Workbench\Resources;

use Illuminate\Validation\ValidationException;
use Modules\AiBridge\Resources\SorCatalogResource;
use Modules\AiBridge\Support\SorWriter;
use Modules\Core\Http\Requests\ResourceRequest;
use Modules\Core\Models\Model;

class LegacyLibrary extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\LegacyLibrary::class;

    public static string $title = 'original_name';

    public static ?string $icon = 'Folder';

    protected static string $permission = 'files.view';

    protected static string $route = 'legacy-library';

    protected static string $langKey = 'legacy_library';

    protected static array $extraColumns = ['title', 'folder', 'mime_type', 'size_bytes'];

    public function create(Model $model, ResourceRequest $request): Model
    {
        $form = static::form();
        if ($form === null || ! $this->authorized($request) || ! SorWriter::allowed($form, 'create', $request->user())) {
            abort(403, 'دسترسی لازم برای این عملیات وجود ندارد.');
        }
        $file = $request->file('file');
        if (! $file) {
            throw ValidationException::withMessages(['file' => 'برای بارگذاری کتابخانه فایل را انتخاب کنید.']);
        }
        $out = SorWriter::run(fn (int $wid, int $cid, int $uid) => [
            'id' => \WorkbenchSuiteDomain::uploadLibrary($wid, $cid, $uid, [
                'tmp_name' => $file->getPathname(),
                'name' => $file->getClientOriginalName(),
                'size' => (int) $file->getSize(),
            ], [
                'title' => (string) $request->input('title', ''),
                'folder' => (string) $request->input('folder', ''),
                'description' => (string) $request->input('description', ''),
            ], (string) $request->input('idempotency_key', 'lib-'.bin2hex(random_bytes(8)))),
        ]);
        $id = (int) $out['id'];
        $model->setAttribute($model->getKeyName(), $id);
        $model->exists = true;
        $model->syncOriginal();

        return $model;
    }
}
