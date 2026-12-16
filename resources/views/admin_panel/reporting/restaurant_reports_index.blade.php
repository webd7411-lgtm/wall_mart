@extends('admin_panel.layout.app')

@section('content')
<div class="container-fluid py-3" style="background:#f1f5f9; min-height:calc(100vh - 75px);">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h4 class="fw-bold text-dark mb-1"><i class="fas fa-chart-pie text-warning me-2"></i>Restaurant Reports Center</h4>
            <small class="text-muted">All restaurant sales, inventory, stock-in and finance reports (shop stock based).</small>
        </div>
        <a href="{{ route('restaurant.pos') }}" class="btn btn-sm btn-outline-secondary">
            <i class="fas fa-arrow-left me-1"></i> Back to POS
        </a>
    </div>

    @foreach($groups as $groupName => $reports)
        <div class="mb-4">
            <h6 class="fw-bold text-secondary text-uppercase mb-2" style="font-size:.75rem; letter-spacing:.5px;">{{ $groupName }}</h6>
            <div class="row g-2">
                @foreach($reports as $r)
                    <div class="col-sm-6 col-lg-4 col-xl-3">
                        <a href="{{ $r['url'] ?? route('restaurant.reports.show', $r['key']) }}"
                           class="d-block text-decoration-none bg-white border rounded-3 p-3 h-100 shadow-sm report-card">
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <span class="d-inline-flex align-items-center justify-content-center rounded-2" style="width:32px;height:32px;background:#fff7ed;color:#ea580c;">
                                    <i class="fas {{ $r['icon'] }}"></i>
                                </span>
                                <span class="fw-semibold text-dark small">{{ $r['title'] }}</span>
                            </div>
                            <small class="text-muted d-block" style="font-size:11px;line-height:1.35;">{{ $r['desc'] }}</small>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach
</div>
<style>
.report-card:hover { border-color:#fdba74 !important; box-shadow:0 4px 12px rgba(234,88,12,.10) !important; }
</style>
@endsection
