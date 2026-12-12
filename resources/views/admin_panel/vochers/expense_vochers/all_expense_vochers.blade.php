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
                        <a class="btn btn-primary shadow-sm fw-bold d-inline-flex align-items-center" href="{{ route('expense_vochers') }}" style="height: 38px; border-radius: 6px;">
                            <i class="fas fa-plus mr-1" style="margin-right: 5px;"></i> Add Expense Voucher
                        </a>
                    @endcan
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
                                        <th>Type</th>
                                        <th>Party</th>
                                        <th>Reference No</th>
                                        <th>Remarks</th>
                                        <th>Amount</th>
                                        <th>Total Amount</th>
                                        <th>Created At</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($receipts as $item)
                                        @php
                                            $amounts = json_decode($item->amount, true);
                                            $amount = is_array($amounts)
                                                ? (float) ($amounts[0] ?? 0)
                                                : (float) $item->amount;

                                            $refs = json_decode($item->reference_no, true);
                                            $reference = is_array($refs) ? implode(', ', $refs) : $item->reference_no;

                                            $narrations = json_decode($item->narration_id, true);
                                            $narration = is_array($narrations)
                                                ? implode(', ', $narrations)
                                                : $item->narration_id;
                                        @endphp
                                        <tr>
                                            <td data-label="ID"><span class="val">{{ $item->id }}</span></td>
                                            <td data-label="Voucher No"><span class="val">{{ $item->evid }}</span></td>
                                            <td data-label="Date"><span class="val">{{ $item->entry_date }}</span></td>
                                            <td data-label="Type"><span class="val">{{ $item->type_label }}</span></td>
                                            <td data-label="Party"><span class="val">{{ $item->party_name }}</span></td>
                                            <td data-label="Ref No"><span class="val">{{ $reference }}</span></td>
                                            <td data-label="Remarks"><span class="val">{{ $item->remarks }}</span></td>
                                            <td data-label="Amount"><span class="val">{{ number_format($amount, 2) }}</span></td>
                                            <td data-label="Total"><span class="val">{{ number_format((float) $item->total_amount, 2) }}</span></td>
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
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('js')
@endsection
