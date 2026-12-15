<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    public const ROLE_SUPER_ADMIN = 'super_admin';
    public const ROLE_ADMIN = 'admin';
    public const ROLE_USER = 'user';

    public const ROLES = [
        self::ROLE_SUPER_ADMIN => 'Super Administrator',
        self::ROLE_ADMIN => 'Administrator',
        self::ROLE_USER => 'User',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'first_name',
        'middle_name',
        'last_name',
        'id_number',
        'email',
        'password',
        'role',
        'avatar_path',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    protected static function booted(): void
    {
        // "name" is the full name (first, middle, last) and is rebuilt whenever the name parts are filled in.
        static::saving(function (User $user) {
            if (filled($user->first_name) || filled($user->last_name)) {
                $user->name = trim((string) preg_replace('/\s+/', ' ', implode(' ', array_filter([
                    $user->first_name, $user->middle_name, $user->last_name,
                ]))));
            }
        });
    }

    /** Accounts that have an ID number can be chosen as the service contractor of a contract. */
    public function scopeContractors(Builder $query): void
    {
        $query->whereNotNull('id_number')->where('id_number', '!=', '')
            ->orderByRaw('LOWER(last_name)')->orderByRaw('LOWER(first_name)');
    }

    /** "Juan Dela Cruz": first and last name only (shown in the sidebar). */
    public function getDisplayNameAttribute(): string
    {
        $parts = array_filter([trim((string) $this->first_name), trim((string) $this->last_name)]);

        return $parts === [] ? (string) $this->name : implode(' ', $parts);
    }

    /** "Z." from "Zalamea". Several words give several initials. */
    public function getMiddleInitialAttribute(): string
    {
        $words = preg_split('/[\s.]+/', trim((string) $this->middle_name), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return collect($words)->map(fn (string $word) => mb_strtoupper(mb_substr($word, 0, 1)).'.')->implode(' ');
    }

    /** "Borja, Zharen May Z." */
    public function getContractorNameAttribute(): string
    {
        if (blank($this->last_name)) {
            return (string) $this->name;
        }

        return trim($this->last_name.', '.trim($this->first_name.' '.$this->middle_initial));
    }

    /** "21-0126 | Borja, Zharen May Z." */
    public function getContractorLabelAttribute(): string
    {
        return filled($this->id_number) ? $this->id_number.' | '.$this->contractor_name : $this->contractor_name;
    }

    public function projectAccess(): HasMany
    {
        return $this->hasMany(UserProject::class);
    }

    /**
     * Project codes this account can open, in the order of the project list.
     * Super Administrators can open every project.
     *
     * @return array<int, string>
     */
    public function accessibleProjectCodes(): array
    {
        $all = array_keys(config('sed.projects'));

        if ($this->isSuperAdmin()) {
            return $all;
        }

        $assigned = $this->projectAccess()->pluck('project_code')->all();

        return array_values(array_intersect($all, $assigned));
    }

    /**
     * Project code => name for the projects this account can open.
     *
     * @return array<string, string>
     */
    public function accessibleProjects(): array
    {
        return array_intersect_key(config('sed.projects'), array_flip($this->accessibleProjectCodes()));
    }

    public function canAccessProject(string $code): bool
    {
        return in_array($code, $this->accessibleProjectCodes(), true);
    }

    /** A plain User only sees the contracts and RFPs filed under their own account. */
    public function seesOnlyOwnContracts(): bool
    {
        return $this->role === self::ROLE_USER;
    }

    /**
     * The most recent contract of this account (the latest SC Contract, or the latest RFP when there is none).
     */
    public function lastContract(): ?Document
    {
        $query = Document::query()
            ->where('module', Document::MODULE_CONTRACT)
            ->where('contractor_user_id', $this->id)
            ->orderByDesc('period_to')
            ->orderByDesc('year')
            ->orderByDesc('id');

        return (clone $query)->where('category', 'contract')->first() ?? $query->first();
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPER_ADMIN;
    }

    /** Super administrators and administrators may add files and inventory records. */
    public function canManageFiles(): bool
    {
        return in_array($this->role, [self::ROLE_SUPER_ADMIN, self::ROLE_ADMIN], true);
    }

    public function roleLabel(): string
    {
        return self::ROLES[$this->role] ?? ucfirst((string) $this->role);
    }

    public function initials(): string
    {
        $words = preg_split('/\s+/', trim($this->name)) ?: [];

        return strtoupper(collect($words)->take(2)->map(fn ($word) => mb_substr($word, 0, 1))->implode(''));
    }
}
