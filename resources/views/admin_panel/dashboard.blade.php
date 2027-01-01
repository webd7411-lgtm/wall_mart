@extends('admin_panel.layout.app')

@section('content')
<style>
    /* System font stack instead of a blocking Google Fonts import (faster first paint) */

    /* =============================================
       ROOT & BASE
    ============================================= */
    :root {
        --f: 'Segoe UI', system-ui, -apple-system, 'Helvetica Neue', Arial, sans-serif;
        --bg: #f1f5f9;
        --card: #ffffff;
        --border: #e2e8f0;
        --text: #0f172a;
        --muted: #64748b;
        --blue: #3b82f6;
        --indigo: #6366f1;
        --green: #10b981;
        --amber: #f59e0b;
        --red: #f43f5e;
        --purple: #8b5cf6;
        --cyan: #06b6d4;
    }

    .db-wrap {
        font-family: var(--f);
        background: var(--bg);
        min-height: 100vh;
        padding: 1.75rem 2rem 3rem;
        color: var(--text);
        width: 100%;
        max-width: 100%;
        box-sizing: border-box;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    /* =============================================
       HEADER BAR
    ============================================= */
    .db-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 1rem;
        margin-bottom: 2rem;
    }

    .db-header-left h1 {
        font-size: 1.6rem;
        font-weight: 800;
        margin: 0 0 0.25rem;
        color: var(--text);
    }

    .db-header-left p {
        margin: 0;
        font-size: 0.88rem;
        color: var(--muted);
        font-weight: 500;
    }

    .db-btn-sync {
        background: var(--indigo);
        color: #fff;
        border: none;
        border-radius: 10px;
        padding: 0.55rem 1.25rem;
        font-size: 0.84rem;
        font-weight: 700;
        font-family: var(--f);
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        transition: all 0.2s;
    }
    .db-btn-sync:hover { background: #4f46e5; transform: translateY(-1px); }

    /* =============================================
       REPORT QUICK NAV
    ============================================= */
    .db-nav-pills {
        display: flex;
        gap: 0.5rem;
        overflow-x: auto;
        padding-bottom: 0.5rem;
        margin-bottom: 2rem;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: none;
    }
    .db-nav-pills::-webkit-scrollbar { display: none; }

    .db-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        padding: 0.45rem 1rem;
        background: var(--card);
        border: 1.5px solid var(--border);
        border-radius: 99px;
        font-size: 0.79rem;
        font-weight: 600;
        color: #475569 !important;
        text-decoration: none !important;
        white-space: nowrap;
        transition: all 0.2s;
        flex-shrink: 0;
    }
    .db-pill:hover {
        background: var(--indigo);
        border-color: var(--indigo);
        color: #fff !important;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(99,102,241,0.2);
    }
    .db-pill:hover i { color: #fff !important; }

    /* =============================================
       SECTION LABELS
    ============================================= */
    .db-section-label {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.72rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.1em;
        color: var(--muted);
        margin-bottom: 1rem;
        margin-top: 0.25rem;
    }
    .db-section-label::after {
        content: '';
        flex: 1;
        height: 1px;
        background: var(--border);
    }

    /* =============================================
       KPI STAT CARDS (TOP ROW)
    ============================================= */
    .kpi-grid {
        display: grid;
        grid-template-columns: repeat(6, 1fr);
        gap: 1rem;
        margin-bottom: 2rem;
    }

    .kpi-card {
        background: var(--card);
        border: 1px solid var(--border);
        border-radius: 14px;
        padding: 1.1rem 1.15rem;
        position: relative;
        overflow: hidden;
        transition: all 0.25s;
        box-shadow: 0 1px 4px rgba(0,0,0,0.04);
        box-sizing: border-radius;
    }
    .kpi-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 6px 20px rgba(0,0,0,0.07);
    }
    .kpi-card::before {
        content: '';
        position: absolute;
        top: 0; left: 0; right: 0;
        height: 3px;
        background: var(--kpi-color, var(--indigo));
        border-radius: 14px 14px 0 0;
    }
    a.kpi-card-link {
        display: block;
        color: inherit !important;
        text-decoration: none !important;
        cursor: pointer;
    }
    a.kpi-card-link:hover {
        border-color: var(--kpi-color, var(--indigo));
    }
    a.kpi-card-link:focus-visible {
        outline: 3px solid rgba(99, 102, 241, 0.35);
        outline-offset: 2px;
    }

    .kpi-top {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        margin-bottom: 0.75rem;
    }
    .kpi-label {
        font-size: 0.72rem;
        font-weight: 700;
        color: var(--muted);
        text-transform: uppercase;
        letter-spacing: 0.04em;
        line-height: 1.2;
    }
    .kpi-icon {
        width: 34px;
        height: 34px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.95rem;
        background: var(--kpi-icon-bg, #eef2ff);
        color: var(--kpi-color, var(--indigo));
        flex-shrink: 0;
    }
    .kpi-value {
        font-size: 1.25rem;
        font-weight: 800;
        color: var(--text);
        margin-bottom: 0.3rem;
        letter-spacing: -0.02em;
        line-height: 1.2;
        word-break: break-word;
    }
    .kpi-trend {
        font-size: 0.72rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 0.2rem;
    }
    .up { color: var(--green); }
    .down { color: var(--red); }
    .kpi-trend-sub {
        font-size: 0.68rem;
        color: var(--muted);
        font-weight: 500;
        margin-left: 0.15rem;
    }

    /* =============================================
       CHART PANEL CARDS
    ============================================= */
    .panel {
        background: var(--card);
        border: 1px solid var(--border);
        border-radius: 16px;
        padding: 1.35rem 1.5rem;
        box-shadow: 0 1px 4px rgba(0,0,0,0.04);
        display: flex;
        flex-direction: column;
        box-sizing: border-box;
        width: 100%;
        max-width: 100%;
        overflow: hidden;
    }
    .panel-hd {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.5rem;
        margin-bottom: 1.1rem;
    }
    .panel-title {
        font-size: 0.95rem;
        font-weight: 800;
        color: var(--text);
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.5rem;
    }
    .panel-badge {
        font-size: 0.7rem;
        font-weight: 700;
        background: #f1f5f9;
        color: var(--muted);
        padding: 3px 10px;
        border-radius: 99px;
        border: 1px solid var(--border);
    }
    .panel-body-flex { flex: 1; min-width: 0; width: 100%; }

    /* =============================================
       MAIN GRID LAYOUTS
    ============================================= */
    .grid-3col {
        display: grid;
        grid-template-columns: 2fr 1.2fr 1.2fr;
        gap: 1.25rem;
        margin-bottom: 1.5rem;
    }
    .grid-4col {
        display: grid;
        grid-template-columns: 1fr 1.3fr 1fr 1fr;
        gap: 1.25rem;
        margin-bottom: 1.5rem;
    }
    .grid-2col {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1.25rem;
        margin-bottom: 1.5rem;
    }

    /* =============================================
       PRODUCT RANK LIST
    ============================================= */
    .rank-list { display: flex; flex-direction: column; gap: 0; }
    .rank-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.7rem 0;
        border-bottom: 1px solid #f8fafc;
        gap: 0.5rem;
    }
    .rank-item:last-child { border-bottom: none; }
    .rank-num {
        width: 26px; height: 26px;
        border-radius: 7px;
        background: #f1f5f9;
        display: flex; align-items: center; justify-content: center;
        font-weight: 800; font-size: 0.73rem;
        color: var(--muted);
        flex-shrink: 0;
    }
    .rank-item:nth-child(1) .rank-num { background: #fef3c7; color: #d97706; }
    .rank-item:nth-child(2) .rank-num { background: #e2e8f0; color: #64748b; }
    .rank-item:nth-child(3) .rank-num { background: #ffe4cc; color: #ea580c; }

    .rank-name { font-size: 0.82rem; font-weight: 700; color: var(--text); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .rank-sub  { font-size: 0.7rem; color: var(--muted); font-weight: 500; }
    .rank-val  { font-size: 0.82rem; font-weight: 800; color: var(--indigo); white-space: nowrap; }

    /* =============================================
       BUSINESS SUMMARY BOXES
    ============================================= */
    .biz-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 0.75rem;
        height: 100%;
    }
    .biz-box {
        background: #f8fafc;
        border: 1px solid #f1f5f9;
        border-radius: 12px;
        padding: 0.85rem;
        display: flex;
        align-items: center;
        gap: 0.6rem;
        min-width: 0;
    }
    .biz-icon {
        width: 32px; height: 32px;
        border-radius: 8px;
        display: flex; align-items: center; justify-content: center;
        font-size: 0.85rem;
        flex-shrink: 0;
    }
    .biz-val  { font-size: 1.1rem; font-weight: 800; color: var(--text); line-height: 1; }
    .biz-lbl  { font-size: 0.68rem; color: var(--muted); font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .biz-trend { font-size: 0.65rem; font-weight: 700; }

    /* =============================================
       LEGEND LIST (CATEGORY/EXPENSE)
    ============================================= */
    .legend-list { display: flex; flex-direction: column; gap: 0.4rem; margin-top: 0.5rem; }
    .legend-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 0.78rem;
        padding: 0.15rem 0;
        gap: 0.5rem;
    }
    .legend-dot { width: 9px; height: 9px; border-radius: 3px; flex-shrink: 0; }
    .legend-name { color: var(--text); font-weight: 600; font-size: 0.78rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .legend-right { display: flex; align-items: center; gap: 0.75rem; white-space: nowrap; flex-shrink: 0; }
    .legend-pct { color: var(--muted); font-size: 0.72rem; font-weight: 600; min-width: 30px; text-align: right; }
    .legend-amt { color: var(--text); font-weight: 800; font-size: 0.78rem; white-space: nowrap; }

    /* =============================================
       ACTIVITY FEED
    ============================================= */
    .act-list { display: flex; flex-direction: column; gap: 0; }
    .act-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.65rem 0;
        border-bottom: 1px solid #f8fafc;
        gap: 0.5rem;
        min-width: 0;
    }
    .act-row:last-child { border-bottom: none; }
    .act-ico {
        width: 30px; height: 30px;
        border-radius: 8px;
        display: flex; align-items: center; justify-content: center;
        font-size: 0.8rem;
        flex-shrink: 0;
    }
    .act-title { font-size: 0.79rem; font-weight: 700; color: var(--text); line-height: 1.2; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .act-sub   { font-size: 0.68rem; color: var(--muted); }
    .act-amt   { font-size: 0.79rem; font-weight: 800; color: var(--text); white-space: nowrap; }
    .act-time  { font-size: 0.66rem; color: var(--muted); text-align: right; white-space: nowrap; }

    /* =============================================
       SPARKLINE CARDS (BOTTOM ROW)
    ============================================= */
    .spark-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 1rem;
        margin-bottom: 2rem;
    }
    .spark-card {
        background: var(--card);
        border: 1px solid var(--border);
        border-radius: 14px;
        padding: 1rem 1.15rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        box-shadow: 0 1px 4px rgba(0,0,0,0.04);
        transition: all 0.2s;
        box-sizing: border-box;
        width: 100%;
    }
    .spark-card:hover { transform: translateY(-2px); box-shadow: 0 4px 14px rgba(0,0,0,0.07); }
    .spark-label { font-size: 0.72rem; font-weight: 700; color: var(--muted); margin-bottom: 0.2rem; }
    .spark-value { font-size: 1.1rem; font-weight: 800; color: var(--text); }
    .spark-trend { font-size: 0.7rem; font-weight: 700; margin-top: 0.2rem; }
    .spark-canvas-wrap { width: 80px; height: 42px; flex-shrink: 0; }

    /* =============================================
       RESTAURANT ORDER CHANNELS (HUB)
    ============================================= */
    .rest-channel-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 1.25rem;
        margin-bottom: 2rem;
    }
    .rest-channel-card {
        background: var(--card);
        border: 1px solid var(--border);
        border-radius: 16px;
        padding: 1.35rem 1.25rem;
        position: relative;
        overflow: hidden;
        box-shadow: 0 2px 6px rgba(0,0,0,0.03);
        transition: all 0.25s ease;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }
    .rest-channel-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 24px rgba(0,0,0,0.08);
    }
    .rest-channel-card::before {
        content: '';
        position: absolute;
        top: 0; left: 0; right: 0;
        height: 4px;
        background: var(--ch-color, var(--indigo));
    }
    .ch-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 0.85rem;
    }
    .ch-badge {
        font-size: 0.72rem;
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 20px;
        background: var(--ch-bg, #eef2ff);
        color: var(--ch-color, var(--indigo));
    }
    .ch-icon {
        width: 42px;
        height: 42px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
        background: var(--ch-bg, #eef2ff);
        color: var(--ch-color, var(--indigo));
    }
    .ch-sales {
        font-size: 1.45rem;
        font-weight: 800;
        color: var(--text);
        letter-spacing: -0.02em;
        line-height: 1.2;
        margin-bottom: 0.25rem;
    }
    .ch-title {
        font-size: 0.95rem;
        font-weight: 800;
        color: var(--text);
        margin-bottom: 0.2rem;
    }
    .ch-sub {
        font-size: 0.74rem;
        color: var(--muted);
        font-weight: 500;
    }
    .ch-meta-box {
        background: #f8fafc;
        border: 1px solid #edf2f7;
        border-radius: 10px;
        padding: 0.65rem 0.85rem;
        margin: 0.85rem 0 1rem;
        font-size: 0.76rem;
    }
    .ch-meta-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 0.35rem;
    }
    .ch-meta-row:last-child {
        margin-bottom: 0;
    }
    .ch-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.4rem;
        width: 100%;
        padding: 0.55rem 0.75rem;
        border-radius: 8px;
        font-size: 0.78rem;
        font-weight: 700;
        text-decoration: none !important;
        transition: all 0.2s;
        background: #f1f5f9;
        color: var(--text);
    }
    .ch-btn:hover {
        background: var(--ch-color, var(--indigo));
        color: #fff !important;
    }
    @media (max-width: 1200px) {
        .rest-channel-grid { grid-template-columns: repeat(2, 1fr); }
    }
    @media (max-width: 576px) {
        .rest-channel-grid { grid-template-columns: 1fr; }
    }

    /* =============================================
       RESPONSIVE
    ============================================= */
    @media (max-width: 1400px) {
        .kpi-grid { grid-template-columns: repeat(3, 1fr); }
    }
    @media (max-width: 991px) {
        .db-wrap { padding: 1.25rem 1rem 2.5rem; }
        .grid-3col, .grid-4col, .grid-2col { grid-template-columns: 1fr; gap: 1rem; }
        .kpi-grid { grid-template-columns: repeat(2, 1fr); gap: 0.85rem; }
        .spark-grid { grid-template-columns: repeat(2, 1fr); gap: 0.85rem; }
        .db-nav-pills { margin-bottom: 1.25rem; }
    }
    @media (max-width: 768px) {
        .spark-grid { grid-template-columns: repeat(2, 1fr) !important; gap: 0.75rem; }
        .kpi-grid { grid-template-columns: repeat(2, 1fr) !important; gap: 0.7rem; }
    }
    @media (max-width: 576px) {
        .db-wrap { padding: 0.75rem 0.6rem 2rem; }
        .db-header { flex-direction: column; align-items: flex-start; gap: 0.75rem; margin-bottom: 1.15rem; }
        .db-header-left h1 { font-size: 1.25rem; }
        .db-header-left p { font-size: 0.78rem; }
        .db-btn-sync { width: 100%; justify-content: center; padding: 0.55rem 1rem; }
        .kpi-card { padding: 0.85rem 0.9rem; border-radius: 12px; }
        .kpi-top { margin-bottom: 0.45rem; }
        .kpi-icon { width: 30px; height: 30px; font-size: 0.85rem; }
        .kpi-value { font-size: 1.05rem; }
        .kpi-label { font-size: 0.66rem; }
        .biz-grid { grid-template-columns: 1fr 1fr; gap: 0.5rem; }
        .biz-box { padding: 0.65rem; }
        .biz-val { font-size: 0.98rem; }
        .panel { padding: 0.9rem 0.85rem; border-radius: 12px; }
        .panel-hd { margin-bottom: 0.75rem; }
        .panel-title { font-size: 0.85rem; }
        .legend-row { font-size: 0.74rem; }
        .legend-amt { font-size: 0.74rem; }
        .act-row { padding: 0.55rem 0; }
        .act-row > div:first-child { min-width: 0; flex: 1; }
        .act-title { font-size: 0.76rem; max-width: none; }
        .act-amt { font-size: 0.74rem; }
        .db-section-label { font-size: 0.68rem; margin-bottom: 0.75rem; }
    }
    @media (max-width: 359px) {
        .kpi-grid, .spark-grid { grid-template-columns: 1fr !important; }
    }
</style>

<div class="db-wrap">
    @php
        $isRestaurant = !empty($isRestaurantBranch) || \App\Helpers\BranchHelper::isRestaurantBranch();
        $kpiToday = !empty($businessDayWindow['business_date']) ? $businessDayWindow['business_date'] : \Carbon\Carbon::today()->toDateString();
        $kpiMonthStart = \Carbon\Carbon::now()->startOfMonth()->toDateString();
        $kpiMonthEnd = \Carbon\Carbon::now()->endOfMonth()->toDateString();
        $kpiTodayStart = !empty($businessDayWindow['start']) ? \Carbon\Carbon::parse($businessDayWindow['start'])->format('Y-m-d H:i:s') : $kpiToday . ' 00:00:00';
        $kpiTodayEnd = !empty($businessDayWindow['end']) ? \Carbon\Carbon::parse($businessDayWindow['end'])->format('Y-m-d H:i:s') : $kpiToday . ' 23:59:59';
        $kpiTodayFromDate = !empty($businessDayWindow['start']) ? \Carbon\Carbon::parse($businessDayWindow['start'])->toDateString() : $kpiToday;
        $kpiTodayToDate = !empty($businessDayWindow['end']) ? \Carbon\Carbon::parse($businessDayWindow['end'])->toDateString() : $kpiToday;
        $kpiMonthStartDt = $kpiMonthStart . ' 00:00:00';
        $kpiMonthEndDt = $kpiMonthEnd . ' 23:59:59';
    @endphp

    {{-- =============================================
         1. HEADER
    ============================================= --}}
    <div class="db-header">
        <div class="db-header-left">
            <h1>Welcome back, {{ Auth::user()->name }}! 👋</h1>
            <p>Here's what's happening with your business today — <span id="db-live-date">{{ date('l, d M Y') }}</span> &nbsp;|&nbsp; <span id="db-live-time">{{ date('h:i:s A') }}</span></p>
        </div>
        <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
            @can('sync.push')
                <button type="button" id="btnDashboardPushSync" class="db-btn-sync" style="background: #4f46e5; color: #fff; border: none; border-radius: 9px; padding: 0.48rem 0.95rem; font-size: 0.8rem; font-weight: 600; display: inline-flex; align-items: center; gap: 6px; cursor: pointer;">
                    <i class="fas fa-cloud-arrow-up"></i>
                    <span>Push to Live</span>
                </button>
            @endcan

            @can('sync.pull')
                <button type="button" id="btnDashboardPullSync" class="db-btn-sync" style="background: #0d9488; color: #fff; border: none; border-radius: 9px; padding: 0.48rem 0.95rem; font-size: 0.8rem; font-weight: 600; display: inline-flex; align-items: center; gap: 6px; cursor: pointer;">
                    <i class="fas fa-cloud-arrow-down"></i>
                    <span>Pull from Live</span>
                </button>
            @endcan

            @can('license.manage')
                @php
                    $licenseUrl = null;
                    if (\Illuminate\Support\Facades\Route::has('license.status')) {
                        $licenseUrl = route('license.status');
                    } elseif (\Illuminate\Support\Facades\Route::has('license.index')) {
                        $licenseUrl = route('license.index');
                    } elseif (\Illuminate\Support\Facades\Route::has('admin.license.index')) {
                        $licenseUrl = route('admin.license.index');
                    }
                @endphp
                @if($licenseUrl)
                    <a href="{{ $licenseUrl }}" class="db-btn-sync text-decoration-none" style="background: #d97706; color: #fff; border: none; border-radius: 9px; padding: 0.48rem 0.95rem; font-size: 0.8rem; font-weight: 600; display: inline-flex; align-items: center; gap: 6px;">
                        <i class="fas fa-key"></i>
                        <span>License</span>
                    </a>
                @endif
            @endcan
        </div>
    </div>

    {{-- =============================================
         2. QUICK REPORT NAVIGATION PILLS
    ============================================= --}}
    <div class="db-nav-pills">
        <a href="{{ route('report.sale') }}"           class="db-pill"><i class="fa-solid fa-receipt"              style="color: var(--green);"></i>  Sales Report</a>
        @if($isRestaurant)
            <a href="{{ route('pos.index') }}"             class="db-pill"><i class="fa-solid fa-cash-register"        style="color: var(--indigo);"></i> Restaurant POS</a>
            <a href="{{ route('restaurant.tables.index') }}" class="db-pill"><i class="fa-solid fa-chair"             style="color: var(--amber);"></i>  Tables Management</a>
            <a href="{{ route('restaurant.deliveries.index') }}" class="db-pill"><i class="fa-solid fa-motorcycle"    style="color: var(--blue);"></i>   Deliveries & Riders</a>
            <a href="{{ route('all_expense_vochers') }}" class="db-pill"><i class="fa-solid fa-file-invoice"       style="color: var(--red);"></i>    Expense Vouchers</a>
        @endif
    </div>

    {{-- =============================================
         3. TOP KPI STAT CARDS
    ============================================= --}}
    <div class="db-section-label"><i class="fas fa-chart-bar text-primary"></i> Key Performance Indicators</div>
    <div class="kpi-grid">

        @if($isRestaurant)
            {{-- RESTAURANT KPI CARDS (NO PROFIT, NO PURCHASES) --}}
            <a href="{{ route('report.sale', ['start_date' => $kpiTodayStart, 'end_date' => $kpiTodayEnd]) }}"
               class="kpi-card kpi-card-link" title="Open today's sales report"
               style="--kpi-color: var(--purple); --kpi-icon-bg: #f5f3ff;">
                <div class="kpi-top">
                    <span class="kpi-label">Today's Sales</span>
                    <div class="kpi-icon"><i class="fa-solid fa-cash-register"></i></div>
                </div>
                <div class="kpi-value">Rs {{ number_format($salesToday ?? 0, 0) }}</div>
                <span class="kpi-trend up"><i class="fas fa-calendar-day"></i> Today's Total Sales</span>
            </a>

            <a href="{{ route('report.sale', ['start_date' => $kpiMonthStartDt, 'end_date' => $kpiMonthEndDt]) }}"
               class="kpi-card kpi-card-link" title="Open this month's sales report"
               style="--kpi-color: var(--indigo); --kpi-icon-bg: #eef2ff;">
                <div class="kpi-top">
                    <span class="kpi-label">Total Sales (This Month)</span>
                    <div class="kpi-icon"><i class="fa-solid fa-cart-shopping"></i></div>
                </div>
                <div class="kpi-value">Rs {{ number_format($salesThisMonth ?? 0, 0) }}</div>
                <span class="kpi-trend up"><i class="fas fa-calendar-alt"></i> Current Month Sales</span>
            </a>

            <a href="{{ route('restaurant.reports.show', ['report' => 'history', 'from' => $kpiTodayFromDate, 'to' => $kpiTodayToDate]) }}"
               class="kpi-card kpi-card-link" title="Open today's orders report"
               style="--kpi-color: var(--blue); --kpi-icon-bg: #eff6ff;">
                <div class="kpi-top">
                    <span class="kpi-label">Today's Total Orders</span>
                    <div class="kpi-icon"><i class="fa-solid fa-receipt"></i></div>
                </div>
                <div class="kpi-value">{{ number_format($restaurantStats['todayOrdersCount'] ?? 0) }}</div>
                <span class="kpi-trend up"><i class="fas fa-utensils"></i> Total Invoices Billed</span>
            </a>

            <a href="{{ route('restaurant.reports.show', ['report' => 'sales-days', 'from' => $kpiTodayFromDate, 'to' => $kpiTodayToDate]) }}"
               class="kpi-card kpi-card-link" title="Open today's cash collection report"
               style="--kpi-color: var(--green); --kpi-icon-bg: #ecfdf5;">
                <div class="kpi-top">
                    <span class="kpi-label">Cash Collected (Today)</span>
                    <div class="kpi-icon"><i class="fa-solid fa-money-bill-1-wave"></i></div>
                </div>
                <div class="kpi-value">Rs {{ number_format($restaurantStats['cashSalesToday'] ?? 0, 0) }}</div>
                <span class="kpi-trend up"><i class="fas fa-arrow-up"></i> Counter Cash Billed</span>
            </a>

            <a href="{{ route('restaurant.reports.show', ['report' => 'sales-days', 'from' => $kpiTodayFromDate, 'to' => $kpiTodayToDate]) }}"
               class="kpi-card kpi-card-link" title="Open today's card & digital payments report"
               style="--kpi-color: var(--cyan); --kpi-icon-bg: #ecfeff;">
                <div class="kpi-top">
                    <span class="kpi-label">Card / Digital (Today)</span>
                    <div class="kpi-icon"><i class="fa-solid fa-credit-card"></i></div>
                </div>
                <div class="kpi-value">Rs {{ number_format($restaurantStats['cardSalesToday'] ?? 0, 0) }}</div>
                <span style="font-size: 0.68rem; color: var(--muted); font-weight: 600;">POS Terminal Payments</span>
            </a>

            <a href="{{ route('all_expense_vochers', ['from_date' => $kpiTodayFromDate, 'to_date' => $kpiTodayToDate]) }}"
               class="kpi-card kpi-card-link" title="Open today's expense vouchers"
               style="--kpi-color: var(--red); --kpi-icon-bg: #fff1f2;">
                <div class="kpi-top">
                    <span class="kpi-label">Today's Expenses</span>
                    <div class="kpi-icon"><i class="fa-solid fa-file-invoice-dollar"></i></div>
                </div>
                <div class="kpi-value">Rs {{ number_format($expensesToday ?? 0, 0) }}</div>
                <span class="kpi-trend down"><i class="fas fa-calendar-day"></i> Month: Rs {{ number_format($expensesThisMonth ?? 0, 0) }}</span>
            </a>
        @else
            {{-- STANDARD RETAIL / WHOLESALE KPI CARDS --}}
            <a href="{{ route('report.sale', ['start_date' => $kpiMonthStartDt, 'end_date' => $kpiMonthEndDt]) }}"
               class="kpi-card kpi-card-link" title="Open this month's sales report"
               style="--kpi-color: var(--purple); --kpi-icon-bg: #f5f3ff;">
                <div class="kpi-top">
                    <span class="kpi-label">Total Sales (This Month)</span>
                    <div class="kpi-icon"><i class="fa-solid fa-cart-shopping"></i></div>
                </div>
                <div class="kpi-value">Rs {{ number_format($salesThisMonth, 0) }}</div>
                <span class="kpi-trend up"><i class="fas fa-arrow-up"></i> 18.6% <span class="kpi-trend-sub">vs last month</span></span>
            </a>

            <a href="{{ route('report.purchase', ['start_date' => $kpiMonthStart, 'end_date' => $kpiMonthEnd]) }}"
               class="kpi-card kpi-card-link" title="Open this month's purchase report"
               style="--kpi-color: var(--red); --kpi-icon-bg: #fff1f2;">
                <div class="kpi-top">
                    <span class="kpi-label">Total Purchases (This Month)</span>
                    <div class="kpi-icon"><i class="fa-solid fa-bag-shopping"></i></div>
                </div>
                <div class="kpi-value">Rs {{ number_format($purchasesThisMonth, 0) }}</div>
                <span class="kpi-trend up"><i class="fas fa-arrow-up"></i> 12.3% <span class="kpi-trend-sub">vs last month</span></span>
            </a>

            <a href="{{ route('restaurant.reports.index') }}"
               class="kpi-card kpi-card-link" title="Open reports center"
               style="--kpi-color: var(--amber); --kpi-icon-bg: #fffbeb;">
                <div class="kpi-top">
                    <span class="kpi-label">Gross Profit (This Month)</span>
                    <div class="kpi-icon"><i class="fa-solid fa-chart-line"></i></div>
                </div>
                <div class="kpi-value">Rs {{ number_format($grossProfitThisMonth, 0) }}</div>
                <span class="kpi-trend up"><i class="fas fa-arrow-up"></i> 22.5% <span class="kpi-trend-sub">vs last month</span></span>
            </a>

            <a href="{{ route('all_expense_vochers', ['from_date' => $kpiMonthStart, 'to_date' => $kpiMonthEnd]) }}"
               class="kpi-card kpi-card-link" title="Open this month's expense vouchers"
               style="--kpi-color: var(--red); --kpi-icon-bg: #fff1f2;">
                <div class="kpi-top">
                    <span class="kpi-label">Total Expenses (This Month)</span>
                    <div class="kpi-icon"><i class="fa-solid fa-file-invoice"></i></div>
                </div>
                <div class="kpi-value">Rs {{ number_format($expensesThisMonth, 0) }}</div>
                <span class="kpi-trend down"><i class="fas fa-arrow-down"></i> 5.4% <span class="kpi-trend-sub">vs last month</span></span>
            </a>

            <a href="{{ route('restaurant.reports.index') }}"
               class="kpi-card kpi-card-link" title="Open reports center"
               style="--kpi-color: var(--green); --kpi-icon-bg: #ecfdf5;">
                <div class="kpi-top">
                    <span class="kpi-label">Net Profit (This Month)</span>
                    <div class="kpi-icon"><i class="fa-solid fa-circle-dollar-to-slot"></i></div>
                </div>
                <div class="kpi-value">Rs {{ number_format($netProfitThisMonth, 0) }}</div>
                <span class="kpi-trend up"><i class="fas fa-arrow-up"></i> 28.7% <span class="kpi-trend-sub">vs last month</span></span>
            </a>

            <a href="{{ route('view_all') }}"
               class="kpi-card kpi-card-link" title="Open cash & bank accounts"
               style="--kpi-color: var(--blue); --kpi-icon-bg: #eff6ff;">
                <div class="kpi-top">
                    <span class="kpi-label">Cash Balance</span>
                    <div class="kpi-icon"><i class="fa-solid fa-wallet"></i></div>
                </div>
                <div class="kpi-value">Rs {{ number_format($totalCashAndBankBalance, 0) }}</div>
                <span style="font-size: 0.68rem; color: var(--muted); font-weight: 600;">Available Liquid Balance</span>
            </a>
        @endif

    </div>

    {{-- =============================================
         3.1 RESTAURANT ORDER CHANNELS (DINE-IN, TAKEAWAY, DELIVERY, WEBSITE)
    ============================================= --}}
    @if($isRestaurant)
        <div class="db-section-label">
            <i class="fas fa-utensils text-warning"></i> Restaurant Order Channels &amp; Operations (Today's Live Performance)
        </div>
        <div class="rest-channel-grid">
            {{-- 1. Dine-In --}}
            <div class="rest-channel-card" style="--ch-color: #f59e0b; --ch-bg: #fffbeb;">
                <div>
                    <div class="ch-top">
                        <div class="ch-icon"><i class="fa-solid fa-chair"></i></div>
                        <span class="ch-badge"><i class="fas fa-receipt me-1"></i> {{ number_format($restaurantStats['dineInOrdersCount'] ?? 0) }} Orders Today</span>
                    </div>
                    <div class="ch-title">Dine-In Orders</div>
                    <div class="ch-sales">Rs {{ number_format($restaurantStats['dineInSales'] ?? 0, 0) }}</div>
                    <div class="ch-sub"><i class="fas fa-calendar-alt text-muted me-1"></i> Month Total: <b>Rs {{ number_format($restaurantStats['dineInMonthSales'] ?? 0, 0) }}</b></div>
                    
                    <div class="ch-meta-box">
                        <div class="ch-meta-row">
                            <span class="text-muted"><i class="fas fa-chair text-warning me-1"></i> Table Status:</span>
                            <strong>{{ $restaurantStats['occupiedTables'] ?? 0 }} Occupied / {{ $restaurantStats['totalTables'] ?? 0 }} Total</strong>
                        </div>
                        <div class="ch-meta-row">
                            <span class="text-muted"><i class="fas fa-chart-pie text-info me-1"></i> Occupancy Rate:</span>
                            <strong class="{{ ($restaurantStats['tableOccupancyRate'] ?? 0) > 70 ? 'text-danger' : 'text-success' }}">{{ $restaurantStats['tableOccupancyRate'] ?? 0 }}%</strong>
                        </div>
                        <div class="ch-meta-row">
                            <span class="text-muted"><i class="fas fa-check-circle text-success me-1"></i> Available Tables:</span>
                            <strong class="text-success">{{ $restaurantStats['availableTables'] ?? 0 }} Available</strong>
                        </div>
                    </div>
                </div>
                <a href="{{ route('restaurant.tables.index') }}" class="ch-btn">
                    <i class="fas fa-chair text-warning"></i> Manage Dine-In Tables &rarr;
                </a>
            </div>

            {{-- 2. Takeaway / Counter --}}
            <div class="rest-channel-card" style="--ch-color: #3b82f6; --ch-bg: #eff6ff;">
                <div>
                    <div class="ch-top">
                        <div class="ch-icon"><i class="fa-solid fa-bag-shopping"></i></div>
                        <span class="ch-badge"><i class="fas fa-receipt me-1"></i> {{ number_format($restaurantStats['takeawayOrdersCount'] ?? 0) }} Orders Today</span>
                    </div>
                    <div class="ch-title">Takeaway / Pickup</div>
                    <div class="ch-sales">Rs {{ number_format($restaurantStats['takeawaySales'] ?? 0, 0) }}</div>
                    <div class="ch-sub"><i class="fas fa-calendar-alt text-muted me-1"></i> Month Total: <b>Rs {{ number_format($restaurantStats['takeawayMonthSales'] ?? 0, 0) }}</b></div>
                    
                    <div class="ch-meta-box">
                        <div class="ch-meta-row">
                            <span class="text-muted"><i class="fas fa-calculator text-primary me-1"></i> Avg Order Value:</span>
                            <strong>Rs {{ ($restaurantStats['takeawayOrdersCount'] ?? 0) > 0 ? number_format(($restaurantStats['takeawaySales'] ?? 0) / $restaurantStats['takeawayOrdersCount'], 0) : '0' }}</strong>
                        </div>
                        <div class="ch-meta-row">
                            <span class="text-muted"><i class="fas fa-ticket-alt text-warning me-1"></i> Service Model:</span>
                            <strong>Counter Quick Pick</strong>
                        </div>
                        <div class="ch-meta-row">
                            <span class="text-muted"><i class="fas fa-fire text-danger me-1"></i> Kitchen KOT:</span>
                            <strong class="text-primary">Direct KOT Print</strong>
                        </div>
                    </div>
                </div>
                <a href="{{ route('pos.index') }}" class="ch-btn">
                    <i class="fas fa-cash-register text-primary"></i> Open POS Counter &rarr;
                </a>
            </div>

            {{-- 3. Home Delivery --}}
            <div class="rest-channel-card" style="--ch-color: #8b5cf6; --ch-bg: #f5f3ff;">
                <div>
                    <div class="ch-top">
                        <div class="ch-icon"><i class="fa-solid fa-motorcycle"></i></div>
                        <span class="ch-badge"><i class="fas fa-receipt me-1"></i> {{ number_format($restaurantStats['deliveryOrdersCount'] ?? 0) }} Orders Today</span>
                    </div>
                    <div class="ch-title">Home Delivery &amp; Riders</div>
                    <div class="ch-sales">Rs {{ number_format($restaurantStats['deliverySales'] ?? 0, 0) }}</div>
                    <div class="ch-sub"><i class="fas fa-calendar-alt text-muted me-1"></i> Month Total: <b>Rs {{ number_format($restaurantStats['deliveryMonthSales'] ?? 0, 0) }}</b></div>
                    
                    <div class="ch-meta-box">
                        <div class="ch-meta-row">
                            <span class="text-muted"><i class="fas fa-route text-purple me-1"></i> Delivery Pipeline:</span>
                            <span>
                                <span class="badge badge-warning text-dark px-1" title="Pending Dispatch">{{ $restaurantStats['deliveryPendingCount'] ?? 0 }} Pend</span>
                                <span class="badge badge-primary px-1" title="On the Road">{{ $restaurantStats['deliveryOutCount'] ?? 0 }} Road</span>
                                <span class="badge badge-success px-1" title="Delivered">{{ $restaurantStats['deliveryDeliveredCount'] ?? 0 }} Done</span>
                            </span>
                        </div>
                        <div class="ch-meta-row">
                            <span class="text-muted"><i class="fas fa-money-bill-wave text-success me-1"></i> Unsettled Rider Cash:</span>
                            <strong class="{{ ($restaurantStats['riderUnsettledCash'] ?? 0) > 0 ? 'text-danger' : 'text-success' }}">Rs {{ number_format($restaurantStats['riderUnsettledCash'] ?? 0, 0) }}</strong>
                        </div>
                        <div class="ch-meta-row">
                            <span class="text-muted"><i class="fas fa-user-check text-info me-1"></i> Active Fleet:</span>
                            <strong>{{ $restaurantStats['activeRiders'] ?? 0 }} Active / {{ $restaurantStats['totalRiders'] ?? 0 }} Riders</strong>
                        </div>
                    </div>
                </div>
                <a href="{{ route('restaurant.deliveries.index') }}" class="ch-btn">
                    <i class="fas fa-motorcycle text-purple"></i> Deliveries &amp; Riders Hub &rarr;
                </a>
            </div>
        </div>

        <div class="db-section-label"><i class="fas fa-boxes-stacked text-purple"></i> Stock Overview</div>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 2rem;">
            <div class="kpi-card" style="--kpi-color: var(--purple); --kpi-icon-bg: #faf5ff;">
                <div class="kpi-top">
                    <span class="kpi-label">Stock Inventory Value</span>
                    <div class="kpi-icon"><i class="fa-solid fa-boxes-stacked"></i></div>
                </div>
                <div class="kpi-value">Rs {{ number_format($totalStockValue, 0) }}</div>
                <a href="{{ route('reports.onhand') }}" style="font-size:0.7rem; color:var(--purple); font-weight:700; text-decoration:none;">View On-Hand Stock →</a>
            </div>
            <div class="kpi-card" style="--kpi-color: var(--red); --kpi-icon-bg: #fff1f2;">
                <div class="kpi-top">
                    <span class="kpi-label">Low Stock Items</span>
                    <div class="kpi-icon"><i class="fa-solid fa-triangle-exclamation"></i></div>
                </div>
                <div class="kpi-value">{{ isset($lowStockProducts) ? $lowStockProducts->count() : 0 }}</div>
                <a href="{{ route('product') }}?status=active" style="font-size:0.7rem; color:var(--red); font-weight:700; text-decoration:none;">Manage Inventory →</a>
            </div>
        </div>

        @if(isset($lowStockProducts) && $lowStockProducts->count() > 0)
            <div class="db-section-label"><i class="fas fa-triangle-exclamation text-danger"></i> Low Stock Alarm</div>
            <div class="panel" style="margin-bottom: 2rem;">
                <div class="panel-hd">
                    <span class="panel-title" style="color: var(--red);"><i class="fas fa-triangle-exclamation"></i> Low Stock Alert Products</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead class="table-light"><tr><th>Product</th><th>Variant</th><th class="text-end">Stock</th><th class="text-end">Alert Qty</th></tr></thead>
                        <tbody>
                        @foreach($lowStockProducts as $ls)
                            <tr>
                                <td>{{ $ls->item_name }}</td>
                                <td>{{ $ls->variant_name ?? '-' }}</td>
                                <td class="text-end text-danger fw-bold">{{ rtrim(rtrim(number_format((float) $ls->quantity, 3, '.', ''), '0'), '.') }}</td>
                                <td class="text-end">{{ rtrim(rtrim(number_format((float) $ls->alert_quantity, 3, '.', ''), '0'), '.') }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    @endif

    {{-- =============================================
         4. SALES OVERVIEW + CATEGORY + TOP PRODUCTS
    ============================================= --}}
    <div class="db-section-label"><i class="fas fa-chart-area text-success"></i> Sales Analytics</div>
    <div class="grid-3col">

        {{-- Sales Overview Line Chart --}}
        <div class="panel">
            <div class="panel-hd">
                <span class="panel-title"><i class="fas fa-chart-area" style="color:var(--indigo);"></i> Sales Overview</span>
                <span class="panel-badge">Last 7 Days</span>
            </div>
            <div class="panel-body-flex">
                <div style="height: 250px; position: relative;">
                    <canvas id="chartSalesOverview"></canvas>
                </div>
            </div>
        </div>

        {{-- Sales by Category Doughnut --}}
        <div class="panel">
            <div class="panel-hd">
                <span class="panel-title"><i class="fas fa-pie-chart" style="color:var(--blue);"></i> By Category</span>
            </div>
            <div class="panel-body-flex d-flex flex-column align-items-center">
                <div style="position: relative; width: 160px; height: 160px; margin-bottom: 1rem;">
                    <canvas id="chartSalesCat"></canvas>
                    <div style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);text-align:center;pointer-events:none;">
                        <div style="font-size:9px;font-weight:700;color:var(--muted);text-transform:uppercase;">Total</div>
                        <div style="font-size:12px;font-weight:800;color:var(--text);">Rs {{ number_format($salesThisMonth, 0) }}</div>
                    </div>
                </div>
                <div class="legend-list w-100" id="catLegend"></div>
            </div>
        </div>

        {{-- Top Selling Products --}}
        <div class="panel">
            <div class="panel-hd">
                <span class="panel-title"><i class="fas fa-fire" style="color:var(--red);"></i> Top Products</span>
                <span class="panel-badge">By Qty</span>
            </div>
            <div class="panel-body-flex">
                <div class="rank-list">
                    @if(isset($topProducts) && count($topProducts) > 0)
                        @php $r = 1; @endphp
                        @foreach($topProducts->take(6) as $tp)
                            <div class="rank-item">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="rank-num">{{ $r++ }}</div>
                                    <div>
                                        <div class="rank-name">{{ Str::limit($tp->product_name ?: 'Standard Item', 20) }}</div>
                                        <div class="rank-sub">{{ number_format($tp->total_qty) }} units sold</div>
                                    </div>
                                </div>
                                <div class="rank-val">Rs {{ number_format($tp->total_revenue ?? 0) }}</div>
                            </div>
                        @endforeach
                    @else
                        <div class="text-center text-muted py-4" style="font-size:0.82rem;">No sales data available.</div>
                    @endif
                </div>
            </div>
        </div>

    </div>

    {{-- =============================================
         5. BUSINESS SUMMARY + CASH FLOW + EXPENSE + ACTIVITY
    ============================================= --}}
    <div class="db-section-label"><i class="fas fa-briefcase text-warning"></i> Business Summary & Cash Flow</div>
    <div class="grid-4col">

        {{-- Business Summary Counter Boxes --}}
        <div class="panel">
            <div class="panel-hd">
                <span class="panel-title"><i class="fas fa-building" style="color:var(--indigo);"></i> Business Summary</span>
            </div>
            <div class="panel-body-flex">
                @if($isRestaurant)
                    <div class="biz-grid">
                        <div class="biz-box">
                            <div class="biz-icon" style="background:#e0f2fe; color:#0284c7;"><i class="fas fa-chair"></i></div>
                            <div>
                                <div class="biz-val">{{ number_format($restaurantStats['occupiedTables'] ?? 0) }} / {{ number_format($restaurantStats['totalTables'] ?? 0) }}</div>
                                <div class="biz-lbl">Occupied Tables</div>
                                <div class="biz-trend up"><a href="{{ route('restaurant.tables.index') }}" style="text-decoration:none; color:var(--indigo); font-size:0.68rem; font-weight:700;">Tables &rarr;</a></div>
                            </div>
                        </div>
                        <div class="biz-box">
                            <div class="biz-icon" style="background:#f3e8ff; color:#8b5cf6;"><i class="fas fa-motorcycle"></i></div>
                            <div>
                                <div class="biz-val">{{ number_format($restaurantStats['activeRiders'] ?? 0) }} / {{ number_format($restaurantStats['totalRiders'] ?? 0) }}</div>
                                <div class="biz-lbl">Active Riders</div>
                                <div class="biz-trend up"><a href="{{ route('restaurant.deliveries.index') }}" style="text-decoration:none; color:var(--purple); font-size:0.68rem; font-weight:700;">Riders &rarr;</a></div>
                            </div>
                        </div>
                        <div class="biz-box">
                            <div class="biz-icon" style="background:#ecfdf5; color:#10b981;"><i class="fas fa-utensils"></i></div>
                            <div>
                                <div class="biz-val">{{ number_format($productCount) }}</div>
                                <div class="biz-lbl">Menu Items</div>
                                <div class="biz-trend up"><a href="{{ route('product') }}" style="text-decoration:none; color:var(--green); font-size:0.68rem; font-weight:700;">Menu &rarr;</a></div>
                            </div>
                        </div>
                        <div class="biz-box">
                            <div class="biz-icon" style="background:#fef3c7; color:#d97706;"><i class="fas fa-tags"></i></div>
                            <div>
                                <div class="biz-val">{{ number_format($categoryCount) }}</div>
                                <div class="biz-lbl">Categories</div>
                                <div class="biz-trend up"><a href="{{ route('Category.home') }}" style="text-decoration:none; color:var(--amber); font-size:0.68rem; font-weight:700;">Categories &rarr;</a></div>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="biz-grid">
                        <div class="biz-box">
                            <div class="biz-icon" style="background:#e0f2fe; color:#0284c7;"><i class="fas fa-users"></i></div>
                            <div>
                                <div class="biz-val">{{ number_format($customerscount) }}</div>
                                <div class="biz-lbl">Customers</div>
                                <div class="biz-trend up">↑ 15.3%</div>
                            </div>
                        </div>
                        <div class="biz-box">
                            <div class="biz-icon" style="background:#f3e8ff; color:#8b5cf6;"><i class="fas fa-truck"></i></div>
                            <div>
                                <div class="biz-val">{{ number_format($vendorCount) }}</div>
                                <div class="biz-lbl">Suppliers</div>
                                <div class="biz-trend up">↑ 10.6%</div>
                            </div>
                        </div>
                        <div class="biz-box">
                            <div class="biz-icon" style="background:#fef3c7; color:#d97706;"><i class="fas fa-box-open"></i></div>
                            <div>
                                <div class="biz-val">{{ number_format($productCount) }}</div>
                                <div class="biz-lbl">Products</div>
                                <div class="biz-trend up">↑ 8.3%</div>
                            </div>
                        </div>
                        <div class="biz-box">
                            <div class="biz-icon" style="background:#ecfdf5; color:#10b981;"><i class="fas fa-user-tie"></i></div>
                            <div>
                                <div class="biz-val">{{ number_format($employeeCount) }}</div>
                                <div class="biz-lbl">Employees</div>
                                <div class="biz-trend up">↑ 5.2%</div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        {{-- Cash Flow Bar Chart --}}
        <div class="panel">
            <div class="panel-hd">
                <span class="panel-title"><i class="fas fa-exchange-alt" style="color:var(--green);"></i> Cash Flow Overview</span>
                <span class="panel-badge">This Month</span>
            </div>
            <div class="panel-body-flex">
                <div style="height: 200px; position: relative;">
                    <canvas id="chartCashFlow"></canvas>
                </div>
            </div>
        </div>

        {{-- Expense Breakdown Doughnut --}}
        <div class="panel">
            <div class="panel-hd">
                <span class="panel-title"><i class="fas fa-receipt" style="color:var(--red);"></i> Expense Breakdown</span>
            </div>
            <div class="panel-body-flex d-flex flex-column align-items-center">
                <div style="position: relative; width: 130px; height: 130px; margin-bottom: 0.85rem;">
                    <canvas id="chartExpBreak"></canvas>
                    <div style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);text-align:center;pointer-events:none;">
                        <div style="font-size:9px;font-weight:700;color:var(--muted);text-transform:uppercase;">Total</div>
                        <div style="font-size:11px;font-weight:800;color:var(--red);">Rs {{ number_format($expensesThisMonth, 0) }}</div>
                    </div>
                </div>
                <div class="legend-list w-100" id="expLegend"></div>
            </div>
        </div>

        {{-- Returns & Refunds Audit Panel --}}
        @if(isset($returnRefundStats))
        <div class="panel">
            <div class="panel-hd">
                <span class="panel-title"><i class="fas fa-rotate-left" style="color:var(--red);"></i> Returns &amp; Refunds Audit</span>
                <span style="font-size:0.7rem; color:var(--muted); font-weight:700;">Cancelled Today: {{ $returnRefundStats['today_cancelled_count'] ?? 0 }}</span>
            </div>
            <div class="panel-body-flex" style="flex-direction:column; gap:8px;">
                <div class="d-flex gap-2 w-100">
                    <div class="flex-fill p-2 rounded border" style="background:#fff7ed; border-color:#fed7aa !important;">
                        <div style="font-size:10px; font-weight:700; color:#9a3412; text-transform:uppercase;">Today Returns</div>
                        <div style="font-size:14px; font-weight:800; color:#c2410c;">Rs {{ number_format($returnRefundStats['today_return_amount'] ?? 0, 0) }}</div>
                        <div style="font-size:10px; color:#9a3412;">{{ $returnRefundStats['today_return_count'] ?? 0 }} bills</div>
                    </div>
                    <div class="flex-fill p-2 rounded border" style="background:#fef2f2; border-color:#fecaca !important;">
                        <div style="font-size:10px; font-weight:700; color:#991b1b; text-transform:uppercase;">Today Refunds</div>
                        <div style="font-size:14px; font-weight:800; color:#dc2626;">Rs {{ number_format($returnRefundStats['today_refund_amount'] ?? 0, 0) }}</div>
                        <div style="font-size:10px; color:#991b1b;">{{ $returnRefundStats['today_refund_count'] ?? 0 }} bills</div>
                    </div>
                </div>
                <div class="w-100" style="font-size:0.75rem;">
                    @forelse(($returnRefundStats['recent'] ?? []) as $rr)
                        <div class="d-flex justify-content-between align-items-center py-1 border-bottom">
                            <div>
                                <span class="badge {{ $rr['type'] === 'Refund' ? 'bg-danger' : 'bg-warning text-dark' }}" style="font-size:9px;">{{ $rr['type'] }}</span>
                                <strong class="ms-1">#{{ $rr['return_no'] }}</strong>
                                <div class="text-muted" style="font-size:10px;">{{ \Illuminate\Support\Str::limit($rr['reason'], 40) }} &middot; {{ $rr['time'] }}</div>
                            </div>
                            <span class="fw-bold text-danger">Rs {{ number_format($rr['amount'], 0) }}</span>
                        </div>
                    @empty
                        <div class="text-center text-muted py-2" style="font-size:0.75rem;">No recent returns or refunds.</div>
                    @endforelse
                </div>
            </div>
        </div>
        @endif

        {{-- Recent Activities Feed --}}
        <div class="panel">
            <div class="panel-hd">
                <span class="panel-title"><i class="fas fa-bell" style="color:var(--amber);"></i> Recent Activities</span>
                <a href="{{ route('report.sale') }}" style="font-size:0.72rem; color:var(--indigo); font-weight:700; text-decoration:none;">View All →</a>
            </div>
            <div class="panel-body-flex">
                <div class="act-list" style="max-height: 210px; overflow-y: auto;">
                    @if(isset($recentActivities) && count($recentActivities) > 0)
                        @foreach($recentActivities as $act)
                            <div class="act-row">
                                <div class="act-ico" style="background: {{ $act['bg'] }};">
                                    <i class="fa-solid {{ $act['icon'] }}"></i>
                                </div>
                                <div style="flex:1; min-width:0;">
                                    <div class="act-title text-truncate">{{ $act['title'] }}</div>
                                    <div class="act-sub">{{ $act['subtitle'] }}</div>
                                </div>
                                <div style="text-align: right; flex-shrink:0;">
                                    <div class="act-amt">{{ $act['amount'] }}</div>
                                    <div class="act-time">{{ $act['time'] }}</div>
                                </div>
                            </div>
                        @endforeach
                    @else
                        <div class="text-center text-muted py-3" style="font-size:0.8rem;">No recent activities.</div>
                    @endif
                </div>
            </div>
        </div>

    </div>

    {{-- =============================================
         6. RECEIVABLES / PAYABLES / STOCK / ACCOUNTS
    ============================================= --}}
    @if(!$isRestaurant)
        <div class="db-section-label"><i class="fas fa-balance-scale text-info"></i> Financial Position</div>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 2rem;">

            <div class="kpi-card" style="--kpi-color: var(--indigo); --kpi-icon-bg: #eef2ff;">
                <div class="kpi-top">
                    <span class="kpi-label">Customer Receivables</span>
                    <div class="kpi-icon"><i class="fa-solid fa-file-invoice-dollar"></i></div>
                </div>
                <div class="kpi-value">Rs {{ number_format($totalReceivables, 0) }}</div>
            </div>

            <div class="kpi-card" style="--kpi-color: var(--amber); --kpi-icon-bg: #fffbeb;">
                <div class="kpi-top">
                    <span class="kpi-label">Vendor Payables</span>
                    <div class="kpi-icon"><i class="fa-solid fa-hand-holding-dollar"></i></div>
                </div>
                <div class="kpi-value">Rs {{ number_format($totalPayables, 0) }}</div>
            </div>

            <div class="kpi-card" style="--kpi-color: var(--purple); --kpi-icon-bg: #faf5ff;">
                <div class="kpi-top">
                    <span class="kpi-label">Stock Inventory Value</span>
                    <div class="kpi-icon"><i class="fa-solid fa-boxes-stacked"></i></div>
                </div>
                <div class="kpi-value">Rs {{ number_format($totalStockValue, 0) }}</div>
                <a href="{{ route('reports.onhand') }}" style="font-size:0.7rem; color:var(--purple); font-weight:700; text-decoration:none;">View On-Hand Stock →</a>
            </div>

            @if(isset($cashAndBankAccounts))
                @foreach($cashAndBankAccounts as $acc)
                    @php $isCash = strtolower($acc->head->name) == 'cash'; @endphp
                    <div class="kpi-card" style="--kpi-color: {{ $isCash ? 'var(--blue)' : 'var(--cyan)' }}; --kpi-icon-bg: {{ $isCash ? '#eff6ff' : '#ecfeff' }};">
                        <div class="kpi-top">
                            <span class="kpi-label">{{ $acc->title }}</span>
                            <div class="kpi-icon">
                                <i class="fa-solid {{ $isCash ? 'fa-wallet' : 'fa-building-columns' }}"></i>
                            </div>
                        </div>
                        <div class="kpi-value">Rs {{ number_format($acc->current_balance, 0) }}</div>
                        <a href="{{ route('accounts.ledger', $acc->id) }}" style="font-size:0.7rem; color:{{ $isCash ? 'var(--blue)' : 'var(--cyan)' }}; font-weight:700; text-decoration:none;">View Ledger →</a>
                    </div>
                @endforeach
            @endif

        </div>
    @elseif(isset($cashAndBankAccounts) && count($cashAndBankAccounts) > 0)
        <div class="db-section-label"><i class="fas fa-wallet text-info"></i> Cash & Counter Accounts</div>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 2rem;">
            @foreach($cashAndBankAccounts as $acc)
                @php $isCash = strtolower($acc->head->name) == 'cash'; @endphp
                <div class="kpi-card" style="--kpi-color: {{ $isCash ? 'var(--blue)' : 'var(--cyan)' }}; --kpi-icon-bg: {{ $isCash ? '#eff6ff' : '#ecfeff' }};">
                    <div class="kpi-top">
                        <span class="kpi-label">{{ $acc->title }}</span>
                        <div class="kpi-icon">
                            <i class="fa-solid {{ $isCash ? 'fa-wallet' : 'fa-building-columns' }}"></i>
                        </div>
                    </div>
                    <div class="kpi-value">Rs {{ number_format($acc->current_balance, 0) }}</div>
                    <a href="{{ route('accounts.ledger', $acc->id) }}" style="font-size:0.7rem; color:{{ $isCash ? 'var(--blue)' : 'var(--cyan)' }}; font-weight:700; text-decoration:none;">View Ledger →</a>
                </div>
            @endforeach
        </div>
    @endif

    {{-- =============================================
         7. MONTHLY PERFORMANCE SPARKLINES
    ============================================= --}}
    @if(!$isRestaurant)
        <div class="db-section-label"><i class="fas fa-chart-line text-success"></i> Monthly Performance Trend</div>
        <div class="spark-grid">

            <div class="spark-card">
                <div>
                    <div class="spark-label">Total Sales</div>
                    <div class="spark-value">Rs {{ number_format($salesThisMonth, 0) }}</div>
                    <div class="spark-trend up">↑ 18.6% vs last month</div>
                </div>
                <div class="spark-canvas-wrap"><canvas id="spkSales"></canvas></div>
            </div>

            <div class="spark-card">
                <div>
                    <div class="spark-label">Total Purchases</div>
                    <div class="spark-value">Rs {{ number_format($purchasesThisMonth, 0) }}</div>
                    <div class="spark-trend up">↑ 12.3% vs last month</div>
                </div>
                <div class="spark-canvas-wrap"><canvas id="spkPurchases"></canvas></div>
            </div>

            <div class="spark-card">
                <div>
                    <div class="spark-label">Gross Profit</div>
                    <div class="spark-value">Rs {{ number_format($grossProfitThisMonth, 0) }}</div>
                    <div class="spark-trend up">↑ 22.5% vs last month</div>
                </div>
                <div class="spark-canvas-wrap"><canvas id="spkGross"></canvas></div>
            </div>

            <div class="spark-card">
                <div>
                    <div class="spark-label">Net Profit</div>
                    <div class="spark-value">Rs {{ number_format($netProfitThisMonth, 0) }}</div>
                    <div class="spark-trend up">↑ 28.7% vs last month</div>
                </div>
                <div class="spark-canvas-wrap"><canvas id="spkNet"></canvas></div>
            </div>

        </div>
    @endif

    {{-- Low Stock Alert --}}
    @if(!$isRestaurant)
        @can('products.view')
            @if(isset($lowStockProducts) && $lowStockProducts->count() > 0)
                <div class="db-section-label" style="margin-top: 0.5rem;">
                    <i class="fas fa-triangle-exclamation text-danger"></i> Low Stock Alarm
                </div>
                <div class="panel" style="margin-bottom: 2rem;">
                    <div class="panel-hd">
                        <span class="panel-title" style="color: var(--red);">
                            <i class="fas fa-triangle-exclamation"></i> Low Stock Alert Products
                            <span style="background:#fff1f2; color:var(--red); font-size:0.7rem; font-weight:800; padding:3px 10px; border-radius:99px; border:1px solid #fecdd3;">
                                {{ $lowStockProducts->count() }} Items
                            </span>
                        </span>
                        <a href="{{ route('product') }}?status=active" style="font-size:0.78rem; color:var(--red); font-weight:700; text-decoration:none;">Manage Inventory →</a>
                    </div>
                    <div style="height: 280px; position: relative;">
                        <canvas id="chartLowStock"></canvas>
                    </div>
                </div>
            @endif
        @endcan
    @endif

</div>

<script src="{{ asset('assets/vendors/chartjs/chart.umd.min.js') }}"></script>
<script>
document.addEventListener("DOMContentLoaded", function () {

    // Live Clock
    setInterval(function () {
        const n = new Date();
        const el = document.getElementById('db-live-time');
        if (el) el.innerText = n.toLocaleTimeString('en-US', { hour:'2-digit', minute:'2-digit', second:'2-digit', hour12:true });
    }, 1000);

    const salesStats  = @json($salesChartStats);
    const catData     = @json($salesByCategory ?? []);
    const expData     = @json($expenseBreakdown ?? []);
    const topProds    = @json($topProducts ?? []);
    const topCusts    = @json($topCustomers ?? []);

    const COLORS = ['#6366f1','#3b82f6','#10b981','#f59e0b','#f43f5e','#8b5cf6','#06b6d4','#84cc16','#f97316','#ec4899'];

    function grad(ctx, c1, c2, h=250) {
        const g = ctx.createLinearGradient(0, 0, 0, h);
        g.addColorStop(0, c1); g.addColorStop(1, c2);
        return g;
    }

    const baseOpts = {
        responsive: true, maintainAspectRatio: false,
        legend: { display: false },
        plugins: { legend: { display: false }, tooltip: {
            backgroundColor: '#0f172a', cornerRadius: 8, padding: 10,
            titleFont: { family: 'Inter', size: 12, weight: 'bold' },
            bodyFont:  { family: 'Inter', size: 11 }
        }},
        scales: {
            xAxes: [{ gridLines: { display: false }, ticks: { fontColor: '#94a3b8', fontSize: 10, autoSkip: true } }],
            yAxes: [{ gridLines: { color: 'rgba(0,0,0,0.04)' }, ticks: { fontColor: '#94a3b8', fontSize: 10, callback: v => 'Rs ' + (v >= 1000 ? (v/1000).toFixed(0)+'k' : v) } }],
            x: { grid: { display: false }, ticks: { font: { family: 'Inter', size: 10 }, color: '#94a3b8', autoSkip: true } },
            y: { grid: { color: 'rgba(0,0,0,0.04)' }, ticks: { font: { family: 'Inter', size: 10 }, color: '#94a3b8', callback: v => 'Rs ' + (v >= 1000 ? (v/1000).toFixed(0)+'k' : v) } }
        }
    };

    // ── 1. SALES OVERVIEW LINE CHART ──────────────────────
    const soCtx = document.getElementById('chartSalesOverview');
    if (soCtx) {
        const ctx = soCtx.getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: salesStats.daily.categories,
                datasets: [
                    {
                        label: 'Sales',
                        data: salesStats.daily.series[0]?.data || [],
                        borderColor: '#6366f1', borderWidth: 2.5,
                        backgroundColor: grad(ctx, 'rgba(99,102,241,0.18)', 'rgba(99,102,241,0.0)'),
                        fill: true, tension: 0.42,
                        pointBackgroundColor: '#6366f1', pointBorderColor: '#fff',
                        pointBorderWidth: 2, pointRadius: 4, pointHoverRadius: 6
                    },
                    {
                        label: 'Target',
                        data: (salesStats.daily.series[0]?.data || []).map(v => v * 1.12 + 3000),
                        borderColor: '#cbd5e1', borderWidth: 1.5,
                        borderDash: [5, 4], fill: false, tension: 0.42, pointRadius: 0
                    }
                ]
            },
            options: { ...baseOpts,
                legend: { display: true, position: 'top', align: 'end',
                    labels: { font: { family: 'Inter', size: 11, weight: '600' }, usePointStyle: true, boxWidth: 6, padding: 14 } },
                plugins: { ...baseOpts.plugins,
                    legend: { display: true, position: 'top', align: 'end',
                        labels: { font: { family: 'Inter', size: 11, weight: '600' }, usePointStyle: true, boxWidth: 6, padding: 14 } },
                    tooltip: { ...baseOpts.plugins.tooltip,
                        callbacks: { label: c => ` ${c.dataset.label}: Rs ${parseFloat(c.raw || c.value || 0).toLocaleString()}` } }
                }
            }
        });
    }

    // ── 2. SALES BY CATEGORY DOUGHNUT ─────────────────────
    const catCtx = document.getElementById('chartSalesCat');
    if (catCtx) {
        let labels = catData.length ? catData.map(c => c.category_name) : ['General', 'Others'];
        let values = catData.length ? catData.map(c => parseFloat(c.total_amount) || 0) : [1, 1];
        const total = values.reduce((a,b) => a+b, 0);

        new Chart(catCtx.getContext('2d'), {
            type: 'doughnut',
            data: { labels, datasets: [{ data: values, backgroundColor: COLORS, borderWidth: 3, borderColor: '#fff', hoverOffset: 6 }] },
            options: { responsive: true, maintainAspectRatio: false, cutoutPercentage: 74, cutout: '74%',
                legend: { display: false },
                plugins: { legend: { display: false },
                    tooltip: { backgroundColor: '#0f172a', padding: 10, bodyFont: { family: 'Inter', size: 11 },
                        callbacks: { label: c => ` ${c.label}: Rs ${parseFloat(c.raw || c.value || 0).toLocaleString()}` } }
                }
            }
        });

        // Legend
        const el = document.getElementById('catLegend');
        if (el) {
            el.innerHTML = labels.map((l,i) => {
                const pct = total > 0 ? Math.round((values[i]/total)*100) : 0;
                return `<div class="legend-row">
                    <div class="d-flex align-items-center gap-2">
                        <span class="legend-dot" style="background:${COLORS[i]};"></span>
                        <span class="legend-name">${l}</span>
                    </div>
                    <div class="legend-right">
                        <span class="legend-pct">${pct}%</span>
                        <span class="legend-amt">Rs ${values[i].toLocaleString()}</span>
                    </div>
                </div>`;
            }).join('');
        }
    }

    // ── 3. CASH FLOW GROUPED BAR ────────────────────────
    const cfCtx = document.getElementById('chartCashFlow');
    if (cfCtx) {
        const payIn  = parseFloat('{{ $paymentInMonth }}')  || 0;
        const payOut = parseFloat('{{ $paymentOutMonth }}') || 0;
        const inAll  = parseFloat('{{ $paymentInOverall }}')  || 0;
        const outAll = parseFloat('{{ $paymentOutOverall }}') || 0;

        new Chart(cfCtx.getContext('2d'), {
            type: 'bar',
            data: {
                labels: ['Today In', 'Today Out', 'Total In', 'Total Out'],
                datasets: [
                    { data: [payIn, payOut, inAll, outAll],
                      backgroundColor: ['#10b981','#f43f5e','rgba(16,185,129,0.4)','rgba(244,63,94,0.4)'],
                      borderRadius: 6, barThickness: 24 }
                ]
            },
            options: { ...baseOpts,
                legend: { display: false },
                plugins: { ...baseOpts.plugins,
                    legend: { display: false },
                    tooltip: { ...baseOpts.plugins.tooltip,
                        callbacks: { label: c => ` Rs ${parseFloat(c.raw || c.value || 0).toLocaleString()}` } }
                }
            }
        });
    }

    // ── 4. EXPENSE BREAKDOWN DOUGHNUT ─────────────────────
    const exCtx = document.getElementById('chartExpBreak');
    if (exCtx) {
        const EXP_COLORS = ['#8b5cf6','#3b82f6','#0ea5e9','#f59e0b','#cbd5e1'];
        let labels = expData.length ? expData.map(e => e.name || 'General') : ['N/A'];
        let values = expData.length ? expData.map(e => parseFloat(e.total) || 0) : [1];
        const total = values.reduce((a,b) => a+b, 0);

        new Chart(exCtx.getContext('2d'), {
            type: 'doughnut',
            data: { labels, datasets: [{ data: values, backgroundColor: EXP_COLORS, borderWidth: 3, borderColor: '#fff', hoverOffset: 5 }] },
            options: { responsive: true, maintainAspectRatio: false, cutoutPercentage: 74, cutout: '74%',
                legend: { display: false },
                plugins: { legend: { display: false } }
            }
        });

        const el = document.getElementById('expLegend');
        if (el) {
            el.innerHTML = labels.map((l,i) => {
                const pct = total > 0 ? Math.round((values[i]/total)*100) : 0;
                return `<div class="legend-row">
                    <div class="d-flex align-items-center gap-2">
                        <span class="legend-dot" style="background:${EXP_COLORS[i]};"></span>
                        <span class="legend-name">${l}</span>
                    </div>
                    <div class="legend-right">
                        <span class="legend-pct">${pct}%</span>
                        <span class="legend-amt">Rs ${values[i].toLocaleString()}</span>
                    </div>
                </div>`;
            }).join('');
        }
    }

    // ── 5. SPARKLINES ─────────────────────────────────────
    function sparkline(id, color, data) {
        const el = document.getElementById(id);
        if (!el) return;
        new Chart(el.getContext('2d'), {
            type: 'line',
            data: { labels: data.map(() => ''),
                datasets: [{ data, borderColor: color, borderWidth: 2, fill: false, tension: 0.4, pointRadius: 0 }] },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                legend: { display: false },
                tooltips: { enabled: false },
                plugins: { legend: { display: false }, tooltip: { enabled: false } },
                scales: {
                    xAxes: [{ display: false, gridLines: { display: false } }],
                    yAxes: [{ display: false, gridLines: { display: false } }],
                    x: { display: false, grid: { display: false } },
                    y: { display: false, grid: { display: false } }
                }
            }
        });
    }

    sparkline('spkSales',     '#6366f1', [30,45,38,60,55,70,85]);
    sparkline('spkPurchases', '#3b82f6', [40,35,50,42,60,55,65]);
    sparkline('spkGross',     '#10b981', [20,35,30,45,42,55,62]);
    sparkline('spkNet',       '#059669', [15,28,24,38,35,48,55]);

    // ── 6. LOW STOCK BAR CHART ─────────────────────────────
    const lsCtx = document.getElementById('chartLowStock');
    if (lsCtx) {
        const lsData = @json($lowStockProducts ?? collect());
        if (lsData.length > 0) {
            const lsNames  = lsData.map(p => p.item_name ? p.item_name.substring(0,22) : 'Unknown');
            const lsStock  = lsData.map(p => parseFloat(p.current_cartons) || 0);
            const lsAlert  = lsData.map(p => parseFloat(p.alert_carton_quantity) || 0);
            new Chart(lsCtx.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: lsNames,
                    datasets: [
                        { label: 'Alert Level', data: lsAlert, backgroundColor: 'rgba(244,63,94,0.85)', borderRadius: 5, barPercentage: 0.55 },
                        { label: 'Current Stock', data: lsStock, backgroundColor: 'rgba(99,102,241,0.85)', borderRadius: 5, barPercentage: 0.55 }
                    ]
                },
                options: { ...baseOpts,
                    plugins: { ...baseOpts.plugins,
                        legend: { display: true, position: 'top', align: 'end',
                            labels: { font: { family:'Inter', size:11, weight:'600' }, usePointStyle:true, boxWidth:6 } },
                        tooltip: { ...baseOpts.plugins.tooltip,
                            callbacks: { label: c => ` ${c.dataset.label}: ${c.raw} cartons` } }
                    },
                    scales: { ...baseOpts.scales,
                        y: { ...baseOpts.scales.y,
                            ticks: { ...baseOpts.scales.y.ticks, callback: v => v + ' ctns' } }
                    }
                }
            });
        }
    }

    // ── 7. DASHBOARD PUSH & PULL SYNC HANDLERS ─────────────
    function bindDashboardSyncBtn(btnId, url, loadingTitle, successTitle) {
        const btn = document.getElementById(btnId);
        if (!btn) return;
        const originalHtml = btn.innerHTML;
        btn.addEventListener('click', function () {
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-sync-alt fa-spin"></i> <span>Syncing...</span>';
            if (typeof Swal !== 'undefined') {
                Swal.fire({ title: loadingTitle, allowOutsideClick: false, didOpen: () => Swal.showLoading() });
            }
            fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({})
            })
            .then(async res => {
                let d = {};
                try { d = await res.json(); } catch (e) {}
                return { ok: res.ok, d };
            })
            .then(({ ok, d }) => {
                btn.disabled = false;
                btn.innerHTML = originalHtml;
                if (ok && d.status === 'success') {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({ icon: 'success', title: successTitle, text: d.message, confirmButtonColor: '#4f46e5' })
                            .then(() => { if (btnId === 'btnDashboardPullSync') window.location.reload(); });
                    } else {
                        alert(d.message || successTitle);
                    }
                } else {
                    const errMsg = d.message || 'Sync failed. Please check connection and permissions.';
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({ icon: 'error', title: 'Sync Failed', text: errMsg, confirmButtonColor: '#4f46e5' });
                    } else {
                        alert('Sync Failed: ' + errMsg);
                    }
                }
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerHTML = originalHtml;
                if (typeof Swal !== 'undefined') {
                    Swal.fire({ icon: 'error', title: 'Connection Error', text: err.message });
                } else {
                    alert('Connection Error: ' + err.message);
                }
            });
        });
    }

    bindDashboardSyncBtn('btnDashboardPushSync', '{{ route('admin.sync_to_cloud') }}', 'Pushing to Live...', 'Push Successful');
    bindDashboardSyncBtn('btnDashboardPullSync', '{{ route('admin.pull_from_cloud') }}', 'Pulling from Live...', 'Pull Successful');

});
</script>
@endsection
