<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Role;
use App\Models\Booking;
use App\Models\User;

final class BookingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(Role::Admin, Role::Manager, Role::Counter);
    }

    public function view(User $user, Booking $booking): bool
    {
        return $user->isSupervisor() || $booking->sold_by === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Role::Admin, Role::Manager, Role::Counter);
    }

    /**
     * Supervisors may cancel any unused booking. Counter staff may cancel their own
     * booking only within the configured window (e.g. to correct a mistake on the spot).
     */
    public function cancel(User $user, Booking $booking): bool
    {
        if ($booking->isCancelled()) {
            return false;
        }

        if ($user->isSupervisor()) {
            return true;
        }

        return $booking->sold_by === $user->id
            && $booking->created_at->gt(now()->subMinutes((int) config('cablecar.self_cancel_window_minutes')));
    }
}
