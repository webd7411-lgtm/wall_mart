<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class AllModulesPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Active Standard modules with (view, create, edit, delete)
        $standardModules = [
            'products',
            'discount.products',
            'categories',
            'subcategories',
            'brands',
            'units',
            'warehouse',
            'warehouse.stock',
            'stock.transfer',
            'stock.adjust',
            'purchases',
            'purchase.returns',
            'vendors',
            'vendor.payments',
            'sales',
            'sales.returns',
            'customers',
            'customer.payments',
            'chart.of.accounts',
            'expense.voucher',
            'receipts.voucher',
            'journal.voucher',
            'payment.voucher',
            'income.voucher',
            'restaurant.tables',
            'restaurant.riders',
            'restaurant.deliveries',
            'restaurant.waiters',
            'product.departments',
            'product.deals',
            'users',
            'roles',
            'permissions',
            'settings'
        ];

        // Standard actions
        $actions = ['view', 'create', 'edit', 'delete'];

        foreach ($standardModules as $module) {
            foreach ($actions as $action) {
                $permissionName = strtolower("{$module}.{$action}");
                Permission::firstOrCreate(['name' => $permissionName]);
            }
        }

        // Custom / Granular permissions
        $specificPermissions = [
            'dashboard.view',
            'home.view',
            'sales.view_own',
            'sales.discount',
            'sales.cancel',
            'sales.day_close',
            'sales.return_approve',
            'customer.payments.reminder',
            'customer.ledger.view',
            'payments.pos_split',
            'payments.refund',
            'payment.voucher.print',
            'settings.update',
            'restaurant.deliveries.status_update',
            'restaurant.kds.view',
            'restaurant.pos.view',
            'restaurant.online_orders.view',
            'restaurant.online_orders.edit',
            'restaurant.reports.view',
            // Reports (Read-only View)
            'item.stock.report.view',
            'purchase.report.view',
            'sale.report.view',
            'vendor.ledger.view',
            'inventory.onhand.view',
            'profit.loss.report.view',
            // Sync & Licensing
            'sync.push',
            'sync.pull',
            'license.manage',
        ];

        foreach ($specificPermissions as $perm) {
            Permission::firstOrCreate(['name' => $perm]);
        }

        // Remove obsolete / unused permissions from deleted or non-existent modules
        $obsoletePermissions = [
            'bookings.view', 'bookings.create', 'bookings.edit', 'bookings.delete',
            'inward.gatepass.view', 'inward.gatepass.create', 'inward.gatepass.edit', 'inward.gatepass.delete',
            'sales.officers.view', 'sales.officers.create', 'sales.officers.edit', 'sales.officers.delete',
            'branches.view', 'branches.create', 'branches.edit', 'branches.delete',
            'vendor.bilties.view', 'vendor.bilties.create', 'vendor.bilties.edit', 'vendor.bilties.delete',
            'checkbook.view', 'checkbook.create', 'checkbook.edit', 'checkbook.delete',
            'zones.view', 'zones.create', 'zones.edit', 'zones.delete',
            'purchase_pos.create',
            'executive.report.view',
            'recovery.report.view',
            'payable.report.view',
            'parties.balance.report.view',
            'aging.report.view',
            'balance.sheet.report.view',
        ];
        Permission::whereIn('name', $obsoletePermissions)->delete();

        // Grant all new permissions to Super Admin just in case (though Gate::before handles it)
        $superAdmin = Role::where('name', 'Super Admin')->first();
        if ($superAdmin) {
            $superAdmin->syncPermissions(Permission::all());
        }
    }
}
