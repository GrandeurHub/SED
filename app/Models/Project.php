<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A project (TSE code) and its title, managed under Settings › Project Titles.
 * Used in Project Management and in the project access of each account.
 */
class Project extends Model
{
    protected $fillable = ['code', 'title'];

    /**
     * Project code => title, in code order.
     *
     * @return array<string, string>
     */
    public static function titles(): array
    {
        return static::query()->orderBy('code')->pluck('title', 'code')->all();
    }
}
