@extends('admin_panel.layout.app')
@section('content')
    <style>
        .btn-sm i.fa-toggle-on {
            color: green;
            font-size: 20px;
        }

        .btn-sm i.fa-toggle-off {
            color: gray;
            font-size: 20px;
        }
    </style>

    <div class="main-content">
        <div class="main-content-inner">
            <div class="container-fluid py-3">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
                    <h3 class="mb-0 fw-bold">Customer List</h3>
                    <div class="d-flex flex-wrap gap-2">
                        @can('customers.create')
                            <a href="{{ route('customers.create') }}" class="btn btn-primary btn-sm">+ Add New Customer</a>
                        @endcan
                        @can('customers.view')
                            <a href="{{ route('customers.ledger') }}" class="btn btn-outline-primary btn-sm">Ledger</a>
                            <a href="{{ route('customer.payments') }}" class="btn btn-outline-info btn-sm">Payments</a>
                        @endcan
                        <a href="{{ route('customers.inactive') }}" class="btn btn-secondary btn-sm">Inactive Customers</a>
                    </div>
                </div>

                @if (session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif

                <div class="card shadow-sm border-0">
                    <div class="card-body p-2 p-md-3">
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Customer ID</th>
                            <th>Name</th>
                            <th>Mobile</th>
                            <th>Credit Limit</th>
                            <th>Status</th>
                            <th>Source</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($customers as $customer)
                            <tr>
                                <td>{{ $customer->customer_id }}</td>
                                <td>{{ $customer->customer_name }}</td>
                                <td>{{ $customer->mobile }}</td>
                                <td>{{ $customer->balance_range == 0 ? 'Unlimited' : number_format($customer->balance_range, 0) }}</td>
                                <td>{{ $customer->status }}</td>
                                <td>
                                    @php
                                        $source = $customer->source ?? 'Manual';
                                    @endphp
                                    @if($source === 'Website')
                                        <span class="badge bg-success">Website</span>
                                    @elseif($source === 'Both')
                                        <span class="badge bg-info text-dark">Both</span>
                                    @else
                                        <span class="badge bg-secondary">Manual</span>
                                    @endif
                                </td>
                                <td>
                                    @include('admin_panel.partials.action_buttons', [
                                        'editRoute' => route('customers.edit', $customer->id),
                                        'deleteRoute' => route('customers.destroy', $customer->id),
                                        'editIsLink' => true,
                                        'permissions' => [
                                            'edit' => 'customers.edit',
                                            'delete' => 'customers.delete',
                                        ],
                                        'dataId' => $customer->id,
                                    ])

                                    @can('customers.edit')
                                        <a href="{{ route('customers.toggleStatus', $customer->id) }}"
                                            class="btn btn-sm {{ $customer->status === 'active' ? 'btn-dark' : 'btn-secondary' }}"
                                            title="Toggle Status">
                                            <i
                                                class="fa-solid {{ $customer->status === 'active' ? 'fa-toggle-on' : 'fa-toggle-off' }}"></i>
                                        </a>
                                    @endcan
                                    @can('customers.view')
                                        <a href="{{ route('customer.payments') }}" class="btn btn-sm btn-info">Payments</a>
                                    @endcan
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
