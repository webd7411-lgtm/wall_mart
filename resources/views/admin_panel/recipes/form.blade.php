@extends('admin_panel.layout.app')
@section('content')

<style>
    .rcf-page {
        font-family: 'Inter', system-ui, -apple-system, sans-serif;
        color: #1e293b;
        padding-bottom: 40px;
    }
    .rcf-header {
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
    .rcf-title { font-weight: 800; font-size: 1.3rem; color: #0f172a; margin: 0; letter-spacing: -0.02em; }
    .rcf-sub { font-size: 0.82rem; color: #64748b; margin-top: 2px; }
    .rcf-grid { display: grid; grid-template-columns: minmax(0, 1fr) 310px; gap: 18px; align-items: start; }
    @media (max-width: 992px) { .rcf-grid { grid-template-columns: 1fr; } }
    .rcf-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        box-shadow: 0 4px 20px rgba(15,23,42,0.03);
        overflow: hidden;
        margin-bottom: 18px;
    }
    .rcf-card-header {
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
    .rcf-card-body { padding: 20px; }
    .rcf-label {
        display: block;
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #64748b;
        margin-bottom: 5px;
    }
    .rcf-input {
        width: 100%;
        border: 1.5px solid #cbd5e1;
        border-radius: 10px;
        padding: 9px 11px;
        font-size: 0.86rem;
        color: #0f172a;
        background: #fff;
        outline: none;
    }
    .rcf-input:focus { border-color: #6366f1; box-shadow: 0 0 0 3px rgba(99,102,241,0.12); }
    .rcf-product-summary {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: center;
        padding: 14px;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        background: #f8fafc;
        margin-bottom: 18px;
    }
    .rcf-product-name { font-weight: 800; color: #0f172a; font-size: 1rem; }
    .rcf-chip {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 9px;
        border-radius: 999px;
        background: #eef2ff;
        color: #4338ca;
        font-size: 0.7rem;
        font-weight: 700;
    }
    .rcf-rows { display: flex; flex-direction: column; gap: 10px; }
    .rc-row {
        display: grid;
        grid-template-columns: minmax(0, 1.7fr) minmax(130px, 1.1fr) minmax(82px, 0.7fr) minmax(82px, 0.65fr) minmax(76px, 0.6fr) 40px;
        gap: 8px;
        align-items: start;
        padding: 10px;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        background: #f8fafc;
    }
    .rc-row.has-variants {
        grid-template-columns: minmax(0, 1.5fr) minmax(105px, 0.9fr) minmax(125px, 1fr) minmax(76px, 0.65fr) minmax(76px, 0.6fr) minmax(72px, 0.55fr) 38px;
    }
    @media (max-width: 992px) {
        .rc-row, .rc-row.has-variants { grid-template-columns: 1fr 1fr; }
        .rc-material { grid-column: 1 / -1; }
    }
    .rc-label {
        display: block;
        font-size: 0.68rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #64748b;
        margin-bottom: 5px;
    }
    .rc-input {
        width: 100%;
        border: 1.5px solid #cbd5e1;
        border-radius: 10px;
        padding: 9px 11px;
        font-size: 0.85rem;
        color: #0f172a;
        background: #fff;
        outline: none;
    }
    .rc-stock-readonly, .rc-unit-readonly {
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
    }
    .rc-unit-readonly { font-weight: 600; color: #64748b; justify-content: center; }
    .rc-remove button { height: 38px; width: 38px; display: grid; place-items: center; border-radius: 9px; }
    .rcf-add-btn {
        border: 1.5px dashed #818cf8;
        color: #4f46e5;
        background: #eef2ff;
        border-radius: 10px;
        padding: 8px 14px;
        font-weight: 700;
        font-size: 0.8rem;
    }
    .rcf-add-btn:hover { background: #e0e7ff; color: #3730a3; }
    .rcf-actions {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        margin-top: 18px;
        flex-wrap: wrap;
    }
    .btn-rcf-primary {
        background: linear-gradient(135deg, #4f46e5 0%, #3730a3 100%);
        color: #fff !important;
        border: none;
        border-radius: 10px;
        padding: 10px 22px;
        font-weight: 700;
        font-size: 0.88rem;
        box-shadow: 0 4px 12px rgba(79, 70, 229, 0.22);
    }
    .rcf-info-box {
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        border-radius: 12px;
        padding: 12px 14px;
        font-size: 0.78rem;
        color: #1e40af;
        line-height: 1.45;
    }
    .rcf-stock-item {
        display: flex;
        justify-content: space-between;
        gap: 8px;
        padding: 8px 0;
        border-bottom: 1px dashed #e2e8f0;
        font-size: 0.78rem;
    }
    .rcf-stock-item:last-child { border-bottom: none; padding-bottom: 0; }
</style>

<div class="rcf-page container-fluid px-3 px-md-4 pt-3">

    <div class="rcf-header">
        <div>
            <h3 class="rcf-title">
                <i class="fas fa-blender text-warning me-2"></i>
                {{ $recipe ? 'Edit Recipe' : 'Assign Recipe' }}
            </h3>
            <div class="rcf-sub">Single-level recipe: menu item ke liye raw materials aur per-sale quantity define karein.</div>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('recipes.index') }}" class="btn btn-outline-secondary" style="border-radius:10px; font-weight:600;">
                <i class="fas fa-arrow-left me-1"></i> Recipes List
            </a>
            <a href="{{ route('product') }}" class="btn btn-outline-primary" style="border-radius:10px; font-weight:600;">
                <i class="fas fa-utensils me-1"></i> Products / Menu
            </a>
        </div>
    </div>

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

    @if ($recipeProducts->isEmpty())
        <div class="alert alert-warning mb-3" style="border-radius:12px;">
            <i class="fas fa-exclamation-triangle me-2"></i>
            Abhi koi <strong>Menu Item - Recipe Based</strong> product nahi hai. Pehle product form me ye product type select karke menu item banayein.
            <div class="mt-2">
                <a href="{{ route('store') }}" class="btn btn-primary btn-sm" style="border-radius:8px;">Add Recipe-Based Menu Item</a>
            </div>
        </div>
    @else
        <div class="rcf-card">
            <div class="rcf-card-header">
                <span><i class="fas fa-utensils text-success me-2"></i>Select Menu Product</span>
            </div>
            <div class="rcf-card-body">
                <form method="GET" action="{{ route('recipes.create') }}" class="d-flex flex-column flex-md-row gap-2 align-items-md-end">
                    <div style="flex:1;">
                        <label class="rcf-label" for="select_recipe_product">Menu Item (Recipe / Packaging)</label>
                        <select name="product_id" id="select_recipe_product" class="rcf-input" required>
                            <option value="">Select menu item...</option>
                            @foreach ($recipeProducts as $rp)
                                <option value="{{ $rp->id }}" {{ $selectedProduct && $selectedProduct->id == $rp->id ? 'selected' : '' }}>
                                    {{ $rp->item_name }}{{ $rp->department ? ' - ' . $rp->department->name : '' }} [{{ $rp->product_type === \App\Models\Product::TYPE_MENU_RECIPE ? 'Recipe' : 'Direct' }}]{{ $rp->recipe ? ' (Assigned)' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary" style="border-radius:10px; font-weight:700; padding:9px 20px; background:linear-gradient(135deg,#4f46e5 0%,#3730a3 100%); border:none;">
                        <i class="fas fa-arrow-right me-1"></i> Continue
                    </button>
                </form>
            </div>
        </div>
    @endif

    @if ($selectedProduct)
        @php
            $formAction = $recipe ? route('recipes.update', $recipe->id) : route('recipes.store');
            $isActive = old('is_active', $recipe->is_active ?? 1);
        @endphp

        <div class="rcf-grid">
            <div class="rcf-card mb-0">
                <div class="rcf-card-header">
                    <span><i class="fas fa-flask text-primary me-2"></i>Recipe Components</span>
                    <span class="text-muted small fw-normal">Per 1 sale</span>
                </div>
                <div class="rcf-card-body">
                    <form action="{{ $formAction }}" method="POST" id="recipeForm">
                        @csrf
                        @if ($recipe)
                            @method('PUT')
                        @endif
                        <input type="hidden" name="product_id" value="{{ $selectedProduct->id }}">

                        <div class="rcf-product-summary">
                            <div class="rcf-product-name">{{ $selectedProduct->item_name }}</div>
                            <span class="rcf-chip"><i class="fas fa-sitemap"></i> {{ optional($selectedProduct->department)->name ?? 'No Department' }}</span>
                            <span class="rcf-chip" style="background:#ecfdf5; color:#059669;">
                                <i class="fas fa-tag"></i> Rs. {{ number_format((float) ($selectedProduct->sale_price_per_piece ?: $selectedProduct->sale_price_per_box), 2) }}
                            </span>
                            @if ($selectedProduct->category_relation)
                                <span class="rcf-chip" style="background:#eff6ff; color:#2563eb;"><i class="fas fa-list"></i> {{ $selectedProduct->category_relation->name }}</span>
                            @endif
                        </div>

                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <label class="rcf-label mb-0">Raw Materials / Ingredients <span class="text-danger">*</span></label>
                            <button type="button" class="rcf-add-btn" id="btnAddRecipeRow">
                                <i class="fas fa-plus me-1"></i> Add Raw Material
                            </button>
                        </div>

                        <div class="rcf-rows" id="recipeRows">
                            @foreach ($oldItems as $index => $row)
                                @include('admin_panel.recipes._row', ['index' => $index, 'row' => $row])
                            @endforeach
                        </div>

                        <div class="mt-3">
                            <label class="rcf-label" for="recipeNotes">Recipe Notes (Optional)</label>
                            <textarea name="notes" id="recipeNotes" rows="2" class="rcf-input" maxlength="2000"
                                placeholder="e.g. Standard portion, 100ml milk per cup">{{ old('notes', $recipe->notes ?? '') }}</textarea>
                        </div>

                        <div class="form-check mt-3">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" id="recipeActive" class="form-check-input"
                                {{ (string) $isActive === '1' ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold small" for="recipeActive">Active recipe (sale par deduction hogi)</label>
                        </div>

                        <div class="rcf-actions">
                            <a href="{{ route('recipes.index') }}" class="btn btn-outline-secondary" style="border-radius:10px; font-weight:600; padding:10px 20px;">Cancel</a>
                            @canany(['products.create', 'products.edit'])
                                <button type="submit" class="btn btn-rcf-primary">
                                    <i class="fas fa-check me-1"></i> {{ $recipe ? 'Update Recipe' : 'Save Recipe' }}
                                </button>
                            @endcanany
                        </div>
                    </form>
                </div>
            </div>

            <div>
                <div class="rcf-card">
                    <div class="rcf-card-header">
                        <span><i class="fas fa-info-circle text-info me-2"></i>Recipe Guide</span>
                    </div>
                    <div class="rcf-card-body">
                        <div class="rcf-info-box mb-3">
                            Example: Coffee banane ke liye Cup × 1, Milk × 100ml, Powder × 10gm add karein.
                            Sale hone par yahi quantities shop stock se minus hongi (Step 6 me wire hoga).
                        </div>
                        <ul class="mb-0 ps-3" style="font-size:0.78rem; color:#475569; line-height:1.7;">
                            <li>Sirf raw materials select ho sakte hain.</li>
                            <li>Single-level recipe hai — koi nested/manufacturing nahi.</li>
                            <li>Har component ka current shop stock yahan dikh raha hai.</li>
                            <li>Same raw material multiple rows me ho to quantity merge ho jati hai.</li>
                        </ul>
                    </div>
                </div>

                <div class="rcf-card">
                    <div class="rcf-card-header">
                        <span><i class="fas fa-cubes text-success me-2"></i>Raw Material Shop Stock</span>
                    </div>
                    <div class="rcf-card-body" style="max-height:340px; overflow-y:auto;">
                        @forelse ($rawMaterials as $material)
                            <div class="rcf-stock-item">
                                <div>
                                    <div class="fw-bold text-dark">{{ $material->item_name }}</div>
                                    <div class="text-muted" style="font-size:0.68rem;">{{ $material->unit_label ?: 'unit' }}</div>
                                </div>
                                <div class="fw-bold" style="color: {{ (float) ($material->shop_stock_quantity ?? 0) < 0 ? '#dc2626' : '#059669' }};">
                                    {{ number_format((float) ($material->shop_stock_quantity ?? 0), 3) }}
                                </div>
                            </div>
                        @empty
                            <div class="text-muted small text-center py-3">
                                Koi raw material nahi. <a href="{{ route('store') }}">Add Raw Material</a>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

<template id="recipeRowTemplate">
    @include('admin_panel.recipes._row', ['index' => '__INDEX__', 'row' => []])
</template>

@endsection

@section('js')
<script>
    (function () {
        var rowsContainer = document.getElementById('recipeRows');
        var template = document.getElementById('recipeRowTemplate');
        var addBtn = document.getElementById('btnAddRecipeRow');
        if (!rowsContainer || !template || !addBtn) return;

        var nextIndex = {{ $selectedProduct ? count($oldItems) : 0 }};

        function updateRecipePreview(row) {
            var select = row.querySelector('.js-raw-material-select');
            var unitSel = row.querySelector('.js-unit-select');
            var qtyEl = row.querySelector('.js-qty');
            var previewEl = row.querySelector('.js-conv-preview');
            if (!select || !unitSel || !qtyEl || !previewEl) return;

            var pOpt = select.options[select.selectedIndex];
            var uOpt = unitSel.options[unitSel.selectedIndex];
            var baseUnit = (pOpt && pOpt.dataset.baseUnit) ? pOpt.dataset.baseUnit : 'pcs';
            var factor = uOpt ? parseFloat(uOpt.dataset.factor || '1') : 1;
            var qty = parseFloat(qtyEl.value || '0');

            if (pOpt && pOpt.value && uOpt && uOpt.value && uOpt.value.toLowerCase() !== baseUnit.toLowerCase() && qty > 0 && !isNaN(factor)) {
                var baseQty = Math.round(qty * factor * 10000) / 10000;
                previewEl.textContent = '= ' + baseQty.toLocaleString(undefined, { maximumFractionDigits: 4 }) + ' ' + baseUnit;
            } else {
                previewEl.textContent = '';
            }
        }

        function syncRow(row) {
            var select = row.querySelector('.js-raw-material-select');
            var stockEl = row.querySelector('.js-current-stock');
            var unitSel = row.querySelector('.js-unit-select');
            if (!select || !stockEl || !unitSel) return;

            var option = select.options[select.selectedIndex];
            if (option && option.value) {
                var stock = parseFloat(option.dataset.stock || '0');
                if (isNaN(stock)) stock = 0;
                var baseUnit = option.dataset.baseUnit || option.dataset.unit || 'pcs';
                stockEl.textContent = stock.toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 3 }) + ' ' + baseUnit;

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
            } else {
                stockEl.textContent = '0';
                unitSel.innerHTML = '<option value="">pcs</option>';
            }
            updateRecipePreview(row);
        }

        function bindRow(row) {
            var select = row.querySelector('.js-raw-material-select');
            var removeBtn = row.querySelector('.js-remove-row');
            var qtyEl = row.querySelector('.js-qty');
            var unitSel = row.querySelector('.js-unit-select');

            if (select) {
                select.addEventListener('change', function () {
                    if (unitSel) unitSel.dataset.selected = '';
                    syncRow(row);
                });
            }
            if (qtyEl) qtyEl.addEventListener('input', function () { updateRecipePreview(row); });
            if (unitSel) unitSel.addEventListener('change', function () { updateRecipePreview(row); });

            if (removeBtn) {
                removeBtn.addEventListener('click', function () {
                    var allRows = rowsContainer.querySelectorAll('.rc-row');
                    if (allRows.length > 1) {
                        row.remove();
                    } else {
                        if (select) select.value = '';
                        if (qtyEl) qtyEl.value = '';
                        if (unitSel) unitSel.dataset.selected = '';
                        syncRow(row);
                    }
                });
            }

            syncRow(row);
        }

        rowsContainer.querySelectorAll('.rc-row').forEach(bindRow);

        addBtn.addEventListener('click', function () {
            var html = template.innerHTML.replace(/__INDEX__/g, String(nextIndex));
            nextIndex++;

            var wrapper = document.createElement('div');
            wrapper.innerHTML = html.trim();
            var newRow = wrapper.firstElementChild;
            if (!newRow) return;

            rowsContainer.appendChild(newRow);
            bindRow(newRow);
            var select = newRow.querySelector('.js-raw-material-select');
            if (select) select.focus();
        });
    })();
</script>
@endsection
