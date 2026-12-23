<?php

namespace App\Http\Controllers;

use App\Helpers\BranchHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

class RestaurantReportController extends Controller
{
    public function index()
    {
        $groups = [];
        foreach ($this->definitions() as $key => $def) {
            $groups[$def['group']][] = [
                'key'   => $key,
                'title' => $def['title'],
                'icon'  => $def['icon'] ?? 'fa-chart-bar',
                'desc'  => $def['desc'] ?? '',
            ];
        }

        if (Route::has('reports.onhand')) {
            $groups['Inventory Reports'][] = [
                'key'   => 'inventory-in-hand',
                'url'   => route('reports.onhand'),
                'title' => 'Inventory In Hand',
                'icon'  => 'fa-boxes-stacked',
                'desc'  => 'Current on-hand stock quantities across products.',
            ];
        }

        if (Route::has('report.vendor.ledger')) {
            $groups['Ledgers'][] = [
                'key'   => 'ledger-supplier',
                'url'   => route('report.vendor.ledger'),
                'title' => 'By Supplier',
                'icon'  => 'fa-book',
                'desc'  => 'Supplier/vendor ledger with opening, debit, credit and closing balance.',
            ];
        }

        if (Route::has('report.customer.ledger')) {
            $groups['Ledgers'][] = [
                'key'   => 'ledger-customer',
                'url'   => route('report.customer.ledger'),
                'title' => 'By Customer',
                'icon'  => 'fa-address-book',
                'desc'  => 'Customer ledger with invoices, payments and running balance.',
            ];
        }

        return view('admin_panel.reporting.restaurant_reports_index', compact('groups'));
    }

    public function show(Request $request, $report)
    {
        $defs = $this->definitions();
        abort_unless(isset($defs[$report]), 404);
        $def = $defs[$report];

        $from = (string) $request->input('from', now()->startOfMonth()->toDateString());
        $to   = (string) $request->input('to', now()->toDateString());
        if (! strtotime($from)) {
            $from = now()->startOfMonth()->toDateString();
        }
        if (! strtotime($to)) {
            $to = now()->toDateString();
        }
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        $branch = BranchHelper::getActiveBranchId();
        $rows   = ($def['query'])($from, $to, $request, $branch);
        $columns = $def['columns'];

        $totals = [];
        foreach ($columns as $col) {
            if (! empty($col['total'])) {
                $sum = 0.0;
                foreach ($rows as $row) {
                    $sum += (float) ($row[$col['key']] ?? 0);
                }
                $totals[$col['key']] = $sum;
            }
        }

        $filterProducts = $report === 'product-history'
            ? DB::table('products')
                ->where('branch_id', $branch)
                ->whereNull('deleted_at')
                ->orderBy('item_name')
                ->select('id', 'item_code', 'item_name')
                ->get()
            : collect();

        return view('admin_panel.reporting.restaurant_report', [
            'reportKey'         => $report,
            'title'             => $def['title'],
            'desc'              => $def['desc'] ?? '',
            'group'             => $def['group'],
            'columns'           => $columns,
            'rows'              => $rows,
            'totals'            => $totals,
            'from'              => $from,
            'to'                => $to,
            'filterProducts'    => $filterProducts,
            'selectedProductId' => $request->input('product_id'),
        ]);
    }

    /* ------------------------------------------------------------------ */
    /*  Definitions                                                        */
    /* ------------------------------------------------------------------ */

    private function definitions(): array
    {
        $c = function (string $key, string $label, string $align = 'left', bool $num = false, bool $total = false): array {
            return compact('key', 'label', 'align', 'num', 'total');
        };

        return [
            /* ---------------- SALES REPORTS ---------------- */
            'sales-customers' => [
                'group' => 'Sales Reports', 'title' => 'By Customers', 'icon' => 'fa-users',
                'desc' => 'Customer-wise sales summary with orders, quantity and amounts.',
                'columns' => [
                    $c('customer', 'Customer'), $c('orders', 'Orders', 'right', true, true),
                    $c('qty', 'Qty', 'right', true, true), $c('gross', 'Gross', 'right', true, true),
                    $c('discount', 'Discount', 'right', true, true), $c('net', 'Net Sale', 'right', true, true),
                    $c('paid', 'Paid', 'right', true, true),
                ],
                'query' => fn ($from, $to, $req, $branch) => $this->salesByCustomers($from, $to, $branch),
            ],
            'sales-employees' => [
                'group' => 'Sales Reports', 'title' => 'By Employees', 'icon' => 'fa-user-tie',
                'desc' => 'Cashier/employee-wise sales summary.',
                'columns' => [
                    $c('employee', 'Employee'), $c('orders', 'Orders', 'right', true, true),
                    $c('qty', 'Qty', 'right', true, true), $c('gross', 'Gross', 'right', true, true),
                    $c('discount', 'Discount', 'right', true, true), $c('net', 'Net Sale', 'right', true, true),
                ],
                'query' => fn ($from, $to, $req, $branch) => $this->salesByEmployees($from, $to, $branch),
            ],
            'sales-days' => [
                'group' => 'Sales Reports', 'title' => 'By Days', 'icon' => 'fa-calendar-day',
                'desc' => 'Daily sales summary with cash/card split.',
                'columns' => [
                    $c('day', 'Date'), $c('orders', 'Orders', 'right', true, true),
                    $c('qty', 'Qty', 'right', true, true), $c('gross', 'Gross', 'right', true, true),
                    $c('discount', 'Discount', 'right', true, true), $c('net', 'Net Sale', 'right', true, true),
                    $c('cash', 'Cash', 'right', true, true), $c('card', 'Card', 'right', true, true),
                ],
                'query' => fn ($from, $to, $req, $branch) => $this->salesByDays($from, $to, $branch),
            ],
            'sales-order-types' => [
                'group' => 'Sales Reports', 'title' => 'By OrderType', 'icon' => 'fa-utensils',
                'desc' => 'Sales grouped by order type (dine-in, takeaway, delivery).',
                'columns' => [
                    $c('type', 'Order Type'), $c('orders', 'Orders', 'right', true, true),
                    $c('qty', 'Qty', 'right', true, true), $c('gross', 'Gross', 'right', true, true),
                    $c('discount', 'Discount', 'right', true, true), $c('net', 'Net Sale', 'right', true, true),
                ],
                'query' => fn ($from, $to, $req, $branch) => $this->salesByOrderTypes($from, $to, $branch),
            ],
            'sales-products' => [
                'group' => 'Sales Reports', 'title' => 'By Products', 'icon' => 'fa-box-open',
                'desc' => 'Product and variant/size-wise sales quantity and amounts.',
                'columns' => [
                    $c('code', 'Code'), $c('product', 'Product'), $c('variant', 'Variant / Size'),
                    $c('qty', 'Qty', 'right', true, true), $c('gross', 'Gross', 'right', true, true),
                    $c('discount', 'Discount', 'right', true, true), $c('net', 'Net Sale', 'right', true, true),
                ],
                'query' => fn ($from, $to, $req, $branch) => $this->salesByProducts($from, $to, $branch),
            ],
            'sales-product-details' => [
                'group' => 'Sales Reports', 'title' => 'By Products Details', 'icon' => 'fa-list',
                'desc' => 'Item-level sales detail (invoice, product, qty, price, total).',
                'columns' => [
                    $c('date', 'Date'), $c('invoice', 'Invoice'), $c('customer', 'Customer'),
                    $c('product', 'Product'), $c('qty', 'Qty', 'right', true, true),
                    $c('price', 'Price', 'right', true), $c('discount', 'Discount', 'right', true, true),
                    $c('total', 'Total', 'right', true, true),
                ],
                'query' => fn ($from, $to, $req, $branch) => $this->salesProductDetails($from, $to, $branch),
            ],
            'sales-customer-orders' => [
                'group' => 'Sales Reports', 'title' => 'By Customer Order Details', 'icon' => 'fa-receipt',
                'desc' => 'Order-wise sales detail with customer and order type.',
                'columns' => [
                    $c('date', 'Date'), $c('invoice', 'Invoice'), $c('customer', 'Customer'),
                    $c('order_type', 'Order Type'), $c('items', 'Items', 'right', true),
                    $c('net', 'Net Sale', 'right', true, true),
                ],
                'query' => fn ($from, $to, $req, $branch) => $this->salesCustomerOrders($from, $to, $branch),
            ],
            'sales-departments' => [
                'group' => 'Sales Reports', 'title' => 'Departments', 'icon' => 'fa-sitemap',
                'desc' => 'Sales by product department.',
                'columns' => [
                    $c('department', 'Department'), $c('qty', 'Qty', 'right', true, true),
                    $c('net', 'Net Sale', 'right', true, true),
                ],
                'query' => fn ($from, $to, $req, $branch) => $this->salesByDepartments($from, $to, $branch),
            ],
            'sales-categories' => [
                'group' => 'Sales Reports', 'title' => 'Categories', 'icon' => 'fa-tags',
                'desc' => 'Sales by product category.',
                'columns' => [
                    $c('category', 'Category'), $c('qty', 'Qty', 'right', true, true),
                    $c('net', 'Net Sale', 'right', true, true),
                ],
                'query' => fn ($from, $to, $req, $branch) => $this->salesByCategories($from, $to, $branch),
            ],
            'sales-suppliers' => [
                'group' => 'Sales Reports', 'title' => 'Suppliers', 'icon' => 'fa-truck',
                'desc' => 'Sales by supplier/vendor linked on sale items.',
                'columns' => [
                    $c('supplier', 'Supplier'), $c('qty', 'Qty', 'right', true, true),
                    $c('net', 'Net Sale', 'right', true, true),
                ],
                'query' => fn ($from, $to, $req, $branch) => $this->salesBySuppliers($from, $to, $branch),
            ],
            'sales-shops' => [
                'group' => 'Sales Reports', 'title' => 'Shops', 'icon' => 'fa-store',
                'desc' => 'Shop/branch-wise sales summary.',
                'columns' => [
                    $c('shop', 'Shop'), $c('orders', 'Orders', 'right', true, true),
                    $c('qty', 'Qty', 'right', true, true), $c('net', 'Net Sale', 'right', true, true),
                ],
                'query' => fn ($from, $to, $req, $branch) => $this->salesByShops($from, $to, $branch),
            ],
            'sales-details' => [
                'group' => 'Sales Reports', 'title' => 'Sales Details Report', 'icon' => 'fa-file-invoice',
                'desc' => 'Detailed item-level sales with order type and cashier.',
                'columns' => [
                    $c('date', 'Date'), $c('invoice', 'Invoice'), $c('customer', 'Customer'),
                    $c('product', 'Product'), $c('order_type', 'Order Type'), $c('cashier', 'Cashier'),
                    $c('qty', 'Qty', 'right', true, true), $c('total', 'Total', 'right', true, true),
                ],
                'query' => fn ($from, $to, $req, $branch) => $this->salesDetails($from, $to, $branch),
            ],
            'most-selling' => [
                'group' => 'Sales Reports', 'title' => 'Most Selling', 'icon' => 'fa-fire',
                'desc' => 'Best-selling products ranked by quantity sold.',
                'columns' => [
                    $c('code', 'Code'), $c('product', 'Product'),
                    $c('qty', 'Qty Sold', 'right', true, true), $c('net', 'Net Sale', 'right', true, true),
                ],
                'query' => fn ($from, $to, $req, $branch) => $this->mostSelling($from, $to, $branch),
            ],
            'rider-report' => [
                'group' => 'Sales Reports', 'title' => 'Rider Report', 'icon' => 'fa-motorcycle',
                'desc' => 'Delivery orders and cash collected per rider.',
                'columns' => [
                    $c('rider', 'Rider'), $c('deliveries', 'Deliveries', 'right', true, true),
                    $c('delivered', 'Delivered', 'right', true, true), $c('amount', 'Amount', 'right', true, true),
                    $c('cash_collected', 'Cash Collected', 'right', true, true),
                ],
                'query' => fn ($from, $to, $req, $branch) => $this->riderReport($from, $to, $branch),
            ],
            'refunds' => [
                'group' => 'Sales Reports', 'title' => 'Refund / Sale Returns', 'icon' => 'fa-rotate-left',
                'desc' => 'Sale return/refund records in the selected period.',
                'columns' => [
                    $c('return_invoice', 'Return #'), $c('date', 'Date'), $c('invoice', 'Sale Invoice'),
                    $c('customer', 'Customer'), $c('net', 'Net Amount', 'right', true, true),
                    $c('paid', 'Paid', 'right', true, true), $c('balance', 'Balance', 'right', true, true),
                    $c('status', 'Status'),
                ],
                'query' => fn ($from, $to, $req, $branch) => $this->refunds($from, $to, $branch),
            ],

            /* ---------------- INVENTORY REPORTS ---------------- */
            'inventory-departments' => [
                'group' => 'Inventory Reports', 'title' => 'Inventory By Departments', 'icon' => 'fa-sitemap',
                'desc' => 'Current shop stock grouped by department.',
                'columns' => [
                    $c('department', 'Department'), $c('products', 'Products', 'right', true, true),
                    $c('qty', 'Qty', 'right', true, true), $c('value', 'Value', 'right', true, true),
                ],
                'query' => fn ($from, $to, $req, $branch) => $this->inventoryByDepartments($branch),
            ],
            'inventory-categories' => [
                'group' => 'Inventory Reports', 'title' => 'Inventory By Categories', 'icon' => 'fa-tags',
                'desc' => 'Current shop stock grouped by category.',
                'columns' => [
                    $c('category', 'Category'), $c('products', 'Products', 'right', true, true),
                    $c('qty', 'Qty', 'right', true, true), $c('value', 'Value', 'right', true, true),
                ],
                'query' => fn ($from, $to, $req, $branch) => $this->inventoryByCategories($branch),
            ],
            'inventory-shops' => [
                'group' => 'Inventory Reports', 'title' => 'Inventory By Shops', 'icon' => 'fa-store',
                'desc' => 'Current shop stock grouped by shop/branch.',
                'columns' => [
                    $c('shop', 'Shop'), $c('products', 'Products', 'right', true, true),
                    $c('qty', 'Qty', 'right', true, true), $c('value', 'Value', 'right', true, true),
                ],
                'query' => fn ($from, $to, $req, $branch) => $this->inventoryByShops($branch),
            ],
            'stock-previous' => [
                'group' => 'Inventory Reports', 'title' => 'Previous Stock Position', 'icon' => 'fa-backward',
                'desc' => 'Opening shop stock position at the start of selected period.',
                'columns' => [
                    $c('code', 'Code'), $c('product', 'Product'), $c('department', 'Department'),
                    $c('unit', 'UOM'), $c('qty', 'Opening Qty', 'right', true, true),
                ],
                'query' => fn ($from, $to, $req, $branch) => $this->stockPosition($from, $to, $branch, 'opening'),
            ],
            'stock-present' => [
                'group' => 'Inventory Reports', 'title' => 'Present Stock Position', 'icon' => 'fa-forward',
                'desc' => 'Closing shop stock position at the end of selected period.',
                'columns' => [
                    $c('code', 'Code'), $c('product', 'Product'), $c('department', 'Department'),
                    $c('unit', 'UOM'), $c('qty', 'Present Qty', 'right', true, true),
                ],
                'query' => fn ($from, $to, $req, $branch) => $this->stockPosition($from, $to, $branch, 'present'),
            ],
            'recipes-consumed' => [
                'group' => 'Inventory Reports', 'title' => 'Recipes Consumed', 'icon' => 'fa-blender',
                'desc' => 'Raw material consumed through recipe-based sales.',
                'columns' => [
                    $c('code', 'Code'), $c('product', 'Raw Material'), $c('department', 'Department'),
                    $c('unit', 'UOM'), $c('qty', 'Qty Consumed', 'right', true, true),
                    $c('value', 'Value', 'right', true, true),
                ],
                'query' => fn ($from, $to, $req, $branch) => $this->recipesConsumed($from, $to, $branch),
            ],
            'stock-returns' => [
                'group' => 'Inventory Reports', 'title' => 'Stock Return Report', 'icon' => 'fa-undo',
                'desc' => 'Shop stock restored through sale returns.',
                'columns' => [
                    $c('code', 'Code'), $c('product', 'Product'), $c('unit', 'UOM'),
                    $c('qty', 'Returned Qty', 'right', true, true), $c('value', 'Value', 'right', true, true),
                    $c('last_date', 'Last Return'),
                ],
                'query' => fn ($from, $to, $req, $branch) => $this->stockReturns($from, $to, $branch),
            ],
            'stock-adjustments' => [
                'group' => 'Inventory Reports', 'title' => 'Stock Adjustment Report', 'icon' => 'fa-sliders',
                'desc' => 'Shop stock adjustment movements.',
                'columns' => [
                    $c('date', 'Date'), $c('code', 'Code'), $c('product', 'Product'),
                    $c('qty', 'Qty', 'right', true, true), $c('ref_type', 'Type'), $c('note', 'Note'),
                ],
                'query' => fn ($from, $to, $req, $branch) => $this->stockAdjustments($from, $to, $branch),
            ],
            'waste' => [
                'group' => 'Inventory Reports', 'title' => 'Waste Report', 'icon' => 'fa-trash',
                'desc' => 'Wasted/damaged shop stock entries.',
                'columns' => [
                    $c('date', 'Date'), $c('code', 'Code'), $c('product', 'Product'),
                    $c('qty', 'Qty', 'right', true, true), $c('note', 'Reason/Note'),
                ],
                'query' => fn ($from, $to, $req, $branch) => $this->wasteReport($from, $to, $branch),
            ],
            'newly-added-products' => [
                'group' => 'Inventory Reports', 'title' => 'Newly Added Products', 'icon' => 'fa-plus-circle',
                'desc' => 'Products created in the selected period.',
                'columns' => [
                    $c('code', 'Code'), $c('product', 'Product'), $c('type', 'Type'),
                    $c('department', 'Department'), $c('category', 'Category'), $c('created', 'Created'),
                ],
                'query' => fn ($from, $to, $req, $branch) => $this->newlyAddedProducts($from, $to, $branch),
            ],
            'expired-products' => [
                'group' => 'Inventory Reports', 'title' => 'Expired Product Report', 'icon' => 'fa-calendar-times',
                'desc' => 'Shop stock products whose expiry date has passed.',
                'columns' => [
                    $c('code', 'Code'), $c('product', 'Product'), $c('expiry', 'Expiry Date'),
                    $c('qty', 'Current Qty', 'right', true, true),
                ],
                'query' => fn ($from, $to, $req, $branch) => $this->expiredProducts($branch),
            ],
            'expiring-products' => [
                'group' => 'Inventory Reports', 'title' => 'Product To Be Expire Report', 'icon' => 'fa-hourglass-half',
                'desc' => 'Shop stock products expiring in the next 30 days.',
                'columns' => [
                    $c('code', 'Code'), $c('product', 'Product'), $c('expiry', 'Expiry Date'),
                    $c('days_left', 'Days Left', 'right', true), $c('qty', 'Current Qty', 'right', true, true),
                ],
                'query' => fn ($from, $to, $req, $branch) => $this->expiringProducts($branch),
            ],

            /* ---------------- PURCHASE / STOCK-IN REPORTS ---------------- */
            'purchases-suppliers' => [
                'group' => 'Purchase & Stock-In Reports', 'title' => 'Purchases By Supplier', 'icon' => 'fa-truck',
                'desc' => 'Stock-in/purchases grouped by supplier.',
                'columns' => [
                    $c('supplier', 'Supplier'), $c('entries', 'Entries', 'right', true, true),
                    $c('qty', 'Qty', 'right', true, true), $c('value', 'Value', 'right', true, true),
                ],
                'query' => fn ($from, $to, $req, $branch) => $this->purchasesBySupplier($from, $to, $branch),
            ],
            'purchases-supplier-detail' => [
                'group' => 'Purchase & Stock-In Reports', 'title' => 'Purchases By Supplier Detail', 'icon' => 'fa-list',
                'desc' => 'Stock-in/purchase rows with supplier and product details.',
                'columns' => [
                    $c('date', 'Date'), $c('supplier', 'Supplier'), $c('product', 'Product'),
                    $c('unit', 'UOM'), $c('qty', 'Qty', 'right', true, true),
                    $c('value', 'Value', 'right', true, true), $c('note', 'Note'),
                ],
                'query' => fn ($from, $to, $req, $branch) => $this->purchasesSupplierDetail($from, $to, $branch),
            ],
            'purchases-departments' => [
                'group' => 'Purchase & Stock-In Reports', 'title' => 'Purchases By Department', 'icon' => 'fa-sitemap',
                'desc' => 'Stock-in/purchases grouped by department.',
                'columns' => [
                    $c('department', 'Department'), $c('qty', 'Qty', 'right', true, true),
                    $c('value', 'Value', 'right', true, true),
                ],
                'query' => fn ($from, $to, $req, $branch) => $this->purchasesByDepartment($from, $to, $branch),
            ],
            'purchases-categories' => [
                'group' => 'Purchase & Stock-In Reports', 'title' => 'Purchases By Category', 'icon' => 'fa-tags',
                'desc' => 'Stock-in/purchases grouped by category.',
                'columns' => [
                    $c('category', 'Category'), $c('qty', 'Qty', 'right', true, true),
                    $c('value', 'Value', 'right', true, true),
                ],
                'query' => fn ($from, $to, $req, $branch) => $this->purchasesByCategory($from, $to, $branch),
            ],
            'purchases-locations' => [
                'group' => 'Purchase & Stock-In Reports', 'title' => 'Purchases By Location', 'icon' => 'fa-location-dot',
                'desc' => 'Stock-in/purchases grouped by shop/location.',
                'columns' => [
                    $c('location', 'Location'), $c('qty', 'Qty', 'right', true, true),
                    $c('value', 'Value', 'right', true, true),
                ],
                'query' => fn ($from, $to, $req, $branch) => $this->purchasesByLocation($from, $to, $branch),
            ],
            'purchases-subcategories' => [
                'group' => 'Purchase & Stock-In Reports', 'title' => 'Purchases By SubCategory', 'icon' => 'fa-th-list',
                'desc' => 'Stock-in/purchases grouped by sub-category.',
                'columns' => [
                    $c('subcategory', 'SubCategory'), $c('qty', 'Qty', 'right', true, true),
                    $c('value', 'Value', 'right', true, true),
                ],
                'query' => fn ($from, $to, $req, $branch) => $this->purchasesBySubcategory($from, $to, $branch),
            ],
            'product-purchase-detail' => [
                'group' => 'Purchase & Stock-In Reports', 'title' => 'Product Purchase Detail', 'icon' => 'fa-boxes',
                'desc' => 'Product-wise stock-in/purchase detail.',
                'columns' => [
                    $c('date', 'Date'), $c('code', 'Code'), $c('product', 'Product'),
                    $c('department', 'Department'), $c('qty', 'Qty', 'right', true, true),
                    $c('value', 'Value', 'right', true, true), $c('note', 'Note'),
                ],
                'query' => fn ($from, $to, $req, $branch) => $this->productPurchaseDetail($from, $to, $branch),
            ],
            'payment-supplier' => [
                'group' => 'Purchase & Stock-In Reports', 'title' => 'Payment By Supplier Report', 'icon' => 'fa-money-bill-transfer',
                'desc' => 'Vendor/supplier payments in the selected period.',
                'columns' => [
                    $c('date', 'Date'), $c('supplier', 'Supplier'), $c('method', 'Method'),
                    $c('amount', 'Amount', 'right', true, true), $c('note', 'Note'),
                ],
                'query' => fn ($from, $to, $req, $branch) => $this->paymentBySupplier($from, $to, $branch),
            ],

            /* ---------------- FINANCE / MISC ---------------- */
            'profit-loss' => [
                'group' => 'Finance Reports', 'title' => 'Profit & Loss', 'icon' => 'fa-chart-line',
                'desc' => 'Restaurant P&L: revenue, COGS (shop stock cost) and expenses.',
                'columns' => [$c('item', 'Item'), $c('amount', 'Amount', 'right', true)],
                'query' => fn ($from, $to, $req, $branch) => $this->profitLoss($from, $to, $branch),
            ],
            'bank-payments' => [
                'group' => 'Finance Reports', 'title' => 'Bank Payments Report', 'icon' => 'fa-building-columns',
                'desc' => 'Non-cash (bank/online) payments to vendors, customers and pay-outs.',
                'columns' => [
                    $c('date', 'Date'), $c('source', 'Source'), $c('party', 'Party'),
                    $c('method', 'Method'), $c('amount', 'Amount', 'right', true, true), $c('note', 'Note'),
                ],
                'query' => fn ($from, $to, $req, $branch) => $this->bankPayments($from, $to, $branch),
            ],
            'waiter-report' => [
                'group' => 'Sales Reports', 'title' => 'Waiter Report', 'icon' => 'fa-user-tie',
                'desc' => 'Waiter-wise orders, sales and commission.',
                'columns' => [
                    $c('waiter', 'Waiter'), $c('orders', 'Orders', 'right', true, true),
                    $c('qty', 'Qty', 'right', true, true), $c('gross', 'Gross', 'right', true, true),
                    $c('net', 'Net Sale', 'right', true, true), $c('commission', 'Commission', 'right', true, true),
                ],
                'query' => fn ($from, $to, $req, $branch) => $this->waiterReport($from, $to, $branch),
            ],
            'order-deals' => [
                'group' => 'Sales Reports', 'title' => 'By Order Deals', 'icon' => 'fa-tags',
                'desc' => 'Order deal usage and discounts given.',
                'columns' => [
                    $c('deal', 'Deal'), $c('orders', 'Orders', 'right', true, true),
                    $c('discount', 'Deal Discount', 'right', true, true), $c('net', 'Net Sale', 'right', true, true),
                ],
                'query' => fn ($from, $to, $req, $branch) => $this->orderDealsReport($from, $to, $branch),
            ],
            'commission-sales' => [
                'group' => 'Sales Reports', 'title' => 'Commission On Sales', 'icon' => 'fa-percent',
                'desc' => 'Sale-wise waiter commission detail.',
                'columns' => [
                    $c('date', 'Date'), $c('invoice', 'Invoice'), $c('waiter', 'Waiter'),
                    $c('rate', 'Rate %', 'right', true), $c('sale', 'Sale', 'right', true, true),
                    $c('commission', 'Commission', 'right', true, true),
                ],
                'query' => fn ($from, $to, $req, $branch) => $this->commissionSales($from, $to, $branch),
            ],
            'services' => [
                'group' => 'Sales Reports', 'title' => 'Services', 'icon' => 'fa-concierge-bell',
                'desc' => 'Service charge collected on orders.',
                'columns' => [
                    $c('date', 'Date'), $c('invoice', 'Invoice'), $c('customer', 'Customer'),
                    $c('order_type', 'Order Type'), $c('service', 'Service Charge', 'right', true, true),
                    $c('net', 'Net Sale', 'right', true, true),
                ],
                'query' => fn ($from, $to, $req, $branch) => $this->servicesReport($from, $to, $branch),
            ],
            'complementary-orders' => [
                'group' => 'Sales Reports', 'title' => 'Complementary Orders', 'icon' => 'fa-gift',
                'desc' => 'Complimentary orders with zero billing.',
                'columns' => [
                    $c('date', 'Date'), $c('invoice', 'Invoice'), $c('customer', 'Customer'),
                    $c('waiter', 'Waiter'), $c('order_type', 'Order Type'),
                    $c('gross', 'Item Value', 'right', true, true), $c('net', 'Net Sale', 'right', true, true),
                ],
                'query' => fn ($from, $to, $req, $branch) => $this->complementaryOrders($from, $to, $branch),
            ],
            'cash-float' => [
                'group' => 'Finance Reports', 'title' => 'Cash Float Report', 'icon' => 'fa-coins',
                'desc' => 'Cash float and drawer cash in/out entries.',
                'columns' => [
                    $c('date', 'Date'), $c('type', 'Type'), $c('category', 'Category'),
                    $c('amount', 'Amount', 'right', true, true), $c('note', 'Note'),
                ],
                'query' => fn ($from, $to, $req, $branch) => $this->cashFloatReport($from, $to, $branch),
            ],
            'till-summary' => [
                'group' => 'Finance Reports', 'title' => 'Till Summary', 'icon' => 'fa-cash-register',
                'desc' => 'Open/closed till shifts with expected vs actual cash.',
                'columns' => [
                    $c('opened', 'Opened'), $c('closed', 'Closed'),
                    $c('opening', 'Opening', 'right', true, true), $c('expected', 'Expected', 'right', true, true),
                    $c('actual', 'Actual', 'right', true, true), $c('difference', 'Difference', 'right', true, true),
                ],
                'query' => fn ($from, $to, $req, $branch) => $this->tillSummary($from, $to, $branch),
            ],
            'employee-clocking' => [
                'group' => 'Sales Reports', 'title' => 'Employee Clocking', 'icon' => 'fa-clock',
                'desc' => 'Employee clock in/out log with worked hours.',
                'columns' => [
                    $c('date', 'Date'), $c('employee', 'Employee'), $c('shift', 'Shift'),
                    $c('clock_in', 'Clock In'), $c('clock_out', 'Clock Out'),
                    $c('hours', 'Hours', 'right', true, true),
                ],
                'query' => fn ($from, $to, $req, $branch) => $this->employeeClocking($from, $to, $branch),
            ],
            'shifts' => [
                'group' => 'Sales Reports', 'title' => 'Shifts', 'icon' => 'fa-business-time',
                'desc' => 'Restaurant staff shift definitions.',
                'columns' => [
                    $c('name', 'Shift'), $c('start_time', 'Start'), $c('end_time', 'End'), $c('status', 'Status'),
                ],
                'query' => fn ($from, $to, $req, $branch) => $this->shiftsReport($branch),
            ],
            'stock-transfers' => [
                'group' => 'Inventory Reports', 'title' => 'Stock Transfer Report', 'icon' => 'fa-right-left',
                'desc' => 'Shop stock transfers between branches.',
                'columns' => [
                    $c('date', 'Date'), $c('product', 'Product'), $c('from_shop', 'From'),
                    $c('to_shop', 'To'), $c('qty', 'Qty', 'right', true, true), $c('remarks', 'Remarks'),
                ],
                'query' => fn ($from, $to, $req, $branch) => $this->stockTransfersReport($from, $to, $branch),
            ],
            'expense-payout' => [
                'group' => 'Finance Reports', 'title' => 'Expense & Payout', 'icon' => 'fa-wallet',
                'desc' => 'Combined expense vouchers and pay-outs for the selected period.',
                'columns' => [
                    $c('date', 'Date'), $c('source', 'Source'), $c('ref_no', 'Ref #'),
                    $c('category', 'Category'), $c('party', 'Paid To / Party'), $c('method', 'Method'),
                    $c('amount', 'Amount', 'right', true, true), $c('note', 'Note'),
                ],
                'query' => fn ($from, $to, $req, $branch) => $this->expenseAndPayout($from, $to, $branch),
            ],
            'payout' => [
                'group' => 'Finance Reports', 'title' => 'Payout', 'icon' => 'fa-hand-holding-dollar',
                'desc' => 'Detailed pay-out entries with category, payee, payment method and amount.',
                'columns' => [
                    $c('date', 'Date'), $c('payout_no', 'Payout #'), $c('category', 'Category'),
                    $c('paid_to', 'Paid To'), $c('method', 'Method'), $c('created_by', 'Recorded By'),
                    $c('amount', 'Amount', 'right', true, true), $c('note', 'Description'),
                ],
                'query' => fn ($from, $to, $req, $branch) => $this->payoutReport($from, $to, $branch),
            ],
            'history' => [
                'group' => 'Sales Reports', 'title' => 'History', 'icon' => 'fa-clock-rotate-left',
                'desc' => 'Complete chronological order history including active, completed and cancelled orders.',
                'columns' => [
                    $c('datetime', 'Date & Time'), $c('invoice', 'Invoice #'), $c('customer', 'Customer'),
                    $c('order_type', 'Order Type'), $c('status', 'Status'), $c('cashier', 'Cashier'),
                    $c('items', 'Items', 'right', true, true), $c('net', 'Net Amount', 'right', true, true),
                    $c('paid', 'Paid', 'right', true, true),
                ],
                'query' => fn ($from, $to, $req, $branch) => $this->historyReport($from, $to, $branch),
            ],
            'product-history' => [
                'group' => 'Inventory Reports', 'title' => 'Product History', 'icon' => 'fa-timeline',
                'desc' => 'Product-wise stock movement history (stock-in, sales/recipes, returns, adjustments, waste).',
                'columns' => [
                    $c('datetime', 'Date & Time'), $c('code', 'Code'), $c('product', 'Product'),
                    $c('unit', 'UOM'), $c('type', 'Movement'), $c('ref_type', 'Reference'),
                    $c('qty', 'Qty (+/-)', 'right', true, true), $c('note', 'Note'),
                ],
                'query' => fn ($from, $to, $req, $branch) => $this->productHistoryReport($from, $to, $req, $branch),
            ],
        ];
    }

    /* ------------------------------------------------------------------ */
    /*  Helpers                                                            */
    /* ------------------------------------------------------------------ */

    private function rows($query): array
    {
        return $query->get()->map(fn ($r) => (array) $r)->all();
    }

    private function salesBase($from, $to, int $branch)
    {
        return DB::table('sales')
            ->where('sales.branch_id', $branch)
            ->whereBetween('sales.created_at', [$from.' 00:00:00', $to.' 23:59:59'])
            ->where(function ($q) {
                $q->whereNull('sales.sale_status')->orWhere('sales.sale_status', '!=', 'cancelled');
            })
            ->where(function ($q) {
                $q->whereNull('sales.order_status')->orWhere('sales.order_status', '!=', 'cancelled');
            });
    }

    private function saleItemsBase($from, $to, int $branch)
    {
        return $this->salesBase($from, $to, $branch)
            ->join('sale_items', 'sale_items.sale_id', '=', 'sales.id')
            ->leftJoin('products', 'products.id', '=', 'sale_items.product_id');
    }

    /* ------------------------------------------------------------------ */
    /*  Sales reports                                                      */
    /* ------------------------------------------------------------------ */

    private function salesByCustomers($from, $to, $branch): array
    {
        return $this->rows(
            $this->salesBase($from, $to, $branch)
                ->leftJoin('customers', 'customers.id', '=', 'sales.customer_id')
                ->selectRaw("COALESCE(customers.customer_name, sales.walkin_name, 'Walk-in') as customer,
                    COUNT(*) as orders,
                    COALESCE(SUM(sales.total_items),0) as qty,
                    COALESCE(SUM(sales.total_bill_amount),0) as gross,
                    COALESCE(SUM(sales.total_extradiscount),0) as discount,
                    COALESCE(SUM(sales.total_net),0) as net,
                    COALESCE(SUM(COALESCE(sales.cash,0) + COALESCE(sales.card,0)),0) as paid")
                ->groupBy('customers.customer_name', 'sales.walkin_name')
                ->orderByDesc('net')
        );
    }

    private function salesByEmployees($from, $to, $branch): array
    {
        return $this->rows(
            $this->salesBase($from, $to, $branch)
                ->leftJoin('users', 'users.id', '=', 'sales.user_id')
                ->selectRaw("COALESCE(users.name, 'Unassigned') as employee,
                    COUNT(*) as orders,
                    COALESCE(SUM(sales.total_items),0) as qty,
                    COALESCE(SUM(sales.total_bill_amount),0) as gross,
                    COALESCE(SUM(sales.total_extradiscount),0) as discount,
                    COALESCE(SUM(sales.total_net),0) as net")
                ->groupBy('users.name')
                ->orderByDesc('net')
        );
    }

    private function salesByDays($from, $to, $branch): array
    {
        return $this->rows(
            $this->salesBase($from, $to, $branch)
                ->selectRaw("DATE(sales.created_at) as day,
                    COUNT(*) as orders,
                    COALESCE(SUM(sales.total_items),0) as qty,
                    COALESCE(SUM(sales.total_bill_amount),0) as gross,
                    COALESCE(SUM(sales.total_extradiscount),0) as discount,
                    COALESCE(SUM(sales.total_net),0) as net,
                    COALESCE(SUM(sales.cash),0) as cash,
                    COALESCE(SUM(sales.card),0) as card")
                ->groupByRaw('DATE(sales.created_at)')
                ->orderBy('day')
        );
    }

    private function salesByOrderTypes($from, $to, $branch): array
    {
        return $this->rows(
            $this->salesBase($from, $to, $branch)
                ->selectRaw("COALESCE(NULLIF(sales.order_type,''), 'takeaway') as type,
                    COUNT(*) as orders,
                    COALESCE(SUM(sales.total_items),0) as qty,
                    COALESCE(SUM(sales.total_bill_amount),0) as gross,
                    COALESCE(SUM(sales.total_extradiscount),0) as discount,
                    COALESCE(SUM(sales.total_net),0) as net")
                ->groupBy('sales.order_type')
                ->orderByDesc('net')
        );
    }

    private function salesByProducts($from, $to, $branch): array
    {
        $hasVariantData = Schema::hasColumn('sale_items', 'variant_data');
        $hasVariantId = Schema::hasColumn('sale_items', 'variant_id');

        $query = $this->saleItemsBase($from, $to, $branch);
        if ($hasVariantId) {
            $query->leftJoin('product_variants', 'product_variants.id', '=', 'sale_items.variant_id');
        }
        $query->selectRaw("COALESCE(products.item_code, 'MANUAL') as code,
                COALESCE(products.item_name, sale_items.product_name, 'Manual Item') as product,
                sale_items.product_name as raw_item_name,
                sale_items.color as color_raw,
                COALESCE(sale_items.qty, 0) as qty,
                COALESCE(sale_items.total + sale_items.discount_amount, 0) as gross,
                COALESCE(sale_items.discount_amount, 0) as discount,
                COALESCE(sale_items.total, 0) as net"
                . ($hasVariantData ? ', sale_items.variant_data as variant_data' : '')
                . ($hasVariantId ? ', product_variants.name as db_variant_name' : ''));

        $grouped = [];
        foreach ($query->get() as $row) {
            $variantLabel = $hasVariantId ? trim((string) ($row->db_variant_name ?? '')) : '';
            if ($variantLabel === '' && $hasVariantData && ! empty($row->variant_data)) {
                $variantLabel = $this->extractVariantLabel($row->variant_data);
            }
            if ($variantLabel === '' && ! empty($row->color_raw)) {
                $variantLabel = $this->extractVariantLabel($row->color_raw);
            }
            if ($variantLabel === '' && ! empty($row->raw_item_name) && strcasecmp(trim($row->raw_item_name), trim($row->product)) !== 0) {
                if (preg_match('/^' . preg_quote(trim($row->product), '/') . '\s*(?:\(([^)]+)\)|[—\-]\s*(.+))$/i', trim($row->raw_item_name), $m)) {
                    $variantLabel = trim($m[1] !== '' ? $m[1] : ($m[2] ?? ''));
                } else {
                    $variantLabel = trim((string) $row->raw_item_name);
                }
            }
            $key = strtolower((string) $row->code) . '|' . strtolower((string) $row->product) . '|' . strtolower($variantLabel);

            if (! isset($grouped[$key])) {
                $grouped[$key] = [
                    'code'     => (string) $row->code,
                    'product'  => (string) $row->product,
                    'variant'  => $variantLabel !== '' ? $variantLabel : '—',
                    'qty'      => 0.0,
                    'gross'    => 0.0,
                    'discount' => 0.0,
                    'net'      => 0.0,
                ];
            }

            $grouped[$key]['qty']      += (float) $row->qty;
            $grouped[$key]['gross']    += (float) $row->gross;
            $grouped[$key]['discount'] += (float) $row->discount;
            $grouped[$key]['net']      += (float) $row->net;
        }

        usort($grouped, fn ($a, $b) => $b['net'] <=> $a['net']);

        return array_values($grouped);
    }

    /**
     * Extract only the variant/size label from sale_items.variant_data or sale_items.color.
     * Flavour is intentionally excluded from grouping so quantities stay combined by size.
     */
    private function extractVariantLabel($variantData): string
    {
        if (empty($variantData)) {
            return '';
        }

        $parsed = is_string($variantData) ? json_decode($variantData, true) : $variantData;
        if (! is_array($parsed) && is_string($variantData)) {
            $b64 = base64_decode($variantData, true);
            if ($b64 !== false) {
                $parsed = json_decode($b64, true);
            }
        }
        if (is_string($parsed)) {
            $parsed = json_decode($parsed, true);
        }

        if (is_array($parsed)) {
            $size = trim((string) ($parsed['size'] ?? ''));
            if ($size !== '' && $size !== '-') {
                return $size;
            }
            return trim((string) ($parsed['name'] ?? ''));
        }

        return is_string($variantData) ? trim($variantData) : '';
    }

    private function salesProductDetails($from, $to, $branch): array
    {
        return $this->rows(
            $this->saleItemsBase($from, $to, $branch)
                ->leftJoin('customers', 'customers.id', '=', 'sales.customer_id')
                ->leftJoin('product_variants', 'product_variants.id', '=', 'sale_items.variant_id')
                ->selectRaw("DATE(sales.created_at) as date,
                    COALESCE(sales.invoice_no, CONCAT('SALE-', sales.id)) as invoice,
                    COALESCE(customers.customer_name, sales.walkin_name, 'Walk-in') as customer,
                    CASE
                        WHEN product_variants.name IS NOT NULL THEN CONCAT(COALESCE(products.item_name, 'Item'), ' — ', product_variants.name)
                        ELSE COALESCE(products.item_name, sale_items.product_name, 'Manual Item')
                    END as product,
                    sale_items.qty as qty,
                    sale_items.price as price,
                    sale_items.discount_amount as discount,
                    sale_items.total as total")
                ->orderByDesc('sales.id')
        );
    }

    private function salesCustomerOrders($from, $to, $branch): array
    {
        return $this->rows(
            $this->salesBase($from, $to, $branch)
                ->leftJoin('customers', 'customers.id', '=', 'sales.customer_id')
                ->selectRaw("DATE(sales.created_at) as date,
                    COALESCE(sales.invoice_no, CONCAT('SALE-', sales.id)) as invoice,
                    COALESCE(customers.customer_name, sales.walkin_name, 'Walk-in') as customer,
                    COALESCE(NULLIF(sales.order_type,''), 'takeaway') as order_type,
                    COALESCE(sales.total_items,0) as items,
                    COALESCE(sales.total_net,0) as net")
                ->orderByDesc('sales.id')
        );
    }

    private function salesByDepartments($from, $to, $branch): array
    {
        return $this->rows(
            $this->saleItemsBase($from, $to, $branch)
                ->leftJoin('product_departments as pd', 'pd.id', '=', 'products.department_id')
                ->selectRaw("COALESCE(pd.name, 'Unassigned') as department,
                    COALESCE(SUM(sale_items.qty),0) as qty,
                    COALESCE(SUM(sale_items.total),0) as net")
                ->groupBy('pd.name')
                ->orderByDesc('net')
        );
    }

    private function salesByCategories($from, $to, $branch): array
    {
        return $this->rows(
            $this->saleItemsBase($from, $to, $branch)
                ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
                ->selectRaw("COALESCE(categories.name, 'Uncategorized') as category,
                    COALESCE(SUM(sale_items.qty),0) as qty,
                    COALESCE(SUM(sale_items.total),0) as net")
                ->groupBy('categories.name')
                ->orderByDesc('net')
        );
    }

    private function salesBySuppliers($from, $to, $branch): array
    {
        return $this->rows(
            $this->saleItemsBase($from, $to, $branch)
                ->leftJoin('vendors', 'vendors.id', '=', 'sale_items.vendor_id')
                ->selectRaw("COALESCE(vendors.name, 'Unassigned') as supplier,
                    COALESCE(SUM(sale_items.qty),0) as qty,
                    COALESCE(SUM(sale_items.total),0) as net")
                ->groupBy('vendors.name')
                ->orderByDesc('net')
        );
    }

    private function salesByShops($from, $to, $branch): array
    {
        return $this->rows(
            $this->salesBase($from, $to, $branch)
                ->leftJoin('branches', 'branches.id', '=', 'sales.branch_id')
                ->selectRaw("COALESCE(branches.name, 'Shop') as shop,
                    COUNT(*) as orders,
                    COALESCE(SUM(sales.total_items),0) as qty,
                    COALESCE(SUM(sales.total_net),0) as net")
                ->groupBy('branches.name')
                ->orderByDesc('net')
        );
    }

    private function salesDetails($from, $to, $branch): array
    {
        return $this->rows(
            $this->saleItemsBase($from, $to, $branch)
                ->leftJoin('customers', 'customers.id', '=', 'sales.customer_id')
                ->leftJoin('users', 'users.id', '=', 'sales.user_id')
                ->selectRaw("DATE(sales.created_at) as date,
                    COALESCE(sales.invoice_no, CONCAT('SALE-', sales.id)) as invoice,
                    COALESCE(customers.customer_name, sales.walkin_name, 'Walk-in') as customer,
                    COALESCE(products.item_name, sale_items.product_name, 'Manual Item') as product,
                    COALESCE(NULLIF(sales.order_type,''), 'takeaway') as order_type,
                    COALESCE(users.name, 'Unassigned') as cashier,
                    sale_items.qty as qty,
                    sale_items.total as total")
                ->orderByDesc('sales.id')
        );
    }

    private function mostSelling($from, $to, $branch): array
    {
        return $this->rows(
            $this->saleItemsBase($from, $to, $branch)
                ->selectRaw("COALESCE(products.item_code, 'MANUAL') as code,
                    COALESCE(products.item_name, sale_items.product_name, 'Manual Item') as product,
                    COALESCE(SUM(sale_items.qty),0) as qty,
                    COALESCE(SUM(sale_items.total),0) as net")
                ->groupBy('products.id', 'products.item_code', 'products.item_name', 'sale_items.product_name')
                ->orderByDesc('qty')
        );
    }

    private function riderReport($from, $to, $branch): array
    {
        return $this->rows(
            $this->salesBase($from, $to, $branch)
                ->leftJoin('riders', 'riders.id', '=', 'sales.rider_id')
                ->where(function ($q) {
                    $q->whereNotNull('sales.rider_id')
                        ->orWhereNotNull('sales.rider_name')
                        ->orWhere('sales.order_type', 'delivery');
                })
                ->selectRaw("COALESCE(riders.name, NULLIF(sales.rider_name,''), 'Unassigned') as rider,
                    COUNT(*) as deliveries,
                    COALESCE(SUM(CASE WHEN sales.delivery_status = 'delivered' OR sales.order_status = 'completed' THEN 1 ELSE 0 END),0) as delivered,
                    COALESCE(SUM(sales.total_net),0) as amount,
                    COALESCE(SUM(sales.cash),0) as cash_collected")
                ->groupBy('sales.rider_id', 'sales.rider_name', 'riders.name')
                ->orderByDesc('amount')
        );
    }

    private function refunds($from, $to, $branch): array
    {
        return $this->rows(
            DB::table('sale_returns')
                ->where('sale_returns.branch_id', $branch)
                ->whereBetween('sale_returns.return_date', [$from, $to])
                ->leftJoin('sales', 'sales.id', '=', 'sale_returns.sale_id')
                ->leftJoin('customers', 'customers.id', '=', 'sale_returns.customer_id')
                ->selectRaw("sale_returns.return_invoice,
                    sale_returns.return_date as date,
                    COALESCE(sales.invoice_no, '-') as invoice,
                    COALESCE(customers.customer_name, '-') as customer,
                    sale_returns.net_amount as net,
                    sale_returns.paid as paid,
                    sale_returns.balance as balance,
                    COALESCE(sale_returns.status, 'posted') as status")
                ->orderByDesc('sale_returns.id')
        );
    }

    /* ------------------------------------------------------------------ */
    /*  Inventory reports                                                  */
    /* ------------------------------------------------------------------ */

    private function shopStockBase(int $branch)
    {
        return DB::table('shop_stocks')
            ->join('products', 'products.id', '=', 'shop_stocks.product_id')
            ->leftJoin('product_variants', 'product_variants.id', '=', 'shop_stocks.variant_id')
            ->leftJoin('units', 'units.id', '=', 'products.unit_id')
            ->where('shop_stocks.branch_id', $branch)
            ->whereNull('products.deleted_at')
            ->where(function ($q) {
                $q->where(function ($sub) {
                    $sub->whereNotNull('shop_stocks.variant_id')
                        ->where('product_variants.is_active', 1);
                })->orWhere(function ($sub) {
                    $sub->whereNull('shop_stocks.variant_id')
                        ->whereNotExists(function ($ex) {
                            $ex->select(DB::raw(1))
                                ->from('product_variants as pv')
                                ->whereColumn('pv.product_id', 'shop_stocks.product_id')
                                ->where('pv.is_active', 1);
                        });
                });
            });
    }

    private function stockValueExpr(): string
    {
        return '(shop_stocks.quantity * COALESCE(NULLIF(product_variants.purchase_price, 0), products.purchase_price_per_piece, 0))';
    }

    private function inventoryByDepartments(int $branch): array
    {
        return $this->rows(
            $this->shopStockBase($branch)
                ->leftJoin('product_departments as pd', 'pd.id', '=', 'products.department_id')
                ->selectRaw("COALESCE(pd.name, 'Unassigned') as department,
                    COUNT(DISTINCT shop_stocks.product_id) as products,
                    COALESCE(SUM(shop_stocks.quantity),0) as qty,
                    COALESCE(SUM(".$this->stockValueExpr()."),0) as value")
                ->groupBy('pd.name')
                ->orderByDesc('value')
        );
    }

    private function inventoryByCategories(int $branch): array
    {
        return $this->rows(
            $this->shopStockBase($branch)
                ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
                ->selectRaw("COALESCE(categories.name, 'Uncategorized') as category,
                    COUNT(DISTINCT shop_stocks.product_id) as products,
                    COALESCE(SUM(shop_stocks.quantity),0) as qty,
                    COALESCE(SUM(".$this->stockValueExpr()."),0) as value")
                ->groupBy('categories.name')
                ->orderByDesc('value')
        );
    }

    private function inventoryByShops(int $branch): array
    {
        return $this->rows(
            $this->shopStockBase($branch)
                ->leftJoin('branches', 'branches.id', '=', 'shop_stocks.branch_id')
                ->selectRaw("COALESCE(branches.name, 'Shop') as shop,
                    COUNT(DISTINCT shop_stocks.product_id) as products,
                    COALESCE(SUM(shop_stocks.quantity),0) as qty,
                    COALESCE(SUM(".$this->stockValueExpr()."),0) as value")
                ->groupBy('branches.name')
                ->orderByDesc('value')
        );
    }

    private function stockPosition($from, $to, int $branch, string $mode): array
    {
        $stockRows = $this->shopStockBase($branch)
            ->leftJoin('product_departments as pd', 'pd.id', '=', 'products.department_id')
            ->selectRaw("shop_stocks.product_id, shop_stocks.variant_id, shop_stocks.quantity,
                COALESCE(products.item_code,'-') as code,
                CASE
                    WHEN product_variants.name IS NOT NULL THEN CONCAT(products.item_name, ' — ', product_variants.name)
                    ELSE products.item_name
                END as product,
                COALESCE(pd.name,'-') as department,
                COALESCE(NULLIF(products.unit_label,''), units.name, '-') as unit")
            ->get();

        $signed = "CASE WHEN type IN ('out','assembly_out') THEN -ABS(qty) WHEN type IN ('in','assembly_in') THEN ABS(qty) WHEN type = 'adjustment' THEN qty ELSE 0 END";
        $mq = DB::table('stock_movements')
            ->where('branch_id', $branch)
            ->where('location_type', 'shop');

        if ($mode === 'opening') {
            $mq->where('created_at', '>=', $from.' 00:00:00');
        } else {
            $mq->where('created_at', '>', $to.' 23:59:59');
        }

        $deltas = [];
        foreach ($mq->groupBy('product_id', 'variant_id')->selectRaw("product_id, variant_id, COALESCE(SUM($signed),0) as delta")->get() as $d) {
            $key = ((int) $d->product_id) . ':' . ($d->variant_id ? (int) $d->variant_id : '');
            $deltas[$key] = (float) $d->delta;
        }

        $rows = [];
        foreach ($stockRows as $sr) {
            $key = ((int) $sr->product_id) . ':' . ($sr->variant_id ? (int) $sr->variant_id : '');
            $current = (float) $sr->quantity;
            $delta = (float) ($deltas[$key] ?? 0);
            $rows[] = [
                'code'       => $sr->code,
                'product'    => $sr->product,
                'department' => $sr->department,
                'unit'       => $sr->unit,
                'qty'        => $current - $delta,
            ];
        }
        usort($rows, fn ($a, $b) => strcasecmp($a['product'], $b['product']));

        return $rows;
    }

    private function recipesConsumed($from, $to, int $branch): array
    {
        return $this->rows(
            DB::table('stock_movements')
                ->join('products', 'products.id', '=', 'stock_movements.product_id')
                ->leftJoin('product_departments as pd', 'pd.id', '=', 'products.department_id')
                ->leftJoin('units', 'units.id', '=', 'products.unit_id')
                ->where('stock_movements.branch_id', $branch)
                ->where('stock_movements.location_type', 'shop')
                ->where('stock_movements.type', 'out')
                ->where('stock_movements.ref_type', 'SALE_RECIPE')
                ->whereBetween('stock_movements.created_at', [$from.' 00:00:00', $to.' 23:59:59'])
                ->selectRaw("COALESCE(products.item_code,'-') as code, products.item_name as product,
                    COALESCE(pd.name,'-') as department, COALESCE(NULLIF(products.unit_label,''), units.name, '-') as unit,
                    COALESCE(SUM(ABS(stock_movements.qty)),0) as qty,
                    COALESCE(SUM(ABS(stock_movements.qty) * COALESCE(products.purchase_price_per_piece,0)),0) as value")
                ->groupBy('products.id', 'products.item_code', 'products.item_name', 'products.unit_label', 'pd.name', 'units.name')
                ->orderByDesc('value')
        );
    }

    private function stockReturns($from, $to, int $branch): array
    {
        return $this->rows(
            DB::table('stock_movements')
                ->join('products', 'products.id', '=', 'stock_movements.product_id')
                ->leftJoin('product_variants', 'product_variants.id', '=', 'stock_movements.variant_id')
                ->leftJoin('units', 'units.id', '=', 'products.unit_id')
                ->where('stock_movements.branch_id', $branch)
                ->where('stock_movements.location_type', 'shop')
                ->where('stock_movements.type', 'in')
                ->where('stock_movements.ref_type', 'SALE_RETURN')
                ->whereBetween('stock_movements.created_at', [$from.' 00:00:00', $to.' 23:59:59'])
                ->selectRaw("COALESCE(products.item_code,'-') as code,
                    CASE WHEN product_variants.name IS NOT NULL THEN CONCAT(products.item_name, ' — ', product_variants.name) ELSE products.item_name END as product,
                    COALESCE(NULLIF(products.unit_label,''), units.name, '-') as unit,
                    COALESCE(SUM(ABS(stock_movements.qty)),0) as qty,
                    COALESCE(SUM(ABS(stock_movements.qty) * COALESCE(NULLIF(product_variants.purchase_price,0), products.purchase_price_per_piece,0)),0) as value,
                    MAX(DATE(stock_movements.created_at)) as last_date")
                ->groupBy('products.id', 'products.item_code', 'products.item_name', 'product_variants.name', 'products.unit_label', 'units.name')
                ->orderByDesc('qty')
        );
    }

    private function stockAdjustments($from, $to, int $branch): array
    {
        return $this->rows(
            DB::table('stock_movements')
                ->join('products', 'products.id', '=', 'stock_movements.product_id')
                ->leftJoin('product_variants', 'product_variants.id', '=', 'stock_movements.variant_id')
                ->where('stock_movements.branch_id', $branch)
                ->where('stock_movements.location_type', 'shop')
                ->where('stock_movements.type', 'adjustment')
                ->whereBetween('stock_movements.created_at', [$from.' 00:00:00', $to.' 23:59:59'])
                ->selectRaw("DATE(stock_movements.created_at) as date,
                    COALESCE(products.item_code,'-') as code,
                    CASE WHEN product_variants.name IS NOT NULL THEN CONCAT(products.item_name, ' — ', product_variants.name) ELSE products.item_name END as product,
                    stock_movements.qty as qty,
                    COALESCE(stock_movements.ref_type,'ADJUSTMENT') as ref_type,
                    COALESCE(stock_movements.note,'-') as note")
                ->orderByDesc('stock_movements.id')
        );
    }

    private function wasteReport($from, $to, int $branch): array
    {
        return $this->rows(
            DB::table('stock_movements')
                ->join('products', 'products.id', '=', 'stock_movements.product_id')
                ->leftJoin('product_variants', 'product_variants.id', '=', 'stock_movements.variant_id')
                ->where('stock_movements.branch_id', $branch)
                ->where('stock_movements.location_type', 'shop')
                ->whereIn('stock_movements.ref_type', ['WASTE', 'SHOP_WASTE'])
                ->whereBetween('stock_movements.created_at', [$from.' 00:00:00', $to.' 23:59:59'])
                ->selectRaw("DATE(stock_movements.created_at) as date,
                    COALESCE(products.item_code,'-') as code,
                    CASE WHEN product_variants.name IS NOT NULL THEN CONCAT(products.item_name, ' — ', product_variants.name) ELSE products.item_name END as product,
                    ABS(stock_movements.qty) as qty,
                    COALESCE(stock_movements.note,'-') as note")
                ->orderByDesc('stock_movements.id')
        );
    }

    private function newlyAddedProducts($from, $to, int $branch): array
    {
        return $this->rows(
            DB::table('products')
                ->leftJoin('product_departments as pd', 'pd.id', '=', 'products.department_id')
                ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
                ->where('products.branch_id', $branch)
                ->whereNull('products.deleted_at')
                ->whereBetween('products.created_at', [$from.' 00:00:00', $to.' 23:59:59'])
                ->selectRaw("COALESCE(products.item_code,'-') as code, products.item_name as product,
                    COALESCE(products.product_type,'-') as type,
                    COALESCE(pd.name,'-') as department, COALESCE(categories.name,'-') as category,
                    DATE(products.created_at) as created")
                ->orderByDesc('products.id')
        );
    }

    private function expiredProducts(int $branch): array
    {
        return $this->rows(
            $this->shopStockBase($branch)
                ->whereNotNull('shop_stocks.expiry_date')
                ->whereDate('shop_stocks.expiry_date', '<', now()->toDateString())
                ->selectRaw("COALESCE(products.item_code,'-') as code,
                    CASE WHEN product_variants.name IS NOT NULL THEN CONCAT(products.item_name, ' — ', product_variants.name) ELSE products.item_name END as product,
                    shop_stocks.expiry_date as expiry, shop_stocks.quantity as qty")
                ->orderBy('shop_stocks.expiry_date')
        );
    }

    private function expiringProducts(int $branch): array
    {
        $today = now()->toDateString();
        $limit = now()->addDays(30)->toDateString();

        return $this->rows(
            $this->shopStockBase($branch)
                ->whereNotNull('shop_stocks.expiry_date')
                ->whereDate('shop_stocks.expiry_date', '>=', $today)
                ->whereDate('shop_stocks.expiry_date', '<=', $limit)
                ->selectRaw("COALESCE(products.item_code,'-') as code,
                    CASE WHEN product_variants.name IS NOT NULL THEN CONCAT(products.item_name, ' — ', product_variants.name) ELSE products.item_name END as product,
                    shop_stocks.expiry_date as expiry,
                    DATEDIFF(shop_stocks.expiry_date, CURDATE()) as days_left,
                    shop_stocks.quantity as qty")
                ->orderBy('shop_stocks.expiry_date')
        );
    }

    /* ------------------------------------------------------------------ */
    /*  Purchase / Stock-In reports                                        */
    /* ------------------------------------------------------------------ */

    private function stockInBase($from, $to, int $branch)
    {
        return DB::table('stock_movements')
            ->join('products', 'products.id', '=', 'stock_movements.product_id')
            ->leftJoin('units', 'units.id', '=', 'products.unit_id')
            ->leftJoin('product_departments as pd', 'pd.id', '=', 'products.department_id')
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->leftJoin('subcategories', 'subcategories.id', '=', 'products.sub_category_id')
            ->leftJoin('vendors', function ($join) {
                $join->on('vendors.id', '=', DB::raw('COALESCE(stock_movements.supplier_id, products.supplier_id)'));
            })
            ->leftJoin('branches', 'branches.id', '=', 'stock_movements.branch_id')
            ->where('stock_movements.branch_id', $branch)
            ->where('stock_movements.location_type', 'shop')
            ->where('stock_movements.type', 'in')
            ->whereIn('stock_movements.ref_type', ['SHOP_STOCK_IN', 'SHOP_OPENING'])
            ->whereBetween('stock_movements.created_at', [$from.' 00:00:00', $to.' 23:59:59']);
    }

    private function purchasesBySupplier($from, $to, int $branch): array
    {
        return $this->rows(
            $this->stockInBase($from, $to, $branch)
                ->selectRaw("COALESCE(vendors.name, 'Unassigned') as supplier,
                    COUNT(*) as entries,
                    COALESCE(SUM(stock_movements.qty),0) as qty,
                    COALESCE(SUM(stock_movements.qty * COALESCE(products.purchase_price_per_piece,0)),0) as value")
                ->groupBy('vendors.name')
                ->orderByDesc('value')
        );
    }

    private function purchasesSupplierDetail($from, $to, int $branch): array
    {
        return $this->rows(
            $this->stockInBase($from, $to, $branch)
                ->selectRaw("DATE(stock_movements.created_at) as date,
                    COALESCE(vendors.name, 'Unassigned') as supplier,
                    products.item_name as product, COALESCE(NULLIF(products.unit_label,''), units.name, '-') as unit,
                    stock_movements.qty as qty,
                    (stock_movements.qty * COALESCE(products.purchase_price_per_piece,0)) as value,
                    COALESCE(stock_movements.note,'-') as note")
                ->orderByDesc('stock_movements.id')
        );
    }

    private function purchasesByDepartment($from, $to, int $branch): array
    {
        return $this->rows(
            $this->stockInBase($from, $to, $branch)
                ->selectRaw("COALESCE(pd.name, 'Unassigned') as department,
                    COALESCE(SUM(stock_movements.qty),0) as qty,
                    COALESCE(SUM(stock_movements.qty * COALESCE(products.purchase_price_per_piece,0)),0) as value")
                ->groupBy('pd.name')
                ->orderByDesc('value')
        );
    }

    private function purchasesByCategory($from, $to, int $branch): array
    {
        return $this->rows(
            $this->stockInBase($from, $to, $branch)
                ->selectRaw("COALESCE(categories.name, 'Uncategorized') as category,
                    COALESCE(SUM(stock_movements.qty),0) as qty,
                    COALESCE(SUM(stock_movements.qty * COALESCE(products.purchase_price_per_piece,0)),0) as value")
                ->groupBy('categories.name')
                ->orderByDesc('value')
        );
    }

    private function purchasesByLocation($from, $to, int $branch): array
    {
        return $this->rows(
            $this->stockInBase($from, $to, $branch)
                ->selectRaw("COALESCE(branches.name, 'Shop') as location,
                    COALESCE(SUM(stock_movements.qty),0) as qty,
                    COALESCE(SUM(stock_movements.qty * COALESCE(products.purchase_price_per_piece,0)),0) as value")
                ->groupBy('branches.name')
                ->orderByDesc('value')
        );
    }

    private function purchasesBySubcategory($from, $to, int $branch): array
    {
        return $this->rows(
            $this->stockInBase($from, $to, $branch)
                ->selectRaw("COALESCE(subcategories.name, 'Unassigned') as subcategory,
                    COALESCE(SUM(stock_movements.qty),0) as qty,
                    COALESCE(SUM(stock_movements.qty * COALESCE(products.purchase_price_per_piece,0)),0) as value")
                ->groupBy('subcategories.name')
                ->orderByDesc('value')
        );
    }

    private function productPurchaseDetail($from, $to, int $branch): array
    {
        return $this->rows(
            $this->stockInBase($from, $to, $branch)
                ->selectRaw("DATE(stock_movements.created_at) as date,
                    COALESCE(products.item_code,'-') as code, products.item_name as product,
                    COALESCE(pd.name,'-') as department,
                    stock_movements.qty as qty,
                    (stock_movements.qty * COALESCE(products.purchase_price_per_piece,0)) as value,
                    COALESCE(stock_movements.note,'-') as note")
                ->orderByDesc('stock_movements.id')
        );
    }

    private function paymentBySupplier($from, $to, int $branch): array
    {
        return $this->rows(
            DB::table('vendor_payments')
                ->leftJoin('vendors', 'vendors.id', '=', 'vendor_payments.vendor_id')
                ->where('vendor_payments.branch_id', $branch)
                ->whereBetween('vendor_payments.payment_date', [$from, $to])
                ->selectRaw("vendor_payments.payment_date as date,
                    COALESCE(vendors.name, 'Supplier') as supplier,
                    COALESCE(NULLIF(vendor_payments.payment_method,''), 'Cash') as method,
                    COALESCE(vendor_payments.amount,0) as amount,
                    COALESCE(vendor_payments.note,'-') as note")
                ->orderByDesc('vendor_payments.id')
        );
    }

    /* ------------------------------------------------------------------ */
    /*  Finance / Misc reports                                             */
    /* ------------------------------------------------------------------ */

    private function profitLoss($from, $to, int $branch): array
    {
        $revenue = (float) $this->salesBase($from, $to, $branch)->sum('sales.total_net');

        $refunds = (float) DB::table('sale_returns')
            ->where('branch_id', $branch)
            ->whereBetween('return_date', [$from, $to])
            ->sum('net_amount');

        $netRevenue = $revenue - $refunds;

        $cogsOut = (float) DB::table('stock_movements')
            ->join('products', 'products.id', '=', 'stock_movements.product_id')
            ->where('stock_movements.branch_id', $branch)
            ->where('stock_movements.location_type', 'shop')
            ->where('stock_movements.type', 'out')
            ->where(function ($q) {
                $q->where('stock_movements.ref_type', 'SALE_RECIPE')
                    ->orWhere(function ($q2) {
                        $q2->where('stock_movements.ref_type', 'SALE_DIRECT')
                            ->where(function ($q3) {
                                $q3->whereNull('products.product_type')
                                    ->orWhere('products.product_type', '!=', 'menu_recipe');
                            });
                    });
            })
            ->whereBetween('stock_movements.created_at', [$from.' 00:00:00', $to.' 23:59:59'])
            ->selectRaw('COALESCE(SUM(ABS(stock_movements.qty) * COALESCE(products.purchase_price_per_piece,0)),0) as v')
            ->value('v');

        $cogsRestored = (float) DB::table('stock_movements')
            ->join('products', 'products.id', '=', 'stock_movements.product_id')
            ->where('stock_movements.branch_id', $branch)
            ->where('stock_movements.location_type', 'shop')
            ->where('stock_movements.type', 'in')
            ->whereIn('stock_movements.ref_type', ['SALE_RETURN', 'SALE_CANCEL'])
            ->whereBetween('stock_movements.created_at', [$from.' 00:00:00', $to.' 23:59:59'])
            ->selectRaw('COALESCE(SUM(ABS(stock_movements.qty) * COALESCE(products.purchase_price_per_piece,0)),0) as v')
            ->value('v');

        $cogs = max(0.0, $cogsOut - $cogsRestored);

        $expenses = (float) DB::table('expense_vouchers')
            ->where('branch_id', $branch)
            ->whereBetween('entry_date', [$from, $to])
            ->sum('total_amount');

        $payouts = (float) DB::table('pay_outs')
            ->where('branch_id', $branch)
            ->whereBetween('payout_date', [$from, $to])
            ->sum('amount');

        $gross = $netRevenue - $cogs;
        $net = $gross - $expenses - $payouts;

        return [
            ['item' => 'Sales Revenue', 'amount' => round($revenue, 2)],
            ['item' => 'Less: Sale Returns / Refunds', 'amount' => round($refunds, 2)],
            ['item' => 'Net Sales Revenue', 'amount' => round($netRevenue, 2)],
            ['item' => 'Cost of Goods Sold (Shop Stock)', 'amount' => round($cogs, 2)],
            ['item' => 'Gross Profit', 'amount' => round($gross, 2)],
            ['item' => 'Expense Vouchers', 'amount' => round($expenses, 2)],
            ['item' => 'Pay Outs', 'amount' => round($payouts, 2)],
            ['item' => 'Net Profit', 'amount' => round($net, 2)],
        ];
    }

    private function bankPayments($from, $to, int $branch): array
    {
        $rows = [];

        $vendor = DB::table('vendor_payments')
            ->leftJoin('vendors', 'vendors.id', '=', 'vendor_payments.vendor_id')
            ->where('vendor_payments.branch_id', $branch)
            ->whereBetween('vendor_payments.payment_date', [$from, $to])
            ->whereNotNull('vendor_payments.payment_method')
            ->whereRaw("LOWER(vendor_payments.payment_method) NOT IN ('cash','')")
            ->selectRaw("vendor_payments.payment_date as date, 'Vendor Payment' as source,
                COALESCE(vendors.name,'Supplier') as party, vendor_payments.payment_method as method,
                vendor_payments.amount as amount, COALESCE(vendor_payments.note,'-') as note")
            ->get();
        foreach ($vendor as $r) {
            $rows[] = (array) $r;
        }

        $customer = DB::table('customer_payments')
            ->leftJoin('customers', 'customers.id', '=', 'customer_payments.customer_id')
            ->where('customer_payments.branch_id', $branch)
            ->whereBetween('customer_payments.payment_date', [$from, $to])
            ->whereNotNull('customer_payments.payment_method')
            ->whereRaw("LOWER(customer_payments.payment_method) NOT IN ('cash','')")
            ->selectRaw("customer_payments.payment_date as date, 'Customer Payment' as source,
                COALESCE(customers.customer_name,'Customer') as party, customer_payments.payment_method as method,
                customer_payments.amount as amount, COALESCE(customer_payments.note,'-') as note")
            ->get();
        foreach ($customer as $r) {
            $rows[] = (array) $r;
        }

        $payout = DB::table('pay_outs')
            ->where('branch_id', $branch)
            ->whereBetween('payout_date', [$from, $to])
            ->whereRaw("LOWER(COALESCE(payment_method,'cash')) NOT IN ('cash','')")
            ->selectRaw("payout_date as date, 'Pay Out' as source, paid_to as party,
                payment_method as method, amount as amount, COALESCE(description,'-') as note")
            ->get();
        foreach ($payout as $r) {
            $rows[] = (array) $r;
        }

        usort($rows, fn ($a, $b) => strcmp((string) $b['date'], (string) $a['date']));

        return $rows;
    }

    /* ------------------------------------------------------------------ */
    /*  Restaurant operations reports                                      */
    /* ------------------------------------------------------------------ */

    private function waiterReport($from, $to, int $branch): array
    {
        return $this->rows(
            $this->salesBase($from, $to, $branch)
                ->where(function ($q) {
                    $q->whereNotNull('sales.waiter_id')->orWhereNotNull('sales.waiter_name');
                })
                ->selectRaw("COALESCE(sales.waiter_name, 'Unassigned') as waiter,
                    COUNT(*) as orders,
                    COALESCE(SUM(sales.total_items),0) as qty,
                    COALESCE(SUM(sales.total_bill_amount),0) as gross,
                    COALESCE(SUM(sales.total_net),0) as net,
                    COALESCE(SUM(sales.waiter_commission),0) as commission")
                ->groupBy('sales.waiter_name')
                ->orderByDesc('net')
        );
    }

    private function orderDealsReport($from, $to, int $branch): array
    {
        return $this->rows(
            $this->salesBase($from, $to, $branch)
                ->join('order_deals', 'order_deals.id', '=', 'sales.order_deal_id')
                ->selectRaw("order_deals.name as deal,
                    COUNT(*) as orders,
                    COALESCE(SUM(sales.deal_discount),0) as discount,
                    COALESCE(SUM(sales.total_net),0) as net")
                ->groupBy('order_deals.id', 'order_deals.name')
                ->orderByDesc('net')
        );
    }

    private function commissionSales($from, $to, int $branch): array
    {
        return $this->rows(
            $this->salesBase($from, $to, $branch)
                ->leftJoin('waiters', 'waiters.id', '=', 'sales.waiter_id')
                ->where(function ($q) {
                    $q->whereNotNull('sales.waiter_id')->orWhere('sales.waiter_commission', '>', 0);
                })
                ->selectRaw("DATE(sales.created_at) as date,
                    COALESCE(sales.invoice_no, CONCAT('SALE-', sales.id)) as invoice,
                    COALESCE(sales.waiter_name, waiters.name, 'Unassigned') as waiter,
                    COALESCE(waiters.commission_rate,0) as rate,
                    COALESCE(sales.total_bill_amount,0) as sale,
                    COALESCE(sales.waiter_commission,0) as commission")
                ->orderByDesc('sales.id')
        );
    }

    private function servicesReport($from, $to, int $branch): array
    {
        return $this->rows(
            $this->salesBase($from, $to, $branch)
                ->leftJoin('customers', 'customers.id', '=', 'sales.customer_id')
                ->where('sales.service_charge', '>', 0)
                ->selectRaw("DATE(sales.created_at) as date,
                    COALESCE(sales.invoice_no, CONCAT('SALE-', sales.id)) as invoice,
                    COALESCE(customers.customer_name, sales.walkin_name, 'Walk-in') as customer,
                    COALESCE(NULLIF(sales.order_type,''), 'takeaway') as order_type,
                    COALESCE(sales.service_charge,0) as service,
                    COALESCE(sales.total_net,0) as net")
                ->orderByDesc('sales.id')
        );
    }

    private function complementaryOrders($from, $to, int $branch): array
    {
        return $this->rows(
            $this->salesBase($from, $to, $branch)
                ->leftJoin('customers', 'customers.id', '=', 'sales.customer_id')
                ->where('sales.is_complementary', 1)
                ->selectRaw("DATE(sales.created_at) as date,
                    COALESCE(sales.invoice_no, CONCAT('SALE-', sales.id)) as invoice,
                    COALESCE(customers.customer_name, sales.walkin_name, 'Walk-in') as customer,
                    COALESCE(sales.waiter_name, '-') as waiter,
                    COALESCE(NULLIF(sales.order_type,''), 'takeaway') as order_type,
                    COALESCE(sales.total_bill_amount,0) as gross,
                    COALESCE(sales.total_net,0) as net")
                ->orderByDesc('sales.id')
        );
    }

    private function cashFloatReport($from, $to, int $branch): array
    {
        return $this->rows(
            DB::table('drawer_transactions')
                ->where('drawer_transactions.branch_id', $branch)
                ->whereBetween('drawer_transactions.created_at', [$from.' 00:00:00', $to.' 23:59:59'])
                ->selectRaw("DATE(drawer_transactions.created_at) as date,
                    UPPER(COALESCE(drawer_transactions.type,'in')) as type,
                    COALESCE(drawer_transactions.category,'cash_float') as category,
                    COALESCE(drawer_transactions.amount,0) as amount,
                    COALESCE(drawer_transactions.description,'-') as note")
                ->orderByDesc('drawer_transactions.id')
        );
    }

    private function tillSummary($from, $to, int $branch): array
    {
        return $this->rows(
            DB::table('day_closings')
                ->where('day_closings.branch_id', $branch)
                ->whereBetween('day_closings.opened_at', [$from.' 00:00:00', $to.' 23:59:59'])
                ->selectRaw("COALESCE(day_closings.opened_at,'-') as opened,
                    COALESCE(day_closings.closed_at,'OPEN') as closed,
                    COALESCE(day_closings.opening_balance,0) as opening,
                    COALESCE(day_closings.expected_balance,0) as expected,
                    COALESCE(day_closings.actual_balance,0) as actual,
                    COALESCE(day_closings.difference,0) as difference")
                ->orderByDesc('day_closings.id')
        );
    }

    private function employeeClocking($from, $to, int $branch): array
    {
        return $this->rows(
            DB::table('restaurant_clockings')
                ->leftJoin('restaurant_shifts', 'restaurant_shifts.id', '=', 'restaurant_clockings.shift_id')
                ->where('restaurant_clockings.branch_id', $branch)
                ->whereBetween('restaurant_clockings.date', [$from, $to])
                ->selectRaw("restaurant_clockings.date as date,
                    restaurant_clockings.employee_name as employee,
                    COALESCE(restaurant_shifts.name,'-') as shift,
                    COALESCE(restaurant_clockings.clock_in,'-') as clock_in,
                    COALESCE(restaurant_clockings.clock_out,'-') as clock_out,
                    CASE WHEN restaurant_clockings.clock_in IS NOT NULL AND restaurant_clockings.clock_out IS NOT NULL
                         THEN ROUND(TIMESTAMPDIFF(MINUTE, restaurant_clockings.clock_in, restaurant_clockings.clock_out)/60, 2)
                         ELSE 0 END as hours")
                ->orderByDesc('restaurant_clockings.id')
        );
    }

    private function shiftsReport(int $branch): array
    {
        return $this->rows(
            DB::table('restaurant_shifts')
                ->where('restaurant_shifts.branch_id', $branch)
                ->selectRaw("restaurant_shifts.name as name,
                    COALESCE(restaurant_shifts.start_time,'-') as start_time,
                    COALESCE(restaurant_shifts.end_time,'-') as end_time,
                    CASE WHEN restaurant_shifts.is_active = 1 THEN 'Active' ELSE 'Inactive' END as status")
                ->orderBy('restaurant_shifts.start_time')
        );
    }

    private function stockTransfersReport($from, $to, int $branch): array
    {
        return $this->rows(
            DB::table('shop_transfers')
                ->leftJoin('products', 'products.id', '=', 'shop_transfers.product_id')
                ->leftJoin('product_variants', 'product_variants.id', '=', 'shop_transfers.variant_id')
                ->leftJoin('branches as fb', 'fb.id', '=', 'shop_transfers.branch_id')
                ->leftJoin('branches as tb', 'tb.id', '=', 'shop_transfers.to_branch_id')
                ->where(function ($q) use ($branch) {
                    $q->where('shop_transfers.branch_id', $branch)
                        ->orWhere('shop_transfers.to_branch_id', $branch);
                })
                ->whereBetween('shop_transfers.created_at', [$from.' 00:00:00', $to.' 23:59:59'])
                ->selectRaw("DATE(shop_transfers.created_at) as date,
                    CASE WHEN product_variants.name IS NOT NULL THEN CONCAT(COALESCE(products.item_name,'-'), ' — ', product_variants.name) ELSE COALESCE(products.item_name,'-') END as product,
                    COALESCE(fb.name,'-') as from_shop,
                    COALESCE(tb.name,'-') as to_shop,
                    shop_transfers.quantity as qty,
                    COALESCE(shop_transfers.remarks,'-') as remarks")
                ->orderByDesc('shop_transfers.id')
        );
    }

    private function expenseAndPayout($from, $to, int $branch): array
    {
        $catMap = Schema::hasTable('expense_categories')
            ? DB::table('expense_categories')->pluck('name', 'id')->all()
            : [];

        $rows = [];

        $vouchers = DB::table('expense_vouchers')
            ->where('branch_id', $branch)
            ->whereBetween('entry_date', [$from, $to])
            ->orderByDesc('id')
            ->get();

        foreach ($vouchers as $v) {
            $catName = ucfirst((string) ($v->type ?: 'Expense'));
            $accIds = json_decode((string) ($v->row_account_id ?? ''), true);
            if (is_array($accIds) && ! empty($accIds)) {
                $firstId = $accIds[0] ?? null;
                if ($firstId !== null && isset($catMap[$firstId])) {
                    $catName = $catMap[$firstId];
                }
            }

            $rows[] = [
                'date'     => $v->entry_date,
                'source'   => 'Expense Voucher',
                'ref_no'   => $v->evid ?? ('EV-' . $v->id),
                'category' => $catName,
                'party'    => $v->type ?: 'Expense',
                'method'   => 'Voucher',
                'amount'   => (float) ($v->total_amount ?? 0),
                'note'     => $v->remarks ?: '-',
            ];
        }

        $payouts = DB::table('pay_outs')
            ->where('branch_id', $branch)
            ->whereBetween('payout_date', [$from, $to])
            ->orderByDesc('id')
            ->get();

        foreach ($payouts as $p) {
            $rows[] = [
                'date'     => $p->payout_date,
                'source'   => 'Pay Out',
                'ref_no'   => $p->payout_no ?? ('PO-' . $p->id),
                'category' => $p->category ?: 'General',
                'party'    => $p->paid_to ?: '-',
                'method'   => $p->payment_method ?: 'Cash',
                'amount'   => (float) ($p->amount ?? 0),
                'note'     => $p->description ?: '-',
            ];
        }

        usort($rows, fn ($a, $b) => strcmp((string) $b['date'], (string) $a['date']));

        return $rows;
    }

    private function payoutReport($from, $to, int $branch): array
    {
        return $this->rows(
            DB::table('pay_outs')
                ->leftJoin('users', 'users.id', '=', 'pay_outs.created_by')
                ->where('pay_outs.branch_id', $branch)
                ->whereBetween('pay_outs.payout_date', [$from, $to])
                ->selectRaw("pay_outs.payout_date as date,
                    COALESCE(pay_outs.payout_no, CONCAT('PO-', pay_outs.id)) as payout_no,
                    COALESCE(pay_outs.category, 'General') as category,
                    COALESCE(pay_outs.paid_to, '-') as paid_to,
                    COALESCE(pay_outs.payment_method, 'Cash') as method,
                    COALESCE(users.name, 'System') as created_by,
                    COALESCE(pay_outs.amount, 0) as amount,
                    COALESCE(pay_outs.description, '-') as note")
                ->orderByDesc('pay_outs.payout_date')
                ->orderByDesc('pay_outs.id')
        );
    }

    private function historyReport($from, $to, int $branch): array
    {
        return $this->rows(
            DB::table('sales')
                ->where('sales.branch_id', $branch)
                ->whereBetween('sales.created_at', [$from.' 00:00:00', $to.' 23:59:59'])
                ->leftJoin('customers', 'customers.id', '=', 'sales.customer_id')
                ->leftJoin('users', 'users.id', '=', 'sales.user_id')
                ->selectRaw("DATE_FORMAT(sales.created_at, '%Y-%m-%d %H:%i') as datetime,
                    COALESCE(sales.invoice_no, CONCAT('SALE-', sales.id)) as invoice,
                    COALESCE(customers.customer_name, sales.walkin_name, 'Walk-in') as customer,
                    COALESCE(NULLIF(sales.order_type,''), 'takeaway') as order_type,
                    COALESCE(NULLIF(sales.order_status,''), NULLIF(sales.sale_status,''), 'completed') as status,
                    COALESCE(users.name, 'Unassigned') as cashier,
                    COALESCE(sales.total_items, 0) as items,
                    COALESCE(sales.total_net, 0) as net,
                    COALESCE(COALESCE(sales.cash, 0) + COALESCE(sales.card, 0), 0) as paid")
                ->orderByDesc('sales.id')
        );
    }

    private function productHistoryReport($from, $to, Request $req, int $branch): array
    {
        $query = DB::table('stock_movements')
            ->join('products', 'products.id', '=', 'stock_movements.product_id')
            ->leftJoin('product_variants', 'product_variants.id', '=', 'stock_movements.variant_id')
            ->leftJoin('units', 'units.id', '=', 'products.unit_id')
            ->where('stock_movements.branch_id', $branch)
            ->where('stock_movements.location_type', 'shop')
            ->whereBetween('stock_movements.created_at', [$from.' 00:00:00', $to.' 23:59:59']);

        if ($req->filled('product_id')) {
            $query->where('stock_movements.product_id', (int) $req->input('product_id'));
        }

        return $this->rows(
            $query->selectRaw("DATE_FORMAT(stock_movements.created_at, '%Y-%m-%d %H:%i') as datetime,
                    COALESCE(products.item_code, '-') as code,
                    CASE WHEN product_variants.name IS NOT NULL THEN CONCAT(products.item_name, ' — ', product_variants.name) ELSE products.item_name END as product,
                    COALESCE(NULLIF(products.unit_label,''), units.name, '-') as unit,
                    UPPER(COALESCE(stock_movements.type, 'in')) as type,
                    COALESCE(stock_movements.ref_type, '-') as ref_type,
                    CASE WHEN stock_movements.type IN ('out','assembly_out') THEN -ABS(stock_movements.qty) ELSE stock_movements.qty END as qty,
                    COALESCE(stock_movements.note, '-') as note")
                ->orderByDesc('stock_movements.id')
        );
    }
}