<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryItem extends Model
{
    protected $fillable = [
        'barcode_number',
        'item_name',
        'category',
        'brand_model',
        'serial_number',
        'quantity',
        'unit',
        'unit_cost',
        'date_acquired',
        'location',
        'accountable',
        'co_accountable',
        'item_condition',
        'remarks',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_cost' => 'decimal:2',
            'date_acquired' => 'date:Y-m-d',
        ];
    }

    public function components(): HasMany
    {
        return $this->hasMany(InventoryItemComponent::class)->orderBy('position')->orderBy('id');
    }

    /** Only IT Equipment recorded as a "Set" can have parts that are assigned to different people. */
    public static function canHaveComponents(?string $category, ?string $unit): bool
    {
        return strtolower(trim((string) $category)) === 'it equipment'
            && preg_match('/^sets?$/i', trim((string) $unit)) === 1;
    }

    public function getTotalCostAttribute(): float
    {
        return round($this->quantity * (float) $this->unit_cost, 2);
    }
}
