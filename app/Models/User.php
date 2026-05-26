<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\Notifiable;

/**
 * @property int $id
 * @property string $firebase_uid
 * @property string $name
 * @property string $email
 * @property \Carbon\Carbon|null $email_verified_at
 * @property string|null $phone
 * @property string|null $photo_url
 * @property UserRole $role
 * @property bool $active
 * @property \Carbon\Carbon|null $last_login_at
 */
class User extends Model implements AuthenticatableContract
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'firebase_uid',
        'name',
        'email',
        'email_verified_at',
        'phone',
        'photo_url',
        'role',
        'active',
        'last_login_at',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'active' => 'boolean',
            'role' => UserRole::class,
        ];
    }

    // ------------------------------------------------------------------
    // Relationships
    // ------------------------------------------------------------------

    public function clients(): HasMany
    {
        return $this->hasMany(Client::class, 'agent_id');
    }

    public function policies(): HasMany
    {
        return $this->hasMany(Policy::class, 'agent_id');
    }

    public function createdPolicies(): HasMany
    {
        return $this->hasMany(Policy::class, 'created_by');
    }

    public function recordedPayments(): HasMany
    {
        return $this->hasMany(Payment::class, 'recorded_by');
    }

    public function reminders(): HasMany
    {
        return $this->hasMany(Reminder::class, 'agent_id');
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isAgent(): bool
    {
        return $this->role === UserRole::Agent;
    }

    // ------------------------------------------------------------------
    // Authenticatable contract — minimal implementation for Firebase guard.
    // No password / remember_token: Firebase owns credentials.
    // ------------------------------------------------------------------

    public function getAuthIdentifierName(): string
    {
        return 'id';
    }

    public function getAuthIdentifier(): mixed
    {
        return $this->getKey();
    }

    public function getAuthPasswordName(): string
    {
        return ''; // unused
    }

    public function getAuthPassword(): string
    {
        return ''; // unused — Firebase verifies credentials
    }

    public function getRememberToken(): string
    {
        return '';
    }

    public function setRememberToken($value): void
    {
        // no-op
    }

    public function getRememberTokenName(): string
    {
        return '';
    }
}
