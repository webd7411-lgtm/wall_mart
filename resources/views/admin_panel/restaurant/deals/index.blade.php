@extends('admin_panel.layout.app')
@section('content')
<div class="container-fluid py-3" style="background:#f1f5f9; min-height:calc(100vh - 75px);">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div><h5 class="fw-bold mb-0"><i class="fas fa-tags text-danger me-2"></i>Order Deals</h5><small class="text-muted">Discount deals applied to POS orders.</small></div>
        <a href="{{ route('restaurant.reports.show', 'order-deals') }}" class="btn btn-sm btn-outline-secondary">Deals Report</a>
    </div>
    @if(session('success'))<div class="alert alert-success py-2">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger py-2">{{ $errors->first() }}</div>@endif
    <div class="row g-3">
        @can('restaurant.deals.create')
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm"><div class="card-header bg-white fw-bold">Add Deal</div>
            <div class="card-body">
                <form method="POST" action="{{ route('restaurant.deals.store') }}">@csrf
                    <div class="mb-2"><label class="form-label small fw-bold">Deal Name *</label><input name="name" class="form-control form-control-sm" required></div>
                    <div class="mb-2"><label class="form-label small fw-bold">Description</label><input name="description" class="form-control form-control-sm"></div>
                    <div class="row g-2 mb-2">
                        <div class="col-6"><label class="form-label small fw-bold">Type</label><select name="discount_type" class="form-select form-select-sm"><option value="percent">Percent %</option><option value="fixed">Fixed Rs</option></select></div>
                        <div class="col-6"><label class="form-label small fw-bold">Value *</label><input type="number" step="0.01" min="0" name="discount_value" class="form-control form-control-sm" required></div>
                    </div>
                    <div class="mb-2"><label class="form-label small fw-bold">Min Order Amount</label><input type="number" step="0.01" min="0" name="min_order_amount" class="form-control form-control-sm" value="0"></div>
                    <input type="hidden" name="is_active" value="1">
                    <button class="btn btn-sm btn-danger w-100">Save Deal</button>
                </form>
            </div></div>
        </div>
        @endcan
        <div class="{{ auth()->user()->can('restaurant.deals.create') ? 'col-lg-8' : 'col-12' }}">
            <div class="card border-0 shadow-sm"><div class="card-body p-0 table-responsive">
                <table class="table table-sm table-hover mb-0 align-middle">
                    <thead class="table-light"><tr><th>Name</th><th>Type</th><th>Value</th><th>Min Order</th><th>Status</th><th>Update</th><th></th></tr></thead>
                    <tbody>
                    @forelse($deals as $d)
                        <tr>
                            <form method="POST" action="{{ route('restaurant.deals.update', $d->id) }}">@csrf @method('PUT')
                            <td><input name="name" value="{{ $d->name }}" class="form-control form-control-sm" required inputmode="text" {{ auth()->user()->can('restaurant.deals.edit') ? '' : 'disabled' }}></td>
                            <td><select name="discount_type" class="form-select form-select-sm" {{ auth()->user()->can('restaurant.deals.edit') ? '' : 'disabled' }}><option value="percent" {{ $d->discount_type === 'percent' ? 'selected' : '' }}>%</option><option value="fixed" {{ $d->discount_type === 'fixed' ? 'selected' : '' }}>Rs</option></select></td>
                            <td style="width:100px"><input type="number" step="0.01" name="discount_value" value="{{ $d->discount_value }}" class="form-control form-control-sm" {{ auth()->user()->can('restaurant.deals.edit') ? '' : 'disabled' }}></td>
                            <td style="width:110px"><input type="number" step="0.01" name="min_order_amount" value="{{ $d->min_order_amount }}" class="form-control form-control-sm" {{ auth()->user()->can('restaurant.deals.edit') ? '' : 'disabled' }}></td>
                            <td><select name="is_active" class="form-select form-select-sm" {{ auth()->user()->can('restaurant.deals.edit') ? '' : 'disabled' }}><option value="1" {{ $d->is_active ? 'selected' : '' }}>Active</option><option value="0" {{ !$d->is_active ? 'selected' : '' }}>Inactive</option></select></td>
                            <td>@can('restaurant.deals.edit')<button class="btn btn-sm btn-outline-primary">Update</button>@endcan</td>
                            </form>
                            <td>@can('restaurant.deals.delete')<form method="POST" action="{{ route('restaurant.deals.destroy', $d->id) }}" onsubmit="return confirm('Remove deal?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button></form>@endcan</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">No order deals added yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div></div>
        </div>
    </div>
</div>
@endsection
