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
            // Menu & Catalog
            'products',
            'product.departments',
            'product.deals',
            'recipes',
            'discount.products',
            'categories',
            'subcategories',
            'brands',
            'units',

            // Inventory & Stock
            'warehouse',
            'warehouse.stock',
            'stock.in',
            'stock.transfer',
            'stock.adjust',

            // Purchases & Vendors
            'purchases',
            'purchase.returns',
            'vendors',
            'vendor.payments',

            // Sales & Customers
            'sales',
            'sales.returns',
            'customers',
            'customer.payments',

            // Finance & Accounting
            'chart.of.accounts',
            'expense.voucher',
            'expense.categories',
            'pay_outs',
            'pay_ins',
            'receipts.voucher',
            'journal.voucher',
            'payment.voucher',
            'income.voucher',
            'narrations',

            // Restaurant Operations
            'restaurant.tables',
            'restaurant.riders',
            'restaurant.deliveries',
            'restaurant.waiters',
            'restaurant.deals',
            'restaurant.waste',
            'restaurant.till',
            'restaurant.clocking',
            'restaurant.shifts',

            // System & Admin
            'users',
            'roles',
            'permissions',
            'settings',
        ];

        // Standard actions
        $actions = ['view', 'create', 'edit', 'delete'];

        foreach ($standardModules as $module) {
            foreach ($actions as $action) {
                $permissionName = strtolower("{$module}.{$action}");
                Permission::firstOrCreate(['name' => $permissionName, 'guard_name' => 'web']);
            }
        }

        // Custom / Granular permissions
        $specificPermissions = [
            // Dashboard
            'dashboard.view',
            'home.view',

            // POS Screen (Granular A-to-Z POS permissions)
            'restaurant.pos.view',
            'restaurant.pos.create_order',
            'restaurant.pos.edit_order',
            'restaurant.pos.settle',
            'restaurant.pos.discount',
            'restaurant.pos.discount_lock',
            'restaurant.pos.complementary',
            'restaurant.pos.return',
            'restaurant.pos.cancel_order',
            'restaurant.pos.day_close',
            'restaurant.pos.running_orders',

            // Restaurant Extra
            'restaurant.deliveries.status_update',
            'restaurant.kds.view',
            'restaurant.online_orders.view',
            'restaurant.online_orders.edit',
            'restaurant.reports.view',
            'restaurant.till.open',
            'restaurant.till.transaction',
            'restaurant.till.close',

            // Sales & Payments Granular
            'sales.view_own',
            'sales.discount',
            'sales.cancel',
            'sales.day_close',
            'sales.return_approve',
            'payments.pos_split',
            'payments.refund',
            'purchase_pos.create',

            // Customer & Finance Extra
            'customer.payments.reminder',
            'customer.ledger.view',
            'payment.voucher.print',
            'pay_outs.print',
            'pay_ins.print',

            // Reports (Read-only View)
            'item.stock.report.view',
            'purchase.report.view',
            'sale.report.view',
            'vendor.ledger.view',
            'inventory.onhand.view',
            'profit.loss.report.view',

            // Settings, Update, Sync & Licensing
            'settings.update',
            'software.update.view',
            'software.update.install',
            'sync.push',
            'sync.pull',
            'license.manage',
        ];

        foreach ($specificPermissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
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
