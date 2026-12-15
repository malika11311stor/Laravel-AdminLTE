<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * A user whose only operational role is Driver may only ever see or touch
 * orders assigned to their own driver record. Users who also hold a staff
 * role (Admin/Ops/Manager/Accountant) keep their staff-wide access.
 */
class DriverScope
{
    public const STAFF_ROLES = ['Admin', 'Accountant', 'Ops', 'Manager'];

    public static function isDriverOnly(?User $user): bool
    {
        return $user !== null
            && $user->hasRole('Driver')
            && !$user->hasAnyRole(self::STAFF_ROLES);
    }

    /** Restrict an orders query to the driver's own orders (none if unlinked). */
    public static function scopeOrders(Builder $query, ?User $user): Builder
    {
        if (self::isDriverOnly($user)) {
            // An unlinked driver account must see nothing, never everything.
            $query->where('driver_id', $user->driver_id ?? 0);
        }

        return $query;
    }

    /** Abort unless the user may access this specific order. */
    public static function authorizeOrder(?User $user, $order): void
    {
        if (self::isDriverOnly($user)) {
            abort_unless(
                $user->driver_id !== null && (int) $order->driver_id === (int) $user->driver_id,
                403
            );
        }
    }
}
