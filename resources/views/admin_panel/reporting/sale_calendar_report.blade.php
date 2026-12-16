@extends('admin_panel.layout.app')

@section('content')
<style>
    .cal-report-wrap {
        padding: 16px 20px;
        background: #f1f5f9;
        min-height: calc(100vh - 75px);
    }
    .cal-header-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 16px 20px;
        margin-bottom: 16px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
    }
    .cal-title {
        font-size: 1.25rem;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
    }
    .cal-subtitle {
        font-size: 0.82rem;
        color: #64748b;
        margin: 2px 0 0;
    }
    .cal-controls {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }
    .cal-controls .form-control,
    .cal-controls .btn {
        height: 36px;
        font-size: 0.85rem;
        border-radius: 8px;
    }
    .cal-summary-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 12px;
        margin-bottom: 16px;
    }
    .cal-stat-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 14px 16px;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
    }
    .cal-stat-label {
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #64748b;
        margin-bottom: 4px;
    }
    .cal-stat-val {
        font-size: 1.25rem;
        font-weight: 800;
        color: #0f172a;
    }
    .cal-stat-sub {
        font-size: 0.76rem;
        color: #64748b;
        margin-top: 2px;
    }
    .cal-board {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        overflow: hidden;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.04);
    }
    .cal-board-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 14px 20px;
        border-bottom: 1px solid #e2e8f0;
        background: #f8fafc;
    }
    .cal-month-heading {
        font-size: 1.15rem;
        font-weight: 800;
        color: #1e293b;
        margin: 0;
    }
    .cal-weekdays {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
    }
    .cal-weekday {
        padding: 10px 8px;
        text-align: center;
        font-size: 0.75rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #475569;
    }
    .cal-weekday.sun {
        color: #dc2626;
    }
    .cal-grid {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
    }
    .cal-cell {
        min-height: 108px;
        border-right: 1px solid #e2e8f0;
        border-bottom: 1px solid #e2e8f0;
        padding: 8px 10px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        background: #ffffff;
        transition: background 0.15s ease, box-shadow 0.15s ease;
        cursor: pointer;
    }
    .cal-cell:nth-child(7n) {
        border-right: none;
    }
    .cal-cell.empty {
        background: #f8fafc;
        cursor: default;
    }
    .cal-cell:not(.empty):hover {
        background: #f0f9ff;
    }
    .cal-cell.has-sales {
        background: #ffffff;
    }
    .cal-cell.is-today {
        background: #eff6ff;
        box-shadow: inset 0 0 0 2px #3b82f6;
    }
    .cal-cell-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .cal-date-num {
        font-size: 0.92rem;
        font-weight: 800;
        color: #334155;
        width: 26px;
        height: 26px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
    }
    .cal-cell.is-today .cal-date-num {
        background: #2563eb;
        color: #ffffff;
    }
    .cal-cell.is-sun .cal-date-num {
        color: #dc2626;
    }
    .cal-cell.is-today.is-sun .cal-date-num {
        color: #ffffff;
    }
    .cal-orders-pill {
        font-size: 0.68rem;
        font-weight: 700;
        padding: 2px 6px;
        border-radius: 999px;
        background: #e0f2fe;
        color: #0369a1;
    }
    .cal-sale-box {
        margin-top: 8px;
        padding: 6px 8px;
        border-radius: 8px;
        background: #ecfdf5;
        border: 1px solid #a7f3d0;
    }
    .cal-sale-box.zero {
        background: #f8fafc;
        border-color: #e2e8f0;
    }
    .cal-sale-amt {
        font-size: 0.92rem;
        font-weight: 800;
        color: #047857;
        line-height: 1.2;
        word-break: break-word;
    }
    .cal-sale-box.zero .cal-sale-amt {
        color: #94a3b8;
        font-weight: 600;
        font-size: 0.78rem;
    }
    .cal-sale-lbl {
        font-size: 0.66rem;
        font-weight: 700;
        text-transform: uppercase;
        color: #059669;
        margin-bottom: 1px;
    }
    @media (max-width: 991px) {
        .cal-summary-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }
    @media (max-width: 767px) {
        .cal-report-wrap {
            padding: 10px;
        }
        .cal-header-card {
            padding: 14px;
        }
        .cal-controls {
            width: 100%;
        }
        .cal-controls select.form-control {
            width: auto !important;
            flex: 1 1 120px;
        }
        .cal-controls .btn {
            flex: 1 1 auto;
        }
        .cal-board-top {
            flex-wrap: wrap;
            gap: 8px;
            padding: 12px 14px;
        }
        .cal-board-scroll {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        .cal-weekdays,
        .cal-grid {
            min-width: 660px;
        }
        .cal-cell {
            min-height: 92px;
        }
        .cal-stat-val {
            font-size: 1.05rem;
        }
    }
    @media print {
        .no-print {
            display: none !important;
        }
        .cal-report-wrap {
            background: #ffffff;
            padding: 0;
        }
    }
</style>

<div class="cal-report-wrap">
    {{-- Header & Filters --}}
    <div class="cal-header-card d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
        <div>
            <h1 class="cal-title">
                <i class="fas fa-calendar-alt text-primary mr-2"></i> Sale Calendar Report
            </h1>
            <p class="cal-subtitle">Date-wise daily sales overview by Month &amp; Year. Click any date to view orders.</p>
        </div>

        <div class="cal-controls no-print">
            <button type="button" class="btn btn-outline-secondary" id="btnPrevMonth" title="Previous Month">
                <i class="fas fa-chevron-left"></i>
            </button>

            <select id="calMonth" class="form-control" style="width: 145px;">
                @foreach(range(1, 12) as $m)
                    <option value="{{ $m }}" {{ $m == now()->month ? 'selected' : '' }}>
                        {{ \Carbon\Carbon::createFromDate(2000, $m, 1)->format('F') }}
                    </option>
                @endforeach
            </select>

            <select id="calYear" class="form-control" style="width: 100px;">
                @for($y = now()->year - 5; $y <= now()->year + 1; $y++)
                    <option value="{{ $y }}" {{ $y == now()->year ? 'selected' : '' }}>{{ $y }}</option>
                @endfor
            </select>

            <button type="button" class="btn btn-outline-secondary" id="btnNextMonth" title="Next Month">
                <i class="fas fa-chevron-right"></i>
            </button>

            <select id="calOrderType" class="form-control" style="width: 140px;">
                <option value="">All Order Types</option>
                <option value="dine_in">Dine-In</option>
                <option value="takeaway">Takeaway</option>
                <option value="delivery">Delivery</option>
            </select>

            <button type="button" class="btn btn-primary" id="btnTodayMonth">
                <i class="fas fa-calendar-day mr-1"></i> Current Month
            </button>

            <button type="button" class="btn btn-outline-dark" onclick="window.print()">
                <i class="fas fa-print mr-1"></i> Print
            </button>
        </div>
    </div>

    {{-- Monthly Summary Cards --}}
    <div class="cal-summary-grid">
        <div class="cal-stat-card">
            <div class="cal-stat-label">Total Month Sales</div>
            <div class="cal-stat-val text-success" id="sumMonthTotal">Rs 0</div>
            <div class="cal-stat-sub" id="sumMonthLabel">-</div>
        </div>
        <div class="cal-stat-card">
            <div class="cal-stat-label">Total Orders</div>
            <div class="cal-stat-val text-primary" id="sumMonthOrders">0</div>
            <div class="cal-stat-sub" id="sumActiveDays">0 active days</div>
        </div>
        <div class="cal-stat-card">
            <div class="cal-stat-label">Daily Average (Active Days)</div>
            <div class="cal-stat-val text-info" id="sumDailyAvg">Rs 0</div>
            <div class="cal-stat-sub">Per selling day</div>
        </div>
        <div class="cal-stat-card">
            <div class="cal-stat-label">Highest Sale Day</div>
            <div class="cal-stat-val text-warning" id="sumBestDayAmt">Rs 0</div>
            <div class="cal-stat-sub" id="sumBestDayDate">-</div>
        </div>
    </div>

    {{-- Calendar Board --}}
    <div class="cal-board">
        <div class="cal-board-top">
            <h2 class="cal-month-heading" id="calMonthHeading">Loading...</h2>
            <span class="badge badge-light border px-3 py-2" id="calStatusBadge">
                <i class="fas fa-circle text-success mr-1" style="font-size: 8px;"></i> Cancelled orders excluded
            </span>
        </div>

        <div class="cal-board-scroll">
            <div class="cal-weekdays">
                <div class="cal-weekday sun">Sun</div>
                <div class="cal-weekday">Mon</div>
                <div class="cal-weekday">Tue</div>
                <div class="cal-weekday">Wed</div>
                <div class="cal-weekday">Thu</div>
                <div class="cal-weekday">Fri</div>
                <div class="cal-weekday">Sat</div>
            </div>
            <div class="cal-grid" id="calGrid">
                {{-- Populated via JS --}}
            </div>
        </div>
    </div>
</div>

{{-- Day Orders Modal --}}
<div class="modal fade" id="daySalesModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 14px; overflow: hidden;">
            <div class="modal-header bg-light">
                <div>
                    <h5 class="modal-title font-weight-bold mb-0" id="modalDayTitle">Day Sales</h5>
                    <small class="text-muted" id="modalDaySub">Loading...</small>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-0">
                <div class="table-responsive" style="max-height: 420px;">
                    <table class="table table-hover table-sm mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th class="pl-3">#</th>
                                <th>Invoice</th>
                                <th>Time</th>
                                <th>Type</th>
                                <th>Customer</th>
                                <th>Cashier</th>
                                <th class="text-right pr-3">Net Sale</th>
                            </tr>
                        </thead>
                        <tbody id="modalDayBody">
                            <tr><td colspan="7" class="text-center py-4 text-muted">Loading...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer bg-light d-flex justify-content-between">
                <a href="{{ route('report.sale') }}" id="modalFullReportLink" class="btn btn-sm btn-outline-primary">
                    <i class="fas fa-external-link-alt mr-1"></i> Open Full Sale Report
                </a>
                <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('js')
<script>
$(document).ready(function() {
    const fetchUrl = "{{ route('report.sale_calendar.fetch') }}";
    const todayStr = "{{ now()->format('Y-m-d') }}";

    function formatRs(val) {
        const num = Math.round(Number(val) || 0);
        return 'Rs ' + num.toLocaleString('en-US');
    }

    function pad2(n) {
        return n < 10 ? '0' + n : '' + n;
    }

    function loadCalendar() {
        const month = parseInt($('#calMonth').val(), 10);
        const year = parseInt($('#calYear').val(), 10);
        const orderType = $('#calOrderType').val();

        $('#calGrid').html('<div style="grid-column: 1 / -1; padding: 48px; text-align: center; color: #64748b;"><i class="fas fa-spinner fa-spin mr-2"></i> Loading sales calendar...</div>');

        $.ajax({
            url: fetchUrl,
            method: 'GET',
            data: { month: month, year: year, order_type: orderType },
            success: function(res) {
                $('#calMonthHeading').text(res.month_name);
                $('#sumMonthLabel').text(res.month_name);
                $('#sumMonthTotal').text(formatRs(res.summary.month_total));
                $('#sumMonthOrders').text((res.summary.month_orders || 0).toLocaleString('en-US'));
                $('#sumActiveDays').text((res.summary.active_days || 0) + ' active days');
                $('#sumDailyAvg').text(formatRs(res.summary.daily_avg));

                if (res.summary.best_day) {
                    $('#sumBestDayAmt').text(formatRs(res.summary.best_day.total_sales));
                    $('#sumBestDayDate').text(res.summary.best_day.date);
                } else {
                    $('#sumBestDayAmt').text('Rs 0');
                    $('#sumBestDayDate').text('No sales');
                }

                renderGrid(res.year, res.month, res.days_in_month, res.first_day_of_week, res.days || {});
            },
            error: function() {
                $('#calGrid').html('<div style="grid-column: 1 / -1; padding: 40px; text-align: center; color: #dc2626;">Failed to load calendar data. Please try again.</div>');
            }
        });
    }

    function renderGrid(year, month, daysInMonth, firstDayOfWeek, daysMap) {
        let html = '';

        // Leading empty cells
        for (let i = 0; i < firstDayOfWeek; i++) {
            html += '<div class="cal-cell empty"></div>';
        }

        // Actual days of month
        for (let d = 1; d <= daysInMonth; d++) {
            const dateStr = year + '-' + pad2(month) + '-' + pad2(d);
            const dayData = daysMap[dateStr] || { total_sales: 0, orders_count: 0 };
            const sales = Number(dayData.total_sales) || 0;
            const orders = Number(dayData.orders_count) || 0;

            const dayOfWeek = (firstDayOfWeek + d - 1) % 7;
            const isSun = dayOfWeek === 0;
            const isToday = dateStr === todayStr;

            let classes = 'cal-cell';
            if (isSun) classes += ' is-sun';
            if (isToday) classes += ' is-today';
            if (sales > 0) classes += ' has-sales';

            html += `<div class="${classes}" data-date="${dateStr}">
                <div class="cal-cell-top">
                    <span class="cal-date-num">${d}</span>
                    ${orders > 0 ? `<span class="cal-orders-pill">${orders} ${orders === 1 ? 'order' : 'orders'}</span>` : ''}
                </div>
                <div class="cal-sale-box ${sales > 0 ? '' : 'zero'}">
                    ${sales > 0 ? '<div class="cal-sale-lbl">Sale</div>' : ''}
                    <div class="cal-sale-amt">${sales > 0 ? formatRs(sales) : 'Rs 0'}</div>
                </div>
            </div>`;
        }

        // Trailing empty cells to complete last week row
        const totalCells = firstDayOfWeek + daysInMonth;
        const remainder = totalCells % 7;
        if (remainder !== 0) {
            for (let i = 0; i < (7 - remainder); i++) {
                html += '<div class="cal-cell empty"></div>';
            }
        }

        $('#calGrid').html(html);
    }

    // Open day detail modal on date click
    $(document).on('click', '.cal-cell:not(.empty)', function() {
        const dateStr = $(this).data('date');
        const orderType = $('#calOrderType').val();
        if (!dateStr) return;

        $('#modalDayTitle').text('Sales on ' + dateStr);
        $('#modalDaySub').text('Loading orders...');
        $('#modalDayBody').html('<tr><td colspan="7" class="text-center py-4 text-muted"><i class="fas fa-spinner fa-spin mr-1"></i> Loading...</td></tr>');
        $('#daySalesModal').modal('show');

        $.ajax({
            url: fetchUrl,
            method: 'GET',
            data: { date: dateStr, order_type: orderType },
            success: function(res) {
                $('#modalDayTitle').text(res.formatted_date);
                $('#modalDaySub').text(res.orders_count + ' orders | Total: ' + formatRs(res.total_sales));

                if (!res.orders || res.orders.length === 0) {
                    $('#modalDayBody').html('<tr><td colspan="7" class="text-center py-4 text-muted">No sales recorded on this date.</td></tr>');
                    return;
                }

                let rows = '';
                res.orders.forEach(function(o, idx) {
                    rows += `<tr>
                        <td class="pl-3">${idx + 1}</td>
                        <td class="font-weight-bold">${o.invoice_no}</td>
                        <td>${o.time}</td>
                        <td><span class="badge badge-light border">${o.order_type}</span></td>
                        <td>${o.customer}</td>
                        <td>${o.cashier}</td>
                        <td class="text-right pr-3 font-weight-bold text-success">${formatRs(o.total_net)}</td>
                    </tr>`;
                });
                $('#modalDayBody').html(rows);
            },
            error: function() {
                $('#modalDayBody').html('<tr><td colspan="7" class="text-center py-4 text-danger">Failed to load day orders.</td></tr>');
            }
        });
    });

    $('#calMonth, #calYear, #calOrderType').on('change', loadCalendar);

    $('#btnPrevMonth').on('click', function() {
        let m = parseInt($('#calMonth').val(), 10);
        let y = parseInt($('#calYear').val(), 10);
        m--;
        if (m < 1) {
            m = 12;
            y--;
        }
        if ($('#calYear option[value="' + y + '"]').length === 0) {
            $('#calYear').prepend(`<option value="${y}">${y}</option>`);
        }
        $('#calMonth').val(m);
        $('#calYear').val(y);
        loadCalendar();
    });

    $('#btnNextMonth').on('click', function() {
        let m = parseInt($('#calMonth').val(), 10);
        let y = parseInt($('#calYear').val(), 10);
        m++;
        if (m > 12) {
            m = 1;
            y++;
        }
        if ($('#calYear option[value="' + y + '"]').length === 0) {
            $('#calYear').append(`<option value="${y}">${y}</option>`);
        }
        $('#calMonth').val(m);
        $('#calYear').val(y);
        loadCalendar();
    });

    $('#btnTodayMonth').on('click', function() {
        $('#calMonth').val({{ now()->month }});
        $('#calYear').val({{ now()->year }});
        loadCalendar();
    });

    // Initial load
    loadCalendar();
});
</script>
@endsection
