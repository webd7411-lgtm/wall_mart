@extends('admin_panel.layout.app')

@section('content')

<div class="main-content">
    <div class="main-content-inner">
        <div class="container-fluid">

            <!-- Header -->
            <div class="page-header row align-items-center gy-2 mb-3">
                <div class="page-title col-12 col-lg-6">
                    <h4>Vendor Payments</h4>
                    <h6>Manage Vendor Payment Records</h6>
                </div>
                <div class="page-btn d-flex justify-content-lg-end col-12 col-lg-6">
                    @canany(['vendor.payments.create', 'vendors.create'])
                        <button type="button" class="btn btn-outline-primary mb-2" data-toggle="modal" data-target="#paymentModal" onclick="clearPaymentForm()">Add Payment</button>
                    @endcanany
                </div>
            </div>

            <!-- Alert -->
            @if (session()->has('success'))
            <div class="alert alert-success"><strong>Success!</strong> {{ session('success') }}</div>
            @endif

            <!-- Table -->
            <div class="card">
                <div class="card-body p-2 p-md-3">
                    <div class="table-responsive">
                        <table class="table datanew mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Vendor</th>
                                <th>Amount</th>
                                <th>Date</th>
                                <th>Method</th>
                                <th>Note</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($payments as $key => $pay)
                            <tr>
                                <td>{{ $key+1 }}</td>
                                <td>{{ $pay->vendor->name ?? 'N/A' }}</td>
                                <td>{{ number_format($pay->amount, 2) }}</td>
                                <td>{{ $pay->payment_date }}</td>
                                <td>{{ $pay->payment_method }}</td>
                                <td>{{ $pay->note }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- Payment Modal -->
<div class="modal fade" id="paymentModal">
    <div class="modal-dialog">
        <form action="{{ route('vendor.payments.store') }}" method="POST">@csrf
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add Vendor Payment</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
               <div class="mb-2">
    <label>Vendor</label>
    <select name="vendor_id" id="vendor_id" class="form-control" required>
        <option value="">Select Vendor</option>
        @foreach($vendors as $vendor)
            <option value="{{ $vendor->id }}">{{ $vendor->name }}</option>
        @endforeach
    </select>
</div>

<div class="mb-2">
    <label>Stock (Closing Balance)</label>
    <input type="text" id="vendor_stock" class="form-control" readonly>
</div>

                    <div class="mb-2">
                        <label>Payment Date</label>
                        <input type="date" name="payment_date" class="form-control" required>
                    </div>
                  <div class="mb-2">
    <label>Type</label>
    <select name="adjustment_type" class="form-control" required>
        <option value="minus">Minus (Payment)</option>
        <option value="plus">Plus (Return / Advance)</option>
    </select>
</div>

<div class="mb-2">
    <label>Amount</label>
    <input type="number" step="0.01" name="amount" class="form-control" required>
</div>

                    <div class="mb-2">
                        <label>Payment Method</label>
                        <input type="text" name="payment_method" class="form-control" placeholder="e.g. Cash, Bank">
                    </div>
                    <div class="mb-2">
                        <label>Note</label>
                        <textarea name="note" class="form-control" placeholder="Optional note"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Submit</button>
                </div>
            </div>
        </form>
    </div>
</div>

@endsection

@push('scripts')
<script>
function clearPaymentForm() {
    $('#paymentModal select[name="vendor_id"]').val('');
    $('#paymentModal input[name="payment_date"]').val('{{ date('Y-m-d') }}');
    $('#paymentModal input[name="amount"]').val('');
    $('#paymentModal select[name="adjustment_type"]').val('minus');
    $('#paymentModal input[name="payment_method"]').val('Cash');
    $('#paymentModal textarea[name="note"]').val('');
    $('#vendor_stock').val('');
}

$(document).ready(function () {
    if ($.fn.DataTable && !$.fn.DataTable.isDataTable('.datanew')) {
        $('.datanew').DataTable();
    }

    $('#vendor_id').on('change', function () {
        var vendorId = $(this).val();
        if (vendorId) {
            $.ajax({
                url: '{{ url("/vendor") }}/' + vendorId + '/balance',
                type: 'GET',
                success: function (data) {
                    $('#vendor_stock').val(data.closing_balance ?? 0);
                },
                error: function () {
                    $('#vendor_stock').val('0');
                }
            });
        } else {
            $('#vendor_stock').val('');
        }
    });
});
</script>
@endpush
