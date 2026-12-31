@extends('admin_panel.layout.app')
@section('content')
<div class="container-fluid py-3" style="background:#f1f5f9; min-height:calc(100vh - 75px);">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div><h5 class="fw-bold mb-0"><i class="fas fa-sliders text-warning me-2"></i>Stock Adjustment Entry</h5><small class="text-muted">Set exact shop stock quantity with audit note.</small></div>
        <div class="d-flex gap-2">
            <a href="{{ route('restaurant.stock_waste.index') }}" class="btn btn-sm btn-outline-secondary">Waste Entry</a>
            <a href="{{ route('restaurant.reports.show', 'stock-adjustments') }}" class="btn btn-sm btn-outline-warning">Adjustment Report</a>
        </div>
    </div>
    @if(session('success'))<div class="alert alert-success py-2">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger py-2">{{ $errors->first() }}</div>@endif
    <div class="row g-3">
        @can('stock.adjust.create')
        <div class="col-lg-4"><div class="card border-0 shadow-sm"><div class="card-header bg-white fw-bold">New Adjustment</div><div class="card-body">
@php $unitConv = $unitService ?? app(\App\Services\UnitConversionService::class); @endphp
            <form method="POST" action="{{ route('restaurant.stock_adjustment.store') }}">@csrf
                <div class="mb-2"><label class="form-label small fw-bold">Product *</label>
                    <select name="product_id" id="adjProduct" class="form-select form-select-sm" required>
                        <option value="">Select product</option>
                        @foreach($products as $p)
                            @php
                                $bu = $unitConv->baseUnitLabel($p);
                                $pUnits = [['label' => $bu, 'factor' => 1, 'is_base' => true]];
                                if (!empty($p->sub_unit_label) && (float)($p->sub_unit_conversion ?? 0) > 0 && strtolower(trim($p->sub_unit_label)) !== strtolower(trim($bu))) {
                                    $pUnits[] = ['label' => trim($p->sub_unit_label), 'factor' => (float)$p->sub_unit_conversion, 'is_base' => false];
                                }
                                $pVars = $p->activeVariants ?? collect();
                            @endphp
                            @if($pVars->count() > 0)
                                @foreach($pVars as $v)
                                    @php $vStock = (float)($v->shopStocks->sum('quantity') ?? 0); @endphp
                                    <option value="{{ \App\Models\ProductVariant::encodeSelection($p->id, $v->id) }}" data-stock="{{ $vStock }}" data-base-unit="{{ $bu }}" data-units="{{ json_encode($pUnits) }}">{{ $p->item_name }} — {{ $v->name }} (Stock: {{ number_format($vStock, 2) }} {{ $bu }})</option>
                                @endforeach
                            @else
                                @php $dStock = (float)($p->shopStocks->whereNull('variant_id')->sum('quantity') ?? 0); @endphp
                                <option value="{{ $p->id }}" data-stock="{{ $dStock }}" data-base-unit="{{ $bu }}" data-units="{{ json_encode($pUnits) }}">{{ $p->item_name }} (Stock: {{ number_format($dStock, 2) }} {{ $bu }})</option>
                            @endif
                        @endforeach
                    </select>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-7"><label class="form-label small fw-bold">New Quantity *</label><input type="number" step="0.001" min="0" name="new_quantity" id="adjQty" class="form-control form-control-sm" required></div>
                    <div class="col-5"><label class="form-label small fw-bold">Unit</label><select name="unit" id="adjUnit" class="form-select form-select-sm"><option value="">pcs</option></select></div>
                </div>
                <div class="mb-3"><label class="form-label small fw-bold">Note</label><input name="note" class="form-control form-control-sm" placeholder="e.g. physical count correction"></div>
                <button class="btn btn-sm btn-warning w-100">Save Adjustment</button>
            </form>
        </div></div></div>
        @endcan
        <div class="{{ auth()->user()->can('stock.adjust.create') ? 'col-lg-8' : 'col-12' }}"><div class="card border-0 shadow-sm"><div class="card-body p-0 table-responsive">
            <table class="table table-sm table-hover mb-0"><thead class="table-light"><tr><th>Date</th><th>Product</th><th class="text-end">Change</th><th>Note</th></tr></thead><tbody>
            @forelse($entries as $e)
                <tr><td>{{ $e->created_at?->format('d M Y H:i') }}</td><td>{{ optional($e->product)->item_name ?? '-' }}@if($e->variant) <span class="badge bg-light text-primary border">{{ $e->variant->name }}</span>@endif</td><td class="text-end fw-bold {{ (float)$e->qty >= 0 ? 'text-success' : 'text-danger' }}">{{ (float)$e->qty > 0 ? '+' : '' }}{{ number_format((float)$e->qty, 3) }}</td><td>{{ $e->note }}</td></tr>
            @empty
                <tr><td colspan="4" class="text-center text-muted py-4">No adjustments yet.</td></tr>
            @endforelse
            </tbody></table>
        </div></div></div>
    </div>
</div>
<script>
document.getElementById('adjProduct')?.addEventListener('change', function () {
    const opt = this.options[this.selectedIndex];
    const s = opt?.dataset.stock;
    if (s !== undefined) document.getElementById('adjQty').value = s;
    const sel = document.getElementById('adjUnit');
    if (!sel) return;
    sel.innerHTML = '';
    if (!opt || !opt.value) { sel.innerHTML = '<option value="">pcs</option>'; return; }
    let units = [];
    try { units = JSON.parse(opt.dataset.units || '[]'); } catch (e) { units = []; }
    if (!units.length) units = [{ label: opt.dataset.baseUnit || 'pcs', is_base: true }];
    units.forEach(function (u) {
        const o = document.createElement('option');
        o.value = u.label;
        o.textContent = u.is_base ? u.label + ' (Base)' : u.label;
        sel.appendChild(o);
    });
});
document.addEventListener('DOMContentLoaded', function () {
    if (window.jQuery && jQuery.fn.select2) {
        jQuery('#adjProduct').select2({ width: '100%', placeholder: 'Select product' })
            .on('select2:select select2:clear', function () { this.dispatchEvent(new Event('change')); });
    }
});
</script>
@endsection
