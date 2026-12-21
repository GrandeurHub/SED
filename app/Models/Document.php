<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Document extends Model
{
    use SoftDeletes;

    public const MODULE_PROJECT = 'project';
    public const MODULE_CONTRACT = 'contract';

    /** Type of a Request for Personnel (RFP). */
    public const REQUEST_TYPES = [
        'renewal' => 'Renewal',
        'replacement' => 'Replacement',
        'new_vacancy' => 'New Vacancy',
    ];

    /** A Renewal or a Replacement is for a service contractor; a New Vacancy has nobody yet. */
    public const REQUEST_TYPES_WITH_CONTRACTOR = ['renewal', 'replacement'];

    protected $fillable = [
        'module',
        'project_code',
        'category',
        'request_type',
        'document_type',
        'title',
        'contractor_name',
        'contractor_user_id',
        'contractor_id_number',
        'position',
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

    /**
     * Only the files this account is allowed to see: project files of its assigned projects, and contracts
     * (a plain User only sees contracts filed under their own account).
     *
     * @param  Builder<Document>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->isSuperAdmin()) {
            return;
        }

        $query->where(function ($outer) use ($user) {
            $outer->where(function ($projects) use ($user) {
                $projects->where('module', self::MODULE_PROJECT)
                    ->whereIn('project_code', $user->accessibleProjectCodes());
            })->orWhere(function ($contracts) use ($user) {
                $contracts->where('module', self::MODULE_CONTRACT);

                if ($user->seesOnlyOwnContracts()) {
                    $contracts->where('contractor_user_id', $user->id);
                }
            });
        });
    }

    public function canBeViewedBy(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($this->module === self::MODULE_PROJECT) {
            return $user->canAccessProject((string) $this->project_code);
        }

        return ! $user->seesOnlyOwnContracts() || (int) $this->contractor_user_id === (int) $user->id;
    }

    /** "MOA (Memorandum of Agreement)" for a Legal document. */
    public function getDocumentTypeLabelAttribute(): ?string
    {
        return config('sed.legal_types')[$this->document_type] ?? $this->document_type;
    }

    public function getPeriodLabelAttribute(): string
    {
        if (! $this->period_from || ! $this->period_to) {
            return '—';
        }

        return $this->period_from->format('M d').' – '.$this->period_to->format('M d, Y');
    }

    /** The account of the service contractor (kept even if that account was later deleted). */
    public function contractorUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'contractor_user_id')->withTrashed();
    }

    /** "21-0126 | Borja, Zharen May Z." Uses the live account, or the name and ID saved with the file. */
    public function getContractorLabelAttribute(): string
    {
        if ($this->contractorUser) {
            return $this->contractorUser->contractor_label;
        }

        $label = trim(($this->contractor_id_number ? $this->contractor_id_number.' | ' : '').(string) $this->contractor_name);

        return $label === '' ? '—' : $label;
    }

    /** "Renewal", "Replacement", "New Vacancy" or null (not an RFP, or filed before the type existed). */
    public function getRequestTypeLabelAttribute(): ?string
    {
        return self::REQUEST_TYPES[$this->request_type] ?? null;
    }

    /** "Borja, Zharen May Z." (no ID number). Uses the live account, or the name saved with the file. */
    public function getContractorFullNameAttribute(): string
    {
        $name = $this->contractorUser
            ? $this->contractorUser->contractor_name
            : trim((string) $this->contractor_name);

        return $name === '' ? '—' : $name;
    }

    /** "21-0126". Uses the live account, or the ID number saved with the file. */
    public function getContractorIdNumberLabelAttribute(): string
    {
        $id = $this->contractorUser
            ? trim((string) $this->contractorUser->id_number)
            : trim((string) $this->contractor_id_number);

        return $id === '' ? '—' : $id;
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by')->withTrashed();
    }

    public function getReadableSizeAttribute(): string
    {
        // Plain PHP so it does not need the "intl" extension that Laravel's Number helper requires.
        $bytes = (int) $this->size;
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $value = (float) $bytes;
        $position = 0;

        while ($value >= 1024 && $position < count($units) - 1) {
            $value /= 1024;
            $position++;
        }

        return ($position === 0 ? (string) $bytes : number_format($value, 1)).' '.$units[$position];
    }

    public function getLocationLabelAttribute(): string
    {
        if ($this->module === self::MODULE_PROJECT) {
            return $this->project_code.' · '.(config('sed.categories')[$this->category] ?? $this->category);
        }

        return 'Contracts · '.(config('sed.contract_types')[$this->category] ?? $this->category);
    }
}
