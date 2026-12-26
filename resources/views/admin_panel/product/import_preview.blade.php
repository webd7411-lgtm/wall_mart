@extends('admin_panel.layout.app')
@section('title', 'Import Preview')

@section('content')
@php
    $products = $payload['products'] ?? [];
    $errors = $payload['errors'] ?? [];
    $master = $payload['master_data'] ?? [];

    $missingDepartments = $master['departments'] ?? [];
    $missingCategories = $master['categories'] ?? [];
    $missingBrands = $master['brands'] ?? [];
    $missingSubcategoriesRaw = $master['subcategories'] ?? [];
    $missingSubcategories = [];
    foreach ($missingSubcategoriesRaw as $subEntry) {
        $subName = is_array($subEntry) ? ($subEntry['name'] ?? '') : (string) $subEntry;
        if (trim((string) $subName) !== '') {
            $missingSubcategories[] = $subName;
        }
    }

    $stats = $payload['preview_stats'] ?? [];
    $productsCreate = (int) ($stats['products_create'] ?? 0);
    $productsUpdate = (int) ($stats['products_update'] ?? 0);
    $variantsCreate = (int) ($stats['variants_create'] ?? 0);
    $variantsUpdate = (int) ($stats['variants_update'] ?? 0);
    $variantsTotal = $variantsCreate + $variantsUpdate;
    $ignored = (int) ($stats['ignored'] ?? 0);
    $flavoursTotal = (int) ($stats['flavours'] ?? 0);
    if ($flavoursTotal === 0) {
        foreach ($products as $payloadProduct) {
            $flavoursTotal += count($payloadProduct['flavours'] ?? []);
        }
    }
    $masterTotal = count($missingDepartments) + count($missingCategories) + count($missingSubcategories) + count($missingBrands);

    $modeLabel = (($payload['mode'] ?? 'create') === 'update_only') ? 'Update Existing Only' : 'Create & Update';
    $autoCreate = (bool) ($payload['auto_create'] ?? false);

    $existingCodes = [];
    if (!empty($products)) {
        foreach (\App\Models\Product::pluck('item_code') as $existingCode) {
            $existingCodes[mb_strtolower(trim((string) $existingCode))] = true;
        }
    }

    $masterGroups = [
        [
            'label' => 'Departments',
            'icon' => 'fas fa-sitemap',
            'items' => $missingDepartments,
            'class' => 'dept',
        ],
        [
            'label' => 'Categories',
            'icon' => 'fas fa-tags',
            'items' => $missingCategories,
            'class' => 'cat',
        ],
        [
            'label' => 'Sub Categories',
            'icon' => 'fas fa-list-alt',
            'items' => $missingSubcategories,
            'class' => 'subcat',
        ],
        [
            'label' => 'Brands',
            'icon' => 'fas fa-copyright',
            'items' => $missingBrands,
            'class' => 'brand',
        ],
    ];
@endphp

<style>
    .imp-page {
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        color: #0f172a;
        background: #f1f5f9;
        min-height: 100vh;
        padding: 18px 0 46px;
        margin: -15px -15px -15px -15px;
    }
    .imp-wrapper {
        width: 100%;
        max-width: 1520px;
        margin: 0 auto;
        padding: 0 18px;
    }
    .imp-hero {
        position: relative;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        flex-wrap: wrap;
        padding: 24px 26px;
        border-radius: 20px;
        color: #fff;
        background:
            radial-gradient(circle at 88% 8%, rgba(255, 255, 255, .20) 0, rgba(255, 255, 255, 0) 30%),
            radial-gradient(circle at 8% 115%, rgba(255, 255, 255, .14) 0, rgba(255, 255, 255, 0) 34%),
            linear-gradient(135deg, #4338ca 0%, #6d28d9 52%, #4f46e5 100%);
        box-shadow: 0 20px 44px rgba(79, 70, 229, .22);
        margin-bottom: 16px;
    }
    .imp-hero-left {
        display: flex;
        align-items: center;
        gap: 16px;
        min-width: 0;
    }
    .imp-hero-icon {
        width: 58px;
        height: 58px;
        border-radius: 17px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        flex-shrink: 0;
        background: rgba(255, 255, 255, .16);
        border: 1px solid rgba(255, 255, 255, .24);
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, .18);
    }
    .imp-eyebrow {
        font-size: .68rem;
        font-weight: 800;
        letter-spacing: .12em;
        text-transform: uppercase;
        color: rgba(255, 255, 255, .76);
        margin-bottom: 3px;
    }
    .imp-title {
        margin: 0;
        font-size: 1.62rem;
        font-weight: 800;
        letter-spacing: -.03em;
        line-height: 1.15;
    }
    .imp-subtitle {
        margin: 5px 0 0;
        font-size: .83rem;
        color: rgba(255, 255, 255, .82);
        max-width: 650px;
    }
    .imp-hero-chips {
        display: flex;
        flex-wrap: wrap;
        gap: 7px;
        margin-top: 11px;
    }
    .imp-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 10px;
        border-radius: 999px;
        background: rgba(255, 255, 255, .13);
        border: 1px solid rgba(255, 255, 255, .22);
        font-size: .71rem;
        font-weight: 600;
        color: #fff;
        white-space: nowrap;
    }
    .imp-hero-actions {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }
    .imp-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        border-radius: 11px;
        padding: 10px 16px;
        font-size: .83rem;
        font-weight: 700;
        line-height: 1.2;
        border: 1px solid transparent;
        cursor: pointer;
        text-decoration: none;
        transition: transform .16s ease, box-shadow .16s ease, background .16s ease, opacity .16s ease;
        white-space: nowrap;
    }
    .imp-btn:hover { text-decoration: none; transform: translateY(-1px); }
    .imp-btn-ghost {
        background: rgba(255, 255, 255, .13);
        border-color: rgba(255, 255, 255, .32);
        color: #fff;
    }
    .imp-btn-ghost:hover { background: rgba(255, 255, 255, .22); color: #fff; }
    .imp-btn-primary {
        background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
        color: #fff;
        box-shadow: 0 8px 20px rgba(79, 70, 229, .26);
    }
    .imp-btn-primary:hover { color: #fff; box-shadow: 0 12px 26px rgba(79, 70, 229, .32); }
    .imp-hero .imp-btn-primary {
        background: #fff;
        color: #4338ca;
        box-shadow: 0 12px 26px rgba(15, 23, 42, .22);
    }
    .imp-hero .imp-btn-primary:hover { color: #3730a3; background: #f8fafc; }
    .imp-btn-ghost-dark {
        background: #fff;
        border-color: #cbd5e1;
        color: #475569;
    }
    .imp-btn-ghost-dark:hover { color: #1e293b; border-color: #94a3b8; }
    .imp-btn[disabled] { opacity: .72; cursor: not-allowed; transform: none; }
    .imp-spin { animation: imp-spin .8s linear infinite; }
    @keyframes imp-spin { to { transform: rotate(360deg); } }

    .imp-kpis {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 16px;
    }
    .imp-kpi {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 15px 16px;
        display: flex;
        align-items: center;
        gap: 13px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, .035);
        min-width: 0;
    }
    .imp-kpi-icon {
        width: 44px;
        height: 44px;
        border-radius: 13px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 17px;
        flex-shrink: 0;
    }
    .imp-kpi-icon.green { background: #ecfdf5; color: #059669; }
    .imp-kpi-icon.blue { background: #eff6ff; color: #2563eb; }
    .imp-kpi-icon.amber { background: #fffbeb; color: #d97706; }
    .imp-kpi-icon.violet { background: #f5f3ff; color: #7c3aed; }
    .imp-kpi-label {
        font-size: .69rem;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: .04em;
        margin-bottom: 2px;
    }
    .imp-kpi-value {
        font-size: 1.34rem;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.12;
    }
    .imp-kpi-sub {
        font-size: .69rem;
        color: #94a3b8;
        margin-top: 2px;
        font-weight: 500;
    }

    .imp-alert {
        display: flex;
        gap: 14px;
        border-radius: 16px;
        padding: 16px 18px;
        margin-bottom: 14px;
        border: 1px solid #fecaca;
        background: linear-gradient(135deg, #fef2f2 0%, #fff7f7 100%);
        box-shadow: 0 2px 10px rgba(220, 38, 38, .04);
    }
    .imp-alert-icon {
        width: 38px;
        height: 38px;
        border-radius: 11px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        background: #fee2e2;
        color: #dc2626;
        font-size: 16px;
    }
    .imp-alert-title { font-size: .87rem; font-weight: 800; color: #991b1b; margin-bottom: 2px; }
    .imp-alert-sub { font-size: .75rem; color: #b91c1c; margin-bottom: 8px; }
    .imp-alert-list {
        margin: 0;
        padding: 0;
        list-style: none;
        max-height: 130px;
        overflow-y: auto;
        display: flex;
        flex-direction: column;
        gap: 4px;
    }
    .imp-alert-list li {
        font-size: .76rem;
        color: #7f1d1d;
        background: rgba(255, 255, 255, .7);
        border: 1px solid rgba(254, 202, 202, .8);
        border-radius: 8px;
        padding: 5px 9px;
    }

    .imp-notice {
        display: flex;
        gap: 14px;
        border-radius: 16px;
        padding: 16px 18px;
        margin-bottom: 16px;
        border: 1px solid #fde68a;
        background: linear-gradient(135deg, #fffbeb 0%, #fefce8 100%);
        box-shadow: 0 2px 10px rgba(217, 119, 6, .05);
    }
    .imp-notice-icon {
        width: 38px;
        height: 38px;
        border-radius: 11px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        background: #fef3c7;
        color: #d97706;
        font-size: 16px;
    }
    .imp-notice-body { flex: 1; min-width: 0; }
    .imp-notice-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        margin-bottom: 10px;
    }
    .imp-notice-title { font-size: .87rem; font-weight: 800; color: #92400e; }
    .imp-notice-sub { font-size: .75rem; color: #a16207; margin-top: 2px; }
    .imp-notice-badge {
        display: inline-flex;
        align-items: center;
        padding: 4px 10px;
        border-radius: 999px;
        background: #f59e0b;
        color: #fff;
        font-size: .69rem;
        font-weight: 800;
        white-space: nowrap;
    }
    .imp-master-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 10px;
    }
    .imp-master-group {
        background: rgba(255, 255, 255, .74);
        border: 1px solid rgba(245, 158, 11, .25);
        border-radius: 12px;
        padding: 9px 10px;
        min-width: 0;
    }
    .imp-master-label {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: .66rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: .05em;
        color: #92400e;
        margin-bottom: 7px;
    }
    .imp-master-chips { display: flex; flex-wrap: wrap; gap: 5px; }
    .imp-master-chip {
        display: inline-block;
        background: #fff;
        border: 1px solid #fcd34d;
        color: #78350f;
        border-radius: 999px;
        padding: 3px 8px;
        font-size: .7rem;
        font-weight: 600;
        line-height: 1.3;
    }

    .imp-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 18px;
        box-shadow: 0 6px 26px rgba(15, 23, 42, .045);
        overflow: hidden;
    }
    .imp-card-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        flex-wrap: wrap;
        padding: 17px 20px;
        border-bottom: 1px solid #e2e8f0;
        background: #fff;
    }
    .imp-card-title { font-size: .98rem; font-weight: 800; color: #0f172a; }
    .imp-card-sub { font-size: .75rem; color: #64748b; margin-top: 2px; }
    .imp-toolbar {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }
    .imp-search {
        position: relative;
        width: 255px;
        max-width: 100%;
    }
    .imp-search i {
        position: absolute;
        left: 11px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 12px;
        pointer-events: none;
    }
    .imp-search input {
        width: 100%;
        height: 36px;
        border: 1.5px solid #dbe2ea;
        border-radius: 10px;
        padding: 6px 11px 6px 31px;
        font-size: .8rem;
        color: #0f172a;
        background: #f8fafc;
        outline: none;
        transition: border-color .15s ease, box-shadow .15s ease, background .15s ease;
    }
    .imp-search input:focus {
        border-color: #818cf8;
        background: #fff;
        box-shadow: 0 0 0 3px rgba(99, 102, 241, .12);
    }
    .imp-filter-group {
        display: inline-flex;
        align-items: center;
        gap: 2px;
        padding: 3px;
        border-radius: 10px;
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
    }
    .imp-filter-btn {
        border: none;
        background: transparent;
        color: #64748b;
        font-size: .73rem;
        font-weight: 700;
        padding: 6px 11px;
        border-radius: 8px;
        cursor: pointer;
        transition: all .15s ease;
    }
    .imp-filter-btn.active {
        background: #fff;
        color: #4338ca;
        box-shadow: 0 1px 4px rgba(15, 23, 42, .12);
    }

    .imp-table-wrap {
        overflow: auto;
        max-height: 74vh;
    }
    .imp-table {
        width: 100%;
        margin: 0;
        border-collapse: separate;
        border-spacing: 0;
        font-size: .82rem;
    }
    .imp-table thead th {
        position: sticky;
        top: 0;
        z-index: 2;
        background: #f8fafc;
        color: #64748b;
        font-size: .67rem;
        font-weight: 800;
        letter-spacing: .06em;
        text-transform: uppercase;
        padding: 11px 16px;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
        text-align: left;
    }
    .imp-table tbody td {
        padding: 14px 16px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: top;
        color: #334155;
    }
    .imp-table tbody tr:last-child td { border-bottom: none; }
    .imp-row:hover td { background: #fafaff; }

    .imp-prod { display: flex; align-items: flex-start; gap: 11px; min-width: 210px; }
    .imp-prod-avatar {
        width: 38px;
        height: 38px;
        border-radius: 11px;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: .95rem;
        font-weight: 800;
        color: #4338ca;
        background: linear-gradient(135deg, #eef2ff 0%, #e0e7ff 100%);
        border: 1px solid #dbe2ff;
    }
    .imp-prod-name { font-size: .86rem; font-weight: 700; color: #0f172a; line-height: 1.3; }
    .imp-prod-code {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        margin-top: 3px;
        font-size: .72rem;
        font-weight: 700;
        color: #6366f1;
    }
    .imp-prod-code i { font-size: 9px; }
    .imp-prod-meta { display: flex; flex-wrap: wrap; gap: 5px; margin-top: 7px; }
    .imp-tag {
        display: inline-flex;
        align-items: center;
        padding: 2px 7px;
        border-radius: 6px;
        font-size: .66rem;
        font-weight: 700;
        background: #f1f5f9;
        color: #475569;
        text-transform: capitalize;
        white-space: nowrap;
    }
    .imp-tag-green { background: #ecfdf5; color: #047857; }
    .imp-tag-muted { background: #f8fafc; color: #94a3b8; }

    .imp-meta-list { display: flex; flex-direction: column; gap: 5px; min-width: 190px; }
    .imp-meta-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        font-size: .74rem;
        line-height: 1.35;
    }
    .imp-meta-row span { color: #94a3b8; font-weight: 500; white-space: nowrap; }
    .imp-meta-row strong { color: #334155; font-weight: 600; text-align: right; word-break: break-word; }
    .imp-flavour-chips { display: flex; flex-wrap: wrap; gap: 4px; justify-content: flex-end; }
    .imp-flavour-chip {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        padding: 2px 7px;
        border-radius: 999px;
        background: #fff7ed;
        border: 1px solid #fed7aa;
        color: #9a3412;
        font-size: .67rem;
        font-weight: 700;
        white-space: nowrap;
    }
    .imp-flavour-chip small { color: #c2410c; font-weight: 600; }

    .imp-variants { display: flex; flex-direction: column; gap: 6px; }
    .imp-variant {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
        padding: 8px 10px;
        border: 1px solid #e2e8f0;
        border-radius: 11px;
        background: #f8fafc;
    }
    .imp-variant-main { flex: 1; min-width: 150px; }
    .imp-variant-name { font-size: .78rem; font-weight: 700; color: #1e293b; line-height: 1.3; }
    .imp-variant-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 3px;
        font-size: .67rem;
        color: #64748b;
    }
    .imp-variant-meta span { display: inline-flex; align-items: center; gap: 4px; }
    .imp-variant-meta i { font-size: 9px; color: #94a3b8; }
    .imp-variant-prices { display: flex; align-items: center; gap: 12px; }
    .imp-variant-prices > div { display: flex; flex-direction: column; line-height: 1.25; }
    .imp-variant-prices span {
        font-size: .6rem;
        font-weight: 700;
        color: #94a3b8;
        text-transform: uppercase;
        letter-spacing: .03em;
    }
    .imp-variant-prices strong { font-size: .74rem; font-weight: 700; color: #334155; }
    .imp-variant-stock {
        padding: 4px 8px;
        border-radius: 8px;
        font-size: .69rem;
        font-weight: 800;
        white-space: nowrap;
        border: 1px solid transparent;
    }
    .imp-variant-stock.ok { background: #ecfdf5; border-color: #a7f3d0; color: #047857; }
    .imp-variant-stock.zero { background: #fffbeb; border-color: #fde68a; color: #b45309; }
    .imp-muted { color: #94a3b8; font-size: .75rem; }

    .imp-status {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 10px;
        border-radius: 999px;
        font-size: .71rem;
        font-weight: 800;
        white-space: nowrap;
        border: 1px solid transparent;
    }
    .imp-status i { font-size: 10px; }
    .imp-status-create { background: #ecfdf5; border-color: #a7f3d0; color: #047857; }
    .imp-status-update { background: #eff6ff; border-color: #bfdbfe; color: #1d4ed8; }

    .imp-empty {
        padding: 54px 20px;
        text-align: center;
        color: #64748b;
    }
    .imp-empty-icon {
        width: 58px;
        height: 58px;
        border-radius: 18px;
        margin: 0 auto 13px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        color: #6366f1;
        background: #eef2ff;
        border: 1px solid #e0e7ff;
    }
    .imp-empty-title { font-size: .95rem; font-weight: 800; color: #1e293b; margin-bottom: 4px; }
    .imp-empty-sub { font-size: .78rem; color: #94a3b8; margin-bottom: 14px; }

    .imp-card-foot {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        flex-wrap: wrap;
        padding: 14px 20px;
        border-top: 1px solid #e2e8f0;
        background: #f8fafc;
    }
    .imp-foot-note { font-size: .75rem; color: #64748b; }
    .imp-foot-actions { display: flex; align-items: center; gap: 9px; flex-wrap: wrap; }

    @media (max-width: 1100px) {
        .imp-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .imp-master-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 767px) {
        .imp-page { margin: -10px -10px -10px -10px; }
        .imp-wrapper { padding: 0 10px; }
        .imp-hero { padding: 19px 17px; border-radius: 16px; }
        .imp-hero-left { align-items: flex-start; }
        .imp-hero-icon { width: 46px; height: 46px; font-size: 19px; border-radius: 13px; }
        .imp-title { font-size: 1.32rem; }
        .imp-hero-actions { width: 100%; }
        .imp-hero-actions .imp-btn, .imp-hero-actions .js-import-form { flex: 1; }
        .imp-hero-actions .js-import-form .imp-btn { width: 100%; }
        .imp-table-wrap { max-height: none; }
        .imp-card-head { padding: 14px; }
        .imp-search { width: 100%; }
        .imp-toolbar { width: 100%; }
        .imp-master-grid { grid-template-columns: 1fr; }
        .imp-card-foot { padding: 12px 14px; }
        .imp-foot-actions { width: 100%; }
        .imp-foot-actions .imp-btn, .imp-foot-actions .js-import-form { flex: 1; }
        .imp-foot-actions .js-import-form .imp-btn { width: 100%; }
    }
    @media (max-width: 520px) {
        .imp-kpis { grid-template-columns: 1fr; }
        .imp-kpi { padding: 13px 14px; }
    }
</style>

<div class="imp-page">
    <div class="imp-wrapper">

        <div class="imp-hero">
            <div class="imp-hero-left">
                <div class="imp-hero-icon">
                    <i class="fas fa-file-import"></i>
                </div>
                <div>
                    <div class="imp-eyebrow">Bulk Product Import</div>
                    <h2 class="imp-title">Import Preview</h2>
                    <p class="imp-subtitle">Review your CSV data carefully before anything is saved. Confirm below to run the import.</p>
                    <div class="imp-hero-chips">
                        <span class="imp-chip"><i class="fas fa-sliders-h"></i> Mode: {{ $modeLabel }}</span>
                        <span class="imp-chip"><i class="fas fa-wand-magic-sparkles"></i> Auto-create: {{ $autoCreate ? 'On' : 'Off' }}</span>
                        <span class="imp-chip"><i class="fas fa-box-open"></i> {{ count($products) }} Products</span>
                        <span class="imp-chip"><i class="fas fa-layer-group"></i> {{ $variantsTotal }} Variants</span>
                        @if($flavoursTotal > 0)
                            <span class="imp-chip"><i class="fas fa-star"></i> {{ $flavoursTotal }} Flavours</span>
                        @endif
                    </div>
                </div>
            </div>
            <div class="imp-hero-actions">
                <a href="{{ route('product') }}" class="imp-btn imp-btn-ghost">
                    <i class="fas fa-arrow-left"></i> Cancel
                </a>
                @if(count($products) > 0)
                    <form action="{{ route('products.import.confirm') }}" method="POST" class="d-inline js-import-form">
                        @csrf
                        <button type="submit" class="imp-btn imp-btn-primary js-import-submit">
                            <i class="fas fa-check-circle"></i> <span>Confirm &amp; Import</span>
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <div class="imp-kpis">
            <div class="imp-kpi">
                <div class="imp-kpi-icon green"><i class="fas fa-plus"></i></div>
                <div>
                    <div class="imp-kpi-label">Products to Create</div>
                    <div class="imp-kpi-value">{{ $productsCreate }}</div>
                    <div class="imp-kpi-sub">New products will be added</div>
                </div>
            </div>
            <div class="imp-kpi">
                <div class="imp-kpi-icon blue"><i class="fas fa-pen"></i></div>
                <div>
                    <div class="imp-kpi-label">Products to Update</div>
                    <div class="imp-kpi-value">{{ $productsUpdate }}</div>
                    <div class="imp-kpi-sub">Matched by Item Code</div>
                </div>
            </div>
            <div class="imp-kpi">
                <div class="imp-kpi-icon amber"><i class="fas fa-layer-group"></i></div>
                <div>
                    <div class="imp-kpi-label">Variants to Process</div>
                    <div class="imp-kpi-value">{{ $variantsTotal }}</div>
                    <div class="imp-kpi-sub">{{ $variantsCreate }} new &middot; {{ $variantsUpdate }} update</div>
                </div>
            </div>
            <div class="imp-kpi">
                <div class="imp-kpi-icon violet"><i class="fas fa-database"></i></div>
                <div>
                    <div class="imp-kpi-label">Master Data to Create</div>
                    <div class="imp-kpi-value">{{ $masterTotal }}</div>
                    <div class="imp-kpi-sub">{{ $autoCreate ? 'Will be auto-created on import' : 'Auto-create is disabled' }}</div>
                </div>
            </div>
        </div>

        @if(count($errors) > 0)
            <div class="imp-alert">
                <div class="imp-alert-icon"><i class="fas fa-exclamation-triangle"></i></div>
                <div style="flex:1; min-width:0;">
                    <div class="imp-alert-title">Validation Errors ({{ count($errors) }})</div>
                    <div class="imp-alert-sub">Please review these rows. Rows with errors are skipped if you continue.</div>
                    <ul class="imp-alert-list">
                        @foreach($errors as $error)
                            <li><strong>Row {{ $error['row'] ?? '-' }}:</strong> {{ $error['msg'] ?? '' }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        @if($masterTotal > 0)
            <div class="imp-notice">
                <div class="imp-notice-icon"><i class="fas fa-wand-magic-sparkles"></i></div>
                <div class="imp-notice-body">
                    <div class="imp-notice-head">
                        <div>
                            <div class="imp-notice-title">Missing Master Data Will Be Auto-Created</div>
                            <div class="imp-notice-sub">
                                {{ $autoCreate ? 'These departments, categories, sub categories and brands will be created automatically during import.' : 'Auto-create is disabled. Enable it or create these entries manually before importing.' }}
                            </div>
                        </div>
                        <span class="imp-notice-badge">{{ $masterTotal }} items</span>
                    </div>
                    <div class="imp-master-grid">
                        @foreach($masterGroups as $group)
                            @if(count($group['items']) > 0)
                                <div class="imp-master-group">
                                    <div class="imp-master-label">
                                        <i class="{{ $group['icon'] }}"></i>
                                        {{ $group['label'] }} ({{ count($group['items']) }})
                                    </div>
                                    <div class="imp-master-chips">
                                        @foreach($group['items'] as $item)
                                            <span class="imp-master-chip">{{ $item }}</span>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

        <div class="imp-card">
            <div class="imp-card-head">
                <div>
                    <div class="imp-card-title">Products &amp; Variants Preview</div>
                    <div class="imp-card-sub">Check product details, taxonomy mapping, variants, flavours and pricing before importing.</div>
                </div>
                @if(count($products) > 0)
                    <div class="imp-toolbar">
                        <div class="imp-search">
                            <i class="fas fa-search"></i>
                            <input type="text" id="impSearch" placeholder="Search product, code, category...">
                        </div>
                        <div class="imp-filter-group">
                            <button type="button" class="imp-filter-btn active" data-status="all">All</button>
                            <button type="button" class="imp-filter-btn" data-status="create">Create</button>
                            <button type="button" class="imp-filter-btn" data-status="update">Update</button>
                        </div>
                    </div>
                @endif
            </div>

            <div class="imp-table-wrap">
                <table class="imp-table">
                    <thead>
                        <tr>
                            <th style="min-width: 235px;">Product</th>
                            <th style="min-width: 200px;">Classification</th>
                            <th style="min-width: 420px;">Variants</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody id="impTableBody">
                        @forelse($products as $ref => $pData)
                            @php
                                $isUpdate = array_key_exists('is_update', $pData)
                                    ? (bool) $pData['is_update']
                                    : isset($existingCodes[mb_strtolower(trim((string) $ref))]);
                                $variants = $pData['variants'] ?? [];
                                $flavours = $pData['flavours'] ?? [];
                                $searchParts = [
                                    (string) $ref,
                                    (string) ($pData['name'] ?? ''),
                                    (string) ($pData['department'] ?? ''),
                                    (string) ($pData['category'] ?? ''),
                                    (string) ($pData['sub_category'] ?? ''),
                                    (string) ($pData['brand'] ?? ''),
                                    (string) ($pData['product_type'] ?? ''),
                                    (string) ($pData['unit_label'] ?? ''),
                                ];
                                foreach ($variants as $variantRow) {
                                    $searchParts[] = (string) ($variantRow['name'] ?? '');
                                    $searchParts[] = (string) ($variantRow['size'] ?? '');
                                    $searchParts[] = (string) ($variantRow['color'] ?? '');
                                }
                                foreach ($flavours as $flavourRow) {
                                    $searchParts[] = (string) ($flavourRow['name'] ?? '');
                                }
                                $searchText = mb_strtolower(implode(' ', $searchParts));
                            @endphp
                            <tr class="imp-row"
                                data-status="{{ $isUpdate ? 'update' : 'create' }}"
                                data-search="{{ $searchText }}">
                                <td>
                                    <div class="imp-prod">
                                        <div class="imp-prod-avatar">
                                            {{ mb_strtoupper(mb_substr(trim((string) ($pData['name'] ?? 'P')), 0, 1)) ?: 'P' }}
                                        </div>
                                        <div>
                                            <div class="imp-prod-name">{{ $pData['name'] ?? '-' }}</div>
                                            <div class="imp-prod-code"><i class="fas fa-hashtag"></i> {{ $ref }}</div>
                                            <div class="imp-prod-meta">
                                                <span class="imp-tag">{{ str_replace('_', ' ', (string) ($pData['size_mode'] ?? 'by_pieces')) }}</span>
                                                @if(($pData['product_type'] ?? '') !== '')
                                                    <span class="imp-tag">{{ str_replace('_', ' ', (string) $pData['product_type']) }}</span>
                                                @endif
                                                @if(($pData['unit_label'] ?? '') !== '')
                                                    <span class="imp-tag">{{ $pData['unit_label'] }}</span>
                                                @endif
                                                @if((int) ($pData['is_active'] ?? 1) === 1)
                                                    <span class="imp-tag imp-tag-green">Active</span>
                                                @else
                                                    <span class="imp-tag imp-tag-muted">Inactive</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="imp-meta-list">
                                        <div class="imp-meta-row">
                                            <span>Department</span>
                                            <strong>{{ ($pData['department'] ?? '') !== '' ? $pData['department'] : '—' }}</strong>
                                        </div>
                                        <div class="imp-meta-row">
                                            <span>Category</span>
                                            <strong>{{ ($pData['category'] ?? '') !== '' ? $pData['category'] : '—' }}</strong>
                                        </div>
                                        <div class="imp-meta-row">
                                            <span>Sub Category</span>
                                            <strong>{{ ($pData['sub_category'] ?? '') !== '' ? $pData['sub_category'] : '—' }}</strong>
                                        </div>
                                        <div class="imp-meta-row">
                                            <span>Brand</span>
                                            <strong>{{ ($pData['brand'] ?? '') !== '' ? $pData['brand'] : '—' }}</strong>
                                        </div>
                                        @if(count($flavours) > 0)
                                            <div class="imp-meta-row">
                                                <span>Flavours</span>
                                                <div class="imp-flavour-chips">
                                                    @foreach($flavours as $flavourRow)
                                                        <span class="imp-flavour-chip">
                                                            {{ $flavourRow['name'] ?? '' }}
                                                            @if((float) ($flavourRow['extra_price'] ?? 0) > 0)
                                                                <small>+Rs {{ rtrim(rtrim(number_format((float) $flavourRow['extra_price'], 2, '.', ''), '0'), '.') }}</small>
                                                            @endif
                                                        </span>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <div class="imp-variants">
                                        @forelse($variants as $v)
                                            @php $vStock = (float) ($v['stock'] ?? 0); @endphp
                                            <div class="imp-variant">
                                                <div class="imp-variant-main">
                                                    <div class="imp-variant-name">{{ $v['name'] ?? '-' }}</div>
                                                    <div class="imp-variant-meta">
                                                        <span><i class="fas fa-ruler-combined"></i> {{ $v['size'] ?? '-' }}</span>
                                                        <span><i class="fas fa-palette"></i> {{ $v['color'] ?? '-' }}</span>
                                                        <span><i class="fas fa-weight-hanging"></i> {{ $v['unit'] ?? 'pcs' }}</span>
                                                    </div>
                                                </div>
                                                <div class="imp-variant-prices">
                                                    <div>
                                                        <span>Sale</span>
                                                        <strong>Rs {{ number_format((float) ($v['sale_price'] ?? 0), 2) }}</strong>
                                                    </div>
                                                    <div>
                                                        <span>Cost</span>
                                                        <strong>Rs {{ number_format((float) ($v['purch_price'] ?? 0), 2) }}</strong>
                                                    </div>
                                                </div>
                                                <div class="imp-variant-stock {{ $vStock > 0 ? 'ok' : 'zero' }}">
                                                    {{ rtrim(rtrim(number_format($vStock, 3, '.', ''), '0'), '.') ?: '0' }} {{ $v['unit'] ?? 'pcs' }}
                                                </div>
                                            </div>
                                        @empty
                                            <span class="imp-muted">No variants in this row.</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td>
                                    @if($isUpdate)
                                        <span class="imp-status imp-status-update"><i class="fas fa-pen"></i> Update</span>
                                    @else
                                        <span class="imp-status imp-status-create"><i class="fas fa-plus"></i> Create</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4">
                                    <div class="imp-empty">
                                        <div class="imp-empty-icon"><i class="fas fa-inbox"></i></div>
                                        <div class="imp-empty-title">No valid data found to import</div>
                                        <div class="imp-empty-sub">Upload a CSV file with valid product rows to see the preview here.</div>
                                        <a href="{{ route('product') }}" class="imp-btn imp-btn-primary">
                                            <i class="fas fa-arrow-left"></i> Back to Products
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if(count($products) > 0)
                <div class="imp-card-foot">
                    <div class="imp-foot-note">
                        Showing <strong id="impVisibleCount">{{ count($products) }}</strong> of {{ count($products) }} products.
                        @if($ignored > 0)
                            <span class="text-muted">({{ $ignored }} variants ignored in Update Only mode)</span>
                        @endif
                    </div>
                    <div class="imp-foot-actions">
                        <a href="{{ route('product') }}" class="imp-btn imp-btn-ghost-dark">Cancel</a>
                        <form action="{{ route('products.import.confirm') }}" method="POST" class="d-inline js-import-form">
                            @csrf
                            <button type="submit" class="imp-btn imp-btn-primary js-import-submit">
                                <i class="fas fa-check-circle"></i> <span>Confirm &amp; Import</span>
                            </button>
                        </form>
                    </div>
                </div>
            @endif
        </div>

    </div>
</div>

<script>
(function () {
    var searchInput = document.getElementById('impSearch');
    var filterButtons = document.querySelectorAll('.imp-filter-btn');
    var rows = document.querySelectorAll('#impTableBody .imp-row');
    var visibleCount = document.getElementById('impVisibleCount');
    var activeStatus = 'all';

    function applyFilters() {
        var query = (searchInput && searchInput.value ? searchInput.value : '').toLowerCase().trim();
        var shown = 0;
        rows.forEach(function (row) {
            var matchesStatus = activeStatus === 'all' || row.getAttribute('data-status') === activeStatus;
            var matchesQuery = !query || (row.getAttribute('data-search') || '').indexOf(query) !== -1;
            var visible = matchesStatus && matchesQuery;
            row.style.display = visible ? '' : 'none';
            if (visible) shown++;
        });
        if (visibleCount) visibleCount.textContent = shown;
    }

    if (searchInput) {
        searchInput.addEventListener('input', applyFilters);
    }

    filterButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            filterButtons.forEach(function (btn) { btn.classList.remove('active'); });
            button.classList.add('active');
            activeStatus = button.getAttribute('data-status');
            applyFilters();
        });
    });

    document.querySelectorAll('.js-import-form').forEach(function (form) {
        form.addEventListener('submit', function () {
            document.querySelectorAll('.js-import-submit').forEach(function (button) {
                button.disabled = true;
                var span = button.querySelector('span');
                var icon = button.querySelector('i');
                if (icon) icon.className = 'fas fa-circle-notch imp-spin';
                if (span) span.textContent = 'Importing...';
            });
        });
    });
})();
</script>
@endsection
