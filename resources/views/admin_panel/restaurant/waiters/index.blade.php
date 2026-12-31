@extends('admin_panel.layout.app')
@section('content')
<div class="container-fluid py-3" style="background:#f1f5f9; min-height:calc(100vh - 75px);">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div><h5 class="fw-bold mb-0"><i class="fas fa-user-tie text-primary me-2"></i>Waiters</h5><small class="text-muted">Manage waiters and commission rates.</small></div>
        <a href="{{ route('restaurant.reports.show', 'waiter-report') }}" class="btn btn-sm btn-outline-secondary">Waiter Report</a>
    </div>
    @if(session('success'))<div class="alert alert-success py-2">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger py-2">{{ $errors->first() }}</div>@endif
    <div class="row g-3">
        @can('restaurant.waiters.create')
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm"><div class="card-header bg-white fw-bold">Add Waiter</div>
            <div class="card-body">
                <form method="POST" action="{{ route('restaurant.waiters.store') }}">@csrf
                    <div class="mb-2"><label class="form-label small fw-bold">Name *</label><input name="name" class="form-control form-control-sm" required></div>
                    <div class="mb-2"><label class="form-label small fw-bold">Phone</label><input name="phone" class="form-control form-control-sm"></div>
                    <div class="mb-3"><label class="form-label small fw-bold">Commission Rate (%)</label><input type="number" step="0.01" min="0" max="100" name="commission_rate" class="form-control form-control-sm" value="0"></div>
                    <button class="btn btn-sm btn-primary w-100">Save Waiter</button>
                </form>
            </div></div>
        </div>
        @endcan
        <div class="{{ auth()->user()->can('restaurant.waiters.create') ? 'col-lg-8' : 'col-12' }}">
            <div class="card border-0 shadow-sm"><div class="card-body p-0 table-responsive">
                <table class="table table-sm table-hover mb-0 align-middle">
                    <thead class="table-light"><tr><th>Name</th><th>Phone</th><th>Commission %</th><th>Status</th><th>Update</th><th></th></tr></thead>
                    <tbody>
                    @forelse($waiters as $w)
                        <tr>
                            <form method="POST" action="{{ route('restaurant.waiters.update', $w->id) }}">@csrf @method('PUT')
                            <td><input name="name" value="{{ $w->name }}" class="form-control form-control-sm" required {{ auth()->user()->can('restaurant.waiters.edit') ? '' : 'disabled' }}></td>
                            <td><input name="phone" value="{{ $w->phone }}" class="form-control form-control-sm" {{ auth()->user()->can('restaurant.waiters.edit') ? '' : 'disabled' }}></td>
                            <td style="width:110px"><input type="number" step="0.01" name="commission_rate" value="{{ $w->commission_rate }}" class="form-control form-control-sm" {{ auth()->user()->can('restaurant.waiters.edit') ? '' : 'disabled' }}></td>
                            <td><select name="is_active" class="form-select form-select-sm" {{ auth()->user()->can('restaurant.waiters.edit') ? '' : 'disabled' }}><option value="1" {{ $w->is_active ? 'selected' : '' }}>Active</option><option value="0" {{ !$w->is_active ? 'selected' : '' }}>Inactive</option></select></td>
                            <td>@can('restaurant.waiters.edit')<button class="btn btn-sm btn-outline-primary">Update</button>@endcan</td>
                            </form>
                            <td>@can('restaurant.waiters.delete')<form method="POST" action="{{ route('restaurant.waiters.destroy', $w->id) }}" onsubmit="return confirm('Remove waiter?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button></form>@endcan</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No waiters added yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div></div>
        </div>
    </div>
</div>
@endsection
