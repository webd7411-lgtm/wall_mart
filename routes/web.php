
<?php

use App\Http\Controllers\AccountsHeadController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ExpenseCategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DiscountController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\SyncController;
use App\Http\Controllers\NarrationController;
use App\Http\Controllers\PayInController;
use App\Http\Controllers\PayOutController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductDepartmentController;
use App\Http\Controllers\RecipeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ReportingController;
use App\Http\Controllers\RestaurantReportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\StocksController;
use App\Http\Controllers\StockTransferController;
use App\Http\Controllers\StockAdjustmentController;
use App\Http\Controllers\StockInController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VendorController;
use App\Http\Controllers\VoucherController;
use App\Http\Controllers\WarehouseController;
use App\Http\Controllers\WarehouseStockController;
use Illuminate\Support\Facades\Route;

/*
    |--------------------------------------------------------------------------
    | Web Routes
    |--------------------------------------------------------------------------
    |
    | Here is where you can register web routes for your application. These
    | routes are loaded by the RouteServiceProvider and all of them will
    | be assigned to the "web" middleware group. Make something great!
    |
    */

// 1. Root URL: Software Login Page (or Dashboard if already logged in)
Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('home');
    }
    return view('auth.login');
})->name('software');

Route::post('/', [\App\Http\Controllers\Auth\AuthenticatedSessionController::class, 'store'])->name('software.login');

// Redirect legacy /software URL to root /
Route::get('/software', function () {
    return redirect('/');
});
Route::post('/software', [\App\Http\Controllers\Auth\AuthenticatedSessionController::class, 'store']);

Route::get('/home', [HomeController::class, 'index'])->middleware('auth')->name('home');
Route::post('/admin/sync-to-cloud', [SyncController::class, 'syncToCloud'])->middleware(['auth', 'permission:sync.push'])->name('admin.sync_to_cloud');
Route::post('/admin/pull-from-cloud', [SyncController::class, 'pullFromCloud'])->middleware(['auth', 'permission:sync.pull'])->name('admin.pull_from_cloud');
Route::post('/admin/auto-pull-from-cloud', [SyncController::class, 'autoPull'])->middleware(['auth', 'permission:sync.pull'])->name('admin.auto_pull_from_cloud');

// Route::get('/adminpage', [HomeController::class, 'adminpage'])->middleware(['auth','admin'])->name('adminpage');

Route::get('/test-log', function () {
    abort_unless(app()->isLocal(), 404);
    try {
        \Illuminate\Support\Facades\Log::info('Test log entry');

        return 'Log written successfully to '.storage_path('logs/laravel.log');
    } catch (\Exception $e) {
        return 'Log write failed: '.$e->getMessage();
    }
})->middleware('auth');

Route::get('/dashboard', function () {
    $lowStockProducts = \App\Models\Product::withSum('warehouseStocks', 'total_pieces')
        ->whereNotNull('alert_carton_quantity')
        ->get()
        ->filter(function ($product) {
            $totalPieces = (float)($product->warehouse_stocks_sum_total_pieces ?? 0);
            $ppb = $product->pieces_per_box > 0 ? $product->pieces_per_box : 1;
            $cartons = floor($totalPieces / $ppb);
            $product->current_cartons = $cartons;
            return $cartons < $product->alert_carton_quantity;
        })->values();

    return view('dashboard', compact('lowStockProducts'));
})->middleware(['auth', 'verified', 'permission:dashboard.view|home.view'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    route::get('/category', [CategoryController::class, 'index'])->middleware('permission:categories.view')->name('Category.home');
    Route::get('/category/delete/{id}', [CategoryController::class, 'delete'])->middleware('permission:categories.delete')->name('delete.category');
    route::post('/category/store', [CategoryController::class, 'store'])->middleware('permission:categories.create|categories.edit')->name('store.category');

    Route::get('/expense-categories', [ExpenseCategoryController::class, 'index'])->middleware('permission:expense.categories.view|expense.voucher.view')->name('expense_categories.index');
    Route::post('/expense-categories/store', [ExpenseCategoryController::class, 'store'])->middleware('permission:expense.categories.create|expense.categories.edit|expense.voucher.create')->name('expense_categories.store');
    Route::get('/expense-categories/delete/{id}', [ExpenseCategoryController::class, 'delete'])->middleware('permission:expense.categories.delete|expense.voucher.delete')->name('expense_categories.delete');

    route::get('/Unit', [UnitController::class, 'index'])->middleware('permission:units.view')->name('Unit.home');
    Route::get('/Unit/delete/{id}', [UnitController::class, 'delete'])->middleware('permission:units.delete')->name('delete.Unit');
    route::post('/Unit/store', [UnitController::class, 'store'])->middleware('permission:units.create|units.edit')->name('store.Unit');

    Route::get('productget', [ProductController::class, 'productget'])->name('productget');

    Route::get('/recipes', [RecipeController::class, 'index'])->middleware('permission:recipes.view')->name('recipes.index');
    Route::get('/recipes/assign', [RecipeController::class, 'create'])->middleware('permission:recipes.create')->name('recipes.create');
    Route::get('/recipes/{id}/edit', [RecipeController::class, 'edit'])->middleware('permission:recipes.edit')->name('recipes.edit');
    Route::post('/recipes', [RecipeController::class, 'store'])->middleware('permission:recipes.create|recipes.edit')->name('recipes.store');
    Route::put('/recipes/{id}', [RecipeController::class, 'update'])->middleware('permission:recipes.edit')->name('recipes.update');
    Route::delete('/recipes/{id}', [RecipeController::class, 'destroy'])->middleware('permission:recipes.delete')->name('recipes.destroy');

    Route::get('/stock-in', [StockInController::class, 'index'])->middleware('permission:stock.in.view|stock.in.create')->name('stock_in.index');
    Route::post('/stock-in', [StockInController::class, 'store'])->middleware('permission:stock.in.create')->name('stock_in.store');
    Route::get('/stock-movements', [StockInController::class, 'history'])->middleware('permission:stock.in.view')->name('stock_in.history');

    Route::get('/product-departments', [ProductDepartmentController::class, 'index'])->middleware('permission:product.departments.view')->name('departments.index');
    Route::post('/product-departments', [ProductDepartmentController::class, 'store'])->middleware('permission:product.departments.create|product.departments.edit')->name('departments.store');
    Route::put('/product-departments/{id}', [ProductDepartmentController::class, 'update'])->middleware('permission:product.departments.edit')->name('departments.update');
    Route::post('/product-departments/printer-settings', [ProductDepartmentController::class, 'updatePrinterSettings'])->middleware('permission:product.departments.edit')->name('departments.printer_settings');
    Route::post('/product-departments/test-printer', [ProductDepartmentController::class, 'testPrinter'])->middleware('permission:product.departments.edit')->name('departments.test_printer');
    Route::post('/product-departments/{id}/printer', [ProductDepartmentController::class, 'updatePrinter'])->middleware('permission:product.departments.edit')->name('departments.printer');
    Route::delete('/product-departments/{id}', [ProductDepartmentController::class, 'destroy'])->middleware('permission:product.departments.delete')->name('departments.destroy');

    Route::get('/product-catalog', [ProductController::class, 'Product'])->middleware('permission:products.view')->name('product');
    Route::get('/admin/products', [ProductController::class, 'Product'])->middleware('permission:products.view');
    Route::get('/products-list', [ProductController::class, 'Product'])->middleware('permission:products.view');
    Route::get('/productview/{id}', [ProductController::class, 'productview'])->name('productview');
    Route::get('/products/search', [ProductController::class, 'searchProducts'])->name('products.search');

    // //////////
    Route::get('/products/price', [ProductController::class, 'getPrice'])
        ->name('products.price');

    // ////////
    Route::get('/create_prodcut', [ProductController::class, 'view_store'])->middleware('permission:products.create')->name('store');
    Route::get('/create-product', [ProductController::class, 'view_store'])->middleware('permission:products.create');
    Route::get('/products/create', [ProductController::class, 'view_store'])->middleware('permission:products.create')->name('products.create');
    Route::post('/store-product', [ProductController::class, 'store_product'])->middleware('permission:products.create|products.edit')->name('store-product');
    Route::put('/product/update/{id}', [ProductController::class, 'update'])->middleware('permission:products.edit')->name('product.update');
    Route::post('/products/bulk-update', [ProductController::class, 'bulkUpdate'])->middleware('permission:products.edit')->name('products.bulk-update');
    Route::post('/product/{id}/toggle-active', [ProductController::class, 'toggleActive'])->middleware('permission:products.edit')->name('product.toggle.active');

    // Product row quick actions (offer, stock adjustment, recipes, history, waste)
    Route::get('/products/{product}/quick/offer', [\App\Http\Controllers\ProductQuickActionController::class, 'offerInfo'])->middleware('permission:products.edit')->name('products.quick.offer.info');
    Route::post('/products/{product}/quick/offer', [\App\Http\Controllers\ProductQuickActionController::class, 'offerStore'])->middleware('permission:products.edit')->name('products.quick.offer.store');
    Route::get('/products/{product}/quick/stock', [\App\Http\Controllers\ProductQuickActionController::class, 'stockInfo'])->middleware('permission:products.edit')->name('products.quick.stock.info');
    Route::post('/products/{product}/quick/adjust-stock', [\App\Http\Controllers\ProductQuickActionController::class, 'adjustStock'])->middleware('permission:products.edit')->name('products.quick.adjust_stock');
    Route::post('/products/{product}/quick/waste', [\App\Http\Controllers\ProductQuickActionController::class, 'wasteStore'])->middleware('permission:products.edit')->name('products.quick.waste');
    Route::get('/products/{product}/quick/history', [\App\Http\Controllers\ProductQuickActionController::class, 'history'])->middleware('permission:products.view')->name('products.quick.history');
    Route::get('/products/{product}/quick/recipe', [\App\Http\Controllers\ProductQuickActionController::class, 'recipeInfo'])->middleware('permission:products.view|products.edit')->name('products.quick.recipe.info');

    Route::post('/product/validate-form', [ProductController::class, 'validateForm'])->name('product.validate');
    Route::get('/products/{id}/edit', [ProductController::class, 'edit'])->middleware('permission:products.edit')->name('products.edit');
    Route::get('/generate-barcode-image/{id?}', [ProductController::class, 'generateBarcode'])->name('generate-barcode-image');

    // ── Product Import / Export ──
    Route::get('/products/export',   [App\Http\Controllers\ProductImportExportController::class, 'export'])
        ->middleware('permission:products.view')->name('products.export');
    Route::get('/products/template', [App\Http\Controllers\ProductImportExportController::class, 'template'])
        ->middleware('permission:products.view')->name('products.template');
        
    // Import process
    Route::post('/products/import/validate',  [App\Http\Controllers\ProductImportExportController::class, 'importValidate'])
        ->middleware('permission:products.create')->name('products.import.validate');
    Route::get('/products/import/preview',  [App\Http\Controllers\ProductImportExportController::class, 'importPreview'])
        ->middleware('permission:products.create')->name('products.import.preview');
    Route::post('/products/import/confirm',  [App\Http\Controllers\ProductImportExportController::class, 'importConfirm'])
        ->middleware('permission:products.create')->name('products.import.confirm');

    // Route::get('/barcode/{id}', [ProductController::class, 'barcode'])->name('product.barcode');
    // Searches
    Route::get('/get-subcategories/{category_id}', [ProductController::class, 'getSubcategories'])->name('fetch-subcategories');
    Route::get('/get-all-subcategories', [ProductController::class, 'getAllSubcategoriesJson'])->name('get-all-subcategories');
    Route::get('/get-categories', [ProductController::class, 'getCategoriesJson'])->name('get-categories');
    Route::get('/get-brands', [ProductController::class, 'getBrandsJson'])->name('get-brands');

    Route::prefix('discount')->group(function () {
        Route::get('/', [DiscountController::class, 'index'])->middleware('permission:discount.products.view')->name('discount.index');
        Route::get('/create', [DiscountController::class, 'create'])->middleware('permission:discount.products.create')->name('discount.create');
        Route::post('/store', [DiscountController::class, 'store'])->middleware('permission:discount.products.create')->name('discount.store');
        Route::post('/toggle-status/{id}', [DiscountController::class, 'toggleStatus'])->middleware('permission:discount.products.edit')->name('discount.toggleStatus');
        Route::get('/barcode/{id}', [DiscountController::class, 'barcode'])->middleware('permission:discount.products.view')->name('discount.barcode');
    });

    Route::prefix('product-deals')->name('product_deals.')->group(function () {
        Route::get('/', [App\Http\Controllers\ProductDealController::class, 'index'])->middleware('permission:product.deals.view')->name('index');
        Route::post('/', [App\Http\Controllers\ProductDealController::class, 'store'])->middleware('permission:product.deals.create|product.deals.edit')->name('store');
        Route::get('/{id}/edit', [App\Http\Controllers\ProductDealController::class, 'edit'])->middleware('permission:product.deals.edit')->name('edit');
        Route::put('/{id}', [App\Http\Controllers\ProductDealController::class, 'update'])->middleware('permission:product.deals.edit')->name('update');
        Route::delete('/{id}', [App\Http\Controllers\ProductDealController::class, 'destroy'])->middleware('permission:product.deals.delete')->name('destroy');
        Route::post('/{id}/toggle-status', [App\Http\Controllers\ProductDealController::class, 'toggleStatus'])->middleware('permission:product.deals.edit')->name('toggle_status');
    });

    // routes/web.php

    // Customer Routes
    // Dropdown list (by type)
    Route::get('sale/customers', [CustomerController::class, 'saleindex'])->middleware('permission:customers.view')->name('salecustomers.index');

    // Single customer detail
    Route::get('sale/customers/{id}', [CustomerController::class, 'show'])->middleware('permission:customers.view')->name('salecustomers.show');
    // Cutomer create
    Route::get('/customers', [CustomerController::class, 'index'])->middleware('permission:customers.view')->name('customers.index');
    Route::get('/customers/create', [CustomerController::class, 'create'])->middleware('permission:customers.create')->name('customers.create');
    Route::post('/customers/store', [CustomerController::class, 'store'])->middleware('permission:customers.create')->name('customers.store');
    Route::get('/customers/edit/{id}', [CustomerController::class, 'edit'])->middleware('permission:customers.edit')->name('customers.edit');
    Route::post('/customers/update/{id}', [CustomerController::class, 'update'])->middleware('permission:customers.edit')->name('customers.update');
    Route::get('/customers/delete/{id}', [CustomerController::class, 'destroy'])->middleware('permission:customers.delete')->name('customers.destroy');

    // New
    Route::get('/customers/inactive', [CustomerController::class, 'inactiveCustomers'])->middleware('permission:customers.view')->name('customers.inactive');
    Route::get('/customers/inactive/{id}', [CustomerController::class, 'markInactive'])->middleware('permission:customers.edit')->name('customers.markInactive');
    Route::get('customers/toggle-status/{id}', [CustomerController::class, 'toggleStatus'])->middleware('permission:customers.edit')->name('customers.toggleStatus');
    Route::get('/customers/ledger', [CustomerController::class, 'customer_ledger'])->middleware('permission:customer.ledger.view|customers.view')->name('customers.ledger');
    Route::get('/customer/payments', [CustomerController::class, 'customer_payments'])->middleware('permission:customer.payments.view|customers.view')->name('customer.payments');
    Route::post('/customer/payments', [CustomerController::class, 'store_customer_payment'])->middleware('permission:customer.payments.create|customers.create')->name('customer.payments.store');
    Route::post('/customers/snooze-reminder/{id}', [CustomerController::class, 'snoozeReminder'])->middleware('permission:customer.payments.reminder|customers.view')->name('customers.snoozeReminder');
    Route::get('/customers/payment-reminders', [CustomerController::class, 'getReminders'])->middleware('permission:customer.payments.reminder|customers.view')->name('customers.reminders');
    // web.php
    Route::get('/customer/ledger/{id}', [CustomerController::class, 'getCustomerLedger'])->middleware('permission:customer.ledger.view|customers.view')->name('customer.ledger.get');
    Route::delete('/customer-payments/{id}', [CustomerController::class, 'destroy_payment'])->middleware('permission:customer.payments.delete|customers.delete')->name('customer.payments.destroy');

    // Vendor Routes
    Route::get('/vendor', [VendorController::class,'index'])->middleware('permission:vendors.view')->name('vendors.index');
    Route::post('/vendor/store', [VendorController::class, 'store'])->name('vendors.store.ajax')->middleware('permission:vendors.create|vendors.edit');
    Route::get('/vendor/delete/{id}', [VendorController::class, 'delete'])->middleware('permission:vendors.delete');
    Route::get('/vendors-ledger', [VendorController::class, 'vendors_ledger'])->middleware('permission:vendors.view')->name('vendors-ledger');
    Route::get('/vendor/payments', [VendorController::class, 'vendor_payments'])->middleware('permission:vendor.payments.view|vendors.view')->name('vendor.payments');
    Route::post('/vendor/payments', [VendorController::class, 'store_vendor_payment'])->middleware('permission:vendor.payments.create|vendors.create')->name('vendor.payments.store');
    Route::get('/vendor-bilties', [VendorController::class, 'vendor_bilties'])->middleware('permission:vendors.view')->name('vendor.bilties.index');
    Route::post('/vendor/bilties/store', [VendorController::class, 'store_vendor_bilty'])->middleware('permission:vendors.create|vendors.edit')->name('vendor.bilties.store');
    Route::get('/vendor/{vendor}/ledger', [VendorController::class, 'ledger'])->middleware('permission:vendors.view')->name('vendor.ledger');
    Route::get('/vendor/{vendor}/balance', [VendorController::class, 'getVendorBalance'])->name('vendor.balance');
    Route::get('/vendor/{vendor}/ledger-json', [VendorController::class, 'getVendorLedgerJson'])->name('vendor.ledger.json');

    // Warehouse Routes
    // ///
    Route::get('/warehouses/get/', [WarehouseController::class, 'getWarehouses'])->name('warehouses.get');

    // ///
    Route::get('/warehouse', [WarehouseController::class, 'index'])->middleware('permission:warehouse.view');
    Route::post('/warehouse/store', [WarehouseController::class, 'store'])->middleware('permission:warehouse.create|warehouse.edit');
    Route::get('/warehouse/delete/{id}', [WarehouseController::class, 'delete'])->middleware('permission:warehouse.delete');

    // Roles
    Route::get('/roles', [RoleController::class, 'index'])->name('roles.index')->middleware('permission:roles.view');
    Route::post('/roles', [RoleController::class, 'store'])->name('roles.store')->middleware('permission:roles.create|roles.edit');
    Route::get('/roles/{id}/permissions', [RoleController::class, 'editPermissions'])->name('roles.permissions.edit')->middleware('permission:roles.edit');
    Route::get('/roles/delete/{id}', [RoleController::class, 'delete'])->name('roles.delete')->middleware('permission:roles.delete');
    Route::post('/admin/roles/update-permission', [RoleController::class, 'updatePermissions'])->name('roles.update.permission')->middleware('permission:roles.edit');

    // Permissions
    Route::get('/permissions', [PermissionController::class, 'index'])->name('permissions.index')->middleware('permission:permissions.view');
    Route::post('/permissions', [PermissionController::class, 'store'])->name('permissions.store')->middleware('permission:permissions.create|permissions.edit');
    Route::get('/permissions/delete/{id}', [PermissionController::class, 'delete'])->name('permission.delete')->middleware('permission:permissions.delete');

    // Users
    Route::get('/users', [UserController::class, 'index'])->name('users.index')->middleware('permission:users.view');
    Route::post('/users', [UserController::class, 'store'])->name('users.store')->middleware('permission:users.create|users.edit');
    Route::get('/users/delete/{id}', [UserController::class, 'delete'])->name('users.delete')->middleware('permission:users.delete');
    Route::post('/admin/users/update-roles', [UserController::class, 'updateRoles'])->name('users.update.roles')->middleware('permission:users.edit');
    // Route::put('/users/{id}/roles', [UserController::class, 'updateRoles'])->name('users.update.roles');

    // products

    route::get('/Purchase', [PurchaseController::class, 'index'])->middleware('permission:purchases.view')->name('Purchase.home');
    route::get('/add/Purchase', [PurchaseController::class, 'add_purchase'])->middleware('permission:purchases.create')->name('add_purchase');
    Route::get('/purchase/quick', [PurchaseController::class, 'quickCreate'])->middleware('permission:purchases.create')->name('purchase.quick_create');
    Route::post('/purchase/quick', [PurchaseController::class, 'quickStore'])->middleware('permission:purchases.create')->name('purchase.quick_store');
    Route::get('/purchase/quick-search-products', [PurchaseController::class, 'quickSearchProducts'])->middleware('permission:purchases.create')->name('purchase.quick_search_products');
    
    // Purchase POS Routes
    Route::get('/purchase-pos', [App\Http\Controllers\PurchasePOSController::class, 'index'])->middleware('permission:purchase_pos.create')->name('purchase-pos.index');
    Route::post('/purchase-pos/store', [App\Http\Controllers\PurchasePOSController::class, 'store'])->middleware('permission:purchase_pos.create')->name('purchase-pos.store');
    route::post('/Purchase/store', [PurchaseController::class, 'store'])->middleware('permission:purchases.create|purchases.edit')->name('store.Purchase');
    Route::get('/purchase/{id}/edit', [PurchaseController::class, 'edit'])->middleware('permission:purchases.edit')->name('purchase.edit');
    Route::put('/purchase/{id}', [PurchaseController::class, 'update'])->middleware('permission:purchases.edit')->name('purchase.update');
    Route::post('/purchases/bulk-additional-discount', [PurchaseController::class, 'bulkAdditionalDiscount'])->middleware('permission:purchases.edit')->name('purchases.bulk-additional-discount');
    Route::get('/purchase/{id}/confirm', [PurchaseController::class, 'confirm'])->middleware('permission:purchases.create|purchases.edit')->name('purchase.confirm');
    Route::delete('/purchase/{id}', [PurchaseController::class, 'destroy'])->middleware('permission:purchases.delete')->name('purchase.destroy');
    Route::get('/search-products', [ProductController::class, 'searchProducts'])->name('search-products');
    Route::get('/products/ajax-search', [ProductController::class, 'ajaxSearch'])->name('products.ajax.search');
    Route::get('/get-price', [ProductController::class, 'getPrice'])->name('get-price');
    Route::get('/purchase/{id}/invoice', [PurchaseController::class, 'Invoice'])->middleware('permission:purchases.view')->name('purchase.invoice');
    Route::get('/purchase/{id}/receipt', [PurchaseController::class, 'receipt'])->middleware('permission:purchases.view')->name('purchase.receipt');

    Route::get('purchase/return', [PurchaseController::class, 'purchaseReturnIndex'])->middleware('permission:purchase.returns.view|purchases.view')->name('purchase.return.index');
    Route::get('purchase/return/{id}/view', [PurchaseController::class, 'viewReturn'])->middleware('permission:purchase.returns.view|purchases.view')->name('purchase.return.view');
    Route::get('purchase/return/{id}', [PurchaseController::class, 'showReturnForm'])->middleware('permission:purchase.returns.create|purchases.create')->name('purchase.return.show');
    Route::post('purchase/return/store', [PurchaseController::class, 'storeReturn'])->middleware('permission:purchase.returns.create|purchases.create')->name('purchase.return.store');

    // Purchase Return Routes

    // Route::get('/fetch-product', [PurchaseController::class, 'fetchProduct'])->name('item.search');
    // Route::post('/fetch-item-details', [PurchaseController::class, 'fetchItemDetails']);
    // Route::get('/Purchase/create', function () {
    //     return view('admin_panel.purchase.add_purchase');
    // });
    // Route::get('/get-items-by-category/{categoryId}', [PurchaseController::class, 'getItemsByCategory'])->name('get-items-by-category');
    // Route::get('/get-product-details/{productName}', [ProductController::class, 'getProductDetails'])->name('get-product-details');

    // Route::get('booking/system', [SaleController::class,'booking-system'])->name('booking.index');
    Route::get('sale', [SaleController::class, 'index'])->middleware('permission:sales.view|sales.view_own')->name('sale.index');
    Route::get('sale/create', [SaleController::class, 'addsale'])->middleware('permission:sales.create')->name('sale.add');
    Route::get('/invoice-series/fetch', [SaleController::class, 'fetchInvoiceSeries'])->name('invoice_series.fetch');
    Route::post('/invoice-series/store', [SaleController::class, 'storeInvoiceSeries'])->middleware('permission:settings.edit|settings.update|sales.create')->name('invoice_series.store');
    Route::get('/invoice-series/generate-no', [SaleController::class, 'generateInvoiceNoAjax'])->name('invoice_series.generate_no');
    Route::get('pos', [App\Http\Controllers\POSController::class, 'index'])->middleware('permission:restaurant.pos.view|sales.create')->name('pos.index');
    Route::post('/pos/search-invoice', [App\Http\Controllers\POSController::class, 'searchInvoice'])->middleware('permission:restaurant.pos.return|sales.returns.create|sales.create')->name('pos.search_invoice');
    Route::get('/products/search', [ProductController::class, 'searchProducts'])->name('products.search');
    Route::get('/search-product-name', [SaleController::class, 'searchpname'])->name('search-product-name');
    Route::post('/sales/scan-barcode', [SaleController::class, 'scanBarcode'])->name('sales.scan_barcode');
    Route::post('/sales/store', [SaleController::class, 'store'])->middleware('permission:restaurant.pos.create_order|sales.create')->name('sales.store');
    Route::post('/sales/post-final', [SaleController::class, 'postFinal'])->middleware('permission:restaurant.pos.settle|restaurant.pos.create_order|sales.create')->name('sales.post_final');

    // Sale Return Routes - NEW SYSTEM
    Route::get('sale/return', [App\Http\Controllers\SaleReturnController::class, 'saleReturnIndex'])->middleware('permission:sales.returns.view|sales.view')->name('sale.return.index');
    Route::get('sale/return/{id}/view', [App\Http\Controllers\SaleReturnController::class, 'viewReturn'])->middleware('permission:sales.returns.view|sales.view')->name('sale.return.view');
    Route::get('sale/return/{id}', [App\Http\Controllers\SaleReturnController::class, 'showReturnForm'])->middleware('permission:sales.returns.create|restaurant.pos.return|sales.create')->name('sale.return.show');
    Route::post('sale/return/store', [App\Http\Controllers\SaleReturnController::class, 'processSaleReturn'])->middleware('permission:sales.returns.create|restaurant.pos.return|sales.create')->name('sale.return.store');

    Route::get('/sales/{id}/invoice', [SaleController::class, 'saleinvoice'])->middleware('permission:sales.view|sales.view_own|restaurant.pos.view|restaurant.pos.settle')->name('sales.invoice');
    Route::get('/sales/{id}/edit', [SaleController::class, 'saleedit'])->middleware('permission:sales.edit|restaurant.pos.edit_order')->name('sales.edit');
    Route::put('/sales/{id}', [SaleController::class, 'updatesale'])->middleware('permission:sales.edit|restaurant.pos.edit_order')->name('sales.update');
    Route::post('/sales/{id}/confirm', [SaleController::class, 'confirmBooking'])->middleware('permission:sales.create|restaurant.pos.create_order')->name('sales.confirm');
    Route::get('/sales/{id}/dc', [SaleController::class, 'saledc'])->middleware('permission:sales.view|sales.view_own|restaurant.pos.view|restaurant.pos.settle')->name('sales.dc');
    Route::get('/sales/{id}/dc-thermal', [SaleController::class, 'saledcThermal'])->middleware('permission:sales.view|sales.view_own|restaurant.pos.view|restaurant.pos.settle')->name('sales.dc_thermal');
    Route::get('/sales/{id}/recepit', [SaleController::class, 'salereceipt'])->middleware('permission:sales.view|sales.view_own|restaurant.pos.view|restaurant.pos.settle')->name('sales.receipt');
    Route::get('/sales/{id}/kot', [SaleController::class, 'kotReceipt'])->middleware('permission:sales.view|sales.view_own|restaurant.pos.view|restaurant.pos.create_order')->name('sales.kot');
    Route::post('/sales/{id}/kot/print', [SaleController::class, 'printKot'])->middleware('permission:sales.view|sales.view_own|restaurant.pos.view|restaurant.pos.create_order')->name('sales.kot.print');

    // Restaurant Operations
    Route::get('/restaurant/online-orders', [\App\Http\Controllers\RestaurantOnlineOrderController::class, 'index'])->middleware('permission:restaurant.online_orders.view')->name('restaurant.online_orders');
    Route::get('/restaurant/online-orders/{id}/details', [\App\Http\Controllers\RestaurantOnlineOrderController::class, 'getOrderDetails'])->middleware('permission:restaurant.online_orders.view')->name('restaurant.online_orders.details');
    Route::post('/restaurant/online-orders/{id}/update', [\App\Http\Controllers\RestaurantOnlineOrderController::class, 'updateOrder'])->middleware('permission:restaurant.online_orders.edit')->name('restaurant.online_orders.update');
    Route::post('/restaurant/online-orders/{id}/status', [\App\Http\Controllers\RestaurantOnlineOrderController::class, 'updateStatus'])->middleware('permission:restaurant.online_orders.edit')->name('restaurant.online_orders.update_status');
    Route::post('/restaurant/online-orders/{id}/assign-rider', [\App\Http\Controllers\RestaurantOnlineOrderController::class, 'assignRider'])->middleware('permission:restaurant.online_orders.edit')->name('restaurant.online_orders.assign_rider');
    Route::get('/restaurant/online-orders/{id}/slip', [\App\Http\Controllers\RestaurantOnlineOrderController::class, 'deliverySlip'])->middleware('permission:restaurant.online_orders.view')->name('restaurant.online_orders.slip');
    Route::get('/restaurant/online-orders/{id}/kot', [\App\Http\Controllers\RestaurantOnlineOrderController::class, 'kotSlip'])->middleware('permission:restaurant.online_orders.view')->name('restaurant.online_orders.kot');
    Route::post('/restaurant/online-orders/{id}/kot/print', [\App\Http\Controllers\RestaurantOnlineOrderController::class, 'printKot'])->middleware('permission:restaurant.online_orders.view|restaurant.online_orders.edit')->name('restaurant.online_orders.kot.print');
    Route::get('/restaurant/online-orders/api/stats', [\App\Http\Controllers\RestaurantOnlineOrderController::class, 'getStatsJson'])->middleware('permission:restaurant.online_orders.view')->name('restaurant.online_orders.stats');

    Route::get('/restaurant/pos', [\App\Http\Controllers\RestaurantController::class, 'pos'])->middleware('permission:restaurant.pos.view')->name('restaurant.pos');
    Route::post('/restaurant/pos/verify-discount-password', [\App\Http\Controllers\RestaurantController::class, 'verifyDiscountPassword'])->middleware('permission:restaurant.pos.view|restaurant.pos.discount|sales.discount')->name('restaurant.pos.verify_discount_password');
    Route::post('/restaurant/pos/toggle-discount-lock', [\App\Http\Controllers\RestaurantController::class, 'toggleDiscountLock'])->middleware('permission:restaurant.pos.discount_lock')->name('restaurant.pos.toggle_discount_lock');
    Route::get('/restaurant/pos/day-close-summary', [\App\Http\Controllers\RestaurantController::class, 'dayCloseSummary'])->middleware('permission:restaurant.pos.day_close|sales.day_close')->name('restaurant.pos.day_close_summary');
    Route::post('/restaurant/pos/day-close-settle', [\App\Http\Controllers\RestaurantController::class, 'dayCloseSettle'])->middleware('permission:restaurant.pos.day_close|sales.day_close')->name('restaurant.pos.day_close_settle');
    Route::get('/restaurant/pos/return/search', [\App\Http\Controllers\RestaurantController::class, 'searchReturnBills'])->middleware('permission:restaurant.pos.return|sales.returns.create')->name('restaurant.pos.return.search');
    Route::get('/restaurant/pos/return/sale/{id}', [\App\Http\Controllers\RestaurantController::class, 'returnBillDetails'])->whereNumber('id')->middleware('permission:restaurant.pos.return|sales.returns.create')->name('restaurant.pos.return.sale');
    Route::post('/restaurant/pos/return/store', [\App\Http\Controllers\SaleReturnController::class, 'processSaleReturn'])->middleware('permission:restaurant.pos.return|sales.returns.create')->name('restaurant.pos.return.store');
    Route::get('/restaurant/lookup-customer', [\App\Http\Controllers\RestaurantController::class, 'lookupCustomerByPhone'])->middleware('permission:restaurant.pos.view|customers.view')->name('restaurant.lookup_customer');
    Route::get('/restaurant/running-orders', [\App\Http\Controllers\RestaurantController::class, 'runningOrdersIndex'])->middleware('permission:restaurant.pos.running_orders|restaurant.pos.view|sales.view')->name('restaurant.running_orders');
    Route::get('/restaurant/active-orders', [\App\Http\Controllers\RestaurantController::class, 'activeOrders'])->middleware('permission:restaurant.pos.running_orders|restaurant.pos.view|restaurant.kds.view|sales.view|sales.view_own')->name('restaurant.active_orders');
    Route::get('/restaurant/order/{id}', [\App\Http\Controllers\RestaurantController::class, 'getOrder'])->middleware('permission:restaurant.pos.view|restaurant.pos.running_orders|sales.view|sales.view_own')->name('restaurant.get_order');
    Route::get('/restaurant/orders/{id}/details', [\App\Http\Controllers\RestaurantController::class, 'orderDetailsJson'])->middleware('permission:restaurant.pos.view|restaurant.pos.running_orders|sales.view|sales.view_own')->name('restaurant.order_details');
    Route::post('/restaurant/orders/{id}/serve', [\App\Http\Controllers\RestaurantController::class, 'serveOrder'])->middleware('permission:restaurant.pos.edit_order|sales.edit')->name('restaurant.serve_order');
    Route::post('/restaurant/orders/{id}/assign-rider', [\App\Http\Controllers\RestaurantController::class, 'assignRider'])->middleware('permission:restaurant.pos.edit_order|restaurant.deliveries.edit|sales.edit')->name('restaurant.assign_rider');
    Route::post('/restaurant/orders/{id}/complete-settle', [\App\Http\Controllers\RestaurantController::class, 'completeAndSettle'])->middleware('permission:restaurant.pos.settle|sales.create|sales.edit')->name('restaurant.complete_settle');
    Route::get('/restaurant/orders/{id}/bill-slip', [\App\Http\Controllers\RestaurantController::class, 'billSlip'])->middleware('permission:restaurant.pos.settle|restaurant.pos.view|sales.view|sales.view_own')->name('restaurant.bill_slip');
    Route::post('/restaurant/order/{id}/cancel', [\App\Http\Controllers\RestaurantController::class, 'cancelOrder'])->middleware('permission:restaurant.pos.cancel_order|sales.cancel|sales.edit')->name('restaurant.cancel_order');
    Route::post('/restaurant/orders/{id}/transfer-item', [\App\Http\Controllers\RestaurantController::class, 'transferItem'])->middleware('permission:restaurant.pos.edit_order|sales.edit')->name('restaurant.transfer_item');

    // Restaurant Table Management
    Route::get('/restaurant/tables', [\App\Http\Controllers\RestaurantTableController::class, 'index'])->middleware('permission:restaurant.tables.view')->name('restaurant.tables.index');
    Route::post('/restaurant/tables/store', [\App\Http\Controllers\RestaurantTableController::class, 'store'])->middleware('permission:restaurant.tables.create|restaurant.tables.edit')->name('restaurant.tables.store');
    Route::post('/restaurant/tables/batch-create', [\App\Http\Controllers\RestaurantTableController::class, 'batchCreate'])->middleware('permission:restaurant.tables.create')->name('restaurant.tables.batch_create');
    Route::get('/restaurant/tables/delete/{id}', [\App\Http\Controllers\RestaurantTableController::class, 'destroy'])->middleware('permission:restaurant.tables.delete')->name('restaurant.tables.delete');
    Route::post('/restaurant/tables/{id}/toggle-status', [\App\Http\Controllers\RestaurantTableController::class, 'toggleStatus'])->middleware('permission:restaurant.tables.edit')->name('restaurant.tables.toggle_status');
    Route::get('/restaurant/tables/api-list', [\App\Http\Controllers\RestaurantTableController::class, 'apiList'])->middleware('permission:restaurant.tables.view|restaurant.pos.view')->name('restaurant.tables.api_list');

    // Restaurant Rider Management
    Route::get('/restaurant/riders', [\App\Http\Controllers\RiderController::class, 'index'])->middleware('permission:restaurant.riders.view')->name('restaurant.riders.index');
    Route::post('/restaurant/riders/store', [\App\Http\Controllers\RiderController::class, 'store'])->middleware('permission:restaurant.riders.create|restaurant.riders.edit')->name('restaurant.riders.store');
    Route::get('/restaurant/riders/delete/{id}', [\App\Http\Controllers\RiderController::class, 'destroy'])->middleware('permission:restaurant.riders.delete')->name('restaurant.riders.delete');
    Route::post('/restaurant/riders/{id}/toggle-status', [\App\Http\Controllers\RiderController::class, 'toggleStatus'])->middleware('permission:restaurant.riders.edit')->name('restaurant.riders.toggle_status');
    Route::post('/restaurant/riders/{id}/settle-cash', [\App\Http\Controllers\RiderController::class, 'settleCash'])->middleware('permission:restaurant.riders.edit')->name('restaurant.riders.settle_cash');
    Route::get('/restaurant/riders/api-list', [\App\Http\Controllers\RiderController::class, 'apiList'])->middleware('permission:restaurant.riders.view|restaurant.pos.view|restaurant.deliveries.view')->name('restaurant.riders.api_list');

    // Restaurant Delivery Dispatch Management
    Route::get('/restaurant/deliveries', [\App\Http\Controllers\DeliveryOrderController::class, 'index'])->middleware('permission:restaurant.deliveries.view')->name('restaurant.deliveries.index');
    Route::post('/restaurant/deliveries/{id}/assign-rider', [\App\Http\Controllers\DeliveryOrderController::class, 'assignRider'])->middleware('permission:restaurant.deliveries.edit')->name('restaurant.deliveries.assign_rider');
    Route::post('/restaurant/deliveries/{id}/mark-delivered', [\App\Http\Controllers\DeliveryOrderController::class, 'markDelivered'])->middleware('permission:restaurant.deliveries.status_update|restaurant.deliveries.edit')->name('restaurant.deliveries.mark_delivered');
    Route::post('/restaurant/deliveries/{id}/cancel', [\App\Http\Controllers\DeliveryOrderController::class, 'cancelDelivery'])->middleware('permission:restaurant.deliveries.delete')->name('restaurant.deliveries.cancel');
    Route::get('/restaurant/deliveries/{id}/slip', [\App\Http\Controllers\DeliveryOrderController::class, 'deliverySlip'])->middleware('permission:restaurant.deliveries.view')->name('restaurant.deliveries.slip');

    // Rider Dedicated Mobile Portal Routes
    Route::prefix('rider')->name('rider.')->group(function () {
        Route::get('/login', [\App\Http\Controllers\RiderPortalController::class, 'showLogin'])->name('login');
        Route::post('/login', [\App\Http\Controllers\RiderPortalController::class, 'login'])->name('login.submit');
        Route::post('/logout', [\App\Http\Controllers\RiderPortalController::class, 'logout'])->name('logout');

        Route::middleware(['auth'])->group(function () {
            Route::get('/portal', [\App\Http\Controllers\RiderPortalController::class, 'dashboard'])->name('portal');
            Route::get('/api/live-orders', [\App\Http\Controllers\RiderPortalController::class, 'liveOrdersApi'])->name('api.live_orders');
            Route::post('/duty-status', [\App\Http\Controllers\RiderPortalController::class, 'updateDutyStatus'])->name('duty_status');
            Route::post('/order/{id}/out-for-delivery', [\App\Http\Controllers\RiderPortalController::class, 'markOutForDelivery'])->name('order.out_for_delivery');
            Route::post('/order/{id}/mark-delivered', [\App\Http\Controllers\RiderPortalController::class, 'markDelivered'])->name('order.mark_delivered');
        });
    });

    // web.php
    Route::get('/warehouse-stock-quantity', [StockTransferController::class, 'getStockQuantity'])->middleware('permission:stock.transfer.view')->name('warehouse.stock.quantity');
    Route::get('/get-products-by-warehouse', [StockTransferController::class, 'getProductsByWarehouse'])->middleware('permission:stock.transfer.view')->name('get.products.by.warehouse');

    // narratiions
    Route::get('/get-customers-by-type', [CustomerController::class, 'getByType'])->middleware('permission:customers.view');
    Route::resource('warehouse_stocks', WarehouseStockController::class)->except(['create', 'edit'])->middleware(['permission:warehouse.stock.view']);

    // Warehouse Stock AJAX Extensions
    Route::get('/warehouse-stock/search-products', [WarehouseStockController::class, 'searchProducts'])
        ->middleware('permission:warehouse.stock.view')
        ->name('warehouse_stock.search-products');

    Route::get('/warehouse-stock/search-warehouses', [WarehouseStockController::class, 'searchWarehouses'])
        ->middleware('permission:warehouse.stock.view')
        ->name('warehouse_stock.search-warehouses');

    Route::get('/warehouse-stock/get-current', [WarehouseStockController::class, 'getWarehouseStock'])
        ->middleware('permission:warehouse.stock.view')
        ->name('warehouse_stock.get-stock');

    Route::get('/warehouse-stock/{id}/edit-data', [WarehouseStockController::class, 'editData'])
        ->middleware('permission:warehouse.stock.view')
        ->name('warehouse_stock.edit-data');

    Route::resource('stock_transfers', StockTransferController::class)->only(['index', 'create', 'store', 'destroy'])->middleware(['permission:stock.transfer.view']);
    
    // Stock Adjustments
    Route::get('/stock-adjustments', [StockAdjustmentController::class, 'index'])->middleware('permission:stock.adjust.view')->name('stock_adjustments.index');
    Route::get('/stock-adjustments/create', [StockAdjustmentController::class, 'create'])->middleware('permission:stock.adjust.create')->name('stock_adjustments.create');
    Route::post('/stock-adjustments', [StockAdjustmentController::class, 'store'])->middleware('permission:stock.adjust.create')->name('stock_adjustments.store');
    Route::post('/stock-adjustments/store-batch', [StockAdjustmentController::class, 'storeBatch'])->middleware('permission:stock.adjust.create')->name('stock_adjustments.store_batch');
    Route::get('/stock-adjustments/product-variants/{productId}', [StockAdjustmentController::class, 'getProductVariants'])->middleware('permission:stock.adjust.view|stock.adjust.create')->name('stock_adjustments.product_variants');
    // //////////
    Route::get('/get-stock/{product}', [StocksController::class, 'getStock'])
        ->name('get.stock');
    // ////////
    Route::get('/narrations', [NarrationController::class, 'index'])->name('narrations.index')->middleware('permission:narrations.view');
    Route::get('/narrations/fetch', [NarrationController::class, 'fetch'])->name('narrations.fetch');
    Route::post('/narrations', [NarrationController::class, 'store'])->name('narrations.store')->middleware('permission:narrations.create');
    Route::delete('/narrations/{narration}', [NarrationController::class, 'destroy'])->name('narrations.destroy')->middleware('permission:narrations.delete');
    Route::get('vouchers/{type}', [VoucherController::class, 'index'])->middleware('permission:journal.voucher.view|income.voucher.view|receipts.voucher.view|payment.voucher.view|expense.voucher.view')->name('vouchers.index');
    Route::post('vouchers/store', [VoucherController::class, 'store'])->middleware('permission:journal.voucher.create|income.voucher.create|receipts.voucher.create|payment.voucher.create|expense.voucher.create')->name('vouchers.store');
    Route::get('/view_all', [AccountsHeadController::class, 'index'])->middleware('permission:chart.of.accounts.view')->name('view_all');
    Route::get('/accounts/{id}/ledger', [AccountsHeadController::class, 'showLedger'])->middleware('permission:chart.of.accounts.view')->name('accounts.ledger');

    // Vouchers (Receipts, Payments, Expenses)
    Route::get('/all_recepit_vochers', [VoucherController::class, 'all_recepit_vochers'])->middleware('permission:receipts.voucher.view')->name('all_recepit_vochers');
    Route::get('/recepit_vochers', [VoucherController::class, 'recepit_vochers'])->middleware('permission:receipts.voucher.create')->name('recepit_vochers');
    Route::post('/store_rec_vochers', [VoucherController::class, 'store_rec_vochers'])->middleware('permission:receipts.voucher.create')->name('store_rec_vochers');
    Route::get('/print/{id}', [VoucherController::class, 'print'])->middleware('permission:receipts.voucher.view')->name('print');

    Route::get('/all_Payment_vochers', [VoucherController::class, 'all_Payment_vochers'])->middleware('permission:payment.voucher.view')->name('all_Payment_vochers');
    Route::get('/Payment_vochers', [VoucherController::class, 'Payment_vochers'])->middleware('permission:payment.voucher.create')->name('Payment_vochers');
    Route::post('/store_Pay_vochers', [VoucherController::class, 'store_Pay_vochers'])->middleware('permission:payment.voucher.create')->name('store_Pay_vochers');
    Route::get('/Paymentprint/{id}', [VoucherController::class, 'Paymentprint'])->middleware('permission:payment.voucher.print|payment.voucher.view')->name('Paymentprint');

    Route::get('/all_expense_vochers', [VoucherController::class, 'all_expense_vochers'])->middleware('permission:expense.voucher.view')->name('all_expense_vochers');
    Route::get('/expense_vochers', [VoucherController::class, 'expense_vochers'])->middleware('permission:expense.voucher.create')->name('expense_vochers');
    Route::post('/store_expense_vochers', [VoucherController::class, 'store_expense_vochers'])->middleware('permission:expense.voucher.create')->name('store_expense_vochers');
    Route::get('/edit_expense_voucher/{id}', [VoucherController::class, 'edit_expense_voucher'])->middleware('permission:expense.voucher.edit')->name('edit_expense_voucher');
    Route::post('/update_expense_voucher/{id}', [VoucherController::class, 'update_expense_voucher'])->middleware('permission:expense.voucher.edit')->name('update_expense_voucher');
    Route::get('/expenseprint/{id}', [VoucherController::class, 'expenseprint'])->middleware('permission:expense.voucher.view')->name('expenseprint');

    // Pay Outs (Finance)
    Route::get('/pay-outs', [PayOutController::class, 'index'])->middleware('permission:pay_outs.view')->name('pay_outs.index');
    Route::post('/pay-outs/store', [PayOutController::class, 'store'])->middleware('permission:pay_outs.create')->name('pay_outs.store');
    Route::post('/pay-outs/update/{id}', [PayOutController::class, 'update'])->middleware('permission:pay_outs.edit')->name('pay_outs.update');
    Route::delete('/pay-outs/{id}', [PayOutController::class, 'destroy'])->middleware('permission:pay_outs.delete')->name('pay_outs.destroy');
    Route::get('/pay-outs/print/{id}', [PayOutController::class, 'print'])->middleware('permission:pay_outs.print|pay_outs.view')->name('pay_outs.print');

    Route::get('/receive-payments', [PayInController::class, 'index'])->middleware('permission:pay_ins.view')->name('pay_ins.index');
    Route::post('/receive-payments/store', [PayInController::class, 'store'])->middleware('permission:pay_ins.create')->name('pay_ins.store');
    Route::post('/receive-payments/update/{id}', [PayInController::class, 'update'])->middleware('permission:pay_ins.edit')->name('pay_ins.update');
    Route::delete('/receive-payments/{id}', [PayInController::class, 'destroy'])->middleware('permission:pay_ins.delete')->name('pay_ins.destroy');
    Route::get('/receive-payments/print/{id}', [PayInController::class, 'print'])->middleware('permission:pay_ins.print|pay_ins.view')->name('pay_ins.print');

    // AJAX helpers for vouchers
    Route::get('/get-accounts-by-head/{id}', [VoucherController::class, 'getAccountsByHead'])->name('get.accounts.by.head');
    Route::get('/getOpeningBalance/{type}/{id}', [VoucherController::class, 'getOpeningBalance'])->middleware('permission:chart.of.accounts.view|expense.voucher.view|receipts.voucher.view|payment.voucher.view|journal.voucher.view|income.voucher.view|pay_outs.view|pay_ins.view|customers.view|vendors.view')->name('get.opening.balance');
    Route::get('/party-list', [VoucherController::class, 'partyList'])->middleware('permission:chart.of.accounts.view|expense.voucher.view|receipts.voucher.view|payment.voucher.view|journal.voucher.view|income.voucher.view|pay_outs.view|pay_ins.view|customers.view|vendors.view')->name('party.list');
    Route::get('/receipt-vouchers/fetch', [VoucherController::class, 'fetchReceiptVouchers'])->middleware('permission:receipts.voucher.view')->name('receipt_vouchers.fetch');

    Route::post('/accounts-head/store', [AccountsHeadController::class, 'storeHead'])->middleware('permission:chart.of.accounts.create')->name('account-heads.store');
    Route::post('/accounts-head/{id}/update', [AccountsHeadController::class, 'updateHead'])->middleware('permission:chart.of.accounts.edit')->name('account-heads.update');
    Route::post('/accounts-head/{id}/delete', [AccountsHeadController::class, 'deleteHead'])->middleware('permission:chart.of.accounts.delete')->name('account-heads.delete');
    Route::post('/accounts/store', [AccountsHeadController::class, 'storeAccount'])->middleware('permission:chart.of.accounts.create')->name('accounts.store');
    Route::post('/accounts/{id}/update', [AccountsHeadController::class, 'updateAccount'])->middleware('permission:chart.of.accounts.edit')->name('accounts.update');
    Route::post('/accounts/{id}/toggle-status', [AccountsHeadController::class, 'toggleStatus'])->middleware('permission:chart.of.accounts.edit')->name('accounts.toggleStatus');

    // reporting routes
    Route::get('/report/item-stock', [ReportingController::class, 'item_stock_report'])->middleware('permission:item.stock.report.view')->name('report.item_stock');
    Route::post('/report/item-stock-fetch', [ReportingController::class, 'fetchItemStock'])->middleware('permission:item.stock.report.view')->name('report.item_stock.fetch');
    Route::get('/report/item-stock-history/{productId}', [ReportingController::class, 'fetchProductHistory'])->middleware('permission:item.stock.report.view')->name('report.item_stock.history');

    Route::get('report/purchase', [ReportingController::class, 'purchase_report'])->middleware('permission:purchase.report.view')->name('report.purchase');
    Route::post('report/purchase/fetch', [ReportingController::class, 'fetchPurchaseReport'])->middleware('permission:purchase.report.view')->name('report.purchase.fetch');

    Route::get('report/sale', [ReportingController::class, 'sale_report'])->middleware('permission:sale.report.view')->name('report.sale');
    Route::get('report/sale/fetch', [ReportingController::class, 'fetchsaleReport'])->middleware('permission:sale.report.view')->name('report.sale.fetch');

    Route::get('report/sale-calendar', [ReportingController::class, 'sale_calendar_report'])->middleware('permission:sale.report.view')->name('report.sale_calendar');
    Route::get('report/sale-calendar/fetch', [ReportingController::class, 'fetchSaleCalendar'])->middleware('permission:sale.report.view')->name('report.sale_calendar.fetch');

    Route::get('report/product-sale-customer-wise', [ReportingController::class, 'product_sale_customer_wise_report'])->middleware('permission:sale.report.view')->name('report.product_sale_customer_wise');
    Route::get('report/product-sale-customer-wise/fetch', [ReportingController::class, 'fetchProductSaleCustomerWise'])->middleware('permission:sale.report.view')->name('report.product_sale_customer_wise.fetch');

    Route::get('report/customer/ledger', [ReportingController::class, 'customer_ledger_report'])->middleware('permission:customer.ledger.view')->name('report.customer.ledger');
    Route::get('report/customer-ledger/fetch', [ReportingController::class, 'fetch_customer_ledger'])->middleware('permission:customer.ledger.view')->name('report.customer.ledger.fetch');

    Route::get('report/vendor/ledger', [ReportingController::class, 'vendor_ledger_report'])->middleware('permission:vendor.ledger.view')->name('report.vendor.ledger');
    Route::get('report/vendor-ledger/fetch', [ReportingController::class, 'fetch_vendor_ledger'])->middleware('permission:vendor.ledger.view')->name('report.vendor.ledger.fetch');

    // Restaurant Reports Center (sales / inventory / stock-in / finance reports)
    Route::middleware('permission:restaurant.reports.view|sale.report.view|item.stock.report.view')->group(function () {
        Route::get('/restaurant/reports', [RestaurantReportController::class, 'index'])->name('restaurant.reports.index');
        Route::get('/restaurant/reports/{report}', [RestaurantReportController::class, 'show'])->name('restaurant.reports.show');
    });

    // Restaurant Operations: Waste, Adjustment, Transfers, Waiters, Deals, Till, Staff
    Route::prefix('restaurant')->name('restaurant.')->group(function () {
        Route::get('/waste', [\App\Http\Controllers\RestaurantStockActionController::class, 'wasteIndex'])->middleware('permission:restaurant.waste.view')->name('stock_waste.index');
        Route::post('/waste', [\App\Http\Controllers\RestaurantStockActionController::class, 'wasteStore'])->middleware('permission:restaurant.waste.create')->name('stock_waste.store');
        Route::get('/stock-adjustment', [\App\Http\Controllers\RestaurantStockActionController::class, 'adjustmentIndex'])->middleware('permission:stock.adjust.view')->name('stock_adjustment.index');
        Route::post('/stock-adjustment', [\App\Http\Controllers\RestaurantStockActionController::class, 'adjustmentStore'])->middleware('permission:stock.adjust.create')->name('stock_adjustment.store');
        Route::get('/stock-transfers', [\App\Http\Controllers\RestaurantStockActionController::class, 'transferIndex'])->middleware('permission:stock.transfer.view')->name('stock_transfers.index');
        Route::post('/stock-transfers', [\App\Http\Controllers\RestaurantStockActionController::class, 'transferStore'])->middleware('permission:stock.transfer.create')->name('stock_transfers.store');
        Route::get('/waiters', [\App\Http\Controllers\RestaurantWaiterController::class, 'index'])->middleware('permission:restaurant.waiters.view')->name('waiters.index');
        Route::post('/waiters', [\App\Http\Controllers\RestaurantWaiterController::class, 'store'])->middleware('permission:restaurant.waiters.create')->name('waiters.store');
        Route::put('/waiters/{id}', [\App\Http\Controllers\RestaurantWaiterController::class, 'update'])->middleware('permission:restaurant.waiters.edit')->name('waiters.update');
        Route::delete('/waiters/{id}', [\App\Http\Controllers\RestaurantWaiterController::class, 'destroy'])->middleware('permission:restaurant.waiters.delete')->name('waiters.destroy');
        Route::get('/deals', [\App\Http\Controllers\RestaurantOrderDealController::class, 'index'])->middleware('permission:restaurant.deals.view')->name('deals.index');
        Route::post('/deals', [\App\Http\Controllers\RestaurantOrderDealController::class, 'store'])->middleware('permission:restaurant.deals.create')->name('deals.store');
        Route::put('/deals/{id}', [\App\Http\Controllers\RestaurantOrderDealController::class, 'update'])->middleware('permission:restaurant.deals.edit')->name('deals.update');
        Route::delete('/deals/{id}', [\App\Http\Controllers\RestaurantOrderDealController::class, 'destroy'])->middleware('permission:restaurant.deals.delete')->name('deals.destroy');
        Route::get('/till', [\App\Http\Controllers\RestaurantTillController::class, 'index'])->middleware('permission:restaurant.till.view')->name('till.index');
        Route::post('/till/open', [\App\Http\Controllers\RestaurantTillController::class, 'openTill'])->middleware('permission:restaurant.till.open|restaurant.till.create')->name('till.open');
        Route::post('/till/transaction', [\App\Http\Controllers\RestaurantTillController::class, 'storeTransaction'])->middleware('permission:restaurant.till.transaction|restaurant.till.edit')->name('till.transaction');
        Route::post('/till/close', [\App\Http\Controllers\RestaurantTillController::class, 'closeTill'])->middleware('permission:restaurant.till.close|restaurant.till.edit')->name('till.close');
        Route::get('/clocking', [\App\Http\Controllers\RestaurantStaffController::class, 'clockingIndex'])->middleware('permission:restaurant.clocking.view')->name('clocking.index');
        Route::post('/clocking/in', [\App\Http\Controllers\RestaurantStaffController::class, 'clockIn'])->middleware('permission:restaurant.clocking.create')->name('clocking.in');
        Route::post('/clocking/{id}/out', [\App\Http\Controllers\RestaurantStaffController::class, 'clockOut'])->middleware('permission:restaurant.clocking.edit')->name('clocking.out');
        Route::get('/shifts', [\App\Http\Controllers\RestaurantStaffController::class, 'shiftsIndex'])->middleware('permission:restaurant.shifts.view')->name('shifts.index');
        Route::post('/shifts', [\App\Http\Controllers\RestaurantStaffController::class, 'shiftsStore'])->middleware('permission:restaurant.shifts.create')->name('shifts.store');
        Route::delete('/shifts/{id}', [\App\Http\Controllers\RestaurantStaffController::class, 'shiftsDestroy'])->middleware('permission:restaurant.shifts.delete')->name('shifts.destroy');
    });

    Route::get('reports/onhand', [ReportingController::class, 'onhand'])->middleware('permission:inventory.onhand.view')->name('reports.onhand');

    // Return modules list for permission dropdowns (AJAX)
    Route::get('/modules/list', function () {
        return response()->json(\Illuminate\Support\Facades\DB::table('modules')->pluck('name'));
    })->name('modules.list');

    // Settings & Notifications
    Route::get('/settings', [App\Http\Controllers\SettingsController::class, 'index'])->middleware('permission:settings.view|settings.read')->name('settings.index');
    Route::post('/settings', [App\Http\Controllers\SettingsController::class, 'update'])->middleware('permission:settings.edit|settings.update')->name('settings.update');

    // Software Update
    Route::get('/software-update', [App\Http\Controllers\SoftwareUpdateController::class, 'index'])->middleware('permission:software.update.view|settings.view|settings.read')->name('software.update');
    Route::post('/software-update/feed-url', [App\Http\Controllers\SoftwareUpdateController::class, 'saveFeedUrl'])->middleware('permission:software.update.install|settings.edit|settings.update')->name('software.update.feed-url');
    Route::post('/software-update/check', [App\Http\Controllers\SoftwareUpdateController::class, 'check'])->middleware('permission:software.update.view|settings.view|settings.read')->name('software.update.check');
    Route::post('/software-update/install', [App\Http\Controllers\SoftwareUpdateController::class, 'install'])->middleware('permission:software.update.install|settings.edit|settings.update')->name('software.update.install');
    Route::get('/software-update/status', [App\Http\Controllers\SoftwareUpdateController::class, 'status'])->middleware('permission:software.update.view|settings.view|settings.read')->name('software.update.status');
    // Return Policy Settings
    Route::get('/settings/return-policy', [App\Http\Controllers\SettingsController::class, 'returnSettings'])->middleware('permission:settings.view|settings.read')->name('settings.return-policy');
    Route::post('/settings/return-policy', [App\Http\Controllers\SettingsController::class, 'updateReturnSettings'])->middleware('permission:settings.edit|settings.update')->name('settings.return-policy.update');

    // Return Approvers Management
    Route::get('/settings/return-approvers', [App\Http\Controllers\SettingsController::class, 'returnApprovers'])->middleware('permission:settings.view|settings.read')->name('settings.return-approvers');
    Route::post('/settings/return-approvers/update', [App\Http\Controllers\SettingsController::class, 'updateReturnApprovers'])->middleware('permission:settings.edit|settings.update')->name('settings.return-approvers.update');

    Route::get('/notifications', [App\Http\Controllers\SystemNotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/count', [App\Http\Controllers\SettingsController::class, 'notificationCount'])->name('notifications.count');
    Route::post('/notifications/{id}/read', [App\Http\Controllers\SettingsController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [App\Http\Controllers\SettingsController::class, 'markAllAsRead'])->name('notifications.readAll');
});

Route::get('/notifications/fetch', [\App\Http\Controllers\SystemNotificationController::class, 'fetch'])
    ->middleware('auth')
    ->name('notifications.fetch');

require __DIR__.'/auth.php';

// License pages (no auth, stay open while locked)
Route::get('/license/locked', function (\App\Services\LicenseService $license) {
    return response()->view('license.locked', $license->lockData());
})->name('license.locked');

Route::get('/license', [\App\Http\Controllers\LicenseController::class, 'show'])->name('license.status');
Route::post('/license/upload', [\App\Http\Controllers\LicenseController::class, 'upload'])->name('license.upload');
