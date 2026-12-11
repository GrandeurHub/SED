<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A person who can be chosen as Accountable (Permanent Employee) or Co-Accountable (Service Contractor).
 * Items store the name itself, so removing a person never changes existing inventory records.
 */
class InventoryPerson extends Model
{
    public const TYPE_ACCOUNTABLE = 'accountable';
    public const TYPE_CO_ACCOUNTABLE = 'co_accountable';

    /** type => label shown in the Manage people window */
    public const TYPES = [
        self::TYPE_ACCOUNTABLE => 'Accountable (Permanent Employee)',
        self::TYPE_CO_ACCOUNTABLE => 'Co-Accountable (Service Contractor)',
    ];

    protected $table = 'inventory_people';

    protected $fillable = ['name', 'type'];

    /**
     * Names sorted A-Z, optionally only one type. Without a type every name is returned.
     *
     * @return array<int, string>
     */
    public static function names(?string $type = null): array
    {
        return static::query()
            ->when($type !== null, fn ($query) => $query->where('type', $type))
            ->orderByRaw('lower(name)')
            ->pluck('name')
            ->all();
    }
}
