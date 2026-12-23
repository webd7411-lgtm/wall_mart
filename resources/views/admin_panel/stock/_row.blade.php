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
                        @php
                            $baseUnit = $unitConv->baseUnitLabel($product);
                            $productUnits = [
                                ['label' => $baseUnit, 'factor' => 1, 'is_base' => true],
                            ];
                            if (!empty($product->sub_unit_label) && (float) ($product->sub_unit_conversion ?? 0) > 0
                                && strtolower(trim($product->sub_unit_label)) !== strtolower(trim($baseUnit))) {
                                $productUnits[] = [
                                    'label' => trim($product->sub_unit_label),
                                    'factor' => (float) $product->sub_unit_conversion,
                                    'is_base' => false,
                                ];
                            }
                            $variants = $product->activeVariants ?? collect();
                        @endphp
                        @if ($variants->count() > 0)
                            @foreach ($variants as $variant)
                                @php
                                    $optValue = \App\Models\ProductVariant::encodeSelection($product->id, $variant->id);
                                    $vStock = (float) ($variant->shopStocks->sum('quantity') ?? 0);
                                @endphp
                                <option value="{{ $optValue }}"
                                    data-stock="{{ $vStock }}"
                                    data-unit="{{ $baseUnit }}"
                                    data-base-unit="{{ $baseUnit }}"
                                    data-units="{{ json_encode($productUnits) }}"
                                    data-type="{{ $product->product_type }}"
                                    {{ $selectedProductId === $optValue ? 'selected' : '' }}>
                                    {{ $product->item_name }} — {{ $variant->name }} ({{ $baseUnit }})
                                </option>
                            @endforeach
                        @else
                            @php
                                $optValue = (string) $product->id;
                                $dStock = (float) ($product->shopStocks->whereNull('variant_id')->sum('quantity') ?? 0);
                            @endphp
                            <option value="{{ $optValue }}"
                                data-stock="{{ $dStock }}"
                                data-unit="{{ $baseUnit }}"
                                data-base-unit="{{ $baseUnit }}"
                                data-units="{{ json_encode($productUnits) }}"
                                data-type="{{ $product->product_type }}"
                                {{ $selectedProductId === $optValue ? 'selected' : '' }}>
                                {{ $product->item_name }} ({{ $baseUnit }})
                            </option>
                        @endif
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
