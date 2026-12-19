<?php

namespace App\Http\Middleware;

use App\Helpers\BranchHelper;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class EnforceRestaurantBranchRestriction
{
    /**
     * Route names explicitly blocked in Restaurant mode.
     * These are checked BEFORE the allow-list so a broad allow pattern
     * can never accidentally expose a mart-only module.
     */
    protected array $deniedRoutePatterns = [
        // Catalog helpers that belong to mart catalog management
        'Brand.*',
        'brand.*',
        'subcategory.*',
        'Subcategory.*',

        // Mart inward / assembly modules (Purchase & Warehouse modules are enabled for restaurant)
        'inward.*',
        'inward-gatepass.*',
        'vendor.bilties',
        'vendor.bilties.*',
        'products.assembly*',

        // Mart storefront / website management
        'website_settings.*',
        'web_orders.*',
        'web_products.*',
        'web_users.*',
        'admin.coupons.*',

        // Mart cashbook / shift closing
        'checkbook.*',
        'day-closing.*',
        'drawer-transaction.*',

        // HR & mart-only sales helpers
        'hr.*',
        'zone.*',
        'sales.officer.*',
        'sales-officers.*',
        'bookings.*',
        'booking.*',
        'vouchers.*',
        'all_recepit_vochers',
        'recepit_vochers.*',
        'store_rec_vochers',
        'all_Payment_vochers',
        'Payment_vochers',
        'store_Pay_vochers',

        // Mart reports (restaurant reports are whitelisted separately)
        'report.executive*',
        'report.recovery*',
        'report.payable*',
        'report.parties_balance*',
        'report.aging*',
        'report.balance_sheet*',
        'report.profit_loss*',
    ];

    /**
     * Whitelist of route names allowed in Restaurant POS mode.
     */
    protected array $allowedRoutePatterns = [
        // Login / software shell
        'software',
        'software.*',

        // Dashboard
        'home',
        'dashboard',

        // POS Billing, Tables, Deliveries, Riders
        'pos.*',
        'restaurant.*',
        'rider',
        'rider.*',

        // Products / Menu / Categories / Discounts
        'product',
        'product.*',
        'products.*',
        'store',
        'create_prodcut',
        'create-product',
        'store-product',
        'productget',
        'productview',
        'search-product-name',
        'generate-barcode-image',
        'fetch-subcategories',
        'get-all-subcategories',
        'get-categories',
        'get-brands',
        'category.*',
        'Category.*',
        'store.category',
        'delete.category',
        'departments.*',
        'recipes.*',
        'stock_in.*',
        'Purchase.*',
        'purchases.*',
        'purchase.*',
        'purchase-pos.*',
        'add_purchase',
        'discount.*',
        'product_deals.*',

        // Sales / Orders / Returns / Invoices
        'sale',
        'sale.*',
        'sales.*',
        'invoice_series.*',

        // Customer management & Ledger Reports
        'customer',
        'customer.*',
        'customers.*',
        'salecustomers.*',
        'customer.payments',
        'customer.payments.*',
        'report.customer.ledger',
        'report.customer.ledger.*',
        'report.customer.*',

        // Expense Vouchers, Categories & Pay Outs
        'all_expense_vochers',
        'expense_vochers',
        'store_expense_vochers',
        'edit_expense_voucher',
        'update_expense_voucher',
        'expenseprint',
        'expense_categories.*',
        'pay_outs.*',

        // Accounts & Chart of Accounts
        'view_all',
        'accounts.*',
        'account-heads.*',
        'get.accounts.by.head',

        // Settings, Users, Roles & Permissions
        'settings.index',
        'settings.update',
        'modules.list',
        'users',
        'users.*',
        'roles',
        'roles.*',
        'permissions',
        'permissions.*',

        // Sale & Product Reports
        'report.sale',
        'report.sale.*',
        'report.sale_calendar',
        'report.sale_calendar.*',
        'report.product_sale_customer_wise',
        'report.product_sale_customer_wise.*',

        // Restaurant Inventory Reports (shop stock based) & Warehouse Management
        'reports.onhand',
        'report.item_stock',
        'report.item_stock.*',
        'report.purchase',
        'report.purchase.*',
        'Unit.*',
        'unit.*',
        'store.Unit',
        'delete.Unit',
        'warehouse.*',
        'warehouses.*',
        'warehouse_stocks.*',
        'warehouse_stock.*',
        'get.products.by.warehouse',
        'stock_transfers.*',
        'stock_adjustments.*',

        // Suppliers / Vendors & Vendor Ledger
        'vendors.*',
        'vendor.*',
        'vendors-ledger',
        'report.vendor.*',

        // Branch switching & Auth
        'logout',
        'notifications.*',
        'profile.*',
    ];

    /**
     * URI prefixes explicitly blocked in Restaurant mode.
     */
    protected array $deniedUriPrefixes = [
        'brand',
        'brands',
        'subcategory',
        'subcategories',
        'inward',
        'inward-gatepass',
        'vendor/bilties',
        'products/assembly',
        'website-control',
        'web-orders',
        'web-products',
        'web-users',
        'coupons',
        'checkbook',
        'day-closing',
        'drawer-transaction',
        'hr',
        'employees',
        'attendance',
        'payroll',
        'leaves',
        'shifts',
        'designations',
        'holidays',
        'loans',
        'biometric',
        'zone',
        'zones',
        'sales-officers',
        'bookings',
        'booking',
        'transport',
        'vouchers',
        'all_recepit_vochers',
        'recepit_vochers',
        'all_payment_vochers',
        'payment_vochers',
        'report/executive',
        'report/recovery',
        'report/payable',
        'report/parties-balance',
        'report/aging',
        'report/balance-sheet',
        'report/profit-loss',
    ];

    /**
     * Whitelist of exact or prefix URI paths allowed.
     */
    protected array $allowedUriPrefixes = [
        '',
        'menu',
        'software',
        'api/restaurant',
        'home',
        'dashboard',
        'pos',
        'restaurant',
        'rider',
        'product',
        'products',
        'product-catalog',
        'create_prodcut',
        'create-product',
        'store-product',
        'productget',
        'productview',
        'search-product-name',
        'generate-barcode-image',
        'get-subcategories',
        'get-all-subcategories',
        'get-categories',
        'get-brands',
        'product-departments',
        'recipes',
        'stock-in',
        'stock-movements',
        'unit',
        'units',
        'warehouse',
        'warehouses',
        'warehouse_stocks',
        'warehouse-stock',
        'warehouse-stock-quantity',
        'get-products-by-warehouse',
        'stock_transfers',
        'stock-adjustments',
        'stock_adjustments',
        'purchase',
        'purchase-pos',
        'add/purchase',
        'report/purchase',
        'discount',
        'product-deals',
        'sale',
        'sales',
        'invoice-series',
        'category',
        'categories',
        'customer',
        'customers',
        'salecustomers',
        'customer-payments',
        'report/customer',
        'report/customer-ledger',
        'customers/ledger',
        'all_expense_vochers',
        'expense_vochers',
        'store_expense_vochers',
        'edit_expense_voucher',
        'update_expense_voucher',
        'expenseprint',
        'expense-categories',
        'pay-outs',
        'view_all',
        'accounts',
        'accounts-head',
        'get-accounts-by-head',
        'settings',
        'modules/list',
        'users',
        'roles',
        'permissions',
        'report/sale',
        'report/sale-calendar',
        'report/product-sale-customer-wise',
        'report/item-stock',
        'reports/onhand',
        'vendor',
        'vendors-ledger',
        'report/vendor',
        'report/vendor-ledger',
        'logout',
        'notifications',
        'profile',
    ];

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        if (! Auth::check()) {
            return $next($request);
        }

        $routeName = $request->route() ? $request->route()->getName() : null;
        $path = trim($request->path(), '/');

        // Public shell / login / restaurant API routes are always accessible
        if ($path === '' || $path === 'menu' || $path === 'software' || Str::is('software*', $routeName) || Str::startsWith($path, 'api/restaurant')) {
            return $next($request);
        }

        // Only enforce when the active branch is a Restaurant
        if (! BranchHelper::isRestaurantBranch()) {
            return $next($request);
        }

        $pathLower = strtolower($path);

        // 1) Explicit deny-list always wins (hides mart modules even if a broad allow rule exists)
        if ($routeName) {
            foreach ($this->deniedRoutePatterns as $pattern) {
                if (Str::is($pattern, $routeName)) {
                    return $this->deny($request);
                }
            }
        }

        foreach ($this->deniedUriPrefixes as $prefix) {
            $prefixLower = strtolower($prefix);
            if ($pathLower === $prefixLower || Str::startsWith($pathLower, $prefixLower.'/')) {
                return $this->deny($request);
            }
        }

        // 2) Allow-list by route name
        if ($routeName) {
            foreach ($this->allowedRoutePatterns as $pattern) {
                if (Str::is($pattern, $routeName)) {
                    return $next($request);
                }
            }
        }

        // 3) Allow-list by URI prefix
        foreach ($this->allowedUriPrefixes as $prefix) {
            $prefixLower = strtolower($prefix);
            if ($pathLower === $prefixLower || Str::startsWith($pathLower, $prefixLower.'/')) {
                return $next($request);
            }
        }

        return $this->deny($request);
    }

    protected function deny(Request $request)
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'error' => 'This module is restricted in Restaurant POS mode.',
                'message' => 'Your active branch is configured for Restaurant POS only.',
            ], 403);
        }

        return redirect()->route('pos.index')->with('warning', 'Access restricted: This module is not available in Restaurant mode.');
    }
}
