@extends('admin_panel.layout.app')
@section('content')
<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-0"><i class="fas fa-tags text-danger me-2"></i>Edit Product Deal</h5>
            <small class="text-muted">{{ $deal->name }}</small>
        </div>
        <a href="{{ route('product_deals.index') }}" class="btn btn-sm btn-outline-secondary">Back to Deals</a>
    </div>

    @if($errors->any())<div class="alert alert-danger py-2">{{ $errors->first() }}</div>@endif

    <div class="card border-0 shadow-sm" style="max-width:760px;">
        <div class="card-body">
            <form method="POST" action="{{ route('product_deals.update', $deal->id) }}" enctype="multipart/form-data">
                @csrf @method('PUT')
                @include('admin_panel.product.deals._form')
                <button class="btn btn-sm btn-primary mt-3">Update Deal</button>
            </form>
        </div>
    </div>
</div>
@endsection
