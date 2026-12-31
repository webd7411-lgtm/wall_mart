@extends('admin_panel.layout.app')
@section('content')
<div class="container-fluid py-3" style="background:#f1f5f9; min-height:calc(100vh - 75px);">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div><h5 class="fw-bold mb-0"><i class="fas fa-right-left text-info me-2"></i>Shop Stock Transfer</h5><small class="text-muted">Transfer shop stock to another branch shop (matching product code required).</small></div>
        <a href="{{ route('restaurant.reports.show', 'stock-transfers') }}" class="btn btn-sm btn-outline-secondary">Transfer Report</a>
    </div>
    @if(session('success'))<div class="alert alert-success py-2">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger py-2">{{ $errors->first() }}</div>@endif
    <div class="row g-3">
        @can('stock.transfer.create')
        <div class="col-lg-4"><div class="card border-0 shadow-sm"><div class="card-header bg-white fw-bold">New Transfer</div><div class="card-body">
@php $unitConv = $unitService ?? app(\App\Services\UnitConversionService::class); @endphp
@if($branches->count() > 0)
            <form method="POST" action="{{ route('restaurant.stock_transfers.store') }}">@csrf
                <div class="mb-2"><label class="form-label small fw-bold">Product *</label>
                    <select name="product_id" id="transferProduct" class="form-select form-select-sm" required>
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
                                    <option value="{{ \App\Models\ProductVariant::encodeSelection($p->id, $v->id) }}" data-base-unit="{{ $bu }}" data-units="{{ json_encode($pUnits) }}">{{ $p->item_code }} - {{ $p->item_name }} — {{ $v->name }} (Stock: {{ number_format($vStock, 2) }} {{ $bu }})</option>
                                @endforeach
                            @else
                                @php $dStock = (float)($p->shopStocks->whereNull('variant_id')->sum('quantity') ?? 0); @endphp
                                <option value="{{ $p->id }}" data-base-unit="{{ $bu }}" data-units="{{ json_encode($pUnits) }}">{{ $p->item_code }} - {{ $p->item_name }} (Stock: {{ number_format($dStock, 2) }} {{ $bu }})</option>
                            @endif
                        @endforeach
                    </select>
                </div>
                <div class="mb-2"><label class="form-label small fw-bold">Destination Shop *</label>
                    <select name="to_branch_id" class="form-select form-select-sm" required>
                        <option value="">Select shop</option>
                        @foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach
                    </select>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-7"><label class="form-label small fw-bold">Quantity *</label><input type="number" step="0.001" min="0.001" name="quantity" class="form-control form-control-sm" required></div>
                    <div class="col-5"><label class="form-label small fw-bold">Unit</label><select name="unit" id="transferUnit" class="form-select form-select-sm"><option value="">pcs</option></select></div>
                </div>
                <div class="mb-3"><label class="form-label small fw-bold">Remarks</label><input name="remarks" class="form-control form-control-sm"></div>
                <button class="btn btn-sm btn-info w-100 text-white">Transfer Stock</button>
            </form>
@else
            <div class="text-muted small py-3 text-center">No other shop is available for stock transfer in restaurant mode.</div>
@endif
        </div></div></div>
        @endcan
        <div class="{{ auth()->user()->can('stock.transfer.create') ? 'col-lg-8' : 'col-12' }}"><div class="card border-0 shadow-sm"><div class="card-body p-0 table-responsive">
            <table class="table table-sm table-hover mb-0"><thead class="table-light"><tr><th>Date</th><th>Product</th><th>From</th><th>To</th><th class="text-end">Qty</th><th>Remarks</th></tr></thead><tbody>
            @forelse($transfers as $t)
                <tr><td>{{ $t->created_at?->format('d M Y H:i') }}</td><td>{{ optional($t->product)->item_name ?? '-' }}</td><td>{{ optional($t->fromBranch)->name ?? '-' }}</td><td>{{ optional($t->toBranch)->name ?? '-' }}</td><td class="text-end">{{ number_format((float)$t->quantity, 3) }}</td><td>{{ $t->remarks }}</td></tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">No stock transfers yet.</td></tr>
            @endforelse
            </tbody></table>
        </div></div></div>
    </div>
</div>
<script>
document.getElementById('transferProduct')?.addEventListener('change', function () {
    var opt = this.options[this.selectedIndex];
    var sel = document.getElementById('transferUnit');
    if (!sel) return;
    sel.innerHTML = '';
    if (!opt || !opt.value) { sel.innerHTML = '<option value="">pcs</option>'; return; }
    var units = [];
    try { units = JSON.parse(opt.dataset.units || '[]'); } catch (e) { units = []; }
    if (!units.length) units = [{ label: opt.dataset.baseUnit || 'pcs', is_base: true }];
    units.forEach(function (u) {
        var o = document.createElement('option');
        o.value = u.label;
        o.textContent = u.is_base ? u.label + ' (Base)' : u.label;
        sel.appendChild(o);
    });
});
document.addEventListener('DOMContentLoaded', function () {
    if (window.jQuery && jQuery.fn.select2) {
        jQuery('#transferProduct').select2({ width: '100%', placeholder: 'Select product' })
            .on('select2:select select2:clear', function () { this.dispatchEvent(new Event('change')); });
    }
});
</script>
@endsection
