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
            $dynCompName = \App\Models\Setting::get('company_name', 'Gupshup Restaurant');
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
                @canany(['restaurant.pos.view', 'sales.create'])
                <li class="m-nav-item">
                    <a href="{{ route('restaurant.pos') }}" class="m-nav-link {{ request()->is('restaurant/pos*') || request()->is('pos*') ? 'active' : '' }}">
                        <i class="fas fa-cash-register m-nav-icon text-warning"></i>
                        <span class="m-nav-text font-weight-bold">Restaurant POS</span>
                    </a>
                </li>
                @endcanany
                @canany(['restaurant.pos.running_orders', 'restaurant.pos.view', 'sales.view'])
                <li class="m-nav-item">
                    <a href="{{ route('restaurant.running_orders') }}" class="m-nav-link {{ request()->is('restaurant/running-orders*') ? 'active' : '' }}">
                        <i class="fas fa-clock m-nav-icon text-danger"></i>
                        <span class="m-nav-text font-weight-bold">Running Orders</span>
                    </a>
                </li>
                @endcanany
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
                @canany(['products.view', 'product.departments.view', 'recipes.view', 'categories.view', 'discount.products.view', 'product.deals.view'])
                <li class="m-nav-item m-nav-group">
                    <div class="m-nav-group-header {{ $restMenuActive ? 'active' : '' }}" data-target="#mSubRestMenu">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-utensils m-nav-icon text-success"></i>
                            <span class="m-nav-text">Menu &amp; Catalog</span>
                        </div>
                        <i class="fas fa-chevron-right m-chevron {{ $restMenuActive ? 'rotate' : '' }}"></i>
                    </div>
                    <ul class="m-submenu collapse {{ $restMenuActive ? 'show' : '' }}" id="mSubRestMenu">
                        @can('products.view')
                        <li><a href="{{ url('product-catalog') }}"><i class="fas fa-boxes text-success"></i> Products / Menu Items</a></li>
                        @endcan
                        @can('product.departments.view')
                        <li><a href="{{ route('departments.index') }}"><i class="fas fa-sitemap text-primary"></i> Product Departments</a></li>
                        @endcan
                        @can('recipes.view')
                        <li><a href="{{ route('recipes.index') }}"><i class="fas fa-blender text-warning"></i> Recipes</a></li>
                        @endcan
                        @can('categories.view')
                        <li><a href="{{ route('Category.home') }}"><i class="fas fa-tags text-info"></i> Food Categories</a></li>
                        @endcan
                        @can('discount.products.view')
                        <li><a href="{{ route('discount.index') }}"><i class="fas fa-percent text-warning"></i> Discount Deals</a></li>
                        @endcan
                        @can('product.deals.view')
                        <li><a href="{{ route('product_deals.index') }}"><i class="fas fa-box-open text-danger"></i> Product Deals</a></li>
                        @endcan
                    </ul>
                </li>
                @endcanany
                {{-- Inventory / Shop Stock, Warehouse & Purchases (accordion) --}}
                @canany(['purchases.view', 'purchases.create', 'purchase.returns.view', 'warehouse.view', 'warehouse.stock.view', 'stock.transfer.view', 'stock.adjust.view', 'stock.adjust.create', 'stock.in.view', 'stock.in.create', 'inventory.onhand.view', 'item.stock.report.view'])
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
                        @endcan
                        @canany(['purchase.returns.view', 'purchases.view'])
                        <li><a href="{{ route('purchase.return.index') }}"><i class="fas fa-undo-alt text-danger"></i> Purchase Returns</a></li>
                        @endcanany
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
                        @canany(['stock.in.view', 'stock.in.create'])
                        <li><a href="{{ route('stock_in.index') }}"><i class="fas fa-boxes text-success"></i> Stock In (No Purchase)</a></li>
                        @endcanany
                        @can('stock.in.view')
                        <li><a href="{{ route('stock_in.history') }}"><i class="fas fa-history text-primary"></i> Stock Movement History</a></li>
                        @endcan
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
                @canany(['sales.view', 'sales.view_own', 'sale.report.view', 'customer.ledger.view', 'restaurant.reports.view', 'item.stock.report.view'])
                <li class="m-nav-item m-nav-group">
                    <div class="m-nav-group-header {{ $restOrdersActive ? 'active' : '' }}" data-target="#mSubRestOrders">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-receipt m-nav-icon text-warning"></i>
                            <span class="m-nav-text">Orders &amp; Reports</span>
                        </div>
                        <i class="fas fa-chevron-right m-chevron {{ $restOrdersActive ? 'rotate' : '' }}"></i>
                    </div>
                    <ul class="m-submenu collapse {{ $restOrdersActive ? 'show' : '' }}" id="mSubRestOrders">
                        @canany(['sales.view', 'sales.view_own'])
                        <li><a href="{{ url('sale') }}"><i class="fas fa-receipt text-warning"></i> Sales / Orders History</a></li>
                        @endcanany
                        @can('sale.report.view')
                        <li><a href="{{ route('report.sale') }}"><i class="fas fa-chart-line text-info"></i> Sale Report &amp; Analytics</a></li>
                        <li><a href="{{ route('report.sale_calendar') }}"><i class="fas fa-calendar-alt text-success"></i> Sale Calendar Report</a></li>
                        <li><a href="{{ route('report.product_sale_customer_wise') }}"><i class="fas fa-box-open text-primary"></i> Product Sale Report</a></li>
                        @endcan
                        @can('customer.ledger.view')
                        <li><a href="{{ route('report.customer.ledger') }}"><i class="fas fa-book text-primary"></i> Customer Ledger Report</a></li>
                        @endcan
                        @canany(['restaurant.reports.view', 'sale.report.view', 'item.stock.report.view'])
                        <li><a href="{{ route('restaurant.reports.index') }}"><i class="fas fa-chart-pie text-danger"></i> Reports Center (All Reports)</a></li>
                        @endcanany
                    </ul>
                </li>
                @endcanany

                {{-- Operations (accordion) --}}
                @canany(['restaurant.waiters.view', 'restaurant.deals.view', 'restaurant.waste.view', 'stock.adjust.view', 'stock.transfer.view', 'restaurant.till.view', 'restaurant.clocking.view', 'restaurant.shifts.view'])
                <li class="m-nav-item m-nav-group">
                    <div class="m-nav-group-header {{ $restOpsActive ? 'active' : '' }}" data-target="#mSubRestOps">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-sliders-h m-nav-icon text-danger"></i>
                            <span class="m-nav-text">Operations</span>
                        </div>
                        <i class="fas fa-chevron-right m-chevron {{ $restOpsActive ? 'rotate' : '' }}"></i>
                    </div>
                    <ul class="m-submenu collapse {{ $restOpsActive ? 'show' : '' }}" id="mSubRestOps">
                        @can('restaurant.waiters.view')
                        <li><a href="{{ route('restaurant.waiters.index') }}"><i class="fas fa-user-tie text-primary"></i> Waiters</a></li>
                        @endcan
                        @can('restaurant.deals.view')
                        <li><a href="{{ route('restaurant.deals.index') }}"><i class="fas fa-tags text-danger"></i> Order Deals</a></li>
                        @endcan
                        @can('restaurant.waste.view')
                        <li><a href="{{ route('restaurant.stock_waste.index') }}"><i class="fas fa-trash text-danger"></i> Waste / Damage Entry</a></li>
                        @endcan
                        @can('stock.adjust.view')
                        <li><a href="{{ route('restaurant.stock_adjustment.index') }}"><i class="fas fa-sliders text-warning"></i> Stock Adjustment</a></li>
                        @endcan
                        @can('stock.transfer.view')
                        <li><a href="{{ route('restaurant.stock_transfers.index') }}"><i class="fas fa-right-left text-info"></i> Stock Transfer</a></li>
                        @endcan
                        @can('restaurant.till.view')
                        <li><a href="{{ route('restaurant.till.index') }}"><i class="fas fa-cash-register text-success"></i> Cash Float &amp; Till</a></li>
                        @endcan
                        @can('restaurant.clocking.view')
                        <li><a href="{{ route('restaurant.clocking.index') }}"><i class="fas fa-clock text-primary"></i> Employee Clocking</a></li>
                        @endcan
                        @can('restaurant.shifts.view')
                        <li><a href="{{ route('restaurant.shifts.index') }}"><i class="fas fa-business-time text-info"></i> Staff Shifts</a></li>
                        @endcan
                    </ul>
                </li>
                @endcanany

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
                @canany(['expense.voucher.view', 'pay_outs.view', 'pay_ins.view', 'chart.of.accounts.view'])
                <li class="m-nav-item m-nav-group">
                    <div class="m-nav-group-header {{ $restFinanceActive ? 'active' : '' }}" data-target="#mSubRestFinance">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-wallet m-nav-icon text-danger"></i>
                            <span class="m-nav-text">Finance</span>
                        </div>
                        <i class="fas fa-chevron-right m-chevron {{ $restFinanceActive ? 'rotate' : '' }}"></i>
                    </div>
                    <ul class="m-submenu collapse {{ $restFinanceActive ? 'show' : '' }}" id="mSubRestFinance">
                        @can('expense.voucher.view')
                        <li><a href="{{ route('all_expense_vochers') }}"><i class="fas fa-file-invoice-dollar text-danger"></i> Expense Vouchers</a></li>
                        @endcan
                        @can('pay_outs.view')
                        <li><a href="{{ route('pay_outs.index') }}"><i class="fas fa-money-bill-wave text-warning"></i> Pay Out</a></li>
                        @endcan
                        @can('pay_ins.view')
                        <li><a href="{{ route('pay_ins.index') }}"><i class="fas fa-hand-holding-usd text-success"></i> Receive Payment</a></li>
                        @endcan
                        @can('chart.of.accounts.view')
                        <li><a href="{{ route('view_all') }}"><i class="fas fa-university text-primary"></i> Accounts / Ledger</a></li>
                        @endcan
                    </ul>
                </li>
                @endcanany
                @canany(['settings.view', 'settings.read', 'settings.edit', 'settings.update', 'software.update.view', 'users.view', 'roles.view', 'permissions.view'])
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
                        @canany(['software.update.view', 'settings.view', 'settings.read'])
                        <li><a href="{{ route('software.update') }}"><i class="fas fa-cloud-download-alt text-primary"></i> Software Update</a></li>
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
