<?php

namespace App\Helpers;

use App\Models\Branch;
use Illuminate\Support\Facades\Auth;

class BranchHelper
{
    /**
     * Per-request cache so the same branch is not queried many times.
     */
    protected static ?Branch $activeBranch = null;
    protected static $availableBranches = null;

    /**
     * The single branch this system runs on (restaurant only mode).
     */
    public static function fixedBranchId(): int
    {
        return (int) config('restaurant.branch_id', 2);
    }

    /**
     * Get the currently active branch ID.
     * Restaurant-only mode: always the fixed restaurant branch.
     */
    public static function getActiveBranchId(): int
    {
        return static::fixedBranchId();
    }

    /**
     * Check if 'All Branches' mode is currently selected.
     * Restaurant-only mode: never.
     */
    public static function isAllBranches(): bool
    {
        return false;
    }

    /**
     * Get the active Branch model instance.
     */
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

    /**
     * Get all active branches available for switching.
     * Restaurant-only mode: only the restaurant branch.
     */
    public static function getAvailableBranches()
    {
        if (static::$availableBranches === null) {
            $branch = static::getActiveBranch();
            static::$availableBranches = $branch ? collect([$branch]) : collect();
        }

        return static::$availableBranches;
    }

    /**
     * Determine if the current user can switch branches.
     * Restaurant-only mode: never.
     */
    public static function canSwitchBranch($user = null): bool
    {
        return false;
    }

    /**
     * Get the active branch type: 'restaurant' or 'mart'.
     */
    public static function getActiveBranchType(): string
    {
        $branch = static::getActiveBranch();

        if ($branch && ! empty($branch->type)) {
            return strtolower(trim($branch->type));
        }

        return 'restaurant';
    }

    /**
     * Determine if the currently active branch is of type 'restaurant'.
     */
    public static function isRestaurantBranch(): bool
    {
        return static::getActiveBranchType() === 'restaurant';
    }

    /**
     * Determine if the currently active branch is of type 'mart'.
     */
    public static function isMartBranch(): bool
    {
        return static::getActiveBranchType() === 'mart';
    }

    /**
     * Determine the compatible branch type for a permission or module.
     * Returns 'restaurant', 'mart', or 'universal'
     */
    public static function getModuleCompatibility(string $module): string
    {
        $module = strtolower(trim($module));

        if (str_starts_with($module, 'restaurant.') || str_starts_with($module, 'restaurant') || str_starts_with($module, 'website.') || str_starts_with($module, 'website')) {
            return 'restaurant';
        }

        $martOnly = [
            'inward.gatepass',
            'vendor.bilties',
            'warehouse',
            'warehouse.stock',
            'stock.transfer',
            'stock.adjust',
            'subcategories',
            'brands',
            'zones',
            'sales.officers',
            'checkbook',
            'bookings',
            'receipts.voucher',
            'journal.voucher',
            'payment.voucher',
            'income.voucher',
            'branches',
            // Mart Reports
            'executive.report',
            'item.stock.report',
            'purchase.report',
            'vendor.ledger',
            'inventory.onhand',
            'profit.loss.report',
            'recovery.report',
            'payable.report',
            'parties.balance.report',
            'aging.report',
            'balance.sheet.report'
        ];

        if (in_array($module, $martOnly)) {
            return 'mart';
        }

        return 'universal';
    }

    /**
     * Check if a specific permission name is allowed for a given branch type.
     */
    public static function isPermissionAllowedForBranchType(string $permissionName, ?string $branchType): bool
    {
        if (empty($branchType) || $branchType === 'all' || $branchType === 'global') {
            return true;
        }

        $branchType = strtolower(trim($branchType));

        // Extract module name from permission (everything before last dot)
        $parts = explode('.', $permissionName);
        if (count($parts) > 1) {
            array_pop($parts);
            $module = implode('.', $parts);
        } else {
            $module = $permissionName;
        }

        $compat = static::getModuleCompatibility($module);

        if ($compat === 'universal') {
            return true;
        }

        return $compat === $branchType;
    }

    /**
     * Check if a module is allowed for a given branch type.
     */
    public static function isModuleAllowedForBranchType(string $module, ?string $branchType): bool
    {
        if (empty($branchType) || $branchType === 'all' || $branchType === 'global') {
            return true; // Global roles can have all modules
        }

        $branchType = strtolower(trim($branchType));
        $compat = static::getModuleCompatibility($module);

        if ($compat === 'universal') {
            return true;
        }

        return $compat === $branchType;
    }
}
