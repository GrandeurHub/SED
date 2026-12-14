<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A person that contracts and RFPs (Requests for Personnel) can be filed under.
 */
class ServiceContractor extends Model
{
    protected $fillable = [
        'first_name',
        'middle_initial',
        'last_name',
        'id_number',
    ];

    /** @param  Builder<ServiceContractor>  $query */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderByRaw('LOWER(last_name)')->orderByRaw('LOWER(first_name)');
    }

    /** "Juan P. Dela Cruz" */
    public function getFullNameAttribute(): string
    {
        $middle = trim((string) $this->middle_initial);
        if ($middle !== '' && ! str_ends_with($middle, '.')) {
            $middle .= '.';
        }

        return trim(implode(' ', array_filter([$this->first_name, $middle, $this->last_name])));
    }

    /** "Dela Cruz, Juan P. — 12345" (used in the dropdown, which is sorted by last name) */
    public function getListLabelAttribute(): string
    {
        $middle = trim((string) $this->middle_initial);
        if ($middle !== '' && ! str_ends_with($middle, '.')) {
            $middle .= '.';
        }

        return $this->last_name.', '.trim($this->first_name.' '.$middle).' — '.$this->id_number;
    }
}
