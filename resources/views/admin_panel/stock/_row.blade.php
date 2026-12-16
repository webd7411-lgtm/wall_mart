@php
    $selectedProductId = (string) old("items.{$index}.product_id", $row['product_id'] ?? '');
    $qtyValue = old("items.{$index}.quantity", $row['quantity'] ?? '');
    $selectedUnit = (string) old("items.{$index}.unit", $row['unit'] ?? '');
    $groupedProducts = $products->groupBy(function ($product) {
        return optional($product->department)->name ?? 'Unassigned';
    });
    $unitConv = $unitService ?? app(\App\Services\UnitConversionService::class);
@endphp

<div class="si-row">
    <div class="si-row-field si-product">
        <label class="si-label">Product / Raw Material <span class="text-danger">*</span></label>
        <select name="items[{{ $index }}][product_id]" class="si-input si-product-select" required>
            <option value="">Select product / raw material</option>
            @foreach ($groupedProducts as $departmentName => $departmentProducts)
                <optgroup label="{{ $departmentName }}">
                    @foreach ($departmentProducts as $product)
                        @php $baseUnit = $unitConv->baseUnitLabel($product); @endphp
                        <option value="{{ $product->id }}"
                            data-stock="{{ (float) ($product->shop_stock_quantity ?? 0) }}"
                            data-unit="{{ $baseUnit }}"
                            data-base-unit="{{ $baseUnit }}"
                            data-units="{{ $unitConv->unitsJsonForProduct($product) }}"
                            data-type="{{ $product->product_type }}"
                            {{ $selectedProductId === (string) $product->id ? 'selected' : '' }}>
                            {{ $product->item_name }} ({{ $baseUnit }})
                        </option>
                    @endforeach
                </optgroup>
            @endforeach
        </select>
    </div>

    <div class="si-row-field si-current">
        <label class="si-label">Current Shop Stock</label>
        <div class="si-stock-readonly">
            <span class="js-current-stock">0</span>
            <span class="js-current-unit">pcs</span>
        </div>
    </div>

    <div class="si-row-field si-qty">
        <label class="si-label">Quantity <span class="text-danger">*</span></label>
        <input type="number" step="0.001" min="0.001" name="items[{{ $index }}][quantity]"
            class="si-input js-qty" value="{{ $qtyValue }}" placeholder="0.000" required>
        <small class="js-conv-preview text-primary d-block mt-1" style="font-size:11px;min-height:14px;"></small>
    </div>

    <div class="si-row-field si-unit">
        <label class="si-label">Unit</label>
        <select name="items[{{ $index }}][unit]" class="si-input js-unit-select" data-selected="{{ $selectedUnit }}">
            <option value="">pcs</option>
        </select>
    </div>

    <div class="si-row-field si-remove">
        <label class="si-label">&nbsp;</label>
        <button type="button" class="btn btn-outline-danger btn-sm js-remove-row" title="Remove row">
            <i class="fas fa-times"></i>
        </button>
    </div>
</div>
