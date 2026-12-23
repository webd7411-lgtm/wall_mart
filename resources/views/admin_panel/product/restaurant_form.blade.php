@extends('admin_panel.layout.app')
@section('content')

@php
    $isEdit = isset($product) && $product;
    $formAction = $isEdit ? route('product.update', $product->id) : route('store-product');
    $selectedType = old('product_type', $product->product_type ?? \App\Models\Product::TYPE_MENU_DIRECT);
    $selectedDept = old('department_id', $product->department_id ?? '');
    $selectedCategory = old('category_id', $product->category_id ?? '');
    $selectedUnit = old('unit_label', $product->unit_label ?? '');
    $selectedSubUnit = old('sub_unit_label', $product->sub_unit_label ?? '');
    $subUnitConversion = old('sub_unit_conversion', $product->sub_unit_conversion ?? '');
    $hasSubUnit = (bool) old('enable_sub_unit', (! empty($selectedSubUnit) || ! empty($subUnitConversion)) ? 1 : 0);
    $salePrice = old('sale_price', $product->sale_price_per_piece ?? 0);
    $purchasePrice = old('purchase_price', $product->purchase_price_per_piece ?? 0);
    $alertQty = old('alert_quantity', $product->alert_quantity ?? '');
    $isActive = old('is_active', $product->is_active ?? 1);

    $existingVariants = old('variants');
    if (! is_array($existingVariants)) {
        $existingVariants = [];
        if ($isEdit) {
            $dbVariants = $product->activeVariants()->get();
            if ($dbVariants->count() > 0) {
                foreach ($dbVariants as $dv) {
                    $existingVariants[] = [
                        'size'           => $dv->name,
                        'sale_price'     => $dv->sale_price,
                        'purchase_price' => $dv->purchase_price,
                        'multiplier'     => $dv->multiplier ?: 1,
                    ];
                }
            } elseif (! empty($product->color)) {
                $parsed = is_string($product->color) ? json_decode($product->color, true) : $product->color;
                if (is_string($parsed)) {
                    $parsed = json_decode($parsed, true);
                }
                if (is_array($parsed)) {
                    foreach ($parsed as $v) {
                        if (is_array($v) && (! empty($v['size']) || ! empty($v['name']))) {
                            $existingVariants[] = [
                                'size'           => $v['size'] ?? $v['name'] ?? '',
                                'sale_price'     => $v['sale_price'] ?? ($v['price'] ?? 0),
                                'purchase_price' => $v['purchase_price'] ?? ($product->purchase_price_per_piece ?? 0),
                                'multiplier'     => $v['multiplier'] ?? 1,
                            ];
                        }
                    }
                }
            }
        }
    }
@endphp

<style>
    .rp-form-page {
        font-family: 'Inter', system-ui, -apple-system, sans-serif;
        color: #1e293b;
        padding-bottom: 40px;
    }
    .rp-form-header {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 18px 22px;
        margin-bottom: 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        flex-wrap: wrap;
    }
    .rp-form-title { font-weight: 800; font-size: 1.3rem; color: #0f172a; margin: 0; letter-spacing: -0.02em; }
    .rp-form-sub { font-size: 0.82rem; color: #64748b; margin-top: 2px; }
    .rp-grid { display: grid; grid-template-columns: minmax(0, 1fr) 290px; gap: 14px; align-items: start; }
    @media (max-width: 992px) { .rp-grid { grid-template-columns: 1fr; } }
    .rp-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 2px 12px rgba(15, 23, 42, 0.03);
        overflow: hidden;
    }
    .rp-card-header {
        padding: 11px 16px;
        border-bottom: 1px solid #e2e8f0;
        font-weight: 700;
        font-size: 0.88rem;
        color: #0f172a;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .rp-card-body { padding: 14px 16px; }
    .rp-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
    .rp-row-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 12px; }
    .rp-row-name { display: grid; grid-template-columns: minmax(0, 1fr) 190px; gap: 12px; }
    @media (max-width: 768px) {
        .rp-row-3, .rp-row-name { grid-template-columns: 1fr; }
    }
    @media (max-width: 576px) { .rp-row { grid-template-columns: 1fr; } }
    .rp-field { margin-bottom: 10px; }
    .rp-label {
        display: block;
        font-size: 0.69rem;
        font-weight: 700;
        letter-spacing: 0.03em;
        text-transform: uppercase;
        color: #64748b;
        margin-bottom: 4px;
    }
    .rp-input {
        width: 100%;
        border: 1.5px solid #cbd5e1;
        border-radius: 8px;
        padding: 7px 10px;
        font-size: 0.84rem;
        color: #0f172a;
        background: #fff;
        outline: none;
        transition: border-color 0.15s, box-shadow 0.15s;
    }
    .rp-input:focus { border-color: #6366f1; box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.12); }
    .rp-help { font-size: 0.7rem; color: #64748b; margin-top: 3px; line-height: 1.3; }
    .rp-type-option {
        display: flex;
        gap: 10px;
        padding: 10px 12px;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        margin-bottom: 8px;
        background: #f8fafc;
        font-size: 0.78rem;
        color: #475569;
        line-height: 1.4;
    }
    .rp-type-option i { margin-top: 2px; }
    .rp-actions {
        display: flex;
        gap: 10px;
        justify-content: flex-end;
        margin-top: 8px;
        flex-wrap: wrap;
    }
    .btn-rp-primary {
        background: linear-gradient(135deg, #4f46e5 0%, #3730a3 100%);
        color: #fff !important;
        border: none;
        border-radius: 10px;
        padding: 10px 22px;
        font-weight: 700;
        font-size: 0.88rem;
        box-shadow: 0 4px 12px rgba(79, 70, 229, 0.22);
    }
    .rp-stock-box {
        background: #f8fafc;
        border: 1px dashed #cbd5e1;
        border-radius: 12px;
        padding: 14px;
    }
    .rp-stock-value { font-size: 1.35rem; font-weight: 800; color: #0f172a; }
</style>

<div class="rp-form-page container-fluid px-3 px-md-4 pt-3">

    <div class="rp-form-header">
        <div>
            <h3 class="rp-form-title">
                <i class="fas fa-utensils text-success me-2"></i>
                {{ $isEdit ? 'Edit Product / Raw Material' : 'Add Product / Raw Material' }}
            </h3>
            <div class="rp-form-sub">Restaurant-simplified form: department, type, price aur stock unit set karein.</div>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('departments.index') }}" class="btn btn-outline-primary" style="border-radius:10px; font-weight:600;">
                <i class="fas fa-sitemap me-1"></i> Departments
            </a>
            <a href="{{ route('product') }}" class="btn btn-outline-secondary" style="border-radius:10px; font-weight:600;">
                <i class="fas fa-arrow-left me-1"></i> Back to Products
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

    @if ($departments->isEmpty())
        <div class="alert alert-warning mb-3" style="border-radius:12px;">
            <i class="fas fa-exclamation-triangle me-2"></i>
            Pehle ek department banayein, phir product add karein.
            <a href="{{ route('departments.index') }}" class="alert-link ms-1">Go to Product Departments</a>
        </div>
    @endif

    <div class="rp-grid">
        <div class="rp-card">
            <div class="rp-card-header">
                <i class="fas fa-box-open text-primary"></i> Product Details
            </div>
            <div class="rp-card-body">
                <form action="{{ $formAction }}" method="POST" enctype="multipart/form-data" id="restaurantProductForm">
                    @csrf
                    @if ($isEdit)
                        @method('PUT')
                    @endif

                    <div class="rp-row-name">
                        <div class="rp-field">
                            <label class="rp-label" for="product_name">Product / Item Name <span class="text-danger">*</span></label>
                            <input type="text" name="product_name" id="product_name" class="rp-input"
                                value="{{ old('product_name', $product->item_name ?? '') }}"
                                placeholder="e.g. Chicken Biryani, Milk, Coffee Cup" required maxlength="255">
                        </div>

                        <div class="rp-field">
                            <label class="rp-label" for="sort_order">POS Display Order</label>
                            <input type="number" name="sort_order" id="sort_order" class="rp-input"
                                value="{{ old('sort_order', $product->sort_order ?? '') }}"
                                placeholder="Auto (optional)" min="0" max="9999">
                        </div>
                    </div>

                    <div class="rp-row-3">
                        <div class="rp-field">
                            <label class="rp-label" for="department_id">Product Department <span class="text-danger">*</span></label>
                            <select name="department_id" id="department_id" class="rp-input" required>
                                <option value="">Select Department</option>
                                @foreach ($departments as $department)
                                    <option value="{{ $department->id }}" {{ (string) $selectedDept === (string) $department->id ? 'selected' : '' }}>
                                        {{ $department->name }}{{ $department->is_active ? '' : ' (Inactive)' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="rp-field">
                            <label class="rp-label" for="product_type">Product Type <span class="text-danger">*</span></label>
                            <select name="product_type" id="product_type" class="rp-input" required>
                                @foreach ($productTypes as $value => $label)
                                    <option value="{{ $value }}" {{ $selectedType === $value ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="rp-field">
                            <label class="rp-label" for="category_id">Food Category (Optional)</label>
                            <select name="category_id" id="category_id" class="rp-input">
                                <option value="">No Category</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" {{ (string) $selectedCategory === (string) $category->id ? 'selected' : '' }}>
                                        {{ $category->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="rp-row-3">
                        <div class="rp-field">
                            <label class="rp-label" for="unit_label">Base Stock Unit (Optional)</label>
                            <input type="text" name="unit_label" id="unit_label" list="unitSuggestions" class="rp-input"
                                value="{{ $selectedUnit }}" placeholder="e.g. gm, ml, pcs, plate, kg" maxlength="50">
                            <datalist id="unitSuggestions">
                                <option value="gm">
                                <option value="kg">
                                <option value="ml">
                                <option value="L">
                                <option value="pcs">
                                <option value="plate">
                                <option value="bottle">
                                <option value="pack">
                                <option value="carton">
                                <option value="dozen">
                            </datalist>
                        </div>

                        <div class="rp-field">
                            <label class="rp-label" for="sale_price">Sale Price (Rs.)</label>
                            <input type="number" step="0.01" min="0" name="sale_price" id="sale_price" class="rp-input"
                                value="{{ $salePrice }}" placeholder="0.00">
                        </div>

                        <div class="rp-field">
                            <label class="rp-label" for="purchase_price">Cost / Purchase Rate (Rs.)</label>
                            <input type="number" step="0.01" min="0" name="purchase_price" id="purchase_price" class="rp-input"
                                value="{{ $purchasePrice }}" placeholder="0.00">
                        </div>
                    </div>

                    <div class="rp-field mb-2">
                        <label class="d-inline-flex align-items-center gap-2" style="cursor:pointer; font-size:0.8rem; font-weight:600; color:#334155;">
                            <input type="checkbox" name="enable_sub_unit" id="enable_sub_unit" value="1"
                                {{ $hasSubUnit ? 'checked' : '' }}
                                style="width:15px; height:15px; accent-color:#4f46e5;">
                            Enable Secondary / Bulk Unit (Unit Conversion)
                        </label>
                    </div>

                    <div class="rp-row" id="subUnitFields" style="{{ $hasSubUnit ? '' : 'display:none;' }}">
                        <div class="rp-field">
                            <label class="rp-label" for="sub_unit_label">Secondary / Bulk Unit (Optional)</label>
                            <input type="text" name="sub_unit_label" id="sub_unit_label" list="unitSuggestions" class="rp-input"
                                value="{{ $selectedSubUnit }}" placeholder="e.g. carton, pack, kg, bottle" maxlength="50">
                        </div>

                        <div class="rp-field">
                            <label class="rp-label" for="sub_unit_conversion">Conversion (1 Secondary = X Base)</label>
                            <input type="number" step="0.0001" min="0.0001" name="sub_unit_conversion" id="sub_unit_conversion" class="rp-input"
                                value="{{ $subUnitConversion }}" placeholder="e.g. 12 ya 1000">
                        </div>
                    </div>

                    <div class="rp-row">
                        <div class="rp-field">
                            <label class="rp-label" for="alert_quantity">Low Stock Alert Qty (Optional)</label>
                            <input type="number" step="0.001" min="0" name="alert_quantity" id="alert_quantity" class="rp-input"
                                value="{{ $alertQty }}" placeholder="e.g. 10">
                        </div>

                        <div class="rp-field">
                            <label class="rp-label" for="image">Product Image (Optional)</label>
                            <input type="file" name="image" id="image" class="rp-input" accept="image/*" style="padding:5px 8px;">
                            @if ($isEdit && $product->image)
                                <div class="d-flex align-items-center gap-2 mt-1">
                                    <img src="{{ asset('uploads/products/' . $product->image) }}" alt="{{ $product->item_name }}"
                                        style="width:36px; height:36px; object-fit:cover; border-radius:6px; border:1px solid #e2e8f0;">
                                    <label class="d-flex align-items-center gap-1 mb-0" style="font-size:0.74rem; color:#64748b;">
                                        <input type="checkbox" name="remove_image" value="1"> Remove current image
                                    </label>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="rp-field" id="variantsSection" style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:10px 12px;">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-2 flex-wrap">
                            <div>
                                <label class="rp-label mb-0">Variants / Sizes (Optional)</label>
                                <div class="rp-help mt-0">e.g. Half / Full ya Small / Medium / Large — POS par Options popup me show honge.</div>
                            </div>
                            <button type="button" id="btnAddVariantRow" class="btn btn-sm btn-outline-primary" style="border-radius:8px; font-weight:700;">
                                <i class="fas fa-plus me-1"></i> Add Variant
                            </button>
                        </div>
                        <div id="variantRows" class="d-flex flex-column gap-2">
                            @foreach ($existingVariants as $vi => $vr)
                                <div class="row g-2 align-items-end variant-row">
                                    <div class="col-12 col-sm-4">
                                        <label class="rp-label mb-1">Size / Option Name</label>
                                        <input type="text" name="variants[{{ $vi }}][size]" class="rp-input py-2" value="{{ $vr['size'] ?? '' }}" placeholder="e.g. Half, Full, Large" maxlength="60">
                                    </div>
                                    <div class="col-4 col-sm-3">
                                        <label class="rp-label mb-1">Sale Price (Rs.)</label>
                                        <input type="number" step="0.01" min="0" name="variants[{{ $vi }}][sale_price]" class="rp-input py-2" value="{{ $vr['sale_price'] ?? '' }}" placeholder="0.00">
                                    </div>
                                    <div class="col-4 col-sm-2">
                                        <label class="rp-label mb-1">Cost (Rs.)</label>
                                        <input type="number" step="0.01" min="0" name="variants[{{ $vi }}][purchase_price]" class="rp-input py-2" value="{{ $vr['purchase_price'] ?? '' }}" placeholder="0.00">
                                    </div>
                                    <div class="col-2 col-sm-2">
                                        <label class="rp-label mb-1">Recipe ×</label>
                                        <input type="number" step="any" min="0.01" name="variants[{{ $vi }}][multiplier]" class="rp-input py-2" value="{{ $vr['multiplier'] ?? 1 }}" placeholder="1">
                                    </div>
                                    <div class="col-2 col-sm-1">
                                        <button type="button" class="btn btn-outline-danger btn-sm w-100 js-remove-variant" style="height:36px; border-radius:8px;" title="Remove"><i class="fas fa-times"></i></button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <div class="rp-help mb-0 mt-2">
                            <strong>Recipe / Stock ×:</strong> Half = <code>0.5</code>, Regular/Full = <code>1</code>, Large/Double = <code>1.5</code> ya <code>2</code>. Sale par raw material / stock isi multiplier se deduct hoga.
                        </div>
                    </div>

                    @php
                        $existingFlavours = old('flavours');
                        if (! is_array($existingFlavours)) {
                            $existingFlavours = [];
                            if ($isEdit && \Illuminate\Support\Facades\Schema::hasTable('product_flavours')) {
                                $existingFlavours = \Illuminate\Support\Facades\DB::table('product_flavours')
                                    ->where('product_id', $product->id)
                                    ->orderBy('id')
                                    ->get(['name', 'extra_price'])
                                    ->map(fn ($f) => ['name' => $f->name, 'extra_price' => $f->extra_price])
                                    ->toArray();
                            }
                        }
                    @endphp
                    <div class="rp-field p-3 mb-3" id="flavoursSection" style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px;">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-2 flex-wrap">
                            <div>
                                <div class="rp-label mb-0">Flavours / Options (Optional)</div>
                                <div class="rp-help mb-0">e.g. Chicken Tikka, Fajita, Crown Crust — <strong>alag stock nahi banega</strong>, stock aur Sale Report size/product par combined rahega.</div>
                            </div>
                            <button type="button" id="btnAddFlavourRow" class="btn btn-sm btn-outline-success" style="border-radius:8px; font-weight:700;">
                                <i class="fas fa-plus me-1"></i> Add Flavour
                            </button>
                        </div>
                        <div id="flavourRows" class="d-flex flex-column gap-2">
                            @foreach ($existingFlavours as $fi => $fr)
                                <div class="row g-2 align-items-end flavour-row">
                                    <div class="col-12 col-sm-7">
                                        <label class="rp-label mb-1">Flavour Name</label>
                                        <input type="text" name="flavours[{{ $fi }}][name]" class="rp-input py-2" value="{{ $fr['name'] ?? '' }}" placeholder="e.g. Chicken Tikka, Fajita" maxlength="80">
                                    </div>
                                    <div class="col-9 col-sm-4">
                                        <label class="rp-label mb-1">Extra Price (Rs.)</label>
                                        <input type="number" step="0.01" min="0" name="flavours[{{ $fi }}][extra_price]" class="rp-input py-2" value="{{ $fr['extra_price'] ?? 0 }}" placeholder="0.00">
                                    </div>
                                    <div class="col-3 col-sm-1">
                                        <button type="button" class="btn btn-outline-danger btn-sm w-100 js-remove-flavour" style="height:38px; border-radius:9px;" title="Remove"><i class="fas fa-times"></i></button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="rp-field">
                        <div class="form-check">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" id="is_active" class="form-check-input"
                                {{ (string) $isActive === '1' ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold small" for="is_active">
                                Active (visible in POS / selectable in stock-in)
                            </label>
                        </div>
                    </div>

                    <div class="rp-actions">
                        <a href="{{ route('product') }}" class="btn btn-outline-secondary" style="border-radius:10px; font-weight:600; padding:10px 20px;">
                            Cancel
                        </a>
                        @canany(['products.create', 'products.edit'])
                            <button type="submit" class="btn btn-rp-primary">
                                <i class="fas fa-check me-1"></i>
                                {{ $isEdit ? 'Update Product' : 'Save Product' }}
                            </button>
                        @endcanany
                    </div>
                </form>
            </div>
        </div>

        <div>
            <div class="rp-card mb-3">
                <div class="rp-card-header">
                    <i class="fas fa-info-circle text-info"></i> Product Type Guide
                </div>
                <div class="rp-card-body">
                    <div class="rp-type-option">
                        <i class="fas fa-seedling text-success"></i>
                        <div>
                            <strong>Raw Material</strong><br>
                            Recipe ingredients (milk, cup, powder, chicken, etc.). POS menu me nahi dikhega.
                        </div>
                    </div>
                    <div class="rp-type-option">
                        <i class="fas fa-utensils text-primary"></i>
                        <div>
                            <strong>Menu Item - Direct Stock</strong><br>
                            Apna alag stock rakhta hai (e.g. bottled drink, packaged item).
                        </div>
                    </div>
                    <div class="rp-type-option mb-0">
                        <i class="fas fa-blender text-warning"></i>
                        <div>
                            <strong>Menu Item - Recipe Based</strong><br>
                            Sale hone par recipe ke raw materials deduct honge (recipe setup next steps me).
                        </div>
                    </div>
                </div>
            </div>

            <div class="rp-card">
                <div class="rp-card-header">
                    <i class="fas fa-cubes text-success"></i> Shop Stock
                </div>
                <div class="rp-card-body">
                    <div class="rp-stock-box">
                        <div class="rp-label mb-1">Current Shop Stock</div>
                        <div class="rp-stock-value">
                            {{ number_format((float) $shopStock, 3) }}
                            <span style="font-size:.78rem; font-weight:600; color:#64748b;">{{ $selectedUnit ?: 'unit' }}</span>
                        </div>
                        <div class="rp-help mb-0 mt-2">
                            Restaurant stock sirf shop stock use karta hai. Stock In page se opening stock / direct stock add karein.
                        </div>
                        <a href="{{ route('stock_in.index') }}" class="btn btn-outline-success btn-sm mt-2 w-100" style="border-radius:8px; font-weight:600;">
                            <i class="fas fa-boxes me-1"></i> Go to Stock In
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<template id="variantRowTpl">
    <div class="row g-2 align-items-end variant-row">
        <div class="col-12 col-sm-4">
            <label class="rp-label mb-1">Size / Option Name</label>
            <input type="text" name="variants[__VI__][size]" class="rp-input py-2" placeholder="e.g. Half, Full, Large" maxlength="60">
        </div>
        <div class="col-4 col-sm-3">
            <label class="rp-label mb-1">Sale Price (Rs.)</label>
            <input type="number" step="0.01" min="0" name="variants[__VI__][sale_price]" class="rp-input py-2" placeholder="0.00">
        </div>
        <div class="col-4 col-sm-2">
            <label class="rp-label mb-1">Cost (Rs.)</label>
            <input type="number" step="0.01" min="0" name="variants[__VI__][purchase_price]" class="rp-input py-2" placeholder="0.00">
        </div>
        <div class="col-2 col-sm-2">
            <label class="rp-label mb-1">Recipe ×</label>
            <input type="number" step="any" min="0.01" name="variants[__VI__][multiplier]" class="rp-input py-2" value="1" placeholder="1">
        </div>
        <div class="col-2 col-sm-1">
            <button type="button" class="btn btn-outline-danger btn-sm w-100 js-remove-variant" style="height:36px; border-radius:8px;" title="Remove"><i class="fas fa-times"></i></button>
        </div>
    </div>
</template>

<template id="flavourRowTpl">
    <div class="row g-2 align-items-end flavour-row">
        <div class="col-12 col-sm-7">
            <label class="rp-label mb-1">Flavour Name</label>
            <input type="text" name="flavours[__FI__][name]" class="rp-input py-2" placeholder="e.g. Chicken Tikka, Fajita" maxlength="80">
        </div>
        <div class="col-9 col-sm-4">
            <label class="rp-label mb-1">Extra Price (Rs.)</label>
            <input type="number" step="0.01" min="0" name="flavours[__FI__][extra_price]" class="rp-input py-2" value="0" placeholder="0.00">
        </div>
        <div class="col-3 col-sm-1">
            <button type="button" class="btn btn-outline-danger btn-sm w-100 js-remove-flavour" style="height:38px; border-radius:9px;" title="Remove"><i class="fas fa-times"></i></button>
        </div>
    </div>
</template>

<script>
(function () {
    var flavourContainer = document.getElementById('flavourRows');
    var flavourTpl = document.getElementById('flavourRowTpl');
    var addFlavourBtn = document.getElementById('btnAddFlavourRow');
    var flavoursSection = document.getElementById('flavoursSection');
    var nextFlavourIdx = {{ count($existingFlavours) }};

    if (flavourContainer) {
        flavourContainer.addEventListener('click', function (e) {
            var btn = e.target.closest('.js-remove-flavour');
            if (btn) btn.closest('.flavour-row')?.remove();
        });
    }
    if (addFlavourBtn && flavourContainer && flavourTpl) {
        addFlavourBtn.addEventListener('click', function () {
            var html = flavourTpl.innerHTML.replace(/__FI__/g, String(nextFlavourIdx++));
            var wrap = document.createElement('div');
            wrap.innerHTML = html.trim();
            var row = wrap.firstElementChild;
            if (row) {
                flavourContainer.appendChild(row);
                row.querySelector('input[type="text"]')?.focus();
            }
        });
    }
    var container = document.getElementById('variantRows');
    var tpl = document.getElementById('variantRowTpl');
    var addBtn = document.getElementById('btnAddVariantRow');
    var typeSel = document.getElementById('product_type');
    var section = document.getElementById('variantsSection');
    var subUnitToggle = document.getElementById('enable_sub_unit');
    var subUnitFields = document.getElementById('subUnitFields');
    var subUnitLabel = document.getElementById('sub_unit_label');
    var subUnitConv = document.getElementById('sub_unit_conversion');
    var productForm = document.getElementById('restaurantProductForm');

    function toggleSubUnitFields() {
        if (!subUnitToggle || !subUnitFields) return;
        subUnitFields.style.display = subUnitToggle.checked ? '' : 'none';
    }
    if (subUnitToggle) {
        subUnitToggle.addEventListener('change', toggleSubUnitFields);
        toggleSubUnitFields();
    }
    if (productForm && subUnitToggle) {
        productForm.addEventListener('submit', function () {
            if (!subUnitToggle.checked) {
                if (subUnitLabel) subUnitLabel.value = '';
                if (subUnitConv) subUnitConv.value = '';
            }
        });
    }

    var nextIdx = {{ count($existingVariants) }};

    function toggleVariantsSection() {
        if (!typeSel || !section) return;
        section.style.display = (typeSel.value === 'raw_material') ? 'none' : '';
    }
    if (typeSel) {
        typeSel.addEventListener('change', toggleVariantsSection);
        toggleVariantsSection();
    }

    if (container) {
        container.addEventListener('click', function (e) {
            var btn = e.target.closest('.js-remove-variant');
            if (btn) btn.closest('.variant-row')?.remove();
        });
    }

    if (addBtn && container && tpl) {
        addBtn.addEventListener('click', function () {
            var html = tpl.innerHTML.replace(/__VI__/g, String(nextIdx++));
            var wrap = document.createElement('div');
            wrap.innerHTML = html.trim();
            var row = wrap.firstElementChild;
            if (row) {
                container.appendChild(row);
                row.querySelector('input[type="text"]')?.focus();
            }
        });
    }
})();
</script>

@endsection
