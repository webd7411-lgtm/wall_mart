@extends('admin_panel.layout.app')
@section('content')
    <style>
        :root {
            --perm-primary: #4f46e5;
            --perm-primary-dark: #4338ca;
            --perm-bg: #f8fafc;
            --perm-card: #ffffff;
            --perm-border: #e2e8f0;
            --perm-text: #0f172a;
            --perm-muted: #64748b;
        }

        .perm-page-wrap {
            padding: 18px 20px 36px;
            background: var(--perm-bg);
            min-height: calc(100vh - 80px);
        }

        .perm-topbar {
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            color: #ffffff;
            border-radius: 14px;
            padding: 18px 22px;
            margin-bottom: 18px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            box-shadow: 0 6px 20px rgba(79, 70, 229, 0.22);
        }

        .perm-topbar-title {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .perm-topbar-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.18);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            flex-shrink: 0;
        }

        .perm-topbar h3 {
            margin: 0;
            font-size: 1.25rem;
            font-weight: 700;
            color: #ffffff;
        }

        .perm-topbar-sub {
            font-size: 0.84rem;
            color: rgba(255, 255, 255, 0.88);
            margin-top: 2px;
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
        }

        .perm-scope-pill {
            background: rgba(255, 255, 255, 0.2);
            color: #ffffff;
            padding: 2px 10px;
            border-radius: 999px;
            font-size: 0.74rem;
            font-weight: 600;
        }

        .perm-toolbar {
            background: var(--perm-card);
            border: 1px solid var(--perm-border);
            border-radius: 12px;
            padding: 14px 16px;
            margin-bottom: 18px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
            position: sticky;
            top: 10px;
            z-index: 20;
        }

        .perm-search-input-wrap {
            position: relative;
            flex: 1 1 260px;
            max-width: 380px;
        }

        .perm-search-input-wrap i {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--perm-muted);
        }

        .perm-search-input-wrap input {
            width: 100%;
            padding: 8px 12px 8px 36px;
            border: 1.5px solid var(--perm-border);
            border-radius: 9px;
            font-size: 0.88rem;
            outline: none;
            transition: border-color 0.15s;
        }

        .perm-search-input-wrap input:focus {
            border-color: var(--perm-primary);
        }

        .perm-toolbar-right {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
        }

        .perm-select-all-box {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 7px 12px;
            border: 1.5px solid var(--perm-border);
            border-radius: 9px;
            background: #f8fafc;
            font-size: 0.84rem;
            font-weight: 600;
            cursor: pointer;
            margin: 0;
            user-select: none;
        }

        .perm-selected-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 14px;
            border-radius: 9px;
            background: #eef2ff;
            color: var(--perm-primary);
            font-size: 0.84rem;
            font-weight: 700;
        }

        /* Clean Multi-Column Module Boxes Grid (ZERO horizontal scroll) */
        .perm-boxes-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 16px;
            align-items: start;
        }

        .perm-box {
            background: var(--perm-card);
            border: 1px solid var(--perm-border);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        .perm-box-header {
            background: #f8fafc;
            padding: 12px 14px;
            border-bottom: 1px solid var(--perm-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }

        .perm-box-title {
            display: flex;
            align-items: center;
            gap: 9px;
            font-weight: 700;
            font-size: 0.92rem;
            color: var(--perm-text);
            min-width: 0;
        }

        .perm-box-icon {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            background: linear-gradient(135deg, #6366f1, #8b5cf6);
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.82rem;
            flex-shrink: 0;
        }

        .perm-box-header-right {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
        }

        .perm-active-badge {
            background: #10b981;
            color: #ffffff;
            font-size: 0.72rem;
            font-weight: 700;
            padding: 3px 8px;
            border-radius: 6px;
            white-space: nowrap;
        }

        .perm-box-all-label {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--perm-muted);
            cursor: pointer;
            margin: 0;
            user-select: none;
        }

        .perm-box-body {
            padding: 10px 12px;
            display: flex;
            flex-direction: column;
            gap: 6px;
            overflow-x: hidden;
        }

        .perm-row-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 7px 10px;
            border-radius: 8px;
            border: 1px solid #f1f5f9;
            background: #ffffff;
            cursor: pointer;
            transition: background 0.12s, border-color 0.12s;
            width: 100%;
            min-width: 0;
            box-sizing: border-box;
        }

        .perm-row-item:hover {
            background: #f8fafc;
            border-color: #cbd5e1;
        }

        .perm-row-item.is-checked {
            background: #eef2ff;
            border-color: #c7d2fe;
        }

        .perm-row-left {
            display: flex;
            align-items: center;
            gap: 9px;
            min-width: 0;
            flex: 1 1 auto;
        }

        .perm-row-left input[type="checkbox"] {
            width: 16px;
            height: 16px;
            accent-color: var(--perm-primary);
            cursor: pointer;
            flex-shrink: 0;
            margin: 0;
        }

        .perm-row-name {
            font-size: 0.82rem;
            font-weight: 500;
            color: var(--perm-text);
            overflow-wrap: anywhere;
            line-height: 1.25;
            user-select: none;
        }

        .perm-action-pill {
            font-size: 0.68rem;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 5px;
            text-transform: lowercase;
            flex-shrink: 0;
            white-space: nowrap;
        }

        .perm-action-pill.view, .perm-action-pill.view_own { background: #dbeafe; color: #1d4ed8; }
        .perm-action-pill.create { background: #dcfce7; color: #15803d; }
        .perm-action-pill.edit, .perm-action-pill.update { background: #fef3c7; color: #b45309; }
        .perm-action-pill.delete, .perm-action-pill.cancel { background: #fee2e2; color: #b91c1c; }
        .perm-action-pill.other { background: #f1f5f9; color: #475569; }

        .perm-footer-bar {
            margin-top: 22px;
            padding: 16px 18px;
            background: var(--perm-card);
            border: 1px solid var(--perm-border);
            border-radius: 12px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        @media (max-width: 576px) {
            .perm-boxes-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>

    @php
        $branchLabel = $role->branch
            ? $role->branch->name . ($role->branch->type ? ' (' . ucfirst($role->branch->type) . ')' : '')
            : 'Global (All Branches)';

        $martExclusiveModules = [
            'inward.gatepass', 'vendor.bilties', 'warehouse', 'warehouse.stock',
            'stock.transfer', 'stock.adjust', 'purchases', 'purchase.returns',
            'purchase_pos', 'vendors', 'vendor.payments', 'subcategories',
            'brands', 'units', 'zones', 'sales.officers', 'checkbook', 'bookings',
            'receipts.voucher', 'journal.voucher', 'payment.voucher', 'income.voucher',
            'branches', 'executive.report', 'item.stock.report', 'purchase.report',
            'vendor.ledger', 'inventory.onhand', 'profit.loss.report',
            'recovery.report', 'payable.report', 'parties.balance.report',
            'aging.report', 'balance.sheet.report',
        ];

        $getBoxInfo = function (string $permName): array {
            $n = strtolower(trim($permName));
            $parts = explode('.', $n);
            $mod = count($parts) > 1 ? implode('.', array_slice($parts, 0, -1)) : 'general';

            if ($mod === 'dashboard' || $mod === 'home') {
                return ['key' => 'dashboard', 'title' => 'Dashboard', 'icon' => 'fa-tachometer-alt', 'order' => 0];
            }

            $pageBoxes = [
                'restaurant.pos'           => ['title' => 'POS Screen',              'icon' => 'fa-cash-register',    'order' => 1],
                'payments'                 => ['title' => 'POS Payments & Refunds',  'icon' => 'fa-credit-card',      'order' => 2],
                'sales'                    => ['title' => 'Sales / Sale Details',    'icon' => 'fa-shopping-cart',    'order' => 3],
                'sales.returns'            => ['title' => 'Sale Returns',            'icon' => 'fa-undo',             'order' => 4],

                'restaurant.tables'        => ['title' => 'Tables',                  'icon' => 'fa-chair',            'order' => 10],
                'restaurant.deliveries'    => ['title' => 'Deliveries',              'icon' => 'fa-shipping-fast',    'order' => 11],
                'restaurant.riders'        => ['title' => 'Riders',                  'icon' => 'fa-motorcycle',       'order' => 12],
                'restaurant.waiters'       => ['title' => 'Waiters',                 'icon' => 'fa-user-tie',         'order' => 13],
                'restaurant.kds'           => ['title' => 'Kitchen Display (KDS)',   'icon' => 'fa-fire',             'order' => 14],
                'restaurant.online_orders' => ['title' => 'Online Orders',           'icon' => 'fa-globe',            'order' => 15],

                'products'                 => ['title' => 'Products / Menu Items',   'icon' => 'fa-box-open',         'order' => 20],
                'product.deals'            => ['title' => 'Product Deals',           'icon' => 'fa-tags',             'order' => 21],
                'product.departments'      => ['title' => 'Product Departments',     'icon' => 'fa-sitemap',          'order' => 22],
                'discount.products'        => ['title' => 'Discount Products',       'icon' => 'fa-percent',          'order' => 23],
                'categories'               => ['title' => 'Categories',              'icon' => 'fa-folder',           'order' => 24],
                'subcategories'            => ['title' => 'Subcategories',           'icon' => 'fa-folder-open',      'order' => 25],
                'brands'                   => ['title' => 'Brands',                  'icon' => 'fa-copyright',        'order' => 26],
                'units'                    => ['title' => 'Units',                   'icon' => 'fa-balance-scale',    'order' => 27],

                'customers'                => ['title' => 'Customers',               'icon' => 'fa-user-tag',         'order' => 30],
                'customer.payments'        => ['title' => 'Customer Payments',       'icon' => 'fa-money-bill-wave',  'order' => 31],
                'customer.ledger'          => ['title' => 'Customer Ledger',         'icon' => 'fa-file-invoice-dollar', 'order' => 32],

                'purchases'                => ['title' => 'Purchases',               'icon' => 'fa-cart-plus',        'order' => 40],
                'purchase.returns'         => ['title' => 'Purchase Returns',        'icon' => 'fa-undo-alt',         'order' => 41],
                'purchase_pos'             => ['title' => 'Purchase POS',            'icon' => 'fa-cash-register',    'order' => 42],
                'vendors'                  => ['title' => 'Vendors',                 'icon' => 'fa-truck',            'order' => 43],
                'vendor.payments'          => ['title' => 'Vendor Payments',         'icon' => 'fa-hand-holding-usd', 'order' => 44],
                'vendor.ledger'            => ['title' => 'Vendor Ledger',           'icon' => 'fa-book',             'order' => 45],
                'vendor.bilties'           => ['title' => 'Vendor Bilties',          'icon' => 'fa-file-invoice',     'order' => 46],
                'inward.gatepass'          => ['title' => 'Inward Gatepass',         'icon' => 'fa-dolly',            'order' => 47],

                'warehouse'                => ['title' => 'Warehouses',              'icon' => 'fa-warehouse',        'order' => 50],
                'warehouse.stock'          => ['title' => 'Warehouse Stock',         'icon' => 'fa-cubes',            'order' => 51],
                'stock.adjust'             => ['title' => 'Stock Adjustment',        'icon' => 'fa-sliders-h',        'order' => 52],
                'stock.transfer'           => ['title' => 'Stock Transfer',          'icon' => 'fa-exchange-alt',     'order' => 53],
                'inventory.onhand'         => ['title' => 'Inventory On Hand',       'icon' => 'fa-boxes',            'order' => 54],

                'sale.report'              => ['title' => 'Sale Report',             'icon' => 'fa-chart-line',       'order' => 60],
                'purchase.report'          => ['title' => 'Purchase Report',         'icon' => 'fa-chart-bar',        'order' => 61],
                'item.stock.report'        => ['title' => 'Item Stock Report',       'icon' => 'fa-chart-pie',        'order' => 62],
                'profit.loss.report'       => ['title' => 'Profit & Loss Report',    'icon' => 'fa-chart-area',       'order' => 63],
                'restaurant.reports'       => ['title' => 'Restaurant Reports',      'icon' => 'fa-chart-bar',        'order' => 64],
                'executive.report'         => ['title' => 'Executive Report',        'icon' => 'fa-chart-line',       'order' => 65],
                'recovery.report'          => ['title' => 'Recovery Report',         'icon' => 'fa-chart-bar',        'order' => 66],
                'payable.report'           => ['title' => 'Payable Report',          'icon' => 'fa-chart-bar',        'order' => 67],
                'parties.balance.report'   => ['title' => 'Parties Balance Report',  'icon' => 'fa-balance-scale',    'order' => 68],
                'aging.report'             => ['title' => 'Aging Report',            'icon' => 'fa-clock',            'order' => 69],
                'balance.sheet.report'     => ['title' => 'Balance Sheet Report',    'icon' => 'fa-file-alt',         'order' => 70],

                'chart.of.accounts'        => ['title' => 'Chart of Accounts',       'icon' => 'fa-sitemap',          'order' => 80],
                'expense.voucher'          => ['title' => 'Expense Voucher',         'icon' => 'fa-file-invoice',     'order' => 81],
                'income.voucher'           => ['title' => 'Income Voucher',          'icon' => 'fa-coins',            'order' => 82],
                'journal.voucher'          => ['title' => 'Journal Voucher',         'icon' => 'fa-book',             'order' => 83],
                'payment.voucher'          => ['title' => 'Payment Voucher',         'icon' => 'fa-wallet',           'order' => 84],
                'receipts.voucher'         => ['title' => 'Receipts Voucher',        'icon' => 'fa-receipt',          'order' => 85],

                'users'                    => ['title' => 'Users',                   'icon' => 'fa-user',             'order' => 90],
                'roles'                    => ['title' => 'Roles',                   'icon' => 'fa-user-shield',      'order' => 91],
                'permissions'              => ['title' => 'Permissions',             'icon' => 'fa-key',              'order' => 92],
                'settings'                 => ['title' => 'Settings',                'icon' => 'fa-cog',              'order' => 93],
                'branches'                 => ['title' => 'Branches',                'icon' => 'fa-code-branch',      'order' => 94],
            ];

            if (isset($pageBoxes[$mod])) {
                return [
                    'key'   => $mod,
                    'title' => $pageBoxes[$mod]['title'],
                    'icon'  => $pageBoxes[$mod]['icon'],
                    'order' => $pageBoxes[$mod]['order'],
                ];
            }

            $prettyTitle = ucwords(str_replace(['.', '_', '-'], ' ', $mod));
            return ['key' => $mod, 'title' => $prettyTitle, 'icon' => 'fa-folder-open', 'order' => 99];
        };

        $boxes = [];
        foreach ($allPermissions as $p) {
            $parts = explode('.', $p->name);
            $mod = count($parts) > 1 ? implode('.', array_slice($parts, 0, -1)) : 'general';

            if ($branchType === 'restaurant' && in_array($mod, $martExclusiveModules, true)) {
                continue;
            }
            if ($branchType === 'mart' && str_starts_with($mod, 'restaurant.')) {
                continue;
            }

            $info = $getBoxInfo($p->name);
            if (!isset($boxes[$info['key']])) {
                $boxes[$info['key']] = [
                    'meta' => $info,
                    'items' => [],
                ];
            }
            $boxes[$info['key']]['items'][] = $p;
        }

        uasort($boxes, fn($a, $b) => ($a['meta']['order'] ?? 99) <=> ($b['meta']['order'] ?? 99));
    @endphp

    <div class="main-content">
        <div class="perm-page-wrap">
            <form action="{{ route('roles.update.permission') }}" method="POST" id="fullPermissionsForm">
                @csrf
                <input type="hidden" name="edit_id" value="{{ $role->id }}">

                <!-- Top Header -->
                <div class="perm-topbar">
                    <div class="perm-topbar-title">
                        <div class="perm-topbar-icon"><i class="fa fa-key"></i></div>
                        <div>
                            <h3>Edit Permissions — {{ $role->name }}</h3>
                            <div class="perm-topbar-sub">
                                <span>Role ID: #{{ $role->id }}</span>
                                <span class="perm-scope-pill">{{ $branchLabel }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <a href="{{ route('roles.index') }}" class="btn btn-light btn-sm fw-bold px-3">
                            <i class="fa fa-arrow-left me-1"></i> Back to Roles
                        </a>
                        <button type="submit" class="btn btn-warning btn-sm fw-bold px-4 text-dark">
                            <i class="fa fa-check me-1"></i> Save Permissions
                        </button>
                    </div>
                </div>

                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif

                <!-- Sticky Search & Select All Bar -->
                <div class="perm-toolbar">
                    <div class="perm-search-input-wrap">
                        <i class="fa fa-search"></i>
                        <input type="search" id="permPageSearch" placeholder="Search permissions or module...">
                    </div>
                    <div class="perm-toolbar-right">
                        <label class="perm-select-all-box">
                            <input type="checkbox" id="permPageSelectAll">
                            <span>Select All</span>
                        </label>
                        <span class="perm-selected-pill" id="permPageSelectedCount">
                            <i class="fa fa-check-circle"></i>
                            <span>0 selected</span>
                        </span>
                    </div>
                </div>

                <!-- Module Boxes Grid -->
                <div class="perm-boxes-grid" id="permBoxesGrid">
                    @foreach($boxes as $boxKey => $box)
                        @php
                            $meta = $box['meta'];
                            $items = $box['items'];
                            $activeCount = collect($items)->filter(fn($item) => in_array($item->name, $assignedPermissions, true))->count();
                        @endphp
                        <div class="perm-box" data-box-key="{{ $boxKey }}" data-box-title="{{ strtolower($meta['title']) }}">
                            <div class="perm-box-header">
                                <div class="perm-box-title">
                                    <span class="perm-box-icon"><i class="fa {{ $meta['icon'] }}"></i></span>
                                    <span>{{ $meta['title'] }}</span>
                                    <span class="badge bg-secondary">{{ count($items) }}</span>
                                </div>
                                <div class="perm-box-header-right">
                                    <span class="perm-active-badge box-active-badge">{{ $activeCount }} active</span>
                                    <label class="perm-box-all-label">
                                        <input type="checkbox" class="box-select-all">
                                        <span>All</span>
                                    </label>
                                </div>
                            </div>
                            <div class="perm-box-body">
                                @foreach($items as $p)
                                    @php
                                        $isChecked = in_array($p->name, $assignedPermissions, true);
                                        $action = last(explode('.', $p->name));
                                        $known = ['view', 'view_own', 'create', 'edit', 'update', 'delete', 'cancel'];
                                        $pillClass = in_array($action, $known, true) ? $action : 'other';
                                    @endphp
                                    <label class="perm-row-item {{ $isChecked ? 'is-checked' : '' }}" data-perm-name="{{ strtolower($p->name) }}">
                                        <span class="perm-row-left">
                                            <input type="checkbox" name="permissions[]" value="{{ $p->name }}" class="perm-checkbox" {{ $isChecked ? 'checked' : '' }}>
                                            <span class="perm-row-name">{{ $p->name }}</span>
                                        </span>
                                        <span class="perm-action-pill {{ $pillClass }}">{{ $action }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- Bottom Save Bar -->
                <div class="perm-footer-bar">
                    <a href="{{ route('roles.index') }}" class="btn btn-outline-secondary px-4 fw-bold">
                        <i class="fa fa-times me-1"></i> Cancel
                    </a>
                    <button type="submit" class="btn btn-primary px-4 fw-bold" style="background: linear-gradient(135deg,#4f46e5,#7c3aed); border:none;">
                        <i class="fa fa-check me-1"></i> Save Permissions
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            function refreshStates() {
                var allChecks = document.querySelectorAll('.perm-checkbox');
                var totalChecked = 0;

                document.querySelectorAll('.perm-box').forEach(function (box) {
                    var checks = box.querySelectorAll('.perm-checkbox');
                    var checked = box.querySelectorAll('.perm-checkbox:checked').length;
                    totalChecked += checked;

                    var badge = box.querySelector('.box-active-badge');
                    if (badge) badge.textContent = checked + ' active';

                    var boxAll = box.querySelector('.box-select-all');
                    if (boxAll) {
                        boxAll.checked = checks.length > 0 && checked === checks.length;
                        boxAll.indeterminate = checked > 0 && checked < checks.length;
                    }
                });

                var countEl = document.querySelector('#permPageSelectedCount span');
                if (countEl) countEl.textContent = totalChecked + ' selected';

                var globalAll = document.getElementById('permPageSelectAll');
                if (globalAll) {
                    globalAll.checked = allChecks.length > 0 && totalChecked === allChecks.length;
                    globalAll.indeterminate = totalChecked > 0 && totalChecked < allChecks.length;
                }
            }

            // Individual checkbox change
            document.querySelectorAll('.perm-checkbox').forEach(function (cb) {
                cb.addEventListener('change', function () {
                    var row = this.closest('.perm-row-item');
                    if (row) row.classList.toggle('is-checked', this.checked);
                    refreshStates();
                });
            });

            // Module box "All" checkbox
            document.querySelectorAll('.box-select-all').forEach(function (boxCb) {
                boxCb.addEventListener('change', function () {
                    var box = this.closest('.perm-box');
                    var isChecked = this.checked;
                    box.querySelectorAll('.perm-row-item').forEach(function (row) {
                        if (row.style.display === 'none') return;
                        var cb = row.querySelector('.perm-checkbox');
                        if (cb) {
                            cb.checked = isChecked;
                            row.classList.toggle('is-checked', isChecked);
                        }
                    });
                    refreshStates();
                });
            });

            // Global "Select All"
            var globalAll = document.getElementById('permPageSelectAll');
            if (globalAll) {
                globalAll.addEventListener('change', function () {
                    var isChecked = this.checked;
                    document.querySelectorAll('.perm-row-item').forEach(function (row) {
                        if (row.style.display === 'none') return;
                        var cb = row.querySelector('.perm-checkbox');
                        if (cb) {
                            cb.checked = isChecked;
                            row.classList.toggle('is-checked', isChecked);
                        }
                    });
                    refreshStates();
                });
            }

            // Search filter
            var searchInput = document.getElementById('permPageSearch');
            if (searchInput) {
                searchInput.addEventListener('input', function () {
                    var q = (this.value || '').toLowerCase().trim();
                    document.querySelectorAll('.perm-box').forEach(function (box) {
                        var title = box.getAttribute('data-box-title') || '';
                        var boxMatch = q && title.includes(q);
                        var visibleCount = 0;

                        box.querySelectorAll('.perm-row-item').forEach(function (row) {
                            var name = row.getAttribute('data-perm-name') || '';
                            var show = !q || boxMatch || name.includes(q);
                            row.style.display = show ? '' : 'none';
                            if (show) visibleCount++;
                        });

                        box.style.display = visibleCount > 0 ? '' : 'none';
                    });
                });
            }

            refreshStates();
        });
    </script>
@endsection
