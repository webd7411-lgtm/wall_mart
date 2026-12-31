@extends('admin_panel.layout.app')
@section('content')
<div class="container-fluid py-3" style="background:#f1f5f9; min-height:calc(100vh - 75px);">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div><h5 class="fw-bold mb-0"><i class="fas fa-cash-register text-success me-2"></i>Cash Float &amp; Till / Shift</h5><small class="text-muted">Open till with cash float, record cash in/out, and close shift.</small></div>
        <div class="d-flex gap-2">
            <a href="{{ route('restaurant.reports.show', 'till-summary') }}" class="btn btn-sm btn-outline-secondary">Till Summary</a>
            <a href="{{ route('restaurant.reports.show', 'cash-float') }}" class="btn btn-sm btn-outline-secondary">Cash Float Report</a>
        </div>
    </div>
    @if(session('success'))<div class="alert alert-success py-2">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger py-2">{{ session('error') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger py-2">{{ $errors->first() }}</div>@endif
    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm mb-3"><div class="card-header bg-white fw-bold">{{ $activeShift ? 'Active Till' : 'Open Till' }}</div><div class="card-body">
                @if($activeShift)
                    <div class="d-flex justify-content-between small mb-1"><span>Opened</span><b>{{ $activeShift->opened_at }}</b></div>
                    <div class="d-flex justify-content-between small mb-1"><span>Opening Cash Float</span><b>Rs {{ number_format((float)$activeShift->opening_balance, 2) }}</b></div>
                    <div class="d-flex justify-content-between small mb-1"><span>Cash Sales (posted)</span><b class="text-success">+ Rs {{ number_format($cashSales, 2) }}</b></div>
                    @if(!empty($totals['cashOutflows']))
                        <div class="d-flex justify-content-between small mb-1"><span>Cash Pay Outs &amp; Refunds</span><b class="text-danger">- Rs {{ number_format((float)$totals['cashOutflows'], 2) }}</b></div>
                    @endif
                    <div class="d-flex justify-content-between small mb-2 pt-1 border-top"><span class="fw-bold">Expected Cash in Drawer</span><b class="text-primary">Rs {{ number_format((float)($totals['expected'] ?? 0), 2) }}</b></div>
                    @canany(['restaurant.till.close', 'restaurant.till.edit'])
                    <form method="POST" action="{{ route('restaurant.till.close') }}">@csrf
                        <label class="form-label small fw-bold">Actual Cash in Drawer</label>
                        <input type="number" step="0.01" min="0" name="actual_balance" class="form-control form-control-sm mb-2" required>
                        <button class="btn btn-sm btn-danger w-100" onclick="return confirm('Close till?')">Close Till</button>
                    </form>
                    @endcanany
                @else
                    @canany(['restaurant.till.open', 'restaurant.till.create'])
                    <form method="POST" action="{{ route('restaurant.till.open') }}">@csrf
                        <label class="form-label small fw-bold">Opening Cash Float *</label>
                        <input type="number" step="0.01" min="0" name="opening_balance" class="form-control form-control-sm mb-2" required>
                        <button class="btn btn-sm btn-success w-100">Open Till</button>
                    </form>
                    @else
                        <div class="text-muted small">Till is currently closed.</div>
                    @endcanany
                @endif
            </div></div>
            @if($activeShift)
            @canany(['restaurant.till.transaction', 'restaurant.till.edit'])
            <div class="card border-0 shadow-sm"><div class="card-header bg-white fw-bold">Add Cash In / Out</div><div class="card-body">
                <form method="POST" action="{{ route('restaurant.till.transaction') }}">@csrf
                    <div class="row g-2 mb-2">
                        <div class="col-6"><label class="form-label small fw-bold">Type</label><select name="type" class="form-select form-select-sm"><option value="in">Cash In</option><option value="out">Cash Out</option></select></div>
                        <div class="col-6"><label class="form-label small fw-bold">Category</label><input name="category" value="cash_float" class="form-control form-control-sm" required></div>
                    </div>
                    <div class="mb-2"><label class="form-label small fw-bold">Amount *</label><input type="number" step="0.01" min="0.01" name="amount" class="form-control form-control-sm" required></div>
                    <div class="mb-2"><label class="form-label small fw-bold">Description</label><input name="description" class="form-control form-control-sm"></div>
                    <button class="btn btn-sm btn-primary w-100">Save Entry</button>
                </form>
            </div></div>
            @endcanany
            @endif
        </div>
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm mb-3"><div class="card-header bg-white fw-bold">Current Till Drawer Entries</div><div class="card-body p-0 table-responsive">
                <table class="table table-sm mb-0"><thead class="table-light"><tr><th>Time</th><th>Type</th><th>Category</th><th class="text-end">Amount</th><th>Note</th></tr></thead><tbody>
                @forelse($drawerLogs as $d)
                    <tr><td>{{ $d->created_at?->format('H:i') }}</td><td><span class="badge {{ $d->type==='in' ? 'bg-success' : 'bg-danger' }}">{{ strtoupper($d->type) }}</span></td><td>{{ $d->category }}</td><td class="text-end">{{ number_format((float)$d->amount, 2) }}</td><td>{{ $d->description }}</td></tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-3">No entries.</td></tr>
                @endforelse
                </tbody></table>
            </div></div>
            <div class="card border-0 shadow-sm"><div class="card-header bg-white fw-bold">Recent Closed Shifts</div><div class="card-body p-0 table-responsive">
                <table class="table table-sm mb-0"><thead class="table-light"><tr><th>Opened</th><th>Closed</th><th class="text-end">Opening</th><th class="text-end">Expected</th><th class="text-end">Actual</th><th class="text-end">Diff</th></tr></thead><tbody>
                @forelse($closings as $c)
                    <tr><td>{{ $c->opened_at?->format('d M Y H:i') }}</td><td>{{ $c->closed_at?->format('d M Y H:i') ?? 'OPEN' }}</td><td class="text-end">{{ number_format((float)$c->opening_balance, 2) }}</td><td class="text-end">{{ number_format((float)$c->expected_balance, 2) }}</td><td class="text-end">{{ number_format((float)$c->actual_balance, 2) }}</td><td class="text-end {{ (float)$c->difference < 0 ? 'text-danger' : 'text-success' }}">{{ number_format((float)$c->difference, 2) }}</td></tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-3">No shifts yet.</td></tr>
                @endforelse
                </tbody></table>
            </div></div>
        </div>
    </div>
</div>
@endsection
