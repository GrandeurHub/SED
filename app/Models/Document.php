<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Number;

class Document extends Model
{
    public const MODULE_PROJECT = 'project';
    public const MODULE_CONTRACT = 'contract';

    protected $fillable = [
        'module',
        'project_code',
        'category',
        'title',
        'contractor_name',
        'year',
        'period_from',
        'period_to',
        'original_name',
        'path',
        'extension',
        'mime',
        'size',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'period_from' => 'date',
            'period_to' => 'date',
        ];
    }

    public function getPeriodLabelAttribute(): string
    {
        if (! $this->period_from || ! $this->period_to) {
            return '—';
        }

        return $this->period_from->format('M d').' – '.$this->period_to->format('M d, Y');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by')->withTrashed();
    }

    public function getReadableSizeAttribute(): string
    {
        return Number::fileSize((int) $this->size, 1);
    }

    public function getLocationLabelAttribute(): string
    {
        if ($this->module === self::MODULE_PROJECT) {
            return $this->project_code.' · '.(config('sed.categories')[$this->category] ?? $this->category);
        }

        return 'Contracts · '.(config('sed.contract_types')[$this->category] ?? $this->category);
    }
}
