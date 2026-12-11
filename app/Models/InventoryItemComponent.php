<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One part of an IT Equipment "Set" (for example the Monitor of a Desktop Set),
 * which can be assigned to a different person than the set itself.
 */
class InventoryItemComponent extends Model
{
    protected $fillable = [
        'inventory_item_id',
        'name',
        'accountable',
        'position',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }
}
