@extends('admin_panel.layout.app')
@section('content')
<div class="container-fluid py-3" style="background:#f1f5f9; min-height:calc(100vh - 75px);">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div><h5 class="fw-bold mb-0"><i class="fas fa-trash text-danger me-2"></i>Waste / Damage Entry</h5><small class="text-muted">Deduct wasted or damaged shop stock.</small></div>
        <div class="d-flex gap-2">
            <a href="{{ route('restaurant.stock_adjustment.index') }}" class="btn btn-sm btn-outline-secondary">Stock Adjustment</a>
            <a href="{{ route('restaurant.reports.show', 'waste') }}" class="btn btn-sm btn-outline-danger">Waste Report</a>
        </div>
    </div>
    @if(session('success'))<div class="alert alert-success py-2">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger py-2">{{ $errors->first() }}</div>@endif
    <div class="row g-3">
        <div class="col-lg-4"><div class="card border-0 shadow-sm"><div class="card-header bg-white fw-bold">New Waste Entry</div><div class="card-body">
@php $unitConv = $unitService ?? app(\App\Services\UnitConversionService::class); @endphp
            <form method="POST" action="{{ route('restaurant.stock_waste.store') }}">@csrf
                <div class="mb-2"><label class="form-label small fw-bold">Product *</label>
                    <select name="product_id" id="wasteProduct" class="form-select form-select-sm" required>
                        <option value="">Select product</option>
                        @foreach($products as $p)
                            @php $bu = $unitConv->baseUnitLabel($p); @endphp
                            <option value="{{ $p->id }}" data-base-unit="{{ $bu }}" data-units="{{ $unitConv->unitsJsonForProduct($p) }}">{{ $p->item_name }} ({{ $bu }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-7"><label class="form-label small fw-bold">Quantity *</label><input type="number" step="0.001" min="0.001" name="quantity" class="form-control form-control-sm" required></div>
                    <div class="col-5"><label class="form-label small fw-bold">Unit</label><select name="unit" id="wasteUnit" class="form-select form-select-sm"><option value="">pcs</option></select></div>
                </div>
                <div class="mb-3"><label class="form-label small fw-bold">Reason / Note</label><input name="note" class="form-control form-control-sm" placeholder="e.g. expired, burnt, spilled"></div>
                <button class="btn btn-sm btn-danger w-100">Save Waste</button>
            </form>
        </div></div></div>
        <div class="col-lg-8"><div class="card border-0 shadow-sm"><div class="card-body p-0 table-responsive">
            <table class="table table-sm table-hover mb-0"><thead class="table-light"><tr><th>Date</th><th>Product</th><th class="text-end">Qty</th><th>Note</th></tr></thead><tbody>
            @forelse($entries as $e)
                <tr><td>{{ $e->created_at?->format('d M Y H:i') }}</td><td>{{ optional($e->product)->item_name ?? '-' }}</td><td class="text-end text-danger fw-bold">{{ number_format(abs((float)$e->qty), 3) }}</td><td>{{ $e->note }}</td></tr>
            @empty
                <tr><td colspan="4" class="text-center text-muted py-4">No waste entries yet.</td></tr>
            @endforelse
            </tbody></table>
        </div></div></div>
    </div>
</div>
<script>
document.getElementById('wasteProduct')?.addEventListener('change', function () {
    var opt = this.options[this.selectedIndex];
    var sel = document.getElementById('wasteUnit');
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
</script>
@endsection
