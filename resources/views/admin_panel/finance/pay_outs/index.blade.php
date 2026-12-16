@extends('admin_panel.layout.app')
@section('content')
<div class="main-content">
    <div class="main-content-inner">
        <div class="container-fluid py-4">
            {{-- Header --}}
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                <div>
                    <h4 class="font-weight-bold mb-0 text-dark">
                        <i class="fas fa-money-bill-wave text-danger mr-2"></i>Pay Outs
                    </h4>
                    <p class="text-muted mb-0 small">Record and manage cash, drawer, and bank pay outs</p>
                </div>
                <button type="button" class="btn btn-danger shadow-sm font-weight-bold d-inline-flex align-items-center"
                        onclick="openAddPayOutModal()" style="height: 38px; border-radius: 8px;">
                    <i class="fas fa-plus mr-2"></i> New Pay Out
                </button>
            </div>

            {{-- Alerts --}}
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show shadow-sm border-0" role="alert" style="border-radius: 10px;">
                    <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0" role="alert" style="border-radius: 10px;">
                    <ul class="mb-0 pl-3">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @endif

            {{-- Summary Cards --}}
            <div class="row mb-4">
                <div class="col-md-3 col-6 mb-3 mb-md-0">
                    <div class="card border-0 shadow-sm h-100" style="border-radius: 12px; border-left: 4px solid #ef4444 !important;">
                        <div class="card-body py-3">
                            <div class="text-muted small font-weight-bold text-uppercase">Today's Pay Outs</div>
                            <h4 class="font-weight-bold text-danger mb-0 mt-1">Rs. {{ number_format($todayTotal, 2) }}</h4>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-3 mb-md-0">
                    <div class="card border-0 shadow-sm h-100" style="border-radius: 12px; border-left: 4px solid #f59e0b !important;">
                        <div class="card-body py-3">
                            <div class="text-muted small font-weight-bold text-uppercase">This Month</div>
                            <h4 class="font-weight-bold text-dark mb-0 mt-1">Rs. {{ number_format($monthTotal, 2) }}</h4>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-3 mb-sm-0">
                    <div class="card border-0 shadow-sm h-100" style="border-radius: 12px; border-left: 4px solid #3b82f6 !important;">
                        <div class="card-body py-3">
                            <div class="text-muted small font-weight-bold text-uppercase">Filtered Total</div>
                            <h4 class="font-weight-bold text-primary mb-0 mt-1">Rs. {{ number_format($filteredTotal, 2) }}</h4>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="card border-0 shadow-sm h-100" style="border-radius: 12px; border-left: 4px solid #10b981 !important;">
                        <div class="card-body py-3">
                            <div class="text-muted small font-weight-bold text-uppercase">Total Entries</div>
                            <h4 class="font-weight-bold text-success mb-0 mt-1">{{ $totalCount }}</h4>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Filter Card --}}
            <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px;">
                <div class="card-body py-3">
                    <form method="GET" action="{{ route('pay_outs.index') }}" class="row align-items-end">
                        <div class="col-12 col-md-3 mb-2 mb-md-0">
                            <label class="small font-weight-bold text-muted mb-1">Search</label>
                            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm"
                                   placeholder="Pay Out #, Paid To, Remarks...">
                        </div>
                        <div class="col-6 col-md-2 mb-2 mb-md-0">
                            <label class="small font-weight-bold text-muted mb-1">Category</label>
                            <select name="category" class="form-control form-control-sm">
                                <option value="">All Categories</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat }}" {{ request('category') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-2 mb-2 mb-md-0">
                            <label class="small font-weight-bold text-muted mb-1">Method</label>
                            <select name="payment_method" class="form-control form-control-sm">
                                <option value="">All Methods</option>
                                @foreach($paymentMethods as $method)
                                    <option value="{{ $method }}" {{ request('payment_method') === $method ? 'selected' : '' }}>{{ $method }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-2 mb-2 mb-md-0">
                            <label class="small font-weight-bold text-muted mb-1">From Date</label>
                            <input type="date" name="from_date" value="{{ request('from_date') }}" class="form-control form-control-sm">
                        </div>
                        <div class="col-6 col-md-2 mb-2 mb-md-0">
                            <label class="small font-weight-bold text-muted mb-1">To Date</label>
                            <input type="date" name="to_date" value="{{ request('to_date') }}" class="form-control form-control-sm">
                        </div>
                        <div class="col-12 col-md-1 d-flex gap-1 mt-1 mt-md-0">
                            <button type="submit" class="btn btn-primary btn-sm flex-fill mr-1" title="Filter">
                                <i class="fas fa-filter"></i>
                            </button>
                            <a href="{{ route('pay_outs.index') }}" class="btn btn-light border btn-sm flex-fill" title="Reset">
                                <i class="fas fa-undo"></i>
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Table Card --}}
            <div class="card border-0 shadow-sm" style="border-radius: 12px;">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered align-middle mb-0">
                            <thead class="thead-dark">
                                <tr>
                                    <th style="width: 110px;">Pay Out #</th>
                                    <th style="width: 110px;">Date</th>
                                    <th>Paid To</th>
                                    <th>Category</th>
                                    <th style="width: 120px;">Method</th>
                                    <th>Description</th>
                                    <th class="text-right" style="width: 130px;">Amount</th>
                                    <th style="width: 120px;">By</th>
                                    <th class="text-center" style="width: 130px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($payOuts as $item)
                                    <tr>
                                        <td class="font-weight-bold text-primary">{{ $item->payout_no }}</td>
                                        <td>{{ $item->payout_date ? $item->payout_date->format('d M Y') : '-' }}</td>
                                        <td class="font-weight-bold">{{ $item->paid_to }}</td>
                                        <td><span class="badge badge-light border px-2 py-1">{{ $item->category }}</span></td>
                                        <td><span class="badge badge-info px-2 py-1">{{ $item->payment_method }}</span></td>
                                        <td class="text-muted small">{{ $item->description ?: '-' }}</td>
                                        <td class="text-right font-weight-bold text-danger">Rs. {{ number_format($item->amount, 2) }}</td>
                                        <td class="small text-muted">{{ $item->creator->name ?? 'System' }}</td>
                                        <td class="text-center">
                                            <a href="{{ route('pay_outs.print', $item->id) }}" target="_blank"
                                               class="btn btn-sm btn-outline-secondary" title="Print Slip">
                                                <i class="fas fa-print"></i>
                                            </a>
                                            <button type="button" class="btn btn-sm btn-outline-primary" title="Edit"
                                                    onclick='openEditPayOutModal(@json($item))'>
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <form action="{{ route('pay_outs.destroy', $item->id) }}" method="POST"
                                                  class="d-inline" onsubmit="return confirm('Are you sure you want to delete this Pay Out?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="text-center py-4 text-muted">
                                            <i class="fas fa-money-bill-wave fa-2x mb-2 d-block text-secondary"></i>
                                            No pay outs found. Click <strong>New Pay Out</strong> to add one.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($payOuts->hasPages())
                        <div class="mt-3 d-flex justify-content-end">
                            {{ $payOuts->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Add Pay Out Modal --}}
<div class="modal fade" id="addPayOutModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 12px;">
            <form action="{{ route('pay_outs.store') }}" method="POST">
                @csrf
                <div class="modal-header bg-danger text-white" style="border-radius: 12px 12px 0 0;">
                    <h5 class="modal-title font-weight-bold">
                        <i class="fas fa-plus-circle mr-2"></i>New Pay Out
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close" onclick="$('#addPayOutModal').modal('hide')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label class="small font-weight-bold">Pay Out #</label>
                            <input type="text" name="payout_no" class="form-control" value="{{ $nextPayoutNo }}" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="small font-weight-bold">Date <span class="text-danger">*</span></label>
                            <input type="date" name="payout_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label class="small font-weight-bold">Category <span class="text-danger">*</span></label>
                            <select name="category" class="form-control" required>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat }}">{{ $cat }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="small font-weight-bold">Payment Method <span class="text-danger">*</span></label>
                            <select name="payment_method" class="form-control" required>
                                @foreach($paymentMethods as $method)
                                    <option value="{{ $method }}">{{ $method }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-7 form-group">
                            <label class="small font-weight-bold">Paid To <span class="text-danger">*</span></label>
                            <input type="text" name="paid_to" class="form-control" placeholder="Person / Vendor / Staff name" required>
                        </div>
                        <div class="col-md-5 form-group">
                            <label class="small font-weight-bold">Amount (Rs.) <span class="text-danger">*</span></label>
                            <input type="number" name="amount" step="0.01" min="0.01" class="form-control" placeholder="0.00" required>
                        </div>
                    </div>
                    <div class="form-group mb-0">
                        <label class="small font-weight-bold">Description / Remarks</label>
                        <textarea name="description" rows="2" class="form-control" placeholder="Optional details about this pay out..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light" style="border-radius: 0 0 12px 12px;">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal" onclick="$('#addPayOutModal').modal('hide')">Cancel</button>
                    <button type="submit" class="btn btn-danger font-weight-bold">
                        <i class="fas fa-save mr-1"></i> Save Pay Out
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Edit Pay Out Modal --}}
<div class="modal fade" id="editPayOutModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 12px;">
            <form id="editPayOutForm" method="POST">
                @csrf
                <div class="modal-header bg-primary text-white" style="border-radius: 12px 12px 0 0;">
                    <h5 class="modal-title font-weight-bold">
                        <i class="fas fa-edit mr-2"></i>Edit Pay Out
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close" onclick="$('#editPayOutModal').modal('hide')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label class="small font-weight-bold">Pay Out #</label>
                            <input type="text" name="payout_no" id="edit_payout_no" class="form-control" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="small font-weight-bold">Date <span class="text-danger">*</span></label>
                            <input type="date" name="payout_date" id="edit_payout_date" class="form-control" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label class="small font-weight-bold">Category <span class="text-danger">*</span></label>
                            <select name="category" id="edit_category" class="form-control" required>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat }}">{{ $cat }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="small font-weight-bold">Payment Method <span class="text-danger">*</span></label>
                            <select name="payment_method" id="edit_payment_method" class="form-control" required>
                                @foreach($paymentMethods as $method)
                                    <option value="{{ $method }}">{{ $method }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-7 form-group">
                            <label class="small font-weight-bold">Paid To <span class="text-danger">*</span></label>
                            <input type="text" name="paid_to" id="edit_paid_to" class="form-control" required>
                        </div>
                        <div class="col-md-5 form-group">
                            <label class="small font-weight-bold">Amount (Rs.) <span class="text-danger">*</span></label>
                            <input type="number" name="amount" id="edit_amount" step="0.01" min="0.01" class="form-control" required>
                        </div>
                    </div>
                    <div class="form-group mb-0">
                        <label class="small font-weight-bold">Description / Remarks</label>
                        <textarea name="description" id="edit_description" rows="2" class="form-control"></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light" style="border-radius: 0 0 12px 12px;">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal" onclick="$('#editPayOutModal').modal('hide')">Cancel</button>
                    <button type="submit" class="btn btn-primary font-weight-bold">
                        <i class="fas fa-save mr-1"></i> Update Pay Out
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function openAddPayOutModal() {
        $('#addPayOutModal').modal('show');
    }

    function openEditPayOutModal(item) {
        var baseUrl = "{{ url('/pay-outs/update') }}";
        document.getElementById('editPayOutForm').action = baseUrl + '/' + item.id;
        document.getElementById('edit_payout_no').value = item.payout_no || '';
        document.getElementById('edit_payout_date').value = item.payout_date ? item.payout_date.substring(0, 10) : '';
        document.getElementById('edit_category').value = item.category || '';
        document.getElementById('edit_payment_method').value = item.payment_method || 'Cash';
        document.getElementById('edit_paid_to').value = item.paid_to || '';
        document.getElementById('edit_amount').value = item.amount || '';
        document.getElementById('edit_description').value = item.description || '';
        $('#editPayOutModal').modal('show');
    }
</script>
@endsection
