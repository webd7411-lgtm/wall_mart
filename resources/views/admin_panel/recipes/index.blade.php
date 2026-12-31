@extends('admin_panel.layout.app')
@section('content')

<style>
    .rc-page {
        font-family: 'Inter', system-ui, -apple-system, sans-serif;
        color: #1e293b;
        padding-bottom: 40px;
    }
    .rc-header {
        background: #fff;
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
    .rc-title { font-weight: 800; font-size: 1.3rem; color: #0f172a; margin: 0; letter-spacing: -0.02em; }
    .rc-sub { font-size: 0.82rem; color: #64748b; margin-top: 2px; }
    .rc-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; margin-bottom: 18px; }
    @media (max-width: 992px) { .rc-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 576px) { .rc-stats { grid-template-columns: 1fr; } }
    .rc-stat {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 15px 18px;
        display: flex;
        align-items: center;
        gap: 14px;
        box-shadow: 0 2px 6px rgba(15,23,42,0.03);
    }
    .rc-stat-icon {
        width: 44px; height: 44px; border-radius: 12px;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.12rem; flex-shrink: 0;
    }
    .rc-stat-val { font-size: 1.35rem; font-weight: 800; color: #0f172a; line-height: 1.15; }
    .rc-stat-lbl { font-size: 0.73rem; font-weight: 600; color: #64748b; }
    .rc-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        box-shadow: 0 4px 20px rgba(15,23,42,0.03);
        overflow: hidden;
    }
    .rc-filter { padding: 16px 20px; border-bottom: 1px solid #e2e8f0; background: #f8fafc; }
    .rc-filter-grid {
        display: grid;
        grid-template-columns: 1.4fr 1fr 1fr auto;
        gap: 10px;
        align-items: end;
    }
    @media (max-width: 768px) { .rc-filter-grid { grid-template-columns: 1fr 1fr; } }
    @media (max-width: 576px) { .rc-filter-grid { grid-template-columns: 1fr; } }
    .rc-flabel {
        display: block; font-size: 0.67rem; font-weight: 700; text-transform: uppercase;
        letter-spacing: 0.04em; color: #64748b; margin-bottom: 5px;
    }
    .rc-input {
        width: 100%; border: 1.5px solid #cbd5e1; border-radius: 9px;
        padding: 8px 10px; font-size: 0.83rem; background: #fff; color: #0f172a;
    }
    .rc-input:focus { outline: none; border-color: #6366f1; box-shadow: 0 0 0 3px rgba(99,102,241,0.1); }
    .rc-table-wrap { overflow-x: auto; }
    .rc-table { width: 100%; margin: 0; }
    .rc-table thead th {
        background: #fff; color: #475569; font-size: 0.69rem; font-weight: 700;
        text-transform: uppercase; letter-spacing: 0.04em; padding: 13px 14px;
        border-bottom: 1px solid #e2e8f0; white-space: nowrap;
    }
    .rc-table tbody td {
        padding: 12px 14px; vertical-align: middle; font-size: 0.84rem;
        border-bottom: 1px solid #f1f5f9;
    }
    .rc-table tbody tr:hover { background: #f8fafc; }
    .rc-name { font-weight: 700; color: #0f172a; line-height: 1.25; }
    .rc-meta { font-size: 0.7rem; color: #64748b; margin-top: 2px; }
    .rc-badge {
        display: inline-flex; align-items: center; gap: 5px; padding: 3px 9px;
        border-radius: 999px; font-size: 0.69rem; font-weight: 700; white-space: nowrap;
    }
    .rc-badge.assigned { background: #ecfdf5; color: #059669; }
    .rc-badge.unassigned { background: #fffbeb; color: #d97706; }
    .rc-components { display: flex; flex-wrap: wrap; gap: 5px; max-width: 360px; }
    .rc-component-chip {
        display: inline-flex; align-items: center; gap: 4px; padding: 2px 7px;
        border-radius: 7px; background: #f1f5f9; color: #334155;
        font-size: 0.68rem; font-weight: 600; white-space: nowrap;
    }
    .rc-action-form { display: inline; }
    .btn-rc-sm { border-radius: 8px; font-size: 0.78rem; font-weight: 600; padding: 5px 11px; }
</style>

<div class="rc-page container-fluid px-3 px-md-4 pt-3">

    <div class="rc-header">
        <div>
            <h3 class="rc-title"><i class="fas fa-blender text-warning me-2"></i>Recipes</h3>
            <div class="rc-sub">Recipe-based menu items ke liye raw materials aur quantities set karein. Sale hone par yahi raw materials deduct honge.</div>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('recipes.create') }}" class="btn btn-primary" style="border-radius:10px; font-weight:700; background:linear-gradient(135deg,#4f46e5 0%,#3730a3 100%); border:none;">
                <i class="fas fa-plus me-1"></i> Assign New Recipe
            </a>
            <a href="{{ route('product') }}" class="btn btn-outline-secondary" style="border-radius:10px; font-weight:600;">
                <i class="fas fa-arrow-left me-1"></i> Products / Menu
            </a>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success mb-3" style="border-radius:12px;"><i class="fas fa-check-circle me-2"></i>{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger mb-3" style="border-radius:12px;"><i class="fas fa-exclamation-circle me-2"></i>{{ session('error') }}</div>
    @endif

    <div class="rc-stats">
        <div class="rc-stat">
            <div class="rc-stat-icon" style="background:#fffbeb; color:#d97706;"><i class="fas fa-blender"></i></div>
            <div>
                <div class="rc-stat-val">{{ $totalMenuItems }}</div>
                <div class="rc-stat-lbl">Recipe-Based Menu Items</div>
            </div>
        </div>
        <div class="rc-stat">
            <div class="rc-stat-icon" style="background:#ecfdf5; color:#059669;"><i class="fas fa-check-circle"></i></div>
            <div>
                <div class="rc-stat-val">{{ $assignedCount }}</div>
                <div class="rc-stat-lbl">Recipes Assigned</div>
            </div>
        </div>
        <div class="rc-stat">
            <div class="rc-stat-icon" style="background:#fef2f2; color:#dc2626;"><i class="fas fa-exclamation-circle"></i></div>
            <div>
                <div class="rc-stat-val">{{ $unassignedCount }}</div>
                <div class="rc-stat-lbl">Not Assigned</div>
            </div>
        </div>
        <div class="rc-stat">
            <div class="rc-stat-icon" style="background:#eef2ff; color:#4f46e5;"><i class="fas fa-seedling"></i></div>
            <div>
                <div class="rc-stat-val">{{ $rawMaterialsCount }}</div>
                <div class="rc-stat-lbl">Raw Materials</div>
            </div>
        </div>
    </div>

    <div class="rc-card">
        <div class="rc-filter">
            <form method="GET" action="{{ route('recipes.index') }}">
                <div class="rc-filter-grid">
                    <div>
                        <label class="rc-flabel">Search</label>
                        <input type="text" name="search" class="rc-input" value="{{ request('search') }}" placeholder="Menu item name, code...">
                    </div>
                    <div>
                        <label class="rc-flabel">Department</label>
                        <select name="department_id" class="rc-input">
                            <option value="">All Departments</option>
                            @foreach ($departments as $department)
                                <option value="{{ $department->id }}" {{ (string) request('department_id') === (string) $department->id ? 'selected' : '' }}>
                                    {{ $department->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="rc-flabel">Recipe Status</label>
                        <select name="assignment" class="rc-input">
                            <option value="">All</option>
                            <option value="assigned" {{ request('assignment') === 'assigned' ? 'selected' : '' }}>Assigned</option>
                            <option value="unassigned" {{ request('assignment') === 'unassigned' ? 'selected' : '' }}>Not Assigned</option>
                        </select>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-sm" style="border-radius:9px; font-weight:600; padding:8px 12px;">
                            <i class="fas fa-search"></i>
                        </button>
                        <a href="{{ route('recipes.index') }}" class="btn btn-outline-secondary btn-sm" style="border-radius:9px; font-weight:600; padding:8px 12px;">Clear</a>
                    </div>
                </div>
            </form>
        </div>

        <div class="rc-table-wrap">
            <table class="table rc-table">
                <thead>
                    <tr>
                        <th>Menu Item</th>
                        <th>Department</th>
                        <th class="text-end">Sale Price</th>
                        <th>Recipe Status</th>
                        <th>Raw Material Components</th>
                        <th class="text-end" style="width:190px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $product)
                        <tr>
                            <td>
                                <div class="rc-name">{{ $product->item_name }}</div>
                                <div class="rc-meta">
                                    {{ $product->item_code }}
                                    @if ($product->category_relation) &middot; {{ $product->category_relation->name }} @endif
                                </div>
                            </td>
                            <td>
                                @if ($product->department)
                                    <span class="fw-semibold text-dark">{{ $product->department->name }}</span>
                                @else
                                    <span class="text-muted">Unassigned</span>
                                @endif
                            </td>
                            <td class="text-end fw-semibold">Rs. {{ number_format((float) ($product->sale_price_per_piece ?: $product->sale_price_per_box), 2) }}</td>
                            <td>
                                @if ($product->recipe)
                                    <span class="rc-badge assigned"><i class="fas fa-check"></i> Assigned</span>
                                @else
                                    <span class="rc-badge unassigned"><i class="fas fa-exclamation"></i> Not Assigned</span>
                                @endif
                            </td>
                            <td>
                                @if ($product->recipe && $product->recipe->items->count())
                                    <div class="rc-components">
                                        @foreach ($product->recipe->items as $item)
                                            <span class="rc-component-chip">
                                                {{ optional($item->rawMaterial)->item_name ?? 'Deleted Material' }}
                                                {{ number_format((float) $item->quantity, 3) }}
                                                {{ optional($item->rawMaterial)->unit_label ?? '' }}
                                                @if ($item->variant)
                                                    <span class="badge bg-info text-dark ms-1" style="font-size:0.65rem;">{{ $item->variant->name }}</span>
                                                @endif
                                                @if ($item->order_types && $item->order_types !== \App\Models\RecipeItem::ORDER_TYPE_ALL)
                                                    <span class="badge bg-warning text-dark ms-1" style="font-size:0.65rem;">{{ $item->orderTypeLabel() }}</span>
                                                @endif
                                            </span>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="text-muted">No components</span>
                                @endif
                            </td>
                            <td class="text-end">
                                @if ($product->recipe)
                                    @can('recipes.edit')
                                    <a href="{{ route('recipes.edit', $product->recipe->id) }}" class="btn btn-outline-primary btn-rc-sm">
                                        <i class="fas fa-pencil-alt me-1"></i> Edit Recipe
                                    </a>
                                    @endcan
                                    @can('recipes.delete')
                                    <form action="{{ route('recipes.destroy', $product->recipe->id) }}" method="POST" class="rc-action-form"
                                        onsubmit="return confirm('Delete recipe for {{ addslashes($product->item_name) }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-rc-sm" title="Delete Recipe">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </form>
                                    @endcan
                                @else
                                    @can('recipes.create')
                                    <a href="{{ route('recipes.create', ['product_id' => $product->id]) }}" class="btn btn-primary btn-rc-sm">
                                        <i class="fas fa-plus me-1"></i> Assign Recipe
                                    </a>
                                    @endcan
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="fas fa-blender fa-2x mb-3 d-block" style="opacity:.3;"></i>
                                Koi recipe-based menu item nahi mila.<br>
                                Product form me Product Type <strong>"Menu Item - Recipe Based"</strong> select karke menu item banayein.
                                <div class="mt-3">
                                    <a href="{{ route('store') }}" class="btn btn-primary btn-sm" style="border-radius:8px;">Add Recipe-Based Menu Item</a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@endsection
