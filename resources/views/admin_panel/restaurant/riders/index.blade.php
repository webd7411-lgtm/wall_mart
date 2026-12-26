@extends('admin_panel.layout.app')

@section('content')
<style>
    .rider-metric-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 14px 18px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.03);
        display: flex;
        align-items: center;
        gap: 14px;
    }
    .rider-metric-icon {
        width: 46px;
        height: 46px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.35rem;
    }
    .duty-badge {
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        display: inline-block;
    }
    .rider-switch {
        position: relative;
        display: inline-flex;
        align-items: center;
        cursor: pointer;
        margin: 0;
        user-select: none;
    }
    .rider-switch input {
        opacity: 0;
        width: 0;
        height: 0;
        position: absolute;
    }
    .rider-switch-slider {
        position: relative;
        display: inline-block;
        width: 36px;
        height: 20px;
        background-color: #cbd5e1;
        border-radius: 20px;
        transition: background-color 0.2s;
        margin-right: 8px;
        flex-shrink: 0;
    }
    .rider-switch-slider::before {
        content: "";
        position: absolute;
        height: 14px;
        width: 14px;
        left: 3px;
        bottom: 3px;
        background-color: #ffffff;
        border-radius: 50%;
        transition: transform 0.2s;
        box-shadow: 0 1px 2px rgba(0,0,0,0.2);
    }
    .rider-switch input:checked + .rider-switch-slider {
        background-color: #2563eb;
    }
    .rider-switch input:checked + .rider-switch-slider::before {
        transform: translateX(16px);
    }
</style>

<div class="main-content-inner">
    <div class="container-fluid pt-3">

        <!-- Top Header & Actions -->
        <div class="d-flex flex-wrap align-items-center justify-content-between mb-3 pb-2 border-bottom">
            <div>
                <h4 class="font-weight-bold text-dark mb-1 d-flex align-items-center" style="gap: 8px;">
                    <i class="fas fa-motorcycle text-primary"></i> Rider Management
                    <span class="badge badge-primary text-white px-2 py-1 rounded" style="font-size: 0.75rem;">
                        {{ $activeBranch->name ?? 'All Branches' }}
                    </span>
                </h4>
                <p class="text-muted small mb-0">Manage delivery boys, vehicle details, duty status, and daily cash settlements.</p>
            </div>
            <div class="d-flex align-items-center mt-2 mt-md-0 flex-wrap" style="gap: 8px;">
                <a href="{{ route('rider.portal') }}" target="_blank" class="btn btn-warning btn-sm font-weight-bold text-dark shadow-sm">
                    <i class="fas fa-mobile-alt mr-1"></i> Open Rider Screen
                </a>
                <a href="{{ route('restaurant.deliveries.index') }}" class="btn btn-outline-primary btn-sm font-weight-bold">
                    <i class="fas fa-shipping-fast mr-1"></i> Delivery Dispatch Orders
                </a>
                <a href="{{ route('restaurant.pos') }}" class="btn btn-outline-secondary btn-sm font-weight-bold">
                    <i class="fas fa-cash-register mr-1"></i> POS Counter
                </a>
                <button type="button" class="btn btn-primary btn-sm font-weight-bold" onclick="openAddRiderModal()">
                    <i class="fas fa-plus-circle mr-1"></i> Add New Rider
                </button>
            </div>
        </div>

        <!-- Metric Stat Cards -->
        <div class="row mb-3">
            <div class="col-6 col-md-3 mb-2">
                <div class="rider-metric-card">
                    <div class="rider-metric-icon" style="background: #eff6ff; color: #2563eb; flex-shrink: 0;">
                        <i class="fas fa-motorcycle"></i>
                    </div>
                    <div>
                        <div class="h5 mb-0 font-weight-bold text-dark">{{ $totalRiders }}</div>
                        <div class="small text-muted font-weight-bold">Total Riders</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3 mb-2">
                <div class="rider-metric-card">
                    <div class="rider-metric-icon" style="background: #f0fdf4; color: #16a34a; flex-shrink: 0;">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div>
                        <div class="h5 mb-0 font-weight-bold text-success">{{ $availableRiders }}</div>
                        <div class="small text-muted font-weight-bold">Available Now</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3 mb-2">
                <div class="rider-metric-card">
                    <div class="rider-metric-icon" style="background: #fefce8; color: #ca8a04; flex-shrink: 0;">
                        <i class="fas fa-route"></i>
                    </div>
                    <div>
                        <div class="h5 mb-0 font-weight-bold text-warning">{{ $onDeliveryRiders }}</div>
                        <div class="small text-muted font-weight-bold">On Delivery Road</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3 mb-2">
                <div class="rider-metric-card">
                    <div class="rider-metric-icon" style="background: #fef2f2; color: #dc2626; flex-shrink: 0;">
                        <i class="fas fa-hand-holding-usd"></i>
                    </div>
                    <div>
                        <div class="h5 mb-0 font-weight-bold text-danger">Rs. {{ number_format($totalCashInHand, 0) }}</div>
                        <div class="small text-muted font-weight-bold">Unsettled Cash (In Hand)</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filter & Search Bar -->
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body p-2 d-flex flex-wrap align-items-center justify-content-between" style="gap: 8px;">
                <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                    <a href="{{ route('restaurant.riders.index', request()->except('duty_status')) }}" class="btn btn-sm {{ !request('duty_status') || request('duty_status') === 'all' ? 'btn-primary' : 'btn-outline-secondary' }} font-weight-bold" style="border-radius: 8px;">
                        All Duty Status
                    </a>
                    <a href="{{ route('restaurant.riders.index', array_merge(request()->query(), ['duty_status' => 'available'])) }}" class="btn btn-sm {{ request('duty_status') === 'available' ? 'btn-success' : 'btn-outline-secondary' }} font-weight-bold" style="border-radius: 8px;">
                        🟢 Available
                    </a>
                    <a href="{{ route('restaurant.riders.index', array_merge(request()->query(), ['duty_status' => 'on_delivery'])) }}" class="btn btn-sm {{ request('duty_status') === 'on_delivery' ? 'btn-warning' : 'btn-outline-secondary' }} font-weight-bold" style="border-radius: 8px;">
                        🟡 On Delivery
                    </a>
                    <a href="{{ route('restaurant.riders.index', array_merge(request()->query(), ['duty_status' => 'off_duty'])) }}" class="btn btn-sm {{ request('duty_status') === 'off_duty' ? 'btn-secondary' : 'btn-outline-secondary' }} font-weight-bold" style="border-radius: 8px;">
                        ⚪ Off Duty
                    </a>
                </div>

                <form action="{{ route('restaurant.riders.index') }}" method="GET" class="d-flex align-items-center m-0" style="max-width: 280px;">
                    @if(request('duty_status'))
                        <input type="hidden" name="duty_status" value="{{ request('duty_status') }}">
                    @endif
                    <div class="input-group input-group-sm">
                        <input type="text" name="search" class="form-control" placeholder="Search rider name, phone, bike..." value="{{ request('search') }}">
                        <div class="input-group-append">
                            <button class="btn btn-outline-secondary" type="submit"><i class="fas fa-search"></i></button>
                            @if(request('search'))
                                <a href="{{ route('restaurant.riders.index', request()->except('search')) }}" class="btn btn-outline-danger"><i class="fas fa-times"></i></a>
                            @endif
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Riders Table Card -->
        <div class="card border-0 shadow-sm" style="border-radius: 12px; overflow: hidden;">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th class="pl-3 py-3 text-secondary" style="font-size: 0.8rem;">Rider Profile</th>
                                <th class="py-3 text-secondary" style="font-size: 0.8rem;">Contact & CNIC</th>
                                <th class="py-3 text-secondary" style="font-size: 0.8rem;">Vehicle / Bike</th>
                                <th class="py-3 text-secondary text-center" style="font-size: 0.8rem;">Duty Status</th>
                                <th class="py-3 text-secondary text-center" style="font-size: 0.8rem;">Active Deliveries</th>
                                <th class="py-3 text-secondary text-center" style="font-size: 0.8rem;">Today's Delivered</th>
                                <th class="py-3 text-secondary text-right" style="font-size: 0.8rem;">Cash In Hand</th>
                                <th class="py-3 text-secondary text-center" style="width: 170px; font-size: 0.8rem;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($riders as $r)
                                <tr class="{{ !$r->is_active ? 'bg-light text-muted' : '' }}">
                                    <td class="pl-3 align-middle">
                                        <div class="d-flex align-items-center" style="gap: 10px;">
                                            <div style="width: 38px; height: 38px; border-radius: 50%; background: #eff6ff; color: #2563eb; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 0.9rem; flex-shrink: 0;">
                                                {{ strtoupper(substr($r->name, 0, 1)) }}
                                            </div>
                                            <div>
                                                <div class="font-weight-bold text-dark">
                                                    {{ $r->name }}
                                                    @if(!$r->is_active)
                                                        <span class="badge badge-secondary ml-1" style="font-size: 0.65rem;">Inactive</span>
                                                    @endif
                                                </div>
                                                <small class="text-muted">{{ $r->branch->name ?? 'Main Branch' }}</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="align-middle">
                                        <div class="font-weight-bold text-dark"><i class="fas fa-phone-alt text-muted mr-1" style="font-size: 0.75rem;"></i> {{ $r->phone }}</div>
                                        @if($r->cnic)
                                            <small class="text-muted"><i class="far fa-id-card mr-1"></i> {{ $r->cnic }}</small>
                                        @endif
                                    </td>
                                    <td class="align-middle">
                                        @if($r->vehicle_no)
                                            <span class="badge badge-light text-dark border font-weight-bold px-2 py-1">
                                                <i class="fas fa-motorcycle text-secondary mr-1"></i> {{ $r->vehicle_no }}
                                            </span>
                                        @else
                                            <span class="text-muted small">&mdash;</span>
                                        @endif
                                    </td>
                                    <td class="text-center align-middle">
                                        @if($r->duty_status === 'available')
                                            <span class="duty-badge" style="background: #dcfce7; color: #15803d; border: 1px solid #86efac;">Available</span>
                                        @elseif($r->duty_status === 'on_delivery')
                                            <span class="duty-badge" style="background: #fef9c3; color: #a16207; border: 1px solid #fde047;">On Delivery</span>
                                        @else
                                            <span class="duty-badge" style="background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1;">Off Duty</span>
                                        @endif
                                    </td>
                                    <td class="text-center align-middle">
                                        @if($r->active_deliveries_count > 0)
                                            <span class="badge badge-warning badge-pill text-dark font-weight-bold px-2 py-1">
                                                {{ $r->active_deliveries_count }} Active
                                            </span>
                                        @else
                                            <span class="text-muted small">0</span>
                                        @endif
                                    </td>
                                    <td class="text-center align-middle">
                                        <span class="badge badge-light text-dark border font-weight-bold px-2 py-1">
                                            {{ $r->today_completed_count }} Orders
                                        </span>
                                    </td>
                                    <td class="text-right align-middle">
                                        @if($r->unsettled_cash > 0)
                                            <div class="font-weight-bold text-danger">Rs. {{ number_format($r->unsettled_cash, 0) }}</div>
                                            <button type="button" class="btn btn-sm btn-outline-success py-0 px-2 font-weight-bold mt-1"
                                                    onclick="confirmSettleCash({{ $r->id }}, @js($r->name), {{ $r->unsettled_cash }})"
                                                    title="Collect and settle cash from rider" style="font-size: 0.7rem;">
                                                <i class="fas fa-hand-holding-usd mr-1"></i> Settle Cash
                                            </button>
                                        @else
                                            <span class="text-success small font-weight-bold"><i class="fas fa-check-circle mr-1"></i> Cleared</span>
                                        @endif
                                    </td>
                                    <td class="text-center align-middle">
                                        <div class="d-flex align-items-center justify-content-center" style="gap: 4px;">
                                            <a href="{{ route('rider.portal') }}?rider_id={{ $r->id }}" target="_blank"
                                               class="btn btn-sm btn-outline-warning"
                                               title="Open {{ $r->name }}'s Live Mobile Screen (Super Admin)" style="padding: 3px 8px;">
                                                <i class="fas fa-mobile-alt"></i>
                                            </a>
                                            <button type="button" class="btn btn-sm btn-outline-primary"
                                                    onclick='openEditRiderModal(@json($r))'
                                                    title="Edit Rider" style="padding: 3px 8px;">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-danger"
                                                    onclick="confirmDeleteRider({{ $r->id }}, @js($r->name), {{ $r->active_deliveries_count }})"
                                                    title="Delete Rider" style="padding: 3px 8px;">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center py-5 text-muted">
                                        <i class="fas fa-motorcycle mb-2" style="font-size: 2.5rem; opacity: 0.4;"></i>
                                        <div class="font-weight-bold text-dark">No Riders Found</div>
                                        <p class="small text-muted mb-2">Click "Add New Rider" to register your delivery staff.</p>
                                        <button type="button" class="btn btn-sm btn-primary font-weight-bold" onclick="openAddRiderModal()">
                                            <i class="fas fa-plus mr-1"></i> Register First Rider
                                        </button>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>

<!-- ==========================================
     MODAL: ADD / EDIT RIDER
     ========================================== -->
<div class="modal fade" id="riderModal" tabindex="-1" role="dialog" aria-labelledby="riderModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 14px;">
            <form id="riderForm" onsubmit="submitRiderForm(event)">
                @csrf
                <input type="hidden" name="edit_id" id="rider_edit_id" value="">

                <div class="modal-header bg-dark text-white py-3 px-4">
                    <h5 class="modal-title font-weight-bold text-white" id="riderModalLabel">
                        <i class="fas fa-motorcycle text-warning mr-1"></i> Add New Rider
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <div class="modal-body p-4">
                    @if(\App\Helpers\BranchHelper::canSwitchBranch())
                        <div class="form-group mb-3">
                            <label class="font-weight-bold small text-dark">Branch <span class="text-danger">*</span></label>
                            <select name="branch_id" id="modal_rider_branch_id" class="form-control form-control-sm" required>
                                @foreach($branches as $b)
                                    <option value="{{ $b->id }}" {{ $b->id == $activeBranchId ? 'selected' : '' }}>
                                        {{ $b->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @else
                        <input type="hidden" name="branch_id" value="{{ $activeBranchId }}">
                    @endif

                    <div class="form-row mb-3">
                        <div class="col-md-6 mb-2 mb-md-0">
                            <label class="font-weight-bold small text-dark">Rider Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="modal_rider_name" class="form-control form-control-sm" placeholder="e.g. Usman Ali" required>
                        </div>
                        <div class="col-md-6">
                            <label class="font-weight-bold small text-dark">Phone Number <span class="text-danger">*</span></label>
                            <input type="text" name="phone" id="modal_rider_phone" class="form-control form-control-sm" placeholder="0300-1234567" required>
                        </div>
                    </div>

                    <div class="form-row mb-3">
                        <div class="col-md-6 mb-2 mb-md-0">
                            <label class="font-weight-bold small text-dark">CNIC Number</label>
                            <input type="text" name="cnic" id="modal_rider_cnic" class="form-control form-control-sm" placeholder="42101-xxxxxxx-x">
                        </div>
                        <div class="col-md-6">
                            <label class="font-weight-bold small text-dark">Vehicle / Bike Number</label>
                            <input type="text" name="vehicle_no" id="modal_rider_vehicle" class="form-control form-control-sm" placeholder="e.g. KHI-1234 (CD 70)">
                        </div>
                    </div>

                    <div class="form-row mb-3">
                        <div class="col-md-6 mb-2 mb-md-0">
                            <label class="font-weight-bold small text-dark">Duty Status</label>
                            <select name="duty_status" id="modal_rider_duty" class="form-control form-control-sm">
                                <option value="available">🟢 Available for Orders</option>
                                <option value="on_delivery">🟡 On Delivery Road</option>
                                <option value="off_duty">⚪ Off Duty / Leave</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="font-weight-bold small text-dark">Shift / Notes</label>
                            <input type="text" name="notes" id="modal_rider_notes" class="form-control form-control-sm" placeholder="e.g. Morning Shift">
                        </div>
                    </div>

                    <div class="p-2 mb-3 rounded border bg-light">
                        <label class="font-weight-bold small text-dark d-flex justify-content-between align-items-center mb-1">
                            <span><i class="fas fa-key text-warning mr-1"></i> Portal Password / PIN</span>
                            <span class="badge badge-secondary text-white font-weight-normal" style="font-size: 0.7rem;">Default: 123456</span>
                        </label>
                        <input type="text" name="portal_password" id="modal_rider_password" class="form-control form-control-sm" placeholder="Leave blank to keep current / default (123456)">
                        <small class="text-muted d-block mt-1" style="font-size: 0.73rem;">
                            Rider apne registered phone number aur is PIN/Password se <code>/rider/login</code> per login karega.
                        </small>
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-bold small text-dark">Residential Address</label>
                        <input type="text" name="address" id="modal_rider_address" class="form-control form-control-sm" placeholder="Area, City">
                    </div>

                    <div class="mt-2">
                        <input type="hidden" name="is_active" value="0">
                        <label class="rider-switch">
                            <input type="checkbox" name="is_active" value="1" id="modal_rider_active" checked>
                            <span class="rider-switch-slider"></span>
                            <span class="font-weight-bold small text-dark">Active Rider (Available in POS Delivery Assignment)</span>
                        </label>
                    </div>
                </div>

                <div class="modal-footer bg-light py-2 px-4">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm font-weight-bold" id="btnSaveRider">
                        <i class="fas fa-save mr-1"></i> Save Rider
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('js')
<script>
    function openAddRiderModal() {
        $('#riderForm')[0].reset();
        $('#rider_edit_id').val('');
        $('#btnSaveRider').prop('disabled', false).html('<i class="fas fa-save mr-1"></i> Save Rider');
        $('#riderModalLabel').html('<i class="fas fa-motorcycle text-warning mr-1"></i> Add New Rider');
        $('#modal_rider_duty').val('available');
        $('#modal_rider_password').val('');
        $('#modal_rider_active').prop('checked', true);
        $('#riderModal').modal('show');
    }

    function openEditRiderModal(rider) {
        $('#riderForm')[0].reset();
        $('#rider_edit_id').val(rider.id);
        $('#btnSaveRider').prop('disabled', false).html('<i class="fas fa-save mr-1"></i> Save Rider');
        $('#riderModalLabel').html('<i class="fas fa-edit text-warning mr-1"></i> Edit Rider: ' + rider.name);
        $('#modal_rider_name').val(rider.name);
        $('#modal_rider_phone').val(rider.phone);
        $('#modal_rider_password').val('');
        $('#modal_rider_cnic').val(rider.cnic || '');
        $('#modal_rider_vehicle').val(rider.vehicle_no || '');
        $('#modal_rider_duty').val(rider.duty_status || 'available');
        $('#modal_rider_notes').val(rider.notes || '');
        $('#modal_rider_address').val(rider.address || '');
        if ($('#modal_rider_branch_id').length) {
            $('#modal_rider_branch_id').val(rider.branch_id);
        }
        $('#modal_rider_active').prop('checked', rider.is_active == 1 || rider.is_active === true);
        $('#riderModal').modal('show');
    }

    function submitRiderForm(e) {
        e.preventDefault();
        const form = $('#riderForm');
        const submitBtn = $('#btnSaveRider');
        submitBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Saving...');

        $.ajax({
            url: "{{ route('restaurant.riders.store') }}",
            type: "POST",
            data: form.serialize(),
            success: function(res) {
                $('#riderModal').modal('hide');
                Swal.fire({
                    icon: 'success',
                    title: 'Saved!',
                    text: res.message || 'Rider saved successfully.',
                    timer: 1500,
                    showConfirmButton: false
                }).then(() => {
                    location.reload();
                });
            },
            error: function(err) {
                submitBtn.prop('disabled', false).html('<i class="fas fa-save mr-1"></i> Save Rider');
                let msg = 'Failed to save rider.';
                if (err.responseJSON && err.responseJSON.message) {
                    msg = err.responseJSON.message;
                }
                Swal.fire('Validation Error', msg, 'error');
            }
        });
    }

    function confirmSettleCash(riderId, riderName, amount) {
        Swal.fire({
            title: `Settle Rs. ${amount.toLocaleString()}?`,
            text: `Confirm that Rider '${riderName}' has submitted all collected COD cash at the counter.`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#16a34a',
            cancelButtonColor: '#64748b',
            confirmButtonText: '<i class="fas fa-check mr-1"></i> Yes, Cash Received'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: `{{ url('restaurant/riders') }}/${riderId}/settle-cash`,
                    type: "POST",
                    data: {
                        _token: "{{ csrf_token() }}"
                    },
                    success: function(res) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Cash Settled!',
                            text: res.message,
                            timer: 2000,
                            showConfirmButton: false
                        }).then(() => {
                            location.reload();
                        });
                    },
                    error: function(err) {
                        let msg = (err.responseJSON && err.responseJSON.message) ? err.responseJSON.message : 'Failed to settle cash.';
                        Swal.fire('Error', msg, 'error');
                    }
                });
            }
        });
    }

    function confirmDeleteRider(id, name, activeDeliveries) {
        if (activeDeliveries > 0) {
            Swal.fire({
                icon: 'warning',
                title: 'Rider is On Delivery!',
                text: `Rider '${name}' currently has ${activeDeliveries} active deliveries. Please complete or reassign orders first.`,
            });
            return;
        }

        Swal.fire({
            title: `Delete Rider '${name}'?`,
            text: "Are you sure you want to delete this rider record?",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Yes, Delete Rider'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: `{{ url('restaurant/riders/delete') }}/${id}`,
                    type: "GET",
                    success: function(res) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Deleted!',
                            text: res.message || 'Rider deleted.',
                            timer: 1500,
                            showConfirmButton: false
                        }).then(() => {
                            location.reload();
                        });
                    },
                    error: function(err) {
                        let msg = 'Could not delete rider.';
                        if (err.responseJSON && err.responseJSON.message) {
                            msg = err.responseJSON.message;
                        }
                        Swal.fire('Error', msg, 'error');
                    }
                });
            }
        });
    }
</script>
@endsection
