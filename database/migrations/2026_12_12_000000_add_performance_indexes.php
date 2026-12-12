<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Adds indexes used by the dashboard, POS, reports and list screens.
 *
 * These indexes make the most common filters (branch + date, status,
 * customer/vendor, product lookups) fast as the tables grow. The migration
 * is safe to run on an existing database: every index is checked first.
 */
return new class extends Migration
{
    /**
     * index name => [table, [columns]]
     */
    protected array $indexes = [
        // Sales listing, dashboard charts, reports
        'sales_branch_created_idx'        => ['sales', ['branch_id', 'created_at']],
        'sales_status_created_idx'        => ['sales', ['sale_status', 'created_at']],
        'sales_order_type_created_idx'    => ['sales', ['order_type', 'created_at']],
        'sales_created_at_idx'            => ['sales', ['created_at']],
        'sales_customer_id_idx'           => ['sales', ['customer_id']],

        // Sale items join/aggregate
        'sale_items_product_id_idx'       => ['sale_items', ['product_id']],

        // Purchases
        'purchases_branch_created_idx'    => ['purchases', ['branch_id', 'created_at']],
        'purchases_vendor_id_idx'         => ['purchases', ['vendor_id']],
        'purchases_warehouse_id_idx'      => ['purchases', ['warehouse_id']],

        // Products / customers lookups
        'products_category_id_idx'        => ['products', ['category_id']],
        'products_sub_category_id_idx'    => ['products', ['sub_category_id']],
        'products_is_active_idx'          => ['products', ['is_active']],
        'customers_mobile_idx'            => ['customers', ['mobile']],
        'customers_status_idx'            => ['customers', ['status']],

        // Returns / payments / vouchers
        'sale_returns_branch_created_idx' => ['sale_returns', ['branch_id', 'created_at']],
        'customer_payments_date_idx'      => ['customer_payments', ['payment_date']],
        'customer_payments_branch_date_idx' => ['customer_payments', ['branch_id', 'payment_date']],
        'vendor_payments_date_idx'        => ['vendor_payments', ['payment_date']],
        'vendor_payments_branch_date_idx' => ['vendor_payments', ['branch_id', 'payment_date']],
        'expense_vouchers_entry_date_idx' => ['expense_vouchers', ['entry_date']],
        'receipts_vouchers_receipt_date_idx' => ['receipts_vouchers', ['receipt_date']],
        'payment_vouchers_receipt_date_idx'  => ['payment_vouchers', ['receipt_date']],
        'voucher_masters_date_idx'        => ['voucher_masters', ['date']],
        'voucher_masters_type_date_idx'   => ['voucher_masters', ['voucher_type', 'date']],

        // Accounting + online orders
        'journal_entries_branch_date_idx' => ['journal_entries', ['branch_id', 'entry_date']],
        'ecommerce_orders_status_idx'     => ['ecommerce_orders', ['order_status']],
        'ecommerce_orders_created_at_idx' => ['ecommerce_orders', ['created_at']],
    ];

    public function up(): void
    {
        foreach ($this->indexes as $name => [$table, $columns]) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            if ($this->indexExists($table, $name)) {
                continue;
            }

            $wrapped = collect($columns)->map(fn ($c) => '`'.$c.'`')->implode(', ');
            DB::statement("CREATE INDEX `{$name}` ON `{$table}` ({$wrapped})");
        }
    }

    public function down(): void
    {
        foreach ($this->indexes as $name => [$table, $columns]) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            if (!$this->indexExists($table, $name)) {
                continue;
            }

            DB::statement("DROP INDEX `{$name}` ON `{$table}`");
        }
    }

    protected function indexExists(string $table, string $index): bool
    {
        $row = DB::selectOne(
            'SELECT COUNT(1) AS total FROM information_schema.statistics
             WHERE table_schema = DATABASE() AND table_name = ? AND index_name = ?',
            [$table, $index]
        );

        return $row && (int) $row->total > 0;
    }
};
