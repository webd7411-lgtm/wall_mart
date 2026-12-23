@extends('admin_panel.layout.app')
@section('content')
<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-0"><i class="fas fa-tags text-danger me-2"></i>Product Deals</h5>
            <small class="text-muted">Create combo deals from multiple products with a special deal price.</small>
        </div>
    </div>

    @if(session('success'))<div class="alert alert-success py-2">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger py-2">{{ $errors->first() }}</div>@endif

    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-bold">Add Product Deal</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('product_deals.store') }}" enctype="multipart/form-data">
                        @csrf
                        @include('admin_panel.product.deals._form')
                        <button class="btn btn-sm btn-danger w-100 mt-3">Save Deal</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-0 table-responsive">
                    <table class="table table-sm table-hover mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Deal</th>
                                <th>Products</th>
                                <th>Original</th>
                                <th>Deal Price</th>
                                <th>Dates</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse($deals as $d)
                            @php
                                $original = $d->originalTotal();
                                $savings = max(0, $original - (float) $d->deal_price);
                            @endphp
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        @if($d->image)
                                            <img src="{{ asset('uploads/deals/' . $d->image) }}" alt="{{ $d->name }}" style="width:42px; height:42px; object-fit:cover; border-radius:6px; border:1px solid #e2e8f0;">
                                        @else
                                            <div class="d-flex align-items-center justify-content-center bg-light text-danger border" style="width:42px; height:42px; border-radius:6px;"><i class="fas fa-tags"></i></div>
                                        @endif
                                        <div>
                                            <strong>{{ $d->name }}</strong>
                                            @if($d->description)<br><small class="text-muted">{{ \Illuminate\Support\Str::limit($d->description, 50) }}</small>@endif
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    @foreach($d->items as $item)
                                        <span class="badge bg-light text-dark border mb-1">
                                            {{ $item->product->item_name ?? 'Product #' . $item->product_id }}@if($item->variant) — {{ $item->variant->name }}@endif × {{ rtrim(rtrim(number_format($item->quantity, 2, '.', ''), '0'), '.') }}
                                        </span>
                                    @endforeach
                                </td>
                                <td class="text-muted">{{ number_format($original, 2) }}</td>
                                <td>
                                    <strong class="text-success">{{ number_format($d->deal_price, 2) }}</strong>
                                    @if($savings > 0)<br><small class="text-danger">Save {{ number_format($savings, 2) }}</small>@endif
                                </td>
                                <td>
                                    <small>
                                        {{ $d->start_date ? $d->start_date->format('d/m/Y') : '—' }}
                                        <br>to {{ $d->end_date ? $d->end_date->format('d/m/Y') : '—' }}
                                    </small>
                                </td>
                                <td>
                                    <form method="POST" action="{{ route('product_deals.toggle_status', $d->id) }}">
                                        @csrf
                                        <button class="btn btn-sm {{ $d->is_active ? 'btn-success' : 'btn-danger' }}">
                                            {{ $d->is_active ? 'Active' : 'Inactive' }}
                                        </button>
                                    </form>
                                </td>
                                <td class="text-nowrap">
                                    <a href="{{ route('product_deals.edit', $d->id) }}" class="btn btn-sm btn-outline-primary"><i class="fas fa-edit"></i></a>
                                    <form method="POST" action="{{ route('product_deals.destroy', $d->id) }}" class="d-inline" onsubmit="return confirm('Remove this deal?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">No product deals added yet.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
