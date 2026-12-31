@extends('admin_panel.layout.app')
@section('content')
<div class="container-fluid py-3" style="background:#f1f5f9; min-height:calc(100vh - 75px);">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div><h5 class="fw-bold mb-0"><i class="fas fa-clock text-primary me-2"></i>Employee Clocking</h5><small class="text-muted">Clock in/out staff shifts.</small></div>
        <div class="d-flex gap-2">
            <a href="{{ route('restaurant.shifts.index') }}" class="btn btn-sm btn-outline-secondary">Manage Shifts</a>
            <a href="{{ route('restaurant.reports.show', 'employee-clocking') }}" class="btn btn-sm btn-outline-primary">Clocking Report</a>
        </div>
    </div>
    @if(session('success'))<div class="alert alert-success py-2">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger py-2">{{ $errors->first() }}</div>@endif
    <div class="row g-3">
        @can('restaurant.clocking.create')
        <div class="col-lg-4"><div class="card border-0 shadow-sm"><div class="card-header bg-white fw-bold">Clock In</div><div class="card-body">
            <form method="POST" action="{{ route('restaurant.clocking.in') }}">@csrf
                <div class="mb-2"><label class="form-label small fw-bold">Staff User (optional)</label>
                    <select name="user_id" id="clockUser" class="form-select form-select-sm">
                        <option value="">-- Custom Name --</option>
                        @foreach($staff as $u)<option value="{{ $u->id }}" data-name="{{ $u->name }}">{{ $u->name }}</option>@endforeach
                    </select>
                </div>
                <div class="mb-2"><label class="form-label small fw-bold">Employee Name *</label><input name="employee_name" id="clockName" class="form-control form-control-sm" required></div>
                <div class="mb-2"><label class="form-label small fw-bold">Shift</label>
                    <select name="shift_id" class="form-select form-select-sm"><option value="">-- Any --</option>@foreach($shifts as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select>
                </div>
                <div class="mb-3"><label class="form-label small fw-bold">Notes</label><input name="notes" class="form-control form-control-sm"></div>
                <button class="btn btn-sm btn-primary w-100">Clock In</button>
            </form>
        </div></div></div>
        @endcan
        <div class="{{ auth()->user()->can('restaurant.clocking.create') ? 'col-lg-8' : 'col-12' }}"><div class="card border-0 shadow-sm"><div class="card-body p-0 table-responsive">
            <table class="table table-sm table-hover mb-0 align-middle"><thead class="table-light"><tr><th>Date</th><th>Employee</th><th>Shift</th><th>Clock In</th><th>Clock Out</th><th>Notes</th><th></th></tr></thead><tbody>
            @forelse($clockings as $c)
                <tr><td>{{ $c->date?->format('d M Y') }}</td><td class="fw-bold">{{ $c->employee_name }}</td><td>{{ optional($c->shift)->name ?? '-' }}</td><td>{{ $c->clock_in?->format('h:i A') }}</td><td>{{ $c->clock_out?->format('h:i A') ?? '-' }}</td><td>{{ $c->notes }}</td>
                <td>@if(!$c->clock_out)@can('restaurant.clocking.edit')<form method="POST" action="{{ route('restaurant.clocking.out', $c->id) }}">@csrf<button class="btn btn-sm btn-outline-danger">Clock Out</button></form>@endcan@endif</td></tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">No clocking entries yet.</td></tr>
            @endforelse
            </tbody></table>
        </div></div></div>
    </div>
</div>
<script>
document.getElementById('clockUser')?.addEventListener('change', function () {
    const n = this.options[this.selectedIndex]?.dataset.name;
    if (n) document.getElementById('clockName').value = n;
});
</script>
@endsection
