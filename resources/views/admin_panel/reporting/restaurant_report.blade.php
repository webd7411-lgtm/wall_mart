@extends('admin_panel.layout.app')

@section('content')
<div class="container-fluid py-3" style="background:#f1f5f9; min-height:calc(100vh - 75px);">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h5 class="fw-bold text-dark mb-1"><i class="fas fa-file-invoice text-primary me-2"></i>{{ $title }}</h5>
            <small class="text-muted">{{ $desc }}</small>
        </div>
        <a href="{{ route('restaurant.reports.index') }}" class="btn btn-sm btn-outline-secondary">
            <i class="fas fa-th-large me-1"></i> All Reports
        </a>
    </div>

    <div class="bg-white border rounded-3 p-3 mb-3">
        <form method="GET" action="{{ route('restaurant.reports.show', $reportKey) }}" class="row g-2 align-items-end">
            @if($hasDateFilter)
                <div class="col-6 col-md-2">
                    <label class="form-label mb-1 small fw-semibold">From Date</label>
                    <input type="date" name="from" value="{{ $from }}" class="form-control form-control-sm">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label mb-1 small fw-semibold">To Date</label>
                    <input type="date" name="to" value="{{ $to }}" class="form-control form-control-sm">
                </div>
            @endif
            @foreach($filterFields as $field)
                @php
                    $isSearch = ($field['key'] ?? '') === 'q';
                    $fieldValue = (string) ($field['value'] ?? '');
                @endphp
                <div class="{{ $isSearch ? 'col-12 col-md-3' : 'col-6 col-md-2' }}">
                    <label class="form-label mb-1 small fw-semibold">{{ $field['label'] }}</label>
                    @if(($field['type'] ?? '') === 'select')
                        <select name="{{ $field['key'] }}" class="form-select form-select-sm">
                            <option value="">{{ $field['placeholder'] ?? 'All' }}</option>
                            @foreach(($field['options'] ?? []) as $optValue => $optLabel)
                                <option value="{{ $optValue }}" {{ $fieldValue === (string) $optValue ? 'selected' : '' }}>{{ $optLabel }}</option>
                            @endforeach
                        </select>
                    @elseif(($field['type'] ?? '') === 'number')
                        <input type="number" name="{{ $field['key'] }}" value="{{ $fieldValue }}"
                               min="{{ $field['min'] ?? 1 }}" max="{{ $field['max'] ?? 365 }}"
                               class="form-control form-control-sm" placeholder="{{ $field['placeholder'] ?? '' }}">
                    @else
                        <input type="text" name="{{ $field['key'] }}" value="{{ $fieldValue }}"
                               class="form-control form-control-sm" placeholder="{{ $field['placeholder'] ?? 'Search...' }}">
                    @endif
                </div>
            @endforeach

            <div class="col-12 col-md d-flex gap-2 flex-wrap">
                <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-filter me-1"></i> Apply</button>
                <a href="{{ route('restaurant.reports.show', $reportKey) }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-rotate-left me-1"></i> Reset</a>
                <button type="button" id="rptExportCsv" class="btn btn-sm btn-success"><i class="fas fa-file-csv me-1"></i> Export CSV</button>
                <button type="button" id="rptPrint" class="btn btn-sm btn-outline-dark"><i class="fas fa-print me-1"></i> Print</button>
            </div>
        </form>
    </div>

    <div class="bg-white border rounded-3 p-0 overflow-hidden">
        <div class="table-responsive" style="max-height:calc(100vh - 260px); overflow:auto;">
            <table class="table table-sm table-hover align-middle mb-0" id="restaurantReportTable">
                <thead class="table-light" style="position:sticky; top:0; z-index:2;">
                    <tr>
                        @foreach($columns as $col)
                            <th class="text-{{ $col['align'] ?? 'left' }} text-nowrap small fw-bold">{{ strtoupper($col['label']) }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr>
                            @foreach($columns as $col)
                                @php
                                    $val = $row[$col['key']] ?? '-';
                                    $isNum = !empty($col['num']);
                                    $isDash = ($val === null || $val === '');
                                @endphp
                                <td class="text-{{ $col['align'] ?? 'left' }} text-nowrap small">
                                    @if($isDash)
                                        -
                                    @elseif($isNum)
                                        {{ number_format((float) $val, 2) }}
                                    @else
                                        {{ $val }}
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($columns) }}" class="text-center text-muted py-4">
                                <i class="fas fa-inbox me-1"></i> No records found for the selected filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if(!empty($totals))
                    <tfoot>
                        <tr class="table-light fw-bold">
                            @foreach($columns as $col)
                                <td class="text-{{ $col['align'] ?? 'left' }} text-nowrap small">
                                    @if($loop->first)
                                        TOTAL
                                    @elseif(array_key_exists($col['key'], $totals))
                                        {{ number_format((float) $totals[$col['key']], 2) }}
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
        <div class="px-3 py-2 border-top small text-muted">
            Showing {{ count($rows) }} row(s)@if($hasDateFilter) | Period: {{ $from }} to {{ $to }}@endif
        </div>
    </div>
</div>

<script>
document.getElementById('rptExportCsv')?.addEventListener('click', function () {
    const table = document.getElementById('restaurantReportTable');
    let csv = [];
    table.querySelectorAll('tr').forEach(tr => {
        const cols = Array.from(tr.querySelectorAll('th,td')).map(td => {
            let text = td.innerText.replace(/\s+/g, ' ').trim().replace(/"/g, '""');
            return '"' + text + '"';
        });
        if (cols.length) csv.push(cols.join(','));
    });
    const blob = new Blob(["\uFEFF" + csv.join('\n')], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = '{{ $reportKey }}_{{ $from }}_to_{{ $to }}.csv';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
});
document.getElementById('rptPrint')?.addEventListener('click', function () { window.print(); });
</script>
@endsection
