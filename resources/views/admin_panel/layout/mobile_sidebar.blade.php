<!-- =========================================================================
     OFF-CANVAS MOBILE NAVIGATION SIDEBAR DRAWER (VIP FINTECH EDITION)
     - 100% Mobile Friendly Slide-In Drawer
     - Accordion-Based Clean Navigation
     - Instant Search & Active State Highlighting
     ========================================================================= -->

<div id="mobileNavBackdrop" class="mobile-nav-backdrop"></div>

<aside id="mobileOffCanvasSidebar" class="mobile-offcanvas-drawer">
    {{-- Drawer Header --}}
    <div class="m-drawer-header">
        @php
            $dynCompName = \App\Models\Setting::get('company_name', 'TrendHub');
            $init1 = strtoupper(substr($dynCompName, 0, 1));
            $init2 = strlen($dynCompName) > 1 ? strtoupper(substr($dynCompName, 1, 1)) : '';
        @endphp
        <div class="d-flex align-items-center gap-2">
            <div class="header-pw-badge" style="width: 34px; height: 34px; font-size: 15px; margin-right: 8px;">
                <span style="color: #ffffff;">{{ $init1 }}</span><span style="color: #a1a1aa;">{{ $init2 }}</span>
            </div>
            <div>
                <h6 class="mb-0 text-white font-weight-bold" style="font-size: 14px; line-height: 1.2;">{{ $dynCompName }}</h6>
                <small class="text-muted" style="font-size: 10px; letter-spacing: 0.5px;">Navigation Menu</small>
            </div>
        </div>
        <button type="button" id="closeMobileDrawerBtn" class="m-drawer-close-btn" aria-label="Close Menu">
            <i class="fas fa-times"></i>
        </button>
    </div>

    {{-- User Profile Card --}}
    @if(auth()->check())
        <div class="m-drawer-user-card">
            <div class="d-flex align-items-center gap-2">
                <div class="m-user-avatar">
                    {{ strtoupper(substr(Auth::user()->name ?? 'U', 0, 1)) }}
                </div>
                <div class="flex-grow-1 overflow-hidden">
                    <div class="text-white font-weight-bold text-truncate" style="font-size: 13px;">{{ Auth::user()->name }}</div>
                    <div class="text-muted text-truncate" style="font-size: 11px;">
                        <span class="badge badge-primary py-0 px-1 font-weight-normal" style="font-size: 9px;">Active</span>
                        {{ Auth::user()->email ?? '' }}
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Drawer Search Filter --}}
    <div class="m-drawer-search-wrap">
        <div class="position-relative">
            <i class="fas fa-search m-drawer-search-icon"></i>
            <input type="text" id="mDrawerMenuSearch" class="m-drawer-search-input" placeholder="Quick find page..." style="padding-right: 32px;">
            <button type="button" id="mDrawerSearchClear" aria-label="Clear search" style="display: none; position: absolute; right: 6px; top: 50%; transform: translateY(-50%); width: 24px; height: 24px; border: none; border-radius: 6px; background: rgba(255,255,255,0.12); color: #cbd5e1; align-items: center; justify-content: center; font-size: 12px; cursor: pointer;">
                <i class="fas fa-times"></i>
            </button>
        </div>
    </div>

    {{-- Navigation Scrollable List --}}
    <div class="m-drawer-body">
        <ul class="m-drawer-nav">
            @if(!empty($is_restaurant_branch))
                @php
                    $restMenuActive = request()->is('product*') || request()->is('create*') || request()->is('category*') || request()->is('discount*') || request()->is('product-deals*') || request()->is('recipes*');
                    $restStockActive = request()->is('stock-in*') || request()->is('stock-movements*') || request()->is('report/item-stock*') || request()->is('reports/onhand*') || request()->is('Purchase*') || request()->is('add/Purchase*') || request()->is('purchase*');
                    $restOrdersActive = request()->is('sale*') || request()->is('report/sale*') || request()->is('report/product-sale-customer-wise*') || request()->is('restaurant/reports*');
                    $restCustomersActive = request()->is('customer*') || request()->is('salecustomers*') || request()->is('report/customer*') || request()->is('vendor*') || request()->is('report/vendor*');
                    $restFinanceActive = request()->is('*expense*') || request()->is('view_all*') || request()->is('accounts*') || request()->is('pay-outs*');
                    $restOpsActive = request()->is('restaurant/waiters*') || request()->is('restaurant/deals*') || request()->is('restaurant/waste*') || request()->is('restaurant/stock-adjustment*') || request()->is('restaurant/stock-transfers*') || request()->is('restaurant/till*') || request()->is('restaurant/clocking*') || request()->is('restaurant/shifts*');
                @endphp
                {{-- Restaurant POS Navigation (Mobile) --}}
                @canany(['dashboard.view', 'home.view'])
                <li class="m-nav-item">
                    <a href="{{ url('/home') }}" class="m-nav-link {{ request()->is('home*') || request()->is('dashboard*') ? 'active' : '' }}">
                        <i class="fas fa-home m-nav-icon text-primary"></i>
                        <span class="m-nav-text font-weight-bold">Dashboard</span>
                    </a>
                </li>
                @endcanany
                <li class="m-nav-item">
                    <a href="{{ route('restaurant.pos') }}" class="m-nav-link {{ request()->is('restaurant/pos*') || request()->is('pos*') ? 'active' : '' }}">
                        <i class="fas fa-cash-register m-nav-icon text-warning"></i>
                        <span class="m-nav-text font-weight-bold">Restaurant POS</span>
                    </a>
                </li>
                <li class="m-nav-item">
                    <a href="{{ route('restaurant.running_orders') }}" class="m-nav-link {{ request()->is('restaurant/running-orders*') ? 'active' : '' }}">
                        <i class="fas fa-clock m-nav-icon text-danger"></i>
                        <span class="m-nav-text font-weight-bold">Running Orders</span>
                    </a>
                </li>
                @can('restaurant.tables.view')
                <li class="m-nav-item">
                    <a href="{{ route('restaurant.tables.index') }}" class="m-nav-link {{ request()->is('restaurant/tables*') ? 'active' : '' }}">
                        <i class="fas fa-chair m-nav-icon text-primary"></i>
                        <span class="m-nav-text">Tables</span>
                    </a>
                </li>
                @endcan
                @can('restaurant.deliveries.view')
                <li class="m-nav-item">
                    <a href="{{ route('restaurant.deliveries.index') }}" class="m-nav-link {{ request()->is('restaurant/deliveries*') ? 'active' : '' }}">
                        <i class="fas fa-shipping-fast m-nav-icon text-warning"></i>
                        <span class="m-nav-text">Deliveries</span>
                    </a>
                </li>
                @endcan
                @can('restaurant.riders.view')
                <li class="m-nav-item">
                    <a href="{{ route('restaurant.riders.index') }}" class="m-nav-link {{ request()->is('restaurant/riders*') ? 'active' : '' }}">
                        <i class="fas fa-motorcycle m-nav-icon text-info"></i>
                        <span class="m-nav-text">Riders</span>
                    </a>
                </li>
                @endcan
                {{-- Menu & Catalog (accordion) --}}
                <li class="m-nav-item m-nav-group">
                    <div class="m-nav-group-header {{ $restMenuActive ? 'active' : '' }}" data-target="#mSubRestMenu">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-utensils m-nav-icon text-success"></i>
                            <span class="m-nav-text">Menu &amp; Catalog</span>
                        </div>
                        <i class="fas fa-chevron-right m-chevron {{ $restMenuActive ? 'rotate' : '' }}"></i>
                    </div>
                    <ul class="m-submenu collapse {{ $restMenuActive ? 'show' : '' }}" id="mSubRestMenu">
                        <li><a href="{{ url('product-catalog') }}"><i class="fas fa-boxes text-success"></i> Products / Menu Items</a></li>
                        <li><a href="{{ route('departments.index') }}"><i class="fas fa-sitemap text-primary"></i> Product Departments</a></li>
                        <li><a href="{{ route('recipes.index') }}"><i class="fas fa-blender text-warning"></i> Recipes</a></li>
                        <li><a href="{{ route('Category.home') }}"><i class="fas fa-tags text-info"></i> Food Categories</a></li>
                        @can('discount.products.view')
                        <li><a href="{{ route('discount.index') }}"><i class="fas fa-percent text-warning"></i> Discount Deals</a></li>
                        @endcan
                        <li><a href="{{ route('product_deals.index') }}"><i class="fas fa-box-open text-danger"></i> Product Deals</a></li>
                    </ul>
                </li>
                {{-- Inventory / Shop Stock, Warehouse & Purchases (accordion) --}}
                @canany(['products.view', 'products.edit', 'purchases.view', 'purchases.create', 'warehouse.view', 'warehouse.stock.view', 'stock.transfer.view', 'stock.adjust.view'])
                <li class="m-nav-item m-nav-group">
                    <div class="m-nav-group-header {{ $restStockActive ? 'active' : '' }}" data-target="#mSubRestStock">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-boxes m-nav-icon text-success"></i>
                            <span class="m-nav-text">Inventory</span>
                        </div>
                        <i class="fas fa-chevron-right m-chevron {{ $restStockActive ? 'rotate' : '' }}"></i>
                    </div>
                    <ul class="m-submenu collapse {{ $restStockActive ? 'show' : '' }}" id="mSubRestStock">
                        @can('purchases.create')
                        <li><a href="{{ route('add_purchase') }}"><i class="fas fa-cart-plus text-success"></i> Create Purchase</a></li>
                        <li><a href="{{ route('purchase.quick_create') }}"><i class="fas fa-bolt text-warning"></i> Quick Purchase</a></li>
                        @endcan
                        @can('purchases.view')
                        <li><a href="{{ route('Purchase.home') }}"><i class="fas fa-shopping-bag text-primary"></i> All Purchases</a></li>
                        <li><a href="{{ route('purchase.return.index') }}"><i class="fas fa-undo-alt text-danger"></i> Purchase Returns</a></li>
                        @endcan
                        @can('warehouse.view')
                        <li><a href="{{ url('warehouse') }}"><i class="fas fa-warehouse text-secondary"></i> Warehouses</a></li>
                        @endcan
                        @can('warehouse.stock.view')
                        <li><a href="{{ url('warehouse_stocks') }}"><i class="fas fa-cubes text-primary"></i> Warehouse Stock</a></li>
                        @endcan
                        @can('stock.transfer.view')
                        <li><a href="{{ url('stock_transfers') }}"><i class="fas fa-exchange-alt text-info"></i> Warehouse Transfers</a></li>
                        @endcan
                        @canany(['stock.adjust.view', 'stock.adjust.create'])
                        <li><a href="{{ route('stock_adjustments.index') }}"><i class="fas fa-sliders-h text-warning"></i> Warehouse Adjustments</a></li>
                        @endcanany
                        <li><a href="{{ route('stock_in.index') }}"><i class="fas fa-boxes text-success"></i> Stock In (No Purchase)</a></li>
                        <li><a href="{{ route('stock_in.history') }}"><i class="fas fa-history text-primary"></i> Stock Movement History</a></li>
                        @can('inventory.onhand.view')
                        <li><a href="{{ route('reports.onhand') }}"><i class="fas fa-warehouse text-info"></i> Inventory On-Hand</a></li>
                        @endcan
                        @can('item.stock.report.view')
                        <li><a href="{{ route('report.item_stock') }}"><i class="fas fa-boxes-stacked text-primary"></i> Item Stock &amp; Ledger</a></li>
                        @endcan
                    </ul>
                </li>
                @endcanany
                {{-- Orders & Reports (accordion) --}}
                <li class="m-nav-item m-nav-group">
                    <div class="m-nav-group-header {{ $restOrdersActive ? 'active' : '' }}" data-target="#mSubRestOrders">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-receipt m-nav-icon text-warning"></i>
                            <span class="m-nav-text">Orders &amp; Reports</span>
                        </div>
                        <i class="fas fa-chevron-right m-chevron {{ $restOrdersActive ? 'rotate' : '' }}"></i>
                    </div>
                    <ul class="m-submenu collapse {{ $restOrdersActive ? 'show' : '' }}" id="mSubRestOrders">
                        <li><a href="{{ url('sale') }}"><i class="fas fa-receipt text-warning"></i> Sales / Orders History</a></li>
                        <li><a href="{{ route('report.sale') }}"><i class="fas fa-chart-line text-info"></i> Sale Report &amp; Analytics</a></li>
                        @can('sale.report.view')
                        <li><a href="{{ route('report.sale_calendar') }}"><i class="fas fa-calendar-alt text-success"></i> Sale Calendar Report</a></li>
                        <li><a href="{{ route('report.product_sale_customer_wise') }}"><i class="fas fa-box-open text-primary"></i> Product Sale Report</a></li>
                        @endcan
                        @can('customer.ledger.view')
                        <li><a href="{{ route('report.customer.ledger') }}"><i class="fas fa-book text-primary"></i> Customer Ledger Report</a></li>
                        @endcan
                        @canany(['sale.report.view', 'products.view', 'item.stock.report.view'])
                        <li><a href="{{ route('restaurant.reports.index') }}"><i class="fas fa-chart-pie text-danger"></i> Reports Center (All Reports)</a></li>
                        @endcanany
                    </ul>
                </li>

{{-- Operations (accordion) --}}
                <li class="m-nav-item m-nav-group">
                    <div class="m-nav-group-header {{ $restOpsActive ? 'active' : '' }}" data-target="#mSubRestOps">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-sliders-h m-nav-icon text-danger"></i>
                            <span class="m-nav-text">Operations</span>
                        </div>
                        <i class="fas fa-chevron-right m-chevron {{ $restOpsActive ? 'rotate' : '' }}"></i>
                    </div>
                    <ul class="m-submenu collapse {{ $restOpsActive ? 'show' : '' }}" id="mSubRestOps">
                        <li><a href="{{ route('restaurant.waiters.index') }}"><i class="fas fa-user-tie text-primary"></i> Waiters</a></li>
                        <li><a href="{{ route('restaurant.deals.index') }}"><i class="fas fa-tags text-danger"></i> Order Deals</a></li>
                        <li><a href="{{ route('restaurant.stock_waste.index') }}"><i class="fas fa-trash text-danger"></i> Waste / Damage Entry</a></li>
                        <li><a href="{{ route('restaurant.stock_adjustment.index') }}"><i class="fas fa-sliders text-warning"></i> Stock Adjustment</a></li>
                        <li><a href="{{ route('restaurant.stock_transfers.index') }}"><i class="fas fa-right-left text-info"></i> Stock Transfer</a></li>
                        <li><a href="{{ route('restaurant.till.index') }}"><i class="fas fa-cash-register text-success"></i> Cash Float &amp; Till</a></li>
                        <li><a href="{{ route('restaurant.clocking.index') }}"><i class="fas fa-clock text-primary"></i> Employee Clocking</a></li>
                        <li><a href="{{ route('restaurant.shifts.index') }}"><i class="fas fa-business-time text-info"></i> Staff Shifts</a></li>
                    </ul>
                </li>

                                {{-- Customers & Suppliers (accordion) --}}
                @canany(['customers.view', 'vendors.view'])
                <li class="m-nav-item m-nav-group">
                    <div class="m-nav-group-header {{ $restCustomersActive ? 'active' : '' }}" data-target="#mSubRestCustomers">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-users m-nav-icon text-primary"></i>
                            <span class="m-nav-text">Customers &amp; Suppliers</span>
                        </div>
                        <i class="fas fa-chevron-right m-chevron {{ $restCustomersActive ? 'rotate' : '' }}"></i>
                    </div>
                    <ul class="m-submenu collapse {{ $restCustomersActive ? 'show' : '' }}" id="mSubRestCustomers">
                        @can('customers.view')
                        <li><a href="{{ route('customers.index') }}"><i class="fas fa-user-friends text-primary"></i> Customers List</a></li>
                        @endcan
                        @can('customers.create')
                        <li><a href="{{ route('customers.create') }}"><i class="fas fa-user-plus text-success"></i> Add New Customer</a></li>
                        @endcan
                        @can('customer.ledger.view')
                        <li><a href="{{ route('report.customer.ledger') }}"><i class="fas fa-book text-info"></i> Customer Ledger</a></li>
                        @endcan
                        @canany(['customer.payments.view', 'customers.view'])
                        <li><a href="{{ route('customer.payments') }}"><i class="fas fa-money-bill-wave text-warning"></i> Customer Payments</a></li>
                        @endcanany
                        @can('vendors.view')
                        <li><a href="{{ route('vendors.index') }}"><i class="fas fa-truck text-warning"></i> Suppliers / Vendors</a></li>
                        @endcan
                        @canany(['vendor.payments.view', 'vendors.view'])
                        <li><a href="{{ route('vendor.payments') }}"><i class="fas fa-hand-holding-usd text-success"></i> Vendor Payments</a></li>
                        @endcanany
                        @can('vendor.ledger.view')
                        <li><a href="{{ route('report.vendor.ledger') }}"><i class="fas fa-file-invoice text-info"></i> Vendor Ledger Report</a></li>
                        @endcan
                    </ul>
                </li>
                @endcanany

                {{-- Finance (accordion) --}}
                <li class="m-nav-item m-nav-group">
                    <div class="m-nav-group-header {{ $restFinanceActive ? 'active' : '' }}" data-target="#mSubRestFinance">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-wallet m-nav-icon text-danger"></i>
                            <span class="m-nav-text">Finance</span>
                        </div>
                        <i class="fas fa-chevron-right m-chevron {{ $restFinanceActive ? 'rotate' : '' }}"></i>
                    </div>
                    <ul class="m-submenu collapse {{ $restFinanceActive ? 'show' : '' }}" id="mSubRestFinance">
                        <li><a href="{{ route('all_expense_vochers') }}"><i class="fas fa-file-invoice-dollar text-danger"></i> Expense Vouchers</a></li>
                        <li><a href="{{ route('pay_outs.index') }}"><i class="fas fa-money-bill-wave text-warning"></i> Pay Out</a></li>
                        <li><a href="{{ route('view_all') }}"><i class="fas fa-university text-primary"></i> Accounts / Ledger</a></li>
                    </ul>
                </li>
                @canany(['settings.view', 'settings.read', 'settings.edit', 'settings.update', 'users.view', 'roles.view', 'permissions.view'])
                <li class="m-nav-item m-nav-group">
                    <div class="m-nav-group-header" data-target="#mSubSettingsStaff">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-user-cog m-nav-icon text-secondary"></i>
                            <span class="m-nav-text">Settings &amp; Roles</span>
                        </div>
                        <i class="fas fa-chevron-right m-chevron"></i>
                    </div>
                    <ul class="m-submenu collapse" id="mSubSettingsStaff">
                        @canany(['settings.view', 'settings.read', 'settings.edit', 'settings.update'])
                        <li><a href="{{ route('settings.index') }}"><i class="fas fa-sliders-h text-secondary"></i> POS Settings</a></li>
                        @endcanany
                        @can('users.view')
                        <li><a href="{{ route('users.index') }}"><i class="fas fa-users text-primary"></i> Users</a></li>
                        @endcan
                        @can('roles.view')
                        <li><a href="{{ route('roles.index') }}"><i class="fas fa-user-lock text-success"></i> Roles</a></li>
                        @endcan
                        @can('permissions.view')
                        <li><a href="{{ route('permissions.index') }}"><i class="fas fa-key text-warning"></i> Permissions</a></li>
                        @endcan
                    </ul>
                </li>
                @endcanany
            @else
            {{-- Dashboard --}}
            @canany(['dashboard.view', 'home.view'])
                <li class="m-nav-item">
                    <a href="{{ url('/home') }}" class="m-nav-link {{ request()->is('home') ? 'active' : '' }}">
                        <i class="fas fa-home m-nav-icon"></i>
                        <span class="m-nav-text">Dashboard</span>
                    </a>
                </li>
            @endcanany

            {{-- Products & Categories --}}
            @canany(['products.view', 'discount.products.view', 'categories.view', 'subcategories.view', 'brands.view', 'units.view'])
                <li class="m-nav-item m-nav-group">
                    <div class="m-nav-group-header" data-target="#mSubProducts">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-boxes m-nav-icon"></i>
                            <span class="m-nav-text">Products &amp; Catalog</span>
                        </div>
                        <i class="fas fa-chevron-right m-chevron"></i>
                    </div>
                    <ul class="m-submenu collapse" id="mSubProducts">
                        @can('products.view')
                            <li><a href="{{ url('product-catalog') }}" class="{{ request()->is('product-catalog*') ? 'active' : '' }}"><i class="fas fa-box"></i> Products Catalog</a></li>
                        @endcan
                        @can('discount.products.view')
                            <li><a href="{{ route('discount.index') }}"><i class="fas fa-tags"></i> Discount Products</a></li>
                        @endcan
                        @can('categories.view')
                            <li><a href="{{ route('Category.home') }}"><i class="fas fa-list"></i> Categories</a></li>
                        @endcan
                        @can('subcategories.view')
                            <li><a href="{{ route('subcategory.home') }}"><i class="fas fa-th-list"></i> Sub Categories</a></li>
                        @endcan
                        @can('brands.view')
                            <li><a href="{{ route('Brand.home') }}"><i class="fas fa-trademark"></i> Brands</a></li>
                        @endcan
                        @can('units.view')
                            <li><a href="{{ route('Unit.home') }}"><i class="fas fa-balance-scale"></i> Units</a></li>
                        @endcan
                    </ul>
                </li>
            @endcanany

            {{-- Purchase & Inventory --}}
            @canany(['vendors.view', 'purchases.view', 'purchase_pos.create', 'warehouse.view', 'warehouse.stock.view', 'stock.transfer.view', 'stock.adjust.view'])
                <li class="m-nav-item m-nav-group">
                    <div class="m-nav-group-header" data-target="#mSubPurchases">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-truck-ramp-box m-nav-icon"></i>
                            <span class="m-nav-text">Purchases &amp; Inventory</span>
                        </div>
                        <i class="fas fa-chevron-right m-chevron"></i>
                    </div>
                    <ul class="m-submenu collapse" id="mSubPurchases">
                        @can('vendors.view')
                            <li><a href="{{ url('vendor') }}"><i class="fas fa-truck"></i> Vendors</a></li>
                        @endcan
                        @canany(['vendor.payments.view', 'vendors.view'])
                            <li><a href="{{ route('vendor.payments') }}"><i class="fas fa-hand-holding-usd"></i> Vendor Payments</a></li>
                        @endcanany
                        @can('purchases.view')
                            <li><a href="{{ route('Purchase.home') }}"><i class="fas fa-shopping-cart"></i> Purchases</a></li>
                        @endcan
                        @can('purchase_pos.create')
                            <li><a href="{{ route('purchase-pos.index') }}"><i class="fas fa-cash-register"></i> Purchase POS</a></li>
                        @endcan
                        @can('warehouse.view')
                            <li><a href="{{ url('warehouse') }}"><i class="fas fa-warehouse"></i> Warehouse</a></li>
                        @endcan
                        @can('warehouse.stock.view')
                            <li><a href="{{ url('warehouse_stocks') }}"><i class="fas fa-boxes"></i> Warehouse Stock</a></li>
                        @endcan
                        @can('stock.transfer.view')
                            <li><a href="{{ url('stock_transfers') }}"><i class="fas fa-exchange-alt"></i> Stock Transfers</a></li>
                        @endcan
                        @canany(['stock.adjust.view', 'stock.adjust.create'])
                            <li><a href="{{ route('stock_adjustments.index') }}"><i class="fas fa-sliders-h"></i> Stock Adjustments</a></li>
                        @endcanany
                    </ul>
                </li>
            @endcanany

            {{-- Sales & Customers --}}
            @canany(['sales.view', 'sales.view_own', 'sales.create', 'customers.view', 'zones.view', 'sales.officers.view', 'receipts.voucher.view'])
                <li class="m-nav-item m-nav-group">
                    <div class="m-nav-group-header" data-target="#mSubSales">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-cash-register m-nav-icon"></i>
                            <span class="m-nav-text">Sales &amp; Customers</span>
                        </div>
                        <i class="fas fa-chevron-right m-chevron"></i>
                    </div>
                    <ul class="m-submenu collapse" id="mSubSales">
                        @canany(['sales.view', 'sales.view_own'])
                            <li><a href="{{ url('sale') }}"><i class="fas fa-receipt"></i> Sales Invoices</a></li>
                        @endcanany
                        @can('sales.create')
                            <li><a href="{{ route('pos.index') }}"><i class="fas fa-calculator"></i> POS Terminal</a></li>
                            <li><a href="{{ route('restaurant.pos') }}"><i class="fas fa-utensils text-warning"></i> Restaurant POS</a></li>
                        @endcan
                        @if(!empty($is_restaurant_branch) || !empty($is_all_branches))
                            @can('restaurant.tables.view')
                                <li><a href="{{ route('restaurant.tables.index') }}"><i class="fas fa-chair"></i> Restaurant Tables</a></li>
                            @endcan
                            @can('restaurant.deliveries.view')
                                <li><a href="{{ route('restaurant.deliveries.index') }}"><i class="fas fa-shipping-fast"></i> Deliveries &amp; Dispatch</a></li>
                            @endcan
                            @can('restaurant.riders.view')
                                <li><a href="{{ route('restaurant.riders.index') }}"><i class="fas fa-motorcycle"></i> Riders Management</a></li>
                            @endcan
                        @endif
                        @can('customers.view')
                            <li><a href="{{ url('customers') }}"><i class="fas fa-user-friends"></i> Customers</a></li>
                        @endcan
                        @canany(['customer.payments.view', 'customers.view'])
                            <li><a href="{{ route('customer.payments') }}"><i class="fas fa-money-bill-wave"></i> Customer Payments</a></li>
                        @endcanany
                        @can('zones.view')
                            <li><a href="{{ url('zone') }}"><i class="fas fa-map-marker-alt"></i> Zones</a></li>
                        @endcan
                        @can('sales.officers.view')
                            <li><a href="{{ url('sales-officers') }}"><i class="fas fa-user-tie"></i> Sales Officers</a></li>
                        @endcan
                        @can('receipts.voucher.view')
                            <li><a href="{{ route('all_recepit_vochers') }}"><i class="fas fa-file-invoice-dollar"></i> Receipt Vouchers</a></li>
                        @endcan
                    </ul>
                </li>
            @endcanany

            {{-- Cashbook / Checkbook (separate group, mirrors desktop nav) --}}
            @can('checkbook.view')
                @php
                    $isCashbookActive = request()->is('checkbook*');
                @endphp
                <li class="m-nav-item m-nav-group">
                    <div class="m-nav-group-header {{ $isCashbookActive ? 'active' : '' }}" data-target="#mSubCashbook">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-money-bill-trend-up m-nav-icon text-success"></i>
                            <span class="m-nav-text">Cashbook</span>
                        </div>
                        <i class="fas fa-chevron-right m-chevron {{ $isCashbookActive ? 'rotate' : '' }}"></i>
                    </div>
                    <ul class="m-submenu collapse {{ $isCashbookActive ? 'show' : '' }}" id="mSubCashbook">
                        <li><a href="{{ route('checkbook.index') }}"><i class="fas fa-lock"></i> Day Closings</a></li>
                        <li><a href="{{ route('checkbook.transactions') }}"><i class="fas fa-history"></i> Cashbook History</a></li>
                    </ul>
                </li>
            @endcan

            {{-- Accounts & Vouchers (Always Highlighted & Easy to Find) --}}
            @canany(['chart.of.accounts.view', 'expense.voucher.view', 'receipts.voucher.view', 'journal.voucher.view', 'payment.voucher.view', 'income.voucher.view'])
                @php
                    $isAccountsActive = request()->is('view_all*') || request()->is('accounts*') || request()->is('*voucher*');
                @endphp
                <li class="m-nav-item m-nav-group">
                    <div class="m-nav-group-header {{ $isAccountsActive ? 'active' : '' }}" data-target="#mSubAccounts">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-wallet m-nav-icon text-indigo" style="color: #818cf8 !important;"></i>
                            <span class="m-nav-text font-weight-bold">Accounts &amp; Finance</span>
                        </div>
                        <i class="fas fa-chevron-right m-chevron {{ $isAccountsActive ? 'rotate' : '' }}"></i>
                    </div>
                    <ul class="m-submenu collapse {{ $isAccountsActive ? 'show' : '' }}" id="mSubAccounts">
                        @can('chart.of.accounts.view')
                            <li class="highlight-item">
                                <a href="{{ route('view_all') }}" class="{{ request()->is('view_all*') ? 'active font-weight-bold' : '' }}">
                                    <i class="fas fa-star text-warning"></i>
                                    <span>Chart Of Accounts</span>
                                    <span class="badge badge-primary ml-auto py-0 px-1" style="font-size: 8px;">VIP</span>
                                </a>
                            </li>
                        @endcan
                        @can('expense.voucher.view')
                            <li><a href="{{ route('all_expense_vochers') }}"><i class="fas fa-file-invoice"></i> Expense Voucher</a></li>
                            <li><a href="{{ route('expense_categories.index') }}"><i class="fas fa-list-check"></i> Expense Categories</a></li>
                        @endcan
                        @can('receipts.voucher.view')
                            <li><a href="{{ route('all_recepit_vochers') }}"><i class="fas fa-receipt"></i> Receipts Voucher</a></li>
                        @endcan
                        @can('journal.voucher.view')
                            <li><a href="{{ route('vouchers.index', 'journal voucher') }}"><i class="fas fa-book"></i> Journal Voucher</a></li>
                        @endcan
                        @can('payment.voucher.view')
                            <li><a href="{{ route('all_Payment_vochers') }}"><i class="fas fa-money-check"></i> Payment Voucher</a></li>
                        @endcan
                        @can('income.voucher.view')
                            <li><a href="{{ route('vouchers.index', 'income voucher') }}"><i class="fas fa-hand-holding-usd"></i> Income Voucher</a></li>
                        @endcan
                    </ul>
                </li>
            @endcanany

            {{-- Reports --}}
            @canany(['item.stock.report.view', 'purchase.report.view', 'sale.report.view', 'customer.ledger.view', 'vendor.ledger.view', 'inventory.onhand.view', 'profit.loss.report.view', 'recovery.report.view', 'payable.report.view', 'parties.balance.report.view', 'aging.report.view', 'balance.sheet.report.view', 'executive.report.view'])
                <li class="m-nav-item m-nav-group">
                    <div class="m-nav-group-header" data-target="#mSubReports">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-chart-line m-nav-icon"></i>
                            <span class="m-nav-text">Financial Reports</span>
                        </div>
                        <i class="fas fa-chevron-right m-chevron"></i>
                    </div>
                    <ul class="m-submenu collapse" id="mSubReports">
                        @can('executive.report.view')
                            <li><a href="{{ route('report.executive') }}"><i class="fas fa-crown text-warning"></i> Executive Report</a></li>
                        @endcan
                        @can('item.stock.report.view')
                            <li><a href="{{ route('report.item_stock') }}"><i class="fas fa-boxes"></i> Item Stock Report</a></li>
                        @endcan
                        @can('purchase.report.view')
                            <li><a href="{{ route('report.purchase') }}"><i class="fas fa-shopping-cart"></i> Purchase Report</a></li>
                        @endcan
                        @can('sale.report.view')
                            <li><a href="{{ route('report.sale') }}"><i class="fas fa-receipt"></i> Sale Report</a></li>
                            <li><a href="{{ route('report.sale_calendar') }}"><i class="fas fa-calendar-alt"></i> Sale Calendar Report</a></li>
                            <li><a href="{{ route('report.product_sale_customer_wise') }}"><i class="fas fa-users-between-lines"></i> Product Sale (Customer)</a></li>
                        @endcan
                        @can('customer.ledger.view')
                            <li><a href="{{ route('report.customer.ledger') }}"><i class="fas fa-book-open"></i> Customer Ledger</a></li>
                        @endcan
                        @can('vendor.ledger.view')
                            <li><a href="{{ route('report.vendor.ledger') }}"><i class="fas fa-truck"></i> Vendor Ledger</a></li>
                        @endcan
                        @can('inventory.onhand.view')
                            <li><a href="{{ route('reports.onhand') }}"><i class="fas fa-warehouse"></i> Inventory On-Hand</a></li>
                        @endcan
                        @can('profit.loss.report.view')
                            <li><a href="{{ route('report.profit_loss') }}"><i class="fas fa-chart-pie"></i> Profit &amp; Loss</a></li>
                        @endcan
                        @can('recovery.report.view')
                            <li><a href="{{ route('report.recovery') }}"><i class="fas fa-file-invoice-dollar"></i> Recovery Report</a></li>
                        @endcan
                        @can('payable.report.view')
                            <li><a href="{{ route('report.payable') }}"><i class="fas fa-money-bill-wave"></i> Payable Report</a></li>
                        @endcan
                        @can('parties.balance.report.view')
                            <li><a href="{{ route('report.parties_balance') }}"><i class="fas fa-users"></i> Parties Balances</a></li>
                        @endcan
                        @can('aging.report.view')
                            <li><a href="{{ route('report.aging') }}"><i class="fas fa-hourglass-half"></i> Aging Report</a></li>
                        @endcan
                        @can('balance.sheet.report.view')
                            <li><a href="{{ route('report.balance_sheet') }}"><i class="fas fa-scale-balanced"></i> Balance Sheet</a></li>
                        @endcan
                    </ul>
                </li>
            @endcanany

            {{-- HR Management (mirrors desktop nav, gated by feature flag) --}}
            @if (config('features.hr_management'))
                @php
                    $isHrActive = request()->is('hr*');
                @endphp
                @canany(['hr.departments.view', 'hr.designations.view', 'hr.employees.view',
                    'hr.attendance.view', 'hr.payroll.view', 'hr.leaves.view', 'hr.salary.structure.view',
                    'hr.shifts.view', 'hr.holidays.view', 'hr.loans.view', 'hr.biometric.devices.view'])
                <li class="m-nav-item m-nav-group">
                    <div class="m-nav-group-header {{ $isHrActive ? 'active' : '' }}" data-target="#mSubHr">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-users-cog m-nav-icon text-info"></i>
                            <span class="m-nav-text">HR Management</span>
                        </div>
                        <i class="fas fa-chevron-right m-chevron {{ $isHrActive ? 'rotate' : '' }}"></i>
                    </div>
                    <ul class="m-submenu collapse {{ $isHrActive ? 'show' : '' }}" id="mSubHr">
                        @can('hr.departments.view')
                            <li><a href="{{ route('hr.departments.index') }}"><i class="fas fa-building"></i> Departments</a></li>
                        @endcan
                        @can('hr.designations.view')
                            <li><a href="{{ route('hr.designations.index') }}"><i class="fas fa-id-badge"></i> Designations</a></li>
                        @endcan
                        @can('hr.employees.view')
                            <li><a href="{{ route('hr.employees.index') }}"><i class="fas fa-user-tie"></i> Employees</a></li>
                        @endcan
                        @can('hr.attendance.view')
                            <li><a href="{{ route('hr.attendance.index') }}"><i class="fas fa-clock"></i> Attendance</a></li>
                        @endcan
                        @can('hr.payroll.view')
                            <li><a href="{{ route('hr.payroll.index') }}"><i class="fas fa-money-check-alt"></i> Payroll</a></li>
                        @endcan
                        @can('hr.leaves.view')
                            <li><a href="{{ route('hr.leaves.index') }}"><i class="fas fa-calendar-minus"></i> Leaves</a></li>
                        @endcan
                        @can('hr.salary.structure.view')
                            <li><a href="{{ route('hr.salary-structure.index') }}"><i class="fas fa-coins"></i> Salary Structure</a></li>
                        @endcan
                        @can('hr.shifts.view')
                            <li><a href="{{ route('hr.shifts.index') }}"><i class="fas fa-clock"></i> Shifts</a></li>
                        @endcan
                        @can('hr.holidays.view')
                            <li><a href="{{ route('hr.holidays.index') }}"><i class="fas fa-calendar-alt"></i> Holidays</a></li>
                        @endcan
                        @can('hr.loans.view')
                            <li><a href="{{ route('hr.loans.index') }}"><i class="fas fa-hand-holding-dollar"></i> Loans</a></li>
                        @endcan
                        @can('hr.biometric.devices.view')
                            <li><a href="{{ route('hr.biometric-devices.index') }}"><i class="fas fa-fingerprint"></i> Biometric Devices</a></li>
                        @endcan
                    </ul>
                </li>
                @endcanany
            @endif

            {{-- User Management --}}
            @canany(['users.view', 'roles.view', 'permissions.view', 'branches.view'])
                <li class="m-nav-item m-nav-group">
                    <div class="m-nav-group-header" data-target="#mSubUsers">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-user-shield m-nav-icon"></i>
                            <span class="m-nav-text">User Management</span>
                        </div>
                        <i class="fas fa-chevron-right m-chevron"></i>
                    </div>
                    <ul class="m-submenu collapse" id="mSubUsers">
                        @can('users.view')
                            <li><a href="{{ route('users.index') }}"><i class="fas fa-users"></i> Users</a></li>
                        @endcan
                        @can('roles.view')
                            <li><a href="{{ route('roles.index') }}"><i class="fas fa-user-tag"></i> Roles</a></li>
                        @endcan
                        @can('permissions.view')
                            <li><a href="{{ route('permissions.index') }}"><i class="fas fa-key"></i> Permissions</a></li>
                        @endcan
                        
                    </ul>
                </li>
            @endcanany

            @endif

        </ul>
    </div>

    {{-- Drawer Footer --}}
    <div class="m-drawer-footer" style="padding-bottom: calc(12px + env(safe-area-inset-bottom, 0px));">
        @canany(['settings.view', 'settings.read'])
            <a href="{{ route('settings.index') }}" class="btn btn-outline-secondary btn-sm flex-fill d-flex align-items-center justify-content-center text-white" style="border-color: rgba(255,255,255,0.2); font-size: 12px; gap: 6px;">
                <i class="fas fa-cog"></i> Settings
            </a>
        @endcanany
        <form method="POST" action="{{ route('logout') }}" class="flex-fill m-0">
            @csrf
            <button type="submit" class="btn btn-danger btn-sm w-100 d-flex align-items-center justify-content-center font-weight-bold" style="font-size: 12px; gap: 6px;">
                <i class="fas fa-power-off"></i> Logout
            </button>
        </form>
    </div>
</aside>
