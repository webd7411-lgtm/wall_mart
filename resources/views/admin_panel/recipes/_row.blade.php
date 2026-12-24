@php
    $selectedRawId = (string) old("items.{$index}.raw_material_id", $row['raw_material_id'] ?? '');
    $selectedVariantId = (string) old("items.{$index}.variant_id", $row['variant_id'] ?? '');
    $selectedOrderType = (string) old("items.{$index}.order_types", $row['order_types'] ?? \App\Models\RecipeItem::ORDER_TYPE_ALL);
    if ($selectedOrderType === '') {
        $selectedOrderType = \App\Models\RecipeItem::ORDER_TYPE_ALL;
    }
    $qtyValue = old("items.{$index}.quantity", $row['quantity'] ?? '');
    $selectedUnit = (string) old("items.{$index}.unit", $row['unit'] ?? '');
    $groupedMaterials = $rawMaterials->groupBy(function ($material) {
        return optional($material->department)->name ?? 'Unassigned';
    });
    $unitConv = $unitService ?? app(\App\Services\UnitConversionService::class);
    $rowVariants = isset($selectedProduct) && $selectedProduct ? ($selectedProduct->activeVariants ?? collect()) : collect();
    $orderTypeOpts = $orderTypeLabels ?? \App\Models\RecipeItem::orderTypeLabels();
@endphp

<div class="rc-row {{ $rowVariants->count() > 0 ? 'has-variants' : '' }}">
    <div class="rc-row-field rc-material">
        <label class="rc-label">Raw Material / Packaging <span class="text-danger">*</span></label>
        <select name="items[{{ $index }}][raw_material_id]" class="rc-input js-raw-material-select" required>
            <option value="">Select raw material</option>
            @foreach ($groupedMaterials as $departmentName => $materials)
                <optgroup label="{{ $departmentName }}">
                    @foreach ($materials as $material)
                        @php
                            $baseUnit = $unitConv->baseUnitLabel($material);
                            $matUnits = [['label' => $baseUnit, 'factor' => 1, 'is_base' => true]];
                            if (!empty($material->sub_unit_label) && (float) ($material->sub_unit_conversion ?? 0) > 0
                                && strtolower(trim($material->sub_unit_label)) !== strtolower(trim($baseUnit))) {
                                $matUnits[] = [
                                    'label' => trim($material->sub_unit_label),
                                    'factor' => (float) $material->sub_unit_conversion,
                                    'is_base' => false,
                                ];
                            }
                        @endphp
                        <option value="{{ $material->id }}"
                            data-stock="{{ (float) ($material->shop_stock_quantity ?? 0) }}"
                            data-unit="{{ $baseUnit }}"
                            data-base-unit="{{ $baseUnit }}"
                            data-units="{{ json_encode($matUnits) }}"
                            {{ $selectedRawId === (string) $material->id ? 'selected' : '' }}>
                            {{ $material->item_name }} ({{ $baseUnit }}){{ $material->is_active ? '' : ' - Inactive' }}
                        </option>
                    @endforeach
                </optgroup>
            @endforeach
        </select>
    </div>

    @if ($rowVariants->count() > 0)
        <div class="rc-row-field rc-variant">
            <label class="rc-label">Variant</label>
            <select name="items[{{ $index }}][variant_id]" class="rc-input">
                <option value="">All Variants</option>
                @foreach ($rowVariants as $rv)
                    <option value="{{ $rv->id }}" {{ $selectedVariantId === (string) $rv->id ? 'selected' : '' }}>
                        {{ $rv->name }}
                    </option>
                @endforeach
            </select>
        </div>
    @else
        <input type="hidden" name="items[{{ $index }}][variant_id]" value="">
    @endif

    <div class="rc-row-field rc-order-type">
        <label class="rc-label">Order Type</label>
        <select name="items[{{ $index }}][order_types]" class="rc-input">
            @foreach ($orderTypeOpts as $otKey => $otLabel)
                <option value="{{ $otKey }}" {{ $selectedOrderType === $otKey ? 'selected' : '' }}>
                    {{ $otLabel }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="rc-row-field rc-stock">
        <label class="rc-label">Shop Stock</label>
        <div class="rc-stock-readonly">
            <span class="js-current-stock">0</span>
        </div>
    </div>

    <div class="rc-row-field rc-qty">
        <label class="rc-label">Quantity <span class="text-danger">*</span></label>
        <input type="number" step="any" min="0.0001" name="items[{{ $index }}][quantity]"
            class="rc-input js-qty" value="{{ $qtyValue }}" placeholder="0.000" required>
        <small class="js-conv-preview text-primary d-block mt-1" style="font-size:11px;min-height:14px;"></small>
    </div>

    <div class="rc-row-field rc-unit">
        <label class="rc-label">Unit</label>
        <select name="items[{{ $index }}][unit]" class="rc-input js-unit-select" data-selected="{{ $selectedUnit }}">
            <option value="">pcs</option>
        </select>
    </div>

    <div class="rc-row-field rc-remove">
        <label class="rc-label">&nbsp;</label>
        <button type="button" class="btn btn-outline-danger btn-sm js-remove-row" title="Remove component">
            <i class="fas fa-times"></i>
        </button>
    </div>
</div>
