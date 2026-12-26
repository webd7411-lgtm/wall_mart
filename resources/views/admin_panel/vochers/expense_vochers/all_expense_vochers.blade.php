@extends('admin_panel.layout.app')
@section('content')
    <link rel="stylesheet" href="{{ asset('assets/vendors/data-table/css/dataTables.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendors/bootstrap-icons/css/bootstrap-icons.min.css') }}">

    <style>
        /* =========================================================
           Expense Vouchers — Compact Mobile Cards (Zero Scroll, 2-Column Grid)
           ========================================================= */
        @media (max-width: 767.98px) {
            #example thead { display: none !important; }

            /* Each row = compact card with 2-column grid inside */
            #example tbody tr {
                display: grid !important;
                grid-template-columns: repeat(2, 1fr) !important;
                gap: 0.35rem 0.7rem !important;
                width: 100% !important;
                border: none !important;
                border-radius: 12px !important;
                padding: 0.65rem 0.8rem !important;
                margin-bottom: 0.55rem !important;
                background: #ffffff !important;
                box-shadow: 0 2px 6px rgba(0,0,0,0.05) !important;
                border-left: 4px solid #6366f1 !important;
                page-break-inside: avoid;
                break-inside: avoid;
            }

            /* Each cell = one label:value box inside the grid */
            #example tbody tr td {
                display: block !important;
                width: 100% !important;
                border: none !important;
                padding: 0 !important;
                margin: 0 !important;
                font-size: 0.78rem !important;
                text-align: left !important;
                line-height: 1.2 !important;
                position: relative !important;
            }

            /* Tiny uppercase label */
            #example tbody tr td::before {
                content: attr(data-label) !important;
                font-weight: 800 !important;
                color: #94a3b8 !important;
                font-size: 0.58rem !important;
                text-transform: uppercase !important;
                letter-spacing: 0.05em !important;
                display: block !important;
                margin-bottom: 0.1rem !important;
            }

            /* Value */
            #example tbody tr td span.val {
                font-weight: 700 !important;
                color: #0f172a !important;
                display: block !important;
                word-break: break-word !important;
            }

            /* Amount highlight */
            #example tbody tr td:nth-child(8) span.val,
            #example tbody tr td:nth-child(9) span.val {
                color: #047857 !important;
            }

            /* Actions span full width */
            #example tbody tr td:last-child {
                grid-column: 1 / -1 !important;
                display: flex !important;
                flex-wrap: wrap !important;
                gap: 0.35rem !important;
                padding-top: 0.4rem !important;
                border-top: 1px dashed #e2e8f0 !important;
                margin-top: 0.25rem !important;
            }

            #example tbody tr td:last-child a {
                display: inline-flex !important;
                align-items: center !important;
                gap: 0.2rem !important;
                padding: 0.25rem 0.55rem !important;
                font-size: 0.68rem !important;
                font-weight: 700 !important;
                border-radius: 8px !important;
                white-space: nowrap !important;
            }
        }

        /* Desktop: no scroll, wrapped text */
        #example {
            width: 100% !important;
            max-width: 100% !important;
            border-collapse: collapse !important;
        }
        #example th, #example td {
            white-space: normal !important;
            word-wrap: break-word !important;
            overflow-wrap: break-word !important;
        }
    </style>

    <div class="main-content">
        <div class="main-content-inner">
            <div class="container-fluid py-4">
                <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                    <div>
                        <h4 class="fw-bold mb-0 text-dark">Expense Vouchers</h4>
                        <p class="text-muted mb-0 small">View and manage all expense vouchers</p>
                    </div>
                    @can('expense.voucher.create')
                        <button type="button" class="btn btn-primary shadow-sm fw-bold d-inline-flex align-items-center" onclick="openAddExpenseModal()" style="height: 38px; border-radius: 6px;">
                            <i class="fas fa-plus mr-1" style="margin-right: 5px;"></i> Add Expense Voucher
                        </button>
                    @endcan
                </div>

                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show py-2 px-3 mb-3" role="alert">
                        <i class="fas fa-check-circle mr-1"></i> {{ session('success') }}
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    </div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show py-2 px-3 mb-3" role="alert">
                        <i class="fas fa-exclamation-triangle mr-1"></i> {{ session('error') }}
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    </div>
                @endif
                <div class="card shadow-sm border-0 rounded-3 mb-3">
                    <div class="card-body py-2 px-3">
                        <form method="GET" action="{{ route('all_expense_vochers') }}" class="row g-2 align-items-end">
                            <div class="col-6 col-md-2">
                                <label class="form-label mb-1 small fw-bold text-muted">From Date</label>
                                <input type="date" name="from_date" value="{{ $fromDate }}" class="form-control form-control-sm">
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label mb-1 small fw-bold text-muted">To Date</label>
                                <input type="date" name="to_date" value="{{ $toDate }}" class="form-control form-control-sm">
                            </div>
                            <div class="col-12 col-md-auto d-flex gap-2">
                                <button type="submit" class="btn btn-sm btn-primary fw-bold"><i class="fas fa-filter me-1"></i>Apply</button>
                                <a href="{{ route('all_expense_vochers') }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-undo me-1"></i>Reset</a>
                            </div>
                            @if($fromDate || $toDate)
                                <div class="col-12 col-md text-md-end small text-muted">
                                    Showing {{ $fromDate ?: 'Start' }} to {{ $toDate ?: 'Today' }}
                                </div>
                            @endif
                        </form>
                    </div>
                </div>
                <div class="card shadow border-0 rounded-4 overflow-hidden">
                    <div class="card-body p-3">
                        <div class="table-responsive mt-2 mb-4">
                            <table id="example" class="table table-bordered table-striped">
                                <thead class="table-dark">
                                    <tr>
                                        <th>ID</th>
                                        <th>Voucher No</th>
                                        <th>Entry Date</th>
                                        <th>Category</th>
                                        <th>Paid From</th>
                                        <th>Reference No</th>
                                        <th>Remarks</th>
                                        <th>Total Amount</th>
                                        <th>Created At</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($receipts as $item)
                                        @php
                                            $refs = json_decode($item->reference_no, true);
                                            $reference = is_array($refs) ? implode(', ', $refs) : ($item->reference_no ?: '-');
                                        @endphp
                                        <tr>
                                            <td data-label="ID"><span class="val">{{ $item->id }}</span></td>
                                            <td data-label="Voucher No"><span class="val">{{ $item->evid }}</span></td>
                                            <td data-label="Date"><span class="val">{{ $item->entry_date }}</span></td>
                                            <td data-label="Category"><span class="val">{{ $item->category_label ?? '-' }}</span></td>
                                            <td data-label="Paid From"><span class="val">{{ $item->party_name }}</span></td>
                                            <td data-label="Ref No"><span class="val">{{ $reference }}</span></td>
                                            <td data-label="Remarks"><span class="val">{{ $item->remarks ?: '-' }}</span></td>
                                            <td data-label="Total"><span class="val">Rs. {{ number_format((float) $item->total_amount, 2) }}</span></td>
                                            <td data-label="Created"><span class="val">{{ $item->created_at }}</span></td>
                                            <td data-label="Actions">
                                                <a href="{{ route('edit_expense_voucher', $item->id) }}"
                                                    class="btn btn-sm btn-primary" title="Edit Expense Voucher">
                                                    <i class="bi bi-pencil-square"></i> Edit
                                                </a>
                                                <a href="{{ route('expenseprint', $item->id) }}" target="_blank"
                                                    class="btn btn-sm btn-danger" title="Print Expense Voucher">
                                                    <i class="bi bi-printer"></i> Print
                                                </a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="10" class="text-center text-muted py-4">
                                                <i class="fas fa-folder-open me-1"></i> No expense vouchers found for the selected period.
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
    </div>

    {{-- Clean Add Expense Voucher Modal --}}
    <div class="modal fade" id="addExpenseVoucherModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 12px;">
                <form action="{{ route('store_expense_vochers') }}" method="POST" id="quickExpenseForm">
                    @csrf
                    <div class="modal-header bg-primary text-white py-3" style="border-radius: 12px 12px 0 0;">
                        <h5 class="modal-title font-weight-bold mb-0">
                            <i class="fas fa-file-invoice-dollar mr-2"></i> Add Expense Voucher
                        </h5>
                        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close" onclick="$('#addExpenseVoucherModal').modal('hide')">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>

                    <div class="modal-body p-4">
                        <div class="row mb-3">
                            <div class="col-6">
                                <label class="small font-weight-bold text-dark mb-1">Entry Date <span class="text-danger">*</span></label>
                                <input type="date" name="entry_date" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" required>
                            </div>
                            <div class="col-6">
                                <label class="small font-weight-bold text-dark mb-1">Paid From Account <span class="text-danger">*</span></label>
                                <select name="account_id" class="form-control form-control-sm" required>
                                    @foreach(($paymentAccounts ?? []) as $acc)
                                        <option value="{{ $acc->id }}">
                                            {{ $acc->title }} {{ $acc->head ? '('.$acc->head->name.')' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="small font-weight-bold text-dark mb-0">
                                Expense Category &amp; Amount <span class="text-danger">*</span>
                            </label>
                            <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2" onclick="addExpenseRow()" style="font-size: 0.75rem;">
                                <i class="fas fa-plus"></i> Add Row
                            </button>
                        </div>

                        <datalist id="expenseCategorySuggestions">
                            @foreach(($expenseCategories ?? []) as $cat)
                                <option value="{{ $cat->name }}">
                            @endforeach
                        </datalist>

                        <div id="expenseRowsContainer">
                            <div class="form-row align-items-center mb-2 expense-row">
                                <div class="col-7">
                                    <input type="text" name="category_name[]" class="form-control form-control-sm"
                                           list="expenseCategorySuggestions"
                                           placeholder="Type category (auto-creates if new)..."
                                           autocomplete="off" required>
                                </div>
                                <div class="col-4">
                                    <input type="number" step="0.01" min="0.01" name="amount[]"
                                           class="form-control form-control-sm text-right expense-row-amount"
                                           placeholder="Amount" oninput="recalcExpenseTotal()" required>
                                </div>
                                <div class="col-1 text-center">
                                    <button type="button" class="btn btn-sm btn-link text-danger p-0 d-none btn-remove-exp-row" onclick="removeExpenseRow(this)" title="Remove">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center bg-light border rounded px-3 py-2 mb-3">
                            <span class="small font-weight-bold text-muted">Total Amount</span>
                            <span class="font-weight-bold text-primary" id="modalExpenseTotalText">Rs. 0.00</span>
                            <input type="hidden" name="total_amount" id="modalExpenseTotalInput" value="0">
                        </div>

                        <div class="row">
                            <div class="col-5">
                                <label class="small font-weight-bold text-dark mb-1">Reference No</label>
                                <input type="text" name="ref_no_header" class="form-control form-control-sm" placeholder="Optional">
                            </div>
                            <div class="col-7">
                                <label class="small font-weight-bold text-dark mb-1">Remarks / Note</label>
                                <input type="text" name="remarks" class="form-control form-control-sm" placeholder="Optional note...">
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer bg-light py-2 px-4" style="border-radius: 0 0 12px 12px;">
                        <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal" onclick="$('#addExpenseVoucherModal').modal('hide')">Cancel</button>
                        <button type="submit" class="btn btn-primary btn-sm font-weight-bold px-3">
                            <i class="fas fa-save mr-1"></i> Save Expense
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('js')
<script>
    function openAddExpenseModal() {
        $('#quickExpenseForm')[0].reset();
        $('#expenseRowsContainer .expense-row:not(:first)').remove();
        $('#expenseRowsContainer .btn-remove-exp-row').addClass('d-none');
        recalcExpenseTotal();
        $('#addExpenseVoucherModal').modal('show');
    }

    function addExpenseRow() {
        const rowHtml = `
            <div class="form-row align-items-center mb-2 expense-row">
                <div class="col-7">
                    <input type="text" name="category_name[]" class="form-control form-control-sm"
                           list="expenseCategorySuggestions"
                           placeholder="Type category (auto-creates if new)..."
                           autocomplete="off" required>
                </div>
                <div class="col-4">
                    <input type="number" step="0.01" min="0.01" name="amount[]"
                           class="form-control form-control-sm text-right expense-row-amount"
                           placeholder="Amount" oninput="recalcExpenseTotal()" required>
                </div>
                <div class="col-1 text-center">
                    <button type="button" class="btn btn-sm btn-link text-danger p-0 btn-remove-exp-row" onclick="removeExpenseRow(this)" title="Remove">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
        `;
        $('#expenseRowsContainer').append(rowHtml);
        $('#expenseRowsContainer .btn-remove-exp-row').removeClass('d-none');
    }

    function removeExpenseRow(btn) {
        $(btn).closest('.expense-row').remove();
        if ($('#expenseRowsContainer .expense-row').length <= 1) {
            $('#expenseRowsContainer .btn-remove-exp-row').addClass('d-none');
        }
        recalcExpenseTotal();
    }

    function recalcExpenseTotal() {
        let total = 0;
        $('.expense-row-amount').each(function() {
            const v = parseFloat($(this).val());
            if (!isNaN(v) && v > 0) total += v;
        });
        $('#modalExpenseTotalInput').val(total.toFixed(2));
        $('#modalExpenseTotalText').text('Rs. ' + total.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
    }

    @if(request('add'))
    $(document).ready(function() {
        openAddExpenseModal();
    });
    @endif
</script>
@endsection
