<?php

namespace Modules\Inventory\Models;

use Modules\AiBridge\Support\SorModel;

class InventoryPosition extends SorModel
{
    protected $table = 'acc_items';

    protected $guarded = [];

    protected $appends = ['on_hand', 'reserved', 'available'];

    public function getOnHandAttribute(): float
    {
        return (float) ($this->positionRow()['on_hand'] ?? 0);
    }

    public function getReservedAttribute(): float
    {
        return (float) ($this->positionRow()['reserved'] ?? 0);
    }

    public function getAvailableAttribute(): float
    {
        return (float) ($this->positionRow()['available'] ?? 0);
    }

    /**
     * @return array<string, mixed>
     */
    protected function positionRow(): array
    {
        $map = \Modules\Inventory\Support\InventoryPositionMap::rows();

        return $map[(int) $this->id] ?? [];
    }
}
