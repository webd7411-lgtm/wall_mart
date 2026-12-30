<?php

namespace App\Helpers;

use App\Models\Branch;

/**
 * Single-restaurant helper. The software runs for one restaurant only,
 * so every record uses one fixed branch ID from config/restaurant.php.
 */
class BranchHelper
{
    protected static ?Branch $activeBranch = null;

    public static function fixedBranchId(): int
    {
        return (int) config('restaurant.branch_id', 2);
    }

    public static function getActiveBranchId(): int
    {
        return static::fixedBranchId();
    }

    /**
     * Kept for existing callers: the software is always restaurant-only.
     */
    public static function isRestaurantBranch(): bool
    {
        return true;
    }

    public static function getActiveBranch(): ?Branch
    {
        if (static::$activeBranch === null) {
            $branchId = static::fixedBranchId();
            static::$activeBranch = \Illuminate\Support\Facades\Cache::remember(
                'active_branch_' . $branchId,
                300,
                fn () => Branch::find($branchId)
            );
        }

        return static::$activeBranch;
    }
}
