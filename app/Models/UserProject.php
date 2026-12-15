<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A project (TSE code) that an Administrator or User account is allowed to open.
 */
class UserProject extends Model
{
    protected $fillable = [
        'user_id',
        'project_code',
    ];
}
