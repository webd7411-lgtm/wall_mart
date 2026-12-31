@extends('admin_panel.layout.app')
@section('content')
<div class="container-fluid py-3" style="background:#f1f5f9; min-height:calc(100vh - 75px);">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div><h5 class="fw-bold mb-0"><i class="fas fa-clock text-info me-2"></i>Staff Shifts</h5><small class="text-muted">Define restaurant employee shifts.</small></div>
        <div class="d-flex gap-2">
            <a href="{{ route('restaurant.clocking.index') }}" class="btn btn-sm btn-outline-secondary">Clocking</a>
            <a href="{{ route('restaurant.reports.show', 'shifts') }}" class="btn btn-sm btn-outline-primary">Shifts Report</a>
        </div>
    </div>
    @if(session('success'))<div class="alert alert-success py-2">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger py-2">{{ $errors->first() }}</div>@endif
    <div class="row g-3">
        @can('restaurant.shifts.create')
        <div class="col-lg-4"><div class="card border-0 shadow-sm"><div class="card-header bg-white fw-bold">Add Shift</div><div class="card-body">
            <form method="POST" action="{{ route('restaurant.shifts.store') }}">@csrf
                <div class="mb-2"><label class="form-label small fw-bold">Shift Name *</label><input name="name" class="form-control form-control-sm" required placeholder="e.g. Morning"></div>
                <div class="row g-2 mb-3">
                    <div class="col-6"><label class="form-label small fw-bold">Start</label><input type="time" name="start_time" class="form-control form-control-sm"></div>
                    <div class="col-6"><label class="form-label small fw-bold">End</label><input type="time" name="end_time" class="form-control form-control-sm"></div>
                </div>
                <button class="btn btn-sm btn-primary w-100">Save Shift</button>
            </form>
        </div></div></div>
        @endcan
        <div class="{{ auth()->user()->can('restaurant.shifts.create') ? 'col-lg-8' : 'col-12' }}"><div class="card border-0 shadow-sm"><div class="card-body p-0 table-responsive">
            <table class="table table-sm table-hover mb-0 align-middle"><thead class="table-light"><tr><th>Name</th><th>Start</th><th>End</th><th></th></tr></thead><tbody>
            @forelse($shifts as $s)
                <tr><td class="fw-bold">{{ $s->name }}</td><td>{{ $s->start_time }}</td><td>{{ $s->end_time }}</td>
                <td>@can('restaurant.shifts.delete')<form method="POST" action="{{ route('restaurant.shifts.destroy', $s->id) }}" onsubmit="return confirm('Delete shift?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button></form>@endcan</td></tr>
            @empty
                <tr><td colspan="4" class="text-center text-muted py-4">No shifts defined yet.</td></tr>
            @endforelse
            </tbody></table>
        </div></div></div>
    </div>
</div>
@endsection
