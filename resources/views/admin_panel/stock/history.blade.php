@extends('admin_panel.layout.app')
@section('content')

<style>
    .sh-page {
        font-family: 'Inter', system-ui, -apple-system, sans-serif;
        color: #1e293b;
        padding-bottom: 40px;
    }
    .sh-header {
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
    .sh-title { font-weight: 800; font-size: 1.3rem; color: #0f172a; margin: 0; letter-spacing: -0.02em; }
    .sh-sub { font-size: 0.82rem; color: #64748b; margin-top: 2px; }
    .sh-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; margin-bottom: 18px; }
    @media (max-width: 992px) { .sh-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 576px) { .sh-stats { grid-template-columns: 1fr; } }
    .sh-stat {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 15px 18px;
        display: flex;
        align-items: center;
        gap: 14px;
        box-shadow: 0 2px 6px rgba(15,23,42,0.03);
    }
    .sh-stat-icon {
        width: 44px; height: 44px; border-radius: 12px;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.12rem; flex-shrink: 0;
    }
    .sh-stat-val { font-size: 1.3rem; font-weight: 800; color: #0f172a; line-height: 1.15; }
    .sh-stat-lbl { font-size: 0.73rem; font-weight: 600; color: #64748b; }
    .sh-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        box-shadow: 0 4px 20px rgba(15,23,42,0.03);
        overflow: hidden;
    }
    .sh-filter { padding: 16px 20px; border-bottom: 1px solid #e2e8f0; background: #f8fafc; }
    .sh-filter-grid {
        display: grid;
        grid-template-columns: 0.8fr 0.8fr 1.2fr 1fr 0.9fr 1.2fr auto;
        gap: 10px;
        align-items: end;
    }
    @media (max-width: 1200px) { .sh-filter-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (max-width: 768px) { .sh-filter-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 576px) { .sh-filter-grid { grid-template-columns: 1fr; } }
    .sh-flabel {
        display: block; font-size: 0.67rem; font-weight: 700; text-transform: uppercase;
        letter-spacing: 0.04em; color: #64748b; margin-bottom: 5px;
    }
    .sh-input {
        width: 100%; border: 1.5px solid #cbd5e1; border-radius: 9px;
        padding: 8px 10px; font-size: 0.83rem; background: #fff; color: #0f172a;
    }
    .sh-input:focus { outline: none; border-color: #6366f1; box-shadow: 0 0 0 3px rgba(99,102,241,0.1); }
    .sh-table-wrap { overflow-x: auto; }
    .sh-table { width: 100%; margin: 0; }
    .sh-table thead th {
        background: #fff; color: #475569; font-size: 0.69rem; font-weight: 700;
        text-transform: uppercase; letter-spacing: 0.04em; padding: 13px 14px;
        border-bottom: 1px solid #e2e8f0; white-space: nowrap;
    }
    .sh-table tbody td {
        padding: 12px 14px; vertical-align: middle; font-size: 0.84rem;
        border-bottom: 1px solid #f1f5f9;
    }
    .sh-table tbody tr:hover { background: #f8fafc; }
    .sh-name { font-weight: 700; color: #0f172a; line-height: 1.25; }
    .sh-meta { font-size: 0.7rem; color: #64748b; margin-top: 2px; }
    .sh-badge {
        display: inline-flex; align-items: center; gap: 5px; padding: 3px 9px;
        border-radius: 999px; font-size: 0.69rem; font-weight: 700; white-space: nowrap;
    }
    .sh-badge.in { background: #ecfdf5; color: #059669; }
    .sh-badge.out { background: #fef2f2; color: #dc2626; }
    .sh-badge.adjustment { background: #fffbeb; color: #d97706; }
    .sh-badge.other { background: #eff6ff; color: #2563eb; }
    .sh-qty { font-weight: 800; white-space: nowrap; }
    .sh-qty.pos { color: #059669; }
    .sh-qty.neg { color: #dc2626; }
    .sh-pagination {
        padding: 14px 18px; border-top: 1px solid #e2e8f0;
        display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;
    }
    .sh-pagination .showing { font-size: 0.78rem; color: #64748b; }
</style>

<div class="sh-page container-fluid px-3 px-md-4 pt-3">

    <div class="sh-header">
        <div>
            <h3 class="sh-title"><i class="fas fa-history text-primary me-2"></i>Stock Movement History</h3>
            <div class="sh-sub">Restaurant shop stock ki tamam In / Out / Adjustment entries — stock-in aur recipe consumption sab yahan dikhengi.</div>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('stock_in.index') }}" class="btn btn-primary" style="border-radius:10px; font-weight:700; background:linear-gradient(135deg,#4f46e5 0%,#3730a3 100%); border:none;">
                <i class="fas fa-plus me-1"></i> New Stock In
            </a>
            <a href="{{ route('product') }}" class="btn btn-outline-secondary" style="border-radius:10px; font-weight:600;">
                <i class="fas fa-arrow-left me-1"></i> Products / Menu
            </a>
        </div>
    </div>

    <div class="sh-stats">
        <div class="sh-stat">
            <div class="sh-stat-icon" style="background:#eef2ff; color:#4f46e5;"><i class="fas fa-list-ul"></i></div>
            <div>
                <div class="sh-stat-val">{{ number_format($totalEntries) }}</div>
                <div class="sh-stat-lbl">Total Entries</div>
            </div>
        </div>
        <div class="sh-stat">
            <div class="sh-stat-icon" style="background:#ecfdf5; color:#059669;"><i class="fas fa-arrow-down"></i></div>
            <div>
                <div class="sh-stat-val">{{ number_format((float) $totalIn, 3) }}</div>
                <div class="sh-stat-lbl">Total Stock In Qty</div>
            </div>
        </div>
        <div class="sh-stat">
            <div class="sh-stat-icon" style="background:#fef2f2; color:#dc2626;"><i class="fas fa-arrow-up"></i></div>
            <div>
                <div class="sh-stat-val">{{ number_format(abs((float) $totalOut), 3) }}</div>
                <div class="sh-stat-lbl">Total Stock Out Qty</div>
            </div>
        </div>
        <div class="sh-stat">
            <div class="sh-stat-icon" style="background:#fffbeb; color:#d97706;"><i class="fas fa-sliders-h"></i></div>
            <div>
                <div class="sh-stat-val">{{ number_format((float) $totalAdjustment, 3) }}</div>
                <div class="sh-stat-lbl">Adjustment Qty</div>
            </div>
        </div>
    </div>

    <div class="sh-card">
        <div class="sh-filter">
            <form method="GET" action="{{ route('stock_in.history') }}">
                <div class="sh-filter-grid">
                    <div>
                        <label class="sh-flabel">From Date</label>
                        <input type="date" name="date_from" class="sh-input" value="{{ request('date_from') }}">
                    </div>
                    <div>
                        <label class="sh-flabel">To Date</label>
                        <input type="date" name="date_to" class="sh-input" value="{{ request('date_to') }}">
                    </div>
                    <div>
                        <label class="sh-flabel">Product / Raw Material</label>
                        <select name="product_id" class="sh-input">
                            <option value="">All Products</option>
                            @foreach ($products as $product)
                                @php $pVars = $product->activeVariants ?? collect(); @endphp
                                @if ($pVars->count() > 0)
                                    @foreach ($pVars as $v)
                                        @php $optVal = \App\Models\ProductVariant::encodeSelection($product->id, $v->id); @endphp
                                        <option value="{{ $optVal }}" {{ (string) request('product_id') === $optVal ? 'selected' : '' }}>
                                            {{ $product->item_name }} — {{ $v->name }}
                                        </option>
                                    @endforeach
                                @else
                                    <option value="{{ $product->id }}" {{ (string) request('product_id') === (string) $product->id ? 'selected' : '' }}>
                                        {{ $product->item_name }}
                                    </option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="sh-flabel">Department</label>
                        <select name="department_id" class="sh-input">
                            <option value="">All Departments</option>
                            @foreach ($departments as $department)
                                <option value="{{ $department->id }}" {{ (string) request('department_id') === (string) $department->id ? 'selected' : '' }}>
                                    {{ $department->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="sh-flabel">Type</label>
                        <select name="type" class="sh-input">
                            <option value="">All Types</option>
                            <option value="in" {{ request('type') === 'in' ? 'selected' : '' }}>Stock In</option>
                            <option value="out" {{ request('type') === 'out' ? 'selected' : '' }}>Stock Out</option>
                            <option value="adjustment" {{ request('type') === 'adjustment' ? 'selected' : '' }}>Adjustment</option>
                        </select>
                    </div>
                    <div>
                        <label class="sh-flabel">Search Note / Reason</label>
                        <input type="text" name="search" class="sh-input" value="{{ request('search') }}" placeholder="e.g. Opening Stock">
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-sm" style="border-radius:9px; font-weight:600; padding:8px 12px;">
                            <i class="fas fa-search"></i>
                        </button>
                        <a href="{{ route('stock_in.history') }}" class="btn btn-outline-secondary btn-sm" style="border-radius:9px; font-weight:600; padding:8px 12px;">
                            Clear
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <div class="sh-table-wrap">
            <table class="table sh-table">
                <thead>
                    <tr>
                        <th style="width:150px;">Date &amp; Time</th>
                        <th>Product / Raw Material</th>
                        <th>Department</th>
                        <th>Type</th>
                        <th class="text-end">Quantity</th>
                        <th>Reason</th>
                        <th>Note</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($movements as $movement)
                        @php
                            $qty = (float) $movement->qty;
                            $typeClass = in_array($movement->type, ['in', 'out', 'adjustment']) ? $movement->type : 'other';
                        @endphp
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $movement->created_at ? $movement->created_at->format('d M Y') : '-' }}</div>
                                <div class="sh-meta">{{ $movement->created_at ? $movement->created_at->format('h:i A') : '' }}</div>
                            </td>
                            <td>
                                <div class="sh-name">
                                    {{ optional($movement->product)->item_name ?? 'Deleted Product' }}
                                    @if ($movement->variant)
                                        <span class="badge bg-light text-primary border ms-1" style="font-size:0.7rem;">{{ $movement->variant->name }}</span>
                                    @endif
                                </div>
                                <div class="sh-meta">{{ optional($movement->product)->item_code ?? '' }}</div>
                            </td>
                            <td>
                                @if (optional($movement->product)->department)
                                    <span class="fw-semibold text-dark">{{ $movement->product->department->name }}</span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td>
                                <span class="sh-badge {{ $typeClass }}">
                                    @if ($movement->type === 'in')
                                        <i class="fas fa-arrow-down"></i>
                                    @elseif ($movement->type === 'out')
                                        <i class="fas fa-arrow-up"></i>
                                    @else
                                        <i class="fas fa-sliders-h"></i>
                                    @endif
                                    {{ $movement->movementTypeLabel() }}
                                </span>
                            </td>
                            <td class="text-end">
                                <span class="sh-qty {{ $qty >= 0 ? 'pos' : 'neg' }}">
                                    {{ $qty > 0 ? '+' : '' }}{{ number_format($qty, 3) }}
                                    <span class="fw-normal text-muted" style="font-size:.7rem;">{{ optional($movement->product)->unit_label ?? '' }}</span>
                                </span>
                            </td>
                            <td>{{ $movement->refTypeLabel() }}</td>
                            <td class="text-muted" style="max-width:240px;">{{ $movement->note ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="fas fa-history fa-2x mb-3 d-block" style="opacity:.3;"></i>
                                Koi stock movement nahi mili. Naya Stock In karein ya filters clear karein.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="sh-pagination">
            <span class="showing">
                @if ($movements->count())
                    Showing <strong>{{ $movements->firstItem() }}</strong> to <strong>{{ $movements->lastItem() }}</strong>
                    of <strong>{{ $movements->total() }}</strong> entries
                @else
                    Showing 0 entries
                @endif
            </span>
            {{ $movements->appends(request()->query())->links() }}
        </div>
    </div>
</div>

@endsection
