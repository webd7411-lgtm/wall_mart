@extends('admin_panel.layout.app')
@section('content')

<style>
    .rprod-page {
        font-family: 'Inter', system-ui, -apple-system, sans-serif;
        color: #1e293b;
        padding-bottom: 40px;
    }
    .rprod-header {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 18px 22px;
        margin-bottom: 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        flex-wrap: wrap;
        box-shadow: 0 1px 3px rgba(0,0,0,0.02);
    }
    .rprod-title { font-weight: 800; font-size: 1.3rem; color: #0f172a; margin: 0; letter-spacing: -0.02em; }
    .rprod-sub { font-size: 0.82rem; color: #64748b; margin-top: 2px; }
    .rprod-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; margin-bottom: 18px; }
    @media (max-width: 992px) { .rprod-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 576px) { .rprod-stats { grid-template-columns: 1fr; } }
    .rprod-stat {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 15px 18px;
        display: flex;
        align-items: center;
        gap: 14px;
        box-shadow: 0 2px 6px rgba(15,23,42,0.03);
    }
    .rprod-stat-icon {
        width: 44px; height: 44px; border-radius: 12px;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.12rem; flex-shrink: 0;
    }
    .rprod-stat-val { font-size: 1.35rem; font-weight: 800; color: #0f172a; line-height: 1.15; }
    .rprod-stat-lbl { font-size: 0.74rem; font-weight: 600; color: #64748b; }
    .rprod-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        box-shadow: 0 4px 20px rgba(15,23,42,0.03);
        overflow: hidden;
    }
    .rprod-filter {
        padding: 16px 20px;
        border-bottom: 1px solid #e2e8f0;
        background: #f8fafc;
    }
    .rprod-filter-grid {
        display: grid;
        grid-template-columns: 1.4fr 1fr 1fr 1fr 0.8fr auto;
        gap: 10px;
        align-items: end;
    }
    @media (max-width: 1100px) { .rprod-filter-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 576px) { .rprod-filter-grid { grid-template-columns: 1fr; } }
    .rprod-flabel {
        display: block; font-size: 0.68rem; font-weight: 700; text-transform: uppercase;
        letter-spacing: 0.04em; color: #64748b; margin-bottom: 5px;
    }
    .rprod-input {
        width: 100%; border: 1.5px solid #cbd5e1; border-radius: 9px;
        padding: 8px 10px; font-size: 0.84rem; background: #fff; color: #0f172a;
    }
    .rprod-input:focus { outline: none; border-color: #6366f1; box-shadow: 0 0 0 3px rgba(99,102,241,0.1); }
    .rprod-table-wrap { overflow-x: auto; }
    .rprod-table { width: 100%; margin: 0; }
    .rprod-table thead th {
        background: #ffffff; color: #475569; font-size: 0.69rem; font-weight: 700;
        text-transform: uppercase; letter-spacing: 0.04em; padding: 13px 14px;
        border-bottom: 1px solid #e2e8f0; white-space: nowrap;
    }
    .rprod-table tbody td {
        padding: 12px 14px; vertical-align: middle; font-size: 0.85rem;
        border-bottom: 1px solid #f1f5f9;
    }
    .rprod-table tbody tr:hover { background: #f8fafc; }
    .rprod-item { display: flex; align-items: center; gap: 10px; min-width: 190px; }
    .rprod-img { width: 40px; height: 40px; border-radius: 9px; object-fit: cover; border: 1px solid #e2e8f0; }
    .rprod-no-img {
        width: 40px; height: 40px; border-radius: 9px; background: #f1f5f9; color: #94a3b8;
        display: flex; align-items: center; justify-content: center; flex-shrink: 0;
    }
    .rprod-name { font-weight: 700; color: #0f172a; line-height: 1.25; }
    .rprod-meta { font-size: 0.71rem; color: #64748b; margin-top: 2px; }
    .rprod-badge {
        display: inline-flex; align-items: center; gap: 5px; padding: 3px 9px;
        border-radius: 999px; font-size: 0.69rem; font-weight: 700; white-space: nowrap;
    }
    .rprod-badge.raw { background: #ecfdf5; color: #059669; }
    .rprod-badge.direct { background: #eff6ff; color: #2563eb; }
    .rprod-badge.recipe { background: #fffbeb; color: #d97706; }
    .rprod-badge.active { background: #ecfdf5; color: #059669; }
    .rprod-badge.inactive { background: #fef2f2; color: #dc2626; }
    .rprod-stock {
        display: inline-flex; align-items: center; gap: 5px; padding: 4px 9px;
        border-radius: 8px; background: #f8fafc; border: 1px solid #e2e8f0;
        font-weight: 700; font-size: 0.78rem; color: #0f172a; white-space: nowrap;
    }
    .rprod-stock.zero { background: #fffbeb; border-color: #fde68a; color: #b45309; }
    .rprod-stock.neg { background: #fef2f2; border-color: #fecaca; color: #dc2626; }
    .rprod-pagination {
        padding: 14px 18px; border-top: 1px solid #e2e8f0;
        display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;
    }
    .rprod-pagination .showing { font-size: 0.78rem; color: #64748b; }
</style>

<div class="rprod-page container-fluid px-3 px-md-4 pt-3">

    <div class="rprod-header">
        <div>
            <h3 class="rprod-title"><i class="fas fa-utensils text-success me-2"></i>Products &amp; Menu Items</h3>
            <div class="rprod-sub">Restaurant menu items aur raw materials manage karein. Shop stock sirf apni branch ke shop stock se dikh raha hai.</div>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('stock_in.index') }}" class="btn btn-outline-success" style="border-radius:10px; font-weight:600;">
                <i class="fas fa-boxes me-1"></i> Stock In
            </a>
            <a href="{{ route('departments.index') }}" class="btn btn-outline-primary" style="border-radius:10px; font-weight:600;">
                <i class="fas fa-sitemap me-1"></i> Product Departments
            </a>
            <a href="{{ route('products.export') }}" class="btn btn-outline-secondary" style="border-radius:10px; font-weight:600;">
                <i class="fas fa-file-export me-1"></i> Export
            </a>
            @if (auth()->user()->can('products.create') || auth()->user()->email === 'admin@admin.com')
                <button type="button" class="btn btn-outline-info" style="border-radius:10px; font-weight:600;" data-toggle="modal" data-target="#importProductsModal" data-bs-toggle="modal" data-bs-target="#importProductsModal" data-toggle="modal" data-target="#importProductsModal">
                    <i class="fas fa-file-import me-1"></i> Import
                </button>
                <a href="{{ route('store') }}" class="btn btn-primary" style="border-radius:10px; font-weight:700; background:linear-gradient(135deg,#4f46e5 0%,#3730a3 100%); border:none;">
                    <i class="fas fa-plus me-1"></i> Add Product / Raw Material
                </a>
            @endif
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show mb-3" style="border-radius:12px;">
            <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show mb-3" style="border-radius:12px;">
            <i class="fas fa-exclamation-triangle me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show mb-3" style="border-radius:12px;">
            <div class="fw-bold mb-1"><i class="fas fa-exclamation-circle me-2"></i>Validation Error:</div>
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="rprod-stats">
        <div class="rprod-stat">
            <div class="rprod-stat-icon" style="background:#eef2ff; color:#4f46e5;"><i class="fas fa-boxes"></i></div>
            <div>
                <div class="rprod-stat-val">{{ $totalProducts }}</div>
                <div class="rprod-stat-lbl">Total Items</div>
            </div>
        </div>
        <div class="rprod-stat">
            <div class="rprod-stat-icon" style="background:#eff6ff; color:#2563eb;"><i class="fas fa-utensils"></i></div>
            <div>
                <div class="rprod-stat-val">{{ $menuItemsCount }}</div>
                <div class="rprod-stat-lbl">Menu Items</div>
            </div>
        </div>
        <div class="rprod-stat">
            <div class="rprod-stat-icon" style="background:#ecfdf5; color:#059669;"><i class="fas fa-seedling"></i></div>
            <div>
                <div class="rprod-stat-val">{{ $rawMaterialsCount }}</div>
                <div class="rprod-stat-lbl">Raw Materials</div>
            </div>
        </div>
        <div class="rprod-stat">
            <div class="rprod-stat-icon" style="background:#fffbeb; color:#d97706;"><i class="fas fa-check-circle"></i></div>
            <div>
                <div class="rprod-stat-val">{{ $activeProductsCount }}</div>
                <div class="rprod-stat-lbl">Active Items</div>
            </div>
        </div>
    </div>

    <div class="rprod-card">
        @php $curTab = $activeTab ?? 'menu'; @endphp
        <div class="px-3 pt-3 pb-2 border-bottom bg-white d-flex flex-wrap align-items-center justify-content-between gap-2">
            <ul class="nav nav-pills gap-2" style="margin:0;">
                <li class="nav-item">
                    <a class="nav-link py-1 px-3 fw-semibold {{ $curTab === 'menu' ? 'active' : 'text-dark bg-light border' }}"
                        style="border-radius:10px; font-size:0.84rem;"
                        href="{{ route('product', ['tab' => 'menu']) }}">
                        <i class="fas fa-utensils me-1"></i> Menu Items
                        <span class="badge {{ $curTab === 'menu' ? 'bg-white text-primary' : 'bg-secondary text-white' }} ms-1">{{ $menuItemsCount }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link py-1 px-3 fw-semibold {{ $curTab === 'raw' ? 'active' : 'text-dark bg-light border' }}"
                        style="border-radius:10px; font-size:0.84rem; {{ $curTab === 'raw' ? 'background:#059669; border-color:#059669;' : '' }}"
                        href="{{ route('product', ['tab' => 'raw']) }}">
                        <i class="fas fa-seedling me-1"></i> Raw Materials
                        <span class="badge {{ $curTab === 'raw' ? 'bg-white text-success' : 'bg-secondary text-white' }} ms-1">{{ $rawMaterialsCount }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link py-1 px-3 fw-semibold {{ $curTab === 'all' ? 'active' : 'text-dark bg-light border' }}"
                        style="border-radius:10px; font-size:0.84rem;"
                        href="{{ route('product', ['tab' => 'all']) }}">
                        <i class="fas fa-boxes me-1"></i> All
                        <span class="badge {{ $curTab === 'all' ? 'bg-white text-primary' : 'bg-secondary text-white' }} ms-1">{{ $totalProducts }}</span>
                    </a>
                </li>
            </ul>
        </div>
        <div class="rprod-filter">
            <form method="GET" action="{{ route('product') }}">
                <input type="hidden" name="tab" value="{{ $curTab }}">
                <div class="rprod-filter-grid">
                    <div>
                        <label class="rprod-flabel">Search</label>
                        <input type="text" name="search" class="rprod-input" value="{{ request('search') }}" placeholder="Name, code, unit...">
                    </div>
                    <div>
                        <label class="rprod-flabel">Department</label>
                        <select name="department_id" class="rprod-input">
                            <option value="">All Departments</option>
                            @foreach ($departments as $department)
                                <option value="{{ $department->id }}" {{ (string) request('department_id') === (string) $department->id ? 'selected' : '' }}>
                                    {{ $department->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="rprod-flabel">Type</label>
                        <select name="product_type" class="rprod-input">
                            <option value="">All Types</option>
                            @foreach ($productTypes as $value => $label)
                                <option value="{{ $value }}" {{ request('product_type') === $value ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="rprod-flabel">Category</label>
                        <select name="category_id" class="rprod-input">
                            <option value="">All Categories</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" {{ (string) request('category_id') === (string) $category->id ? 'selected' : '' }}>
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="rprod-flabel">Status</label>
                        <select name="status" class="rprod-input">
                            <option value="">All</option>
                            <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                            <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-sm" style="border-radius:9px; font-weight:600; padding:8px 12px;">
                            <i class="fas fa-search"></i>
                        </button>
                        <a href="{{ route('product', ['tab' => $curTab]) }}" class="btn btn-outline-secondary btn-sm" style="border-radius:9px; font-weight:600; padding:8px 12px;">
                            Clear
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <div class="rprod-table-wrap">
            <table class="table rprod-table">
                <thead>
                    <tr>
                        <th style="width:52px;">#</th>
                        <th>Item Details</th>
                        <th>Department</th>
                        <th>Type</th>
                        <th class="text-end">Sale Price</th>
                        <th class="text-end">Cost</th>
                        <th class="text-center">Shop Stock</th>
                        <th>Status</th>
                        <th class="text-end" style="width:185px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $index => $product)
                        @php
                            $stockQty = (float) ($product->shop_stock_quantity ?? 0);
                            $stockClass = $stockQty < 0 ? 'neg' : ($stockQty == 0 ? 'zero' : '');
                            $salePrice = (float) ($product->sale_price_per_piece ?: $product->sale_price_per_box);
                            $costPrice = (float) ($product->purchase_price_per_piece ?? 0);
                            $typeValue = $product->product_type ?? \App\Models\Product::TYPE_MENU_DIRECT;
                            $typeClass = $typeValue === \App\Models\Product::TYPE_RAW_MATERIAL
                                ? 'raw'
                                : ($typeValue === \App\Models\Product::TYPE_MENU_RECIPE ? 'recipe' : 'direct');
                            $prodVariants = $product->activeVariants ?? collect();
                            $variantCount = $prodVariants->count();
                            $variantPayload = $prodVariants->map(function ($v) use ($product) {
                                $vStock = (float) ($v->shopStocks->sum('quantity') ?? 0);
                                return [
                                    'name' => $v->name,
                                    'sale_price' => number_format((float) $v->sale_price, 2),
                                    'cost_price' => number_format((float) $v->purchase_price, 2),
                                    'multiplier' => (float) ($v->multiplier ?: 1),
                                    'stock' => number_format($vStock, 3),
                                    'unit' => $product->unit_label ?: 'unit',
                                ];
                            })->values();
                            $defaultStock = (float) ($product->shopStocks->whereNull('variant_id')->sum('quantity') ?? 0);
                            $prodFlavours = ($flavoursByProduct ?? collect())->get($product->id, collect())
                                ->map(fn ($f) => [
                                    'name' => $f->name,
                                    'extra_price' => number_format((float) $f->extra_price, 2),
                                ])->values();
                        @endphp
                        <tr>
                            <td class="text-muted fw-bold">{{ $products->firstItem() + $index }}</td>
                            <td>
                                <div class="rprod-item">
                                    @if ($product->image)
                                        <img src="{{ asset('uploads/products/' . $product->image) }}" alt="{{ $product->item_name }}" class="rprod-img">
                                    @else
                                        <div class="rprod-no-img"><i class="fas fa-image"></i></div>
                                    @endif
                                    <div>
                                        <div class="rprod-name">{{ $product->item_name }}</div>
                                        <div class="rprod-meta">
                                            {{ $product->item_code }}
                                            @if ($product->category_relation)
                                                &middot; {{ $product->category_relation->name }}
                                            @endif
                                            @if ($variantCount > 0)
                                                &middot; <span class="badge bg-info text-dark" style="font-size:0.68rem;">{{ $variantCount }} variant{{ $variantCount > 1 ? 's' : '' }}</span>
                                            @endif
                                            @if ($product->activeDiscount)
                                                &middot; <span class="badge" style="font-size:0.68rem;background:#fef3c7;color:#b45309;border:1px solid #fde68a;"><i class="fas fa-tags me-1"></i>Offer: Rs. {{ number_format((float) $product->activeDiscount->final_price, 2) }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                @if ($product->department)
                                    <span class="fw-semibold text-dark">{{ $product->department->name }}</span>
                                @else
                                    <span class="text-muted">Unassigned</span>
                                @endif
                            </td>
                            <td>
                                <span class="rprod-badge {{ $typeClass }}">
                                    @if ($typeValue === \App\Models\Product::TYPE_RAW_MATERIAL)
                                        <i class="fas fa-seedling"></i>
                                    @elseif ($typeValue === \App\Models\Product::TYPE_MENU_RECIPE)
                                        <i class="fas fa-blender"></i>
                                    @else
                                        <i class="fas fa-utensils"></i>
                                    @endif
                                    {{ $product->typeLabel() }}
                                </span>
                            </td>
                            <td class="text-end fw-semibold">Rs. {{ number_format($salePrice, 2) }}</td>
                            <td class="text-end text-muted">Rs. {{ number_format($costPrice, 2) }}</td>
                            <td class="text-center">
                                <span class="rprod-stock {{ $stockClass }}">
                                    <i class="fas fa-cubes"></i>
                                    {{ number_format($stockQty, 3) }}
                                    {{ $product->unit_label ?: 'unit' }}
                                </span>
                            </td>
                            <td>
                                @if ($product->is_active)
                                    <span class="rprod-badge active"><i class="fas fa-check"></i> Active</span>
                                @else
                                    <span class="rprod-badge inactive"><i class="fas fa-ban"></i> Inactive</span>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-outline-info btn-sm me-1 js-view-product" style="border-radius:8px; font-weight:600;"
                                    data-name="{{ $product->item_name }}"
                                    data-code="{{ $product->item_code }}"
                                    data-department="{{ optional($product->department)->name ?? 'Unassigned' }}"
                                    data-category="{{ optional($product->category_relation)->name ?? '-' }}"
                                    data-type="{{ $product->typeLabel() }}"
                                    data-unit="{{ $product->unit_label ?: 'unit' }}"
                                    data-sale="{{ number_format($salePrice, 2) }}"
                                    data-cost="{{ number_format($costPrice, 2) }}"
                                    data-total-stock="{{ number_format($stockQty, 3) }}"
                                    data-default-stock="{{ number_format($defaultStock, 3) }}"
                                    data-variants='@json($variantPayload)'
                                    data-flavours='@json($prodFlavours)'>
                                    <i class="fas fa-eye me-1"></i> View
                                </button>
                                @if (auth()->user()->can('products.edit') || auth()->user()->email === 'admin@admin.com')
                                    <a href="{{ route('products.edit', $product->id) }}" class="btn btn-outline-primary btn-sm me-1" style="border-radius:8px; font-weight:600;">
                                        <i class="fas fa-pencil-alt me-1"></i> Edit
                                    </a>
                                @endif
                                <button type="button" class="pqa-kebab js-pqa-kebab" title="More Actions"
                                    data-id="{{ $product->id }}"
                                    data-name="{{ $product->item_name }}"
                                    data-active="{{ $product->is_active ? '1' : '0' }}"
                                    data-type="{{ $product->product_type ?? '' }}"
                                    data-can-edit="{{ (auth()->user()->can('products.edit') || auth()->user()->email === 'admin@admin.com') ? '1' : '0' }}">
                                    <i class="fas fa-ellipsis-v"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="fas fa-utensils fa-2x mb-3 d-block" style="opacity:.3;"></i>
                                Koi product nahi mila. Filter clear karein ya naya product add karein.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="rprod-pagination">
            <span class="showing">
                @if ($products->count())
                    Showing <strong>{{ $products->firstItem() }}</strong> to <strong>{{ $products->lastItem() }}</strong>
                    of <strong>{{ $products->total() }}</strong> items
                @else
                    Showing 0 items
                @endif
            </span>
            {{ $products->appends(request()->query())->links() }}
        </div>
    </div>
</div>

<!-- Import Products Modal -->
<div class="modal fade" id="importProductsModal" tabindex="-1" aria-labelledby="importProductsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('products.import.validate') }}" method="POST" enctype="multipart/form-data" class="modal-content" style="border-radius:14px; overflow:hidden;">
            @csrf
            <div class="modal-header" style="background:linear-gradient(135deg,#4f46e5 0%,#3730a3 100%); color:#fff;">
                <h5 class="modal-title fw-bold mb-0" id="importProductsModalLabel">
                    <i class="fas fa-file-import me-2"></i>Import Products
                </h5>
                <button type="button" class="btn-close btn-close-white" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <p class="text-muted small mb-3">
                    Ek saath zyada products add karne ke liye pehle sample template download karein, usmein apni products bharein, aur phir file upload karein.
                </p>
                <div class="mb-3">
                    <a href="{{ route('products.template') }}" class="btn btn-outline-success btn-sm fw-bold" style="border-radius:8px;">
                        <i class="fas fa-download me-1"></i> Download Sample Template
                    </a>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold small">Select CSV File <span class="text-danger">*</span></label>
                    <input type="file" name="csv_file" class="form-control" accept=".csv,.txt" required>
                    <small class="text-muted">Export ki hui CSV file ya sample template (.csv) upload karein.</small>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold small">Import Mode</label>
                    <select name="import_mode" class="form-select" required>
                        <option value="create" selected>Create New &amp; Update Existing Products</option>
                        <option value="update_only">Update Existing Products Only</option>
                    </select>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="auto_create" id="restaurantAutoCreate" value="1" checked>
                    <label class="form-check-label small fw-semibold" for="restaurantAutoCreate">
                        Auto-create missing Departments, Categories, Sub Categories &amp; Brands
                    </label>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-dismiss="modal" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary fw-bold">
                    <i class="fas fa-upload me-1"></i> Validate &amp; Preview
                </button>
            </div>
        </form>
    </div>
</div>

@endsection

@push('scripts')
<div class="modal fade" id="productViewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius:16px; overflow:hidden;">
            <div class="modal-header bg-white px-4 py-3 border-bottom">
                <h5 class="modal-title fw-bold text-dark"><i class="fas fa-box-open text-primary me-2"></i><span id="pvName">Product Details</span></h5>
                <button type="button" class="btn-close" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3 mb-3">
                    <div class="col-6 col-md-4"><div class="text-muted small">Code</div><div class="fw-bold" id="pvCode">-</div></div>
                    <div class="col-6 col-md-4"><div class="text-muted small">Department</div><div class="fw-bold" id="pvDept">-</div></div>
                    <div class="col-6 col-md-4"><div class="text-muted small">Category</div><div class="fw-bold" id="pvCat">-</div></div>
                    <div class="col-6 col-md-4"><div class="text-muted small">Type</div><div class="fw-bold" id="pvType">-</div></div>
                    <div class="col-6 col-md-4"><div class="text-muted small">Sale / Cost Price</div><div class="fw-bold" id="pvPrices">-</div></div>
                    <div class="col-6 col-md-4"><div class="text-muted small">Total Shop Stock</div><div class="fw-bold text-success" id="pvStock">-</div></div>
                </div>
                <div id="pvVariantsWrap" class="d-none">
                    <h6 class="fw-bold text-dark mb-2"><i class="fas fa-layer-group text-info me-1"></i> Variants &amp; Separate Stock</h6>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Variant</th>
                                    <th class="text-end">Sale Price</th>
                                    <th class="text-end">Cost</th>
                                    <th class="text-end">Shop Stock</th>
                                </tr>
                            </thead>
                            <tbody id="pvVariantsBody"></tbody>
                        </table>
                    </div>
                </div>
                <div id="pvNoVariants" class="alert alert-light border small mb-0 d-none">
                    Is product ka koi alag variant nahi hai — default single stock: <strong id="pvDefaultStock">0</strong>
                </div>
                <div id="pvFlavoursWrap" class="mt-3 d-none">
                    <h6 class="fw-bold text-dark mb-2"><i class="fas fa-pepper-hot text-danger me-1"></i> Flavours</h6>
                    <div id="pvFlavoursList" class="d-flex flex-wrap gap-2"></div>
                </div>
            </div>
            <div class="modal-footer bg-light px-4 py-2 border-top">
                <button type="button" class="btn btn-outline-secondary btn-sm px-4" data-dismiss="modal" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
<script>
    $(document).on('click', '.js-view-product', function () {
        var btn = $(this);
        var unit = btn.data('unit') || 'unit';
        $('#pvName').text(btn.data('name'));
        $('#pvCode').text(btn.data('code') || '-');
        $('#pvDept').text(btn.data('department') || '-');
        $('#pvCat').text(btn.data('category') || '-');
        $('#pvType').text(btn.data('type') || '-');
        $('#pvPrices').text('Rs. ' + btn.data('sale') + ' / Rs. ' + btn.data('cost'));
        $('#pvStock').text(btn.data('total-stock') + ' ' + unit);

        var variants = [];
        try {
            var raw = btn.attr('data-variants');
            variants = raw ? JSON.parse(raw) : [];
        } catch (e) { variants = []; }

        var $tbody = $('#pvVariantsBody').empty();
        if (Array.isArray(variants) && variants.length > 0) {
            variants.forEach(function (v) {
                $tbody.append(
                    '<tr>' +
                    '<td class="fw-semibold">' + $('<div>').text(v.name).html() + '</td>' +
                    '<td class="text-end">Rs. ' + v.sale_price + '</td>' +
                    '<td class="text-end text-muted">Rs. ' + v.cost_price + '</td>' +
                    '<td class="text-end fw-bold">' + v.stock + ' ' + $('<div>').text(v.unit).html() + '</td>' +
                    '</tr>'
                );
            });
            $('#pvVariantsWrap').removeClass('d-none');
            $('#pvNoVariants').addClass('d-none');
        } else {
            $('#pvDefaultStock').text(btn.data('default-stock') + ' ' + unit);
            $('#pvVariantsWrap').addClass('d-none');
            $('#pvNoVariants').removeClass('d-none');
        }

        var flavours = [];
        try {
            var rawF = btn.attr('data-flavours');
            flavours = rawF ? JSON.parse(rawF) : [];
        } catch (e) { flavours = []; }

        var $fList = $('#pvFlavoursList').empty();
        if (Array.isArray(flavours) && flavours.length > 0) {
            flavours.forEach(function (f) {
                var extra = parseFloat(String(f.extra_price).replace(/,/g, '')) || 0;
                var label = $('<div>').text(f.name).html() + (extra > 0 ? ' (+Rs. ' + f.extra_price + ')' : '');
                $fList.append('<span class="badge bg-light text-dark border px-3 py-2" style="font-size:0.8rem;">' + label + '</span>');
            });
            $('#pvFlavoursWrap').removeClass('d-none');
        } else {
            $('#pvFlavoursWrap').addClass('d-none');
        }

        $('#productViewModal').modal('show');
    });
</script>
@include('admin_panel.product.partials.quick_actions')
@endpush
