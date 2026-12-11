<?php

namespace Modules\Warehouse\Models;

use Modules\Activities\Concerns\HasActivities;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Modules\Core\Common\Media\HasMedia;
use Modules\Core\Common\Timeline\HasTimeline;
use Modules\Core\Models\Model;
use Modules\Core\Contracts\Resources\Resourceable as ResourceableContract;
use Modules\Core\Resource\Resourceable;
use Modules\Notes\Models\Note;

class Warehouse extends Model implements ResourceableContract
{
    use HasMedia;
    use HasTimeline;
    use HasActivities;
    use Resourceable;
protected $table = 'warehouses';
    /**
     * The custom Warehouse detail page renders Core's ResourceMediaPanel directly.
     * Keep media eager loaded so attachments remain visible after navigating away
     * and returning to /warehouses/{id}.
     */
    protected $with = [
        'media',
    ];

    protected $attributes = [
        'is_active' => true,
    ];

    protected $fillable = [
        'name',
        'code',
        'description',
        'is_active',
        'import_id',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'import_id' => 'integer',
    ];

    /**
     * Notes attached to this warehouse.
     *
     * Concord/ErpSmart stores note relations through the shared "noteables"
     * morph pivot. The pivot contains note_id, noteable_type, noteable_id,
     * and tenant_id only, so do not enable pivot timestamps here.
     */
    public function notes(): MorphToMany
    {
        return $this->morphToMany(Note::class, 'noteable');
    }

    /**
     * Normalize boolean values coming from Resource forms, API requests, and CSV imports.
     *
     * The Core importer may receive values such as "true", "false", "1", "0",
     * "yes", "no", "on", and "off" from CSV files. MySQL boolean columns are
     * tiny integers, so keeping this normalization close to the model prevents
     * import/update failures like "Incorrect integer value".
     */
    public function setIsActiveAttribute(mixed $value): void
    {
        if ($value === null || $value === '') {
            $this->attributes['is_active'] = true;

            return;
        }

        $normalized = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

        $this->attributes['is_active'] = $normalized ?? (bool) $value;
    }
    /**
     * Keep the Activities tab badge safe when the detail payload has not loaded activities yet.
     * The tab panel lazy-loads the actual records, so this accessor only prevents null/undefined badges.
     */
    public function getIncompleteActivitiesForUserCountAttribute(): int
    {
        if (! method_exists($this, 'activities')) {
            return 0;
        }

        if (! $this->relationLoaded('activities')) {
            return 0;
        }

        return $this->activities
            ->where('is_completed', false)
            ->count();
    }
}
