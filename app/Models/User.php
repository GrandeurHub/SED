<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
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
