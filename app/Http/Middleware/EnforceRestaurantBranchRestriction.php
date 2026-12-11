<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use App\Helpers\BranchHelper;

class EnforceRestaurantBranchRestriction
{
    /**
     * Whitelist of route names allowed in Restaurant POS mode.
     */
    protected array $allowedRoutePatterns = [
        // Public Customer Website & Storefront
        'website',
        'website.*',
        'software',
        'software.*',

        // Dashboard
        'home',
        'dashboard',

        // POS Billing
        'pos.*',
        'purchase-pos.*',
        'restaurant.*',

        // Rider Portal
        'rider',
        'rider.*',

        // Products / Catalog / Menu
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

        // Sales / Orders / Invoices
        'sale',
        'sale.*',
        'sales.*',
        'invoice_series.*',

        // Categories, Units, Brands (for product management)
        'category.*',
        'Category.*',
        'subcategory.*',
        'unit.*',
        'Unit.*',
        'brand.*',
        'Brand.*',
        'store.category',
        'store.subcategory',
        'store.brand',
        'store.Brand',
        'store.unit',
        'store.Unit',
        'delete.category',
        'delete.subcategory',
        'delete.brand',
        'delete.Brand',
        'delete.unit',
        'delete.Unit',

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

        // Expense Vouchers & Categories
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

        // Settings (Branch specific)
        'settings.index',
        'settings.update',
        'website_settings.index',
        'website_settings.update',

        // User Management, Roles & Permissions
        'users',
        'users.*',
        'roles',
        'roles.*',
        'permissions',
        'permissions.*',

        // Sale Report
        'report.sale',
        'report.sale.*',
        'report.sale_calendar',
        'report.sale_calendar.*',

        // Suppliers / Vendors & Vendor Ledger
        'vendors.*',
        'vendor.*',
        'vendors-ledger',
        'report.vendor.*',

        // Branch switching & Auth
        'branch.switch',
        'logout',
        'notifications.*',
        'profile.*',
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
        'sale',
        'sales',
        'invoice-series',
        'category',
        'categories',
        'subcategory',
        'subcategories',
        'unit',
        'units',
        'brand',
        'brands',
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
        'website-control',
        'users',
        'roles',
        'permissions',
        'report/sale',
        'report/sale-calendar',
        'vendor',
        'vendors-ledger',
        'report/vendor',
        'report/vendor-ledger',
        'branch/switch',
        'logout',
        'notifications',
        'profile',
    ];

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        if (!Auth::check()) {
            return $next($request);
        }

        $routeName = $request->route() ? $request->route()->getName() : null;
        $path = trim($request->path(), '/');

        // Always allow public customer website, software login, and restaurant API routes, even if authenticated
        if ($path === '' || $path === 'menu' || $path === 'software' || Str::is('website*', $routeName) || Str::is('software*', $routeName) || Str::startsWith($path, 'api/restaurant')) {
            return $next($request);
        }

        // Only enforce when the active branch is a Restaurant
        if (!BranchHelper::isRestaurantBranch()) {
            return $next($request);
        }

        // Check if route name matches any allowed pattern
        if ($routeName) {
            foreach ($this->allowedRoutePatterns as $pattern) {
                if (Str::is($pattern, $routeName)) {
                    return $next($request);
                }
            }
        }

        // Check if URI matches any allowed prefix (case-insensitive)
        $pathLower = strtolower($path);
        foreach ($this->allowedUriPrefixes as $prefix) {
            $prefixLower = strtolower($prefix);
            if ($pathLower === $prefixLower || Str::startsWith($pathLower, $prefixLower . '/')) {
                return $next($request);
            }
        }

        // If not allowed, restrict access!
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'error' => 'This module is restricted in Restaurant POS mode.',
                'message' => 'Your active branch is configured for Restaurant POS only.'
            ], 403);
        }

        return redirect()->route('pos.index')->with('warning', 'Access restricted: Only POS, Products, Sales, and Branch Settings are accessible in Restaurant POS mode.');
    }
}
