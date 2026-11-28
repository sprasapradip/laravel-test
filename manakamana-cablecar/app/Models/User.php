<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Role;
use App\Enums\Station;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * @property int $id
 * @property string $name
 * @property string $username
 * @property ?string $email
 * @property Role $role
 * @property ?Station $station
 * @property bool $is_active
 */
#[Fillable(['name', 'username', 'email', 'phone', 'password', 'role', 'station', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'station' => Station::class,
            'is_active' => 'boolean',
        ];
    }

    public function hasRole(Role ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    /** Admins and managers have supervisory rights (cancel, reports). */
    public function isSupervisor(): bool
    {
        return $this->hasRole(Role::Admin, Role::Manager);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'sold_by');
    }

    public function scans(): HasMany
    {
        return $this->hasMany(TicketScan::class, 'scanned_by');
    }

    /** @param Builder<User> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
