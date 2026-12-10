<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventoryItem extends Model
{
    protected $fillable = [
        'property_number',
        'item_name',
        'category',
        'brand_model',
        'serial_number',
        'description',
        'quantity',
        'unit',
        'unit_cost',
        'date_acquired',
        'supplier',
        'location',
        'assigned_to',
        'project_code',
        'status',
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

    public function getTotalCostAttribute(): float
    {
        return round($this->quantity * (float) $this->unit_cost, 2);
    }
}
