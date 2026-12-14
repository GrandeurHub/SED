<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A position that can be chosen when uploading a contract or an RFP.
 */
class ContractPosition extends Model
{
    protected $fillable = ['name'];

    /**
     * @return array<int, string>
     */
    public static function names(): array
    {
        return static::query()->orderByRaw('LOWER(name)')->pluck('name')->all();
    }
}
