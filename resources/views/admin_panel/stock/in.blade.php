@extends('admin_panel.layout.app')
@section('content')

@php
    $oldItems = old('items');
    if (!is_array($oldItems) || count($oldItems) === 0) {
        $oldItems = [['product_id' => '', 'quantity' => '']];
    }
@endphp

<style>
    .si-page {
        font-family: 'Inter', system-ui, -apple-system, sans-serif;
        color: #1e293b;
        padding-bottom: 40px;
    }
    .si-header {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 18px 22px;
        margin-bottom: 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        flex-wrap: wrap;
        box-shadow: 0 1px 3px rgba(0,0,0,0.02);
    }
    .si-title { font-weight: 800; font-size: 1.3rem; color: #0f172a; margin: 0; letter-spacing: -0.02em; }
    .si-sub { font-size: 0.82rem; color: #64748b; margin-top: 2px; }
    .si-grid { display: grid; grid-template-columns: minmax(0, 1fr) 330px; gap: 18px; align-items: start; }
    @media (max-width: 992px) { .si-grid { grid-template-columns: 1fr; } }
    .si-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        box-shadow: 0 4px 20px rgba(15, 23, 42, 0.03);
        overflow: hidden;
    }
    .si-card-header {
        padding: 15px 20px;
        border-bottom: 1px solid #e2e8f0;
        font-weight: 700;
        font-size: 0.92rem;
        color: #0f172a;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }
    .si-card-body { padding: 20px; }
    .si-top-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 18px; }
    @media (max-width: 576px) { .si-top-grid { grid-template-columns: 1fr; } }
    .si-label {
        display: block;
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #64748b;
        margin-bottom: 5px;
    }
    .si-input {
        width: 100%;
        border: 1.5px solid #cbd5e1;
        border-radius: 10px;
        padding: 9px 11px;
        font-size: 0.86rem;
        color: #0f172a;
        background: #fff;
        outline: none;
    }
    .si-input:focus { border-color: #6366f1; box-shadow: 0 0 0 3px rgba(99,102,241,0.12); }
    .si-product .select2-container { width: 100% !important; }
    .si-product .select2-container--default .select2-selection--single {
        height: 40px;
        border: 1.5px solid #cbd5e1;
        border-radius: 10px;
        padding: 0 11px;
        font-size: 0.86rem;
        color: #0f172a;
        background: #fff;
        display: flex;
        align-items: center;
        outline: none;
    }
    .si-product .select2-container--default.select2-container--open .select2-selection--single,
    .si-product .select2-container--default.select2-container--focus .select2-selection--single {
        border-color: #6366f1;
        box-shadow: 0 0 0 3px rgba(99,102,241,0.12);
    }
    .si-product .select2-container--default .select2-selection--single .select2-selection__rendered {
        color: #0f172a;
        padding-left: 0;
        padding-right: 28px;
        line-height: 38px;
        width: 100%;
    }
    .si-product .select2-container--default .select2-selection--single .select2-selection__placeholder {
        color: #64748b;
    }
    .si-product .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 38px;
        right: 8px;
    }
    .si-product .select2-container--default .select2-selection--single .select2-selection__clear {
        margin-right: 18px;
        color: #64748b;
    }
    .si-rows { display: flex; flex-direction: column; gap: 10px; }
    .si-row {
        display: grid;
        grid-template-columns: minmax(0, 2fr) minmax(105px, 0.75fr) minmax(95px, 0.7fr) minmax(95px, 0.65fr) 42px;
        gap: 10px;
        align-items: start;
        padding: 12px;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        background: #f8fafc;
    }
    @media (max-width: 768px) {
        .si-row { grid-template-columns: 1fr 1fr; }
        .si-product { grid-column: 1 / -1; }
    }
    .si-stock-readonly {
        border: 1px dashed #cbd5e1;
        border-radius: 10px;
        padding: 9px 10px;
        font-size: 0.82rem;
        font-weight: 700;
        color: #0f172a;
        background: #fff;
        min-height: 38px;
        display: flex;
        align-items: center;
        gap: 4px;
    }
    .si-stock-readonly .js-current-unit { font-weight: 500; color: #64748b; font-size: 0.74rem; }
    .si-remove button { height: 38px; width: 38px; display: grid; place-items: center; border-radius: 9px; }
    .si-add-btn {
        border: 1.5px dashed #818cf8;
        color: #4f46e5;
        background: #eef2ff;
        border-radius: 10px;
        padding: 8px 14px;
        font-weight: 700;
        font-size: 0.8rem;
    }
    .si-add-btn:hover { background: #e0e7ff; color: #3730a3; }
    .si-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 18px; flex-wrap: wrap; }
    .btn-si-primary {
        background: linear-gradient(135deg, #4f46e5 0%, #3730a3 100%);
        color: #fff !important;
        border: none;
        border-radius: 10px;
        padding: 10px 22px;
        font-weight: 700;
        font-size: 0.88rem;
        box-shadow: 0 4px 12px rgba(79, 70, 229, 0.22);
    }
    .si-info-box {
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        border-radius: 12px;
        padding: 12px 14px;
        font-size: 0.78rem;
        color: #1e40af;
        line-height: 1.45;
    }
    .si-recent-item {
        display: flex;
        justify-content: space-between;
        gap: 10px;
        padding: 10px 0;
        border-bottom: 1px dashed #e2e8f0;
        font-size: 0.8rem;
    }
    .si-recent-item:last-child { border-bottom: none; padding-bottom: 0; }
    .si-recent-name { font-weight: 700; color: #0f172a; }
    .si-recent-meta { font-size: 0.7rem; color: #64748b; margin-top: 2px; }
    .si-recent-qty { font-weight: 800; color: #059669; white-space: nowrap; }
</style>

<div class="si-page container-fluid px-3 px-md-4 pt-3">

    <div class="si-header">
        <div>
            <h3 class="si-title"><i class="fas fa-boxes text-success me-2"></i>Stock In (Without Purchase)</h3>
            <div class="si-sub">Raw materials aur products ka stock seedha restaurant ke shop stock me add karein — purchase ya warehouse ki zaroorat nahi.</div>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('stock_in.history') }}" class="btn btn-outline-primary" style="border-radius:10px; font-weight:600;">
                <i class="fas fa-history me-1"></i> Stock Movement History
            </a>
            <a href="{{ route('product') }}" class="btn btn-outline-secondary" style="border-radius:10px; font-weight:600;">
                <i class="fas fa-arrow-left me-1"></i> Products / Menu
            </a>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success mb-3" style="border-radius:12px;">
            <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
        </div>
    @endif

    @if (isset($errors) && $errors->any())
        <div class="alert alert-danger mb-3" style="border-radius:12px;">
            <strong>Please fix the following:</strong>
            <ul class="mb-0 mt-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="si-grid">
        <div class="si-card">
            <div class="si-card-header">
                <span><i class="fas fa-plus-circle text-primary me-2"></i>New Stock In Entry</span>
                <span class="text-muted small fw-normal">Shop Stock Only</span>
            </div>
            <div class="si-card-body">
                <form action="{{ route('stock_in.store') }}" method="POST" id="stockInForm">
                    @csrf

                    <div class="si-top-grid">
                        <div>
                            <label class="si-label" for="reason">Reason <span class="text-danger">*</span></label>
                            <select name="reason" id="reason" class="si-input" required>
                                @foreach ($reasons as $value => $label)
                                    <option value="{{ $value }}" {{ old('reason', 'direct_stock_in') === $value ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="si-label" for="note">Note / Reference (Optional)</label>
                            <input type="text" name="note" id="note" class="si-input" maxlength="255"
                                value="{{ old('note') }}" placeholder="e.g. Supplier delivery, opening stock count...">
                        </div>
                        <div>
                            <label class="si-label" for="supplier_id">Supplier / Vendor (Optional)</label>
                            <select name="supplier_id" id="supplier_id" class="si-input">
                                <option value="">-- No Supplier --</option>
                                @foreach ($vendors as $vendor)
                                    <option value="{{ $vendor->id }}" {{ (string) old('supplier_id') === (string) $vendor->id ? 'selected' : '' }}>
                                        {{ $vendor->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="si-label" for="bill_no">Supplier Bill No (Optional)</label>
                            <input type="text" name="bill_no" id="bill_no" class="si-input" maxlength="100"
                                value="{{ old('bill_no') }}" placeholder="e.g. INV-1234">
                        </div>
                        <div>
                            <label class="si-label" for="expiry_date">Expiry Date (Optional)</label>
                            <input type="date" name="expiry_date" id="expiry_date" class="si-input"
                                value="{{ old('expiry_date') }}">
                        </div>
                    </div>

                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <label class="si-label mb-0">Items <span class="text-danger">*</span></label>
                        <button type="button" class="si-add-btn" id="btnAddStockRow">
                            <i class="fas fa-plus me-1"></i> Add Another Item
                        </button>
                    </div>

                    <div class="si-rows" id="siRows">
                        @foreach ($oldItems as $index => $row)
                            @include('admin_panel.stock._row', ['index' => $index, 'row' => $row])
                        @endforeach
                    </div>

                    <div class="si-actions">
                        <a href="{{ route('stock_in.index') }}" class="btn btn-outline-secondary" style="border-radius:10px; font-weight:600; padding:10px 20px;">
                            Reset
                        </a>
                        @canany(['products.create', 'products.edit'])
                            <button type="submit" class="btn btn-si-primary">
                                <i class="fas fa-check me-1"></i> Save Stock In
                            </button>
                        @endcanany
                    </div>
                </form>
            </div>
        </div>

        <div>
            <div class="si-card mb-3">
                <div class="si-card-header">
                    <span><i class="fas fa-info-circle text-info me-2"></i>How It Works</span>
                </div>
                <div class="si-card-body">
                    <div class="si-info-box mb-3">
                        Stock In karne par quantity seedha <strong>shop_stocks</strong> me add hoti hai aur
                        <strong>stock_movements</strong> me <code>location_type = shop</code> ke sath entry banti hai.
                        Warehouse stock bilkul touch nahi hota.
                    </div>
                    <ul class="mb-0 ps-3" style="font-size:0.79rem; color:#475569; line-height:1.7;">
                        <li><strong>Opening Stock:</strong> Pehli baar stock count add karte waqt.</li>
                        <li><strong>Direct Stock In:</strong> Naya maal / raw material receive hone par.</li>
                        <li>Ek hi form me multiple products add kar sakte hain.</li>
                        <li>Har entry ka record Stock Movement History me milega.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<template id="stockInRowTemplate">
    @include('admin_panel.stock._row', ['index' => '__INDEX__', 'row' => []])
</template>

@endsection

@section('js')
<script>
    (function () {
        var rowsContainer = document.getElementById('siRows');
        var template = document.getElementById('stockInRowTemplate');
        var addBtn = document.getElementById('btnAddStockRow');
        if (!rowsContainer || !template || !addBtn) return;

        var nextIndex = {{ count($oldItems) }};

        function updatePreview(row) {
            var unitSel = row.querySelector('.js-unit-select');
            var qtyEl = row.querySelector('.js-qty');
            var previewEl = row.querySelector('.js-conv-preview');
            var select = row.querySelector('.si-product-select');
            if (!unitSel || !qtyEl || !previewEl || !select) return;

            var pOpt = select.options[select.selectedIndex];
            var uOpt = unitSel.options[unitSel.selectedIndex];
            var baseUnit = (pOpt && pOpt.dataset.baseUnit) ? pOpt.dataset.baseUnit : 'pcs';
            var factor = uOpt ? parseFloat(uOpt.dataset.factor || '1') : 1;
            var qty = parseFloat(qtyEl.value || '0');

            if (pOpt && pOpt.value && uOpt && uOpt.value && uOpt.value.toLowerCase() !== baseUnit.toLowerCase() && qty > 0 && !isNaN(factor)) {
                var baseQty = Math.round(qty * factor * 1000) / 1000;
                previewEl.textContent = '= ' + baseQty.toLocaleString(undefined, { maximumFractionDigits: 3 }) + ' ' + baseUnit;
            } else {
                previewEl.textContent = '';
            }
        }

        function syncRow(row) {
            var select = row.querySelector('.si-product-select');
            var stockEl = row.querySelector('.js-current-stock');
            var unitEl = row.querySelector('.js-current-unit');
            var unitSel = row.querySelector('.js-unit-select');
            if (!select || !stockEl || !unitEl) return;

            var option = select.options[select.selectedIndex];
            if (option && option.value) {
                var stock = parseFloat(option.dataset.stock || '0');
                if (isNaN(stock)) stock = 0;
                var baseUnit = option.dataset.baseUnit || option.dataset.unit || 'pcs';
                stockEl.textContent = stock.toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 3 });
                unitEl.textContent = baseUnit;

                if (unitSel) {
                    var units = [];
                    try { units = JSON.parse(option.dataset.units || '[]'); } catch (e) { units = []; }
                    if (!Array.isArray(units) || !units.length) {
                        units = [{ label: baseUnit, factor: 1, is_base: true }];
                    }
                    var prevVal = unitSel.dataset.selected || unitSel.value || baseUnit;
                    unitSel.innerHTML = '';
                    units.forEach(function (u) {
                        var opt = document.createElement('option');
                        opt.value = u.label;
                        opt.textContent = u.is_base ? u.label + ' (Base)' : u.label;
                        opt.dataset.factor = String(u.factor || 1);
                        if (prevVal && prevVal.toLowerCase() === String(u.label).toLowerCase()) {
                            opt.selected = true;
                        }
                        unitSel.appendChild(opt);
                    });
                    unitSel.dataset.selected = '';
                }
            } else {
                stockEl.textContent = '0';
                unitEl.textContent = 'pcs';
                if (unitSel) {
                    unitSel.innerHTML = '<option value="">pcs</option>';
                }
            }
            updatePreview(row);
        }

        function initProductSearch(select) {
            if (!select || !window.jQuery || !jQuery.fn.select2) return;
            var $sel = jQuery(select);
            if ($sel.hasClass('select2-hidden-accessible')) {
                $sel.select2('destroy');
            }
            $sel.select2({
                placeholder: 'Select product / raw material',
                allowClear: true,
                width: '100%'
            }).off('select2:select select2:clear').on('select2:select select2:clear', function () {
                this.dispatchEvent(new Event('change', { bubbles: true }));
            });
        }

        function bindRow(row) {
            var select = row.querySelector('.si-product-select');
            var removeBtn = row.querySelector('.js-remove-row');
            var qtyEl = row.querySelector('.js-qty');
            var unitSel = row.querySelector('.js-unit-select');

            if (select) {
                select.addEventListener('change', function () {
                    if (unitSel) unitSel.dataset.selected = '';
                    syncRow(row);
                });
                initProductSearch(select);
            }
            if (qtyEl) qtyEl.addEventListener('input', function () { updatePreview(row); });
            if (unitSel) unitSel.addEventListener('change', function () { updatePreview(row); });

            if (removeBtn) {
                removeBtn.addEventListener('click', function () {
                    var allRows = rowsContainer.querySelectorAll('.si-row');
                    if (allRows.length > 1) {
                        row.remove();
                    } else {
                        if (select) {
                            select.value = '';
                            if (window.jQuery && jQuery.fn.select2) {
                                jQuery(select).val('').trigger('change');
                            }
                        }
                        if (qtyEl) qtyEl.value = '';
                        if (unitSel) unitSel.dataset.selected = '';
                        syncRow(row);
                    }
                });
            }

            syncRow(row);
        }

        rowsContainer.querySelectorAll('.si-row').forEach(bindRow);

        addBtn.addEventListener('click', function () {
            var html = template.innerHTML.replace(/__INDEX__/g, String(nextIndex));
            nextIndex++;

            var wrapper = document.createElement('div');
            wrapper.innerHTML = html.trim();
            var newRow = wrapper.firstElementChild;
            if (!newRow) return;

            rowsContainer.appendChild(newRow);
            bindRow(newRow);
            var select = newRow.querySelector('.si-product-select');
            if (select) select.focus();
        });
    })();
</script>
@endsection
