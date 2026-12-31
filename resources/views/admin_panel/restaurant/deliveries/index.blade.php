@extends('admin_panel.layout.app')

@section('content')
<style>
    .delivery-stat-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 14px 18px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.03);
        display: flex;
        align-items: center;
        gap: 14px;
    }
    .delivery-stat-icon {
        width: 46px;
        height: 46px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.35rem;
    }
    .status-tab-btn {
        padding: 7px 16px;
        border-radius: 8px;
        font-size: 0.82rem;
        font-weight: 700;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        color: #475569;
        text-decoration: none !important;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.15s;
    }
    .status-tab-btn:hover {
        background: #f1f5f9;
        color: #0f172a;
    }
    .status-tab-btn.active {
        background: #2563eb;
        color: #ffffff;
        border-color: #2563eb;
    }
</style>

<div class="main-content-inner">
    <div class="container-fluid pt-3">

        <!-- Top Header & Actions -->
        <div class="d-flex flex-wrap align-items-center justify-content-between mb-3 pb-2 border-bottom">
            <div>
                <h4 class="font-weight-bold text-dark mb-1 d-flex align-items-center" style="gap: 8px;">
                    <i class="fas fa-shipping-fast text-primary"></i> Delivery Dispatch Dashboard
                </h4>
                <p class="text-muted small mb-0">Track live restaurant home deliveries, assign riders, and monitor delivery cash.</p>
            </div>
            <div class="d-flex align-items-center mt-2 mt-md-0 flex-wrap" style="gap: 8px;">
                <a href="{{ route('restaurant.riders.index') }}" class="btn btn-outline-primary btn-sm font-weight-bold">
                    <i class="fas fa-motorcycle mr-1"></i> Manage Riders
                </a>
                <a href="{{ route('restaurant.pos') }}" class="btn btn-primary btn-sm font-weight-bold">
                    <i class="fas fa-cash-register mr-1"></i> POS Counter
                </a>
            </div>
        </div>

        <!-- Metric Stat Cards -->
        <div class="row mb-3">
            <div class="col-6 col-md-3 mb-2">
                <div class="delivery-stat-card">
                    <div class="delivery-stat-icon" style="background: #fefce8; color: #ca8a04; flex-shrink: 0;">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div>
                        <div class="h5 mb-0 font-weight-bold text-warning">{{ $pendingCount }}</div>
                        <div class="small text-muted font-weight-bold">Pending Dispatch</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3 mb-2">
                <div class="delivery-stat-card">
                    <div class="delivery-stat-icon" style="background: #eff6ff; color: #2563eb; flex-shrink: 0;">
                        <i class="fas fa-motorcycle"></i>
                    </div>
                    <div>
                        <div class="h5 mb-0 font-weight-bold text-primary">{{ $dispatchedCount }}</div>
                        <div class="small text-muted font-weight-bold">Out on the Road</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3 mb-2">
                <div class="delivery-stat-card">
                    <div class="delivery-stat-icon" style="background: #f0fdf4; color: #16a34a; flex-shrink: 0;">
                        <i class="fas fa-check-double"></i>
                    </div>
                    <div>
                        <div class="h5 mb-0 font-weight-bold text-success">{{ $deliveredTodayCount }}</div>
                        <div class="small text-muted font-weight-bold">Delivered Today</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3 mb-2">
                <div class="delivery-stat-card">
                    <div class="delivery-stat-icon" style="background: #f8fafc; color: #0f172a; flex-shrink: 0;">
                        <i class="fas fa-coins"></i>
                    </div>
                    <div>
                        <div class="h5 mb-0 font-weight-bold text-dark">Rs. {{ number_format($deliveredTodayRevenue, 0) }}</div>
                        <div class="small text-muted font-weight-bold">Today's Delivery Sales</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filter & Search Bar -->
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body p-2 d-flex flex-wrap align-items-center justify-content-between" style="gap: 8px;">
                <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                    <a href="{{ route('restaurant.deliveries.index', array_merge(request()->except('page'), ['status' => 'all'])) }}" class="status-tab-btn {{ $currentStatus === 'all' ? 'active' : '' }}">
                        All Orders
                    </a>
                    <a href="{{ route('restaurant.deliveries.index', array_merge(request()->except('page'), ['status' => 'pending'])) }}" class="status-tab-btn {{ $currentStatus === 'pending' ? 'active' : '' }}">
                        🟡 Pending ({{ $pendingCount }})
                    </a>
                    <a href="{{ route('restaurant.deliveries.index', array_merge(request()->except('page'), ['status' => 'dispatched'])) }}" class="status-tab-btn {{ $currentStatus === 'dispatched' ? 'active' : '' }}">
                        🔵 Out on Road ({{ $dispatchedCount }})
                    </a>
                    <a href="{{ route('restaurant.deliveries.index', array_merge(request()->except('page'), ['status' => 'delivered'])) }}" class="status-tab-btn {{ $currentStatus === 'delivered' ? 'active' : '' }}">
                        🟢 Delivered
                    </a>
                    <a href="{{ route('restaurant.deliveries.index', array_merge(request()->except('page'), ['status' => 'cancelled'])) }}" class="status-tab-btn {{ $currentStatus === 'cancelled' ? 'active' : '' }}">
                        🔴 Cancelled
                    </a>
                </div>

                <form action="{{ route('restaurant.deliveries.index') }}" method="GET" class="d-flex align-items-center m-0" style="max-width: 280px;">
                    @if(request('status'))
                        <input type="hidden" name="status" value="{{ request('status') }}">
                    @endif
                    <div class="input-group input-group-sm">
                        <input type="text" name="search" class="form-control" placeholder="Search invoice, customer, phone..." value="{{ request('search') }}">
                        <div class="input-group-append">
                            <button class="btn btn-outline-secondary" type="submit"><i class="fas fa-search"></i></button>
                            @if(request('search'))
                                <a href="{{ route('restaurant.deliveries.index', request()->except(['search', 'page'])) }}" class="btn btn-outline-danger"><i class="fas fa-times"></i></a>
                            @endif
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Delivery Orders Table -->
        <div class="card border-0 shadow-sm" style="border-radius: 12px; overflow: hidden;">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th class="pl-3 py-3 text-secondary" style="font-size: 0.8rem;">Invoice # / Time</th>
                                <th class="py-3 text-secondary" style="font-size: 0.8rem;">Customer & Contact</th>
                                <th class="py-3 text-secondary" style="font-size: 0.8rem;">Delivery Address</th>
                                <th class="py-3 text-secondary" style="font-size: 0.8rem;">Dishes / Items</th>
                                <th class="py-3 text-secondary" style="font-size: 0.8rem;">Assigned Rider</th>
                                <th class="py-3 text-secondary text-center" style="font-size: 0.8rem;">Status</th>
                                <th class="py-3 text-secondary text-right" style="font-size: 0.8rem;">Bill / COD</th>
                                <th class="py-3 text-secondary text-center" style="width: 190px; font-size: 0.8rem;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($orders as $ord)
                                @php
                                    $isCancelled = ($ord->sale_status === 'cancelled' || $ord->order_status === 'cancelled' || $ord->delivery_status === 'cancelled');
                                    $st = $isCancelled ? 'cancelled' : ($ord->delivery_status ?: 'pending');
                                    $custPhone = $ord->rider_phone
                                        ?: (optional($ord->customer_relation)->mobile ?: (optional($ord->customer_relation)->mobile_2 ?: '—'));
                                    $displayBill = (float) ($ord->total_net ?: $ord->total_bill_amount);
                                    $itemsText = $ord->items->map(function($i){
                                        $qty = $i->qty ?: ($i->total_pieces ?: 1);
                                        $name = $i->product_name ?: (optional($i->product)->item_name ?? '');
                                        return $qty . 'x ' . $name;
                                    })->implode(', ');
                                @endphp
                                <tr>
                                    <td class="pl-3 align-middle">
                                        <div class="font-weight-bold text-primary">#{{ $ord->invoice_no }}</div>
                                        <small class="text-muted"><i class="far fa-clock mr-1"></i>{{ $ord->created_at ? $ord->created_at->format('d M, h:i A') : '' }}</small>
                                    </td>
                                    <td class="align-middle">
                                        <div class="font-weight-bold text-dark">{{ $ord->walkin_name ?: ($ord->customer_relation->customer_name ?? 'Customer') }}</div>
                                        <small class="text-muted"><i class="fas fa-phone-alt mr-1"></i>{{ $custPhone }}</small>
                                    </td>
                                    <td class="align-middle" style="max-width: 200px;">
                                        @if($ord->delivery_address)
                                            <div class="small text-dark text-truncate" title="{{ $ord->delivery_address }}">
                                                <i class="fas fa-map-marker-alt text-danger mr-1"></i> {{ $ord->delivery_address }}
                                            </div>
                                        @else
                                            <span class="text-muted small">No address entered</span>
                                        @endif
                                    </td>
                                    <td class="align-middle" style="max-width: 180px;">
                                        <div class="small text-muted text-truncate" title="{{ $itemsText }}">
                                            {{ $itemsText ?: '—' }}
                                        </div>
                                    </td>
                                    <td class="align-middle">
                                        @if($ord->rider)
                                            <div class="font-weight-bold text-dark"><i class="fas fa-motorcycle text-primary mr-1"></i> {{ $ord->rider->name }}</div>
                                            <small class="text-muted">{{ $ord->rider->phone }}</small>
                                        @elseif($ord->rider_name)
                                            <div class="font-weight-bold text-dark"><i class="fas fa-motorcycle text-secondary mr-1"></i> {{ $ord->rider_name }}</div>
                                        @else
                                            <span class="badge py-1 px-2" style="background: #fef9c3; color: #a16207; border: 1px solid #fde047;">Unassigned</span>
                                        @endif
                                    </td>
                                    <td class="text-center align-middle">
                                        @if($st === 'pending')
                                            <span class="badge badge-warning text-dark px-2 py-1">Pending</span>
                                        @elseif($st === 'dispatched')
                                            <span class="badge badge-primary text-white px-2 py-1">Out for Delivery</span>
                                        @elseif($st === 'delivered')
                                            <span class="badge badge-success text-white px-2 py-1">Delivered</span>
                                        @else
                                            <span class="badge badge-danger text-white px-2 py-1">Cancelled</span>
                                        @endif
                                    </td>
                                    <td class="text-right align-middle">
                                        <div class="font-weight-bold text-dark">Rs. {{ number_format($displayBill, 0) }}</div>
                                        @if($ord->delivery_charges > 0)
                                            <small class="text-muted">(incl. Rs. {{ number_format($ord->delivery_charges, 0) }} del)</small>
                                        @endif
                                    </td>
                                    <td class="text-center align-middle">
                                        <div class="d-flex align-items-center justify-content-center" style="gap: 4px;">
                                            @if($st === 'pending' || $st === 'dispatched')
                                                @can('restaurant.deliveries.edit')
                                                <button type="button" class="btn btn-sm btn-primary font-weight-bold py-1 px-2"
                                                        onclick="openAssignRiderModal({{ $ord->id }}, @js($ord->invoice_no), {{ $ord->rider_id ?: 'null' }})"
                                                        title="{{ $st === 'pending' ? 'Assign Rider & Dispatch' : 'Change Rider' }}" style="font-size: 0.72rem;">
                                                    <i class="fas fa-motorcycle mr-1"></i> {{ $st === 'pending' ? 'Dispatch' : 'Reassign' }}
                                                </button>
                                                @endcan
                                            @endif

                                            @if($st === 'dispatched')
                                                @canany(['restaurant.deliveries.status_update', 'restaurant.deliveries.edit'])
                                                <button type="button" class="btn btn-sm btn-success font-weight-bold py-1 px-2"
                                                        onclick="confirmMarkDelivered({{ $ord->id }}, @js($ord->invoice_no))"
                                                        title="Mark as Delivered & Collected" style="font-size: 0.72rem;">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                                @endcanany
                                            @endif

                                            <a href="{{ route('restaurant.deliveries.slip', $ord->id) }}" target="_blank"
                                               class="btn btn-sm btn-outline-secondary py-1 px-2" title="Print Delivery Slip" style="font-size: 0.72rem;">
                                                <i class="fas fa-print"></i>
                                            </a>

                                            @if($st !== 'delivered' && $st !== 'cancelled')
                                                @canany(['restaurant.pos.edit_order', 'sales.edit'])
                                                <a href="{{ route('restaurant.pos') }}?recall_id={{ $ord->id }}"
                                                   class="btn btn-sm btn-outline-info py-1 px-2" title="Edit Order in POS" style="font-size: 0.72rem;">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                @endcanany
                                                @can('restaurant.deliveries.delete')
                                                <button type="button" class="btn btn-sm btn-outline-danger py-1 px-2"
                                                        onclick="confirmCancelDelivery({{ $ord->id }}, @js($ord->invoice_no))"
                                                        title="Cancel Delivery" style="font-size: 0.72rem;">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                                @endcan
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center py-5 text-muted">
                                        <i class="fas fa-box-open mb-2" style="font-size: 2.5rem; opacity: 0.4;"></i>
                                        <div class="font-weight-bold text-dark">No Delivery Orders Found</div>
                                        <p class="small text-muted mb-0">Delivery orders punched from POS will appear here for dispatch.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($orders->hasPages())
                    <div class="p-3 border-top d-flex justify-content-end">
                        {{ $orders->links() }}
                    </div>
                @endif
            </div>
        </div>

    </div>
</div>

<!-- ASSIGN RIDER MODAL -->
<div class="modal fade" id="assignRiderModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 14px;">
            <form id="assignRiderForm" onsubmit="submitAssignRider(event)">
                @csrf
                <input type="hidden" id="assign_order_id" value="">

                <div class="modal-header bg-dark text-white py-3 px-4">
                    <h5 class="modal-title font-weight-bold text-white" id="assignModalTitle">
                        <i class="fas fa-motorcycle text-warning mr-1"></i> Assign Rider & Dispatch
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <div class="modal-body p-4">
                    <div class="form-group mb-0">
                        <label class="font-weight-bold small text-dark">Select Delivery Rider <span class="text-danger">*</span></label>
                        <select name="rider_id" id="assign_rider_select" class="form-control" required>
                            <option value="">-- Choose Active Rider --</option>
                            @foreach($riders as $rd)
                                <option value="{{ $rd->id }}">
                                    {{ $rd->name }} — {{ $rd->phone }} ({{ ucfirst(str_replace('_', ' ', $rd->duty_status)) }})
                                </option>
                            @endforeach
                        </select>
                        <small class="form-text text-muted">Rider status will automatically update to "On Delivery Road".</small>
                    </div>
                </div>

                <div class="modal-footer bg-light py-2 px-4">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm font-weight-bold" id="btnConfirmDispatch">
                        <i class="fas fa-paper-plane mr-1"></i> Dispatch Order Now
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('js')
<script>
    function openAssignRiderModal(orderId, invoiceNo, currentRiderId) {
        $('#assign_order_id').val(orderId);
        $('#assignModalTitle').html(`<i class="fas fa-motorcycle text-warning mr-1"></i> Dispatch Order #${invoiceNo}`);
        $('#btnConfirmDispatch').prop('disabled', false).html('<i class="fas fa-paper-plane mr-1"></i> Dispatch Order Now');
        if (currentRiderId) {
            $('#assign_rider_select').val(currentRiderId);
        } else {
            $('#assign_rider_select').val('');
        }
        $('#assignRiderModal').modal('show');
    }

    function submitAssignRider(e) {
        e.preventDefault();
        const orderId = $('#assign_order_id').val();
        const riderId = $('#assign_rider_select').val();
        const btn = $('#btnConfirmDispatch');

        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Dispatching...');

        $.ajax({
            url: `{{ url('restaurant/deliveries') }}/${orderId}/assign-rider`,
            type: "POST",
            data: {
                _token: "{{ csrf_token() }}",
                rider_id: riderId
            },
            success: function(res) {
                $('#assignRiderModal').modal('hide');
                Swal.fire({
                    icon: 'success',
                    title: 'Dispatched!',
                    text: res.message,
                    timer: 1500,
                    showConfirmButton: false
                }).then(() => {
                    location.reload();
                });
            },
            error: function(err) {
                btn.prop('disabled', false).html('<i class="fas fa-paper-plane mr-1"></i> Dispatch Order Now');
                let msg = (err.responseJSON && err.responseJSON.message) ? err.responseJSON.message : 'Failed to dispatch order.';
                Swal.fire('Error', msg, 'error');
            }
        });
    }

    function confirmMarkDelivered(orderId, invoiceNo) {
        Swal.fire({
            title: `Mark Order #${invoiceNo} as Delivered?`,
            text: "Confirm that customer has received food and COD payment is collected by rider.",
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#16a34a',
            cancelButtonColor: '#64748b',
            confirmButtonText: '<i class="fas fa-check mr-1"></i> Yes, Delivered'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: `{{ url('restaurant/deliveries') }}/${orderId}/mark-delivered`,
                    type: "POST",
                    data: {
                        _token: "{{ csrf_token() }}"
                    },
                    success: function(res) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Delivered!',
                            text: res.message,
                            timer: 1500,
                            showConfirmButton: false
                        }).then(() => {
                            location.reload();
                        });
                    },
                    error: function(err) {
                        let msg = (err.responseJSON && err.responseJSON.message) ? err.responseJSON.message : 'Failed to update delivery status.';
                        Swal.fire('Error', msg, 'error');
                    }
                });
            }
        });
    }

    function confirmCancelDelivery(orderId, invoiceNo) {
        Swal.fire({
            title: `Cancel Delivery #${invoiceNo}?`,
            input: 'text',
            inputLabel: 'Reason for cancellation / return',
            inputPlaceholder: 'e.g. Customer unreachable, Wrong address...',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Cancel Delivery'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: `{{ url('restaurant/deliveries') }}/${orderId}/cancel`,
                    type: "POST",
                    data: {
                        _token: "{{ csrf_token() }}",
                        reason: result.value || 'Cancelled'
                    },
                    success: function(res) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Cancelled',
                            text: res.message,
                            timer: 1500,
                            showConfirmButton: false
                        }).then(() => {
                            location.reload();
                        });
                    },
                    error: function(err) {
                        let msg = (err.responseJSON && err.responseJSON.message) ? err.responseJSON.message : 'Failed to cancel delivery.';
                        Swal.fire('Error', msg, 'error');
                    }
                });
            }
        });
    }
</script>
@endsection
