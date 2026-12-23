@php
    $rows = old('items', isset($deal) ? $deal->items->map(fn($i) => [
        'product_id' => \App\Models\ProductVariant::encodeSelection((int) $i->product_id, $i->variant_id ? (int) $i->variant_id : null),
        'quantity' => $i->quantity,
    ])->toArray() : [['product_id' => '', 'quantity' => 1]]);
    if (empty($rows)) {
        $rows = [['product_id' => '', 'quantity' => 1]];
    }
    $productPrice = function ($p) {
        return (float) ($p->sale_price_per_piece > 0 ? $p->sale_price_per_piece : $p->sale_price_per_box);
    };
@endphp

<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label small fw-bold">Deal Name *</label>
        <input type="text" name="name" class="form-control form-control-sm" value="{{ old('name', $deal->name ?? '') }}" required>
    </div>
    <div class="col-md-6">
        <label class="form-label small fw-bold">Deal Price (Rs) *</label>
        <input type="number" step="0.01" min="0" name="deal_price" id="dealPriceInput" class="form-control form-control-sm" value="{{ old('deal_price', $deal->deal_price ?? '') }}" required>
    </div>
    <div class="col-md-4">
        <label class="form-label small fw-bold">Start Date</label>
        <input type="date" name="start_date" class="form-control form-control-sm" value="{{ old('start_date', isset($deal) && $deal->start_date ? $deal->start_date->format('Y-m-d') : '') }}">
    </div>
    <div class="col-md-4">
        <label class="form-label small fw-bold">End Date</label>
        <input type="date" name="end_date" class="form-control form-control-sm" value="{{ old('end_date', isset($deal) && $deal->end_date ? $deal->end_date->format('Y-m-d') : '') }}">
    </div>
    <div class="col-md-4">
        <label class="form-label small fw-bold">Status</label>
        <select name="is_active" class="form-select form-select-sm">
            <option value="1" {{ old('is_active', $deal->is_active ?? 1) ? 'selected' : '' }}>Active</option>
            <option value="0" {{ old('is_active', $deal->is_active ?? 1) ? '' : 'selected' }}>Inactive</option>
        </select>
    </div>
    <div class="col-12">
        <label class="form-label small fw-bold">Deal Image</label>
        <input type="file" name="image" class="form-control form-control-sm" accept="image/*">
        @if(isset($deal) && $deal->image)
            <div class="d-flex align-items-center gap-2 mt-2">
                <img src="{{ asset('uploads/deals/' . $deal->image) }}" alt="{{ $deal->name }}" style="width:64px; height:64px; object-fit:cover; border-radius:8px; border:1px solid #cbd5e1;">
                <label class="small text-danger mb-0" style="cursor:pointer;">
                    <input type="checkbox" name="remove_image" value="1"> Remove current image
                </label>
            </div>
        @endif
    </div>
    <div class="col-12">
        <label class="form-label small fw-bold">Description</label>
        <textarea name="description" class="form-control form-control-sm" rows="2">{{ old('description', $deal->description ?? '') }}</textarea>
    </div>
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <label class="form-label small fw-bold mb-0">Products in Deal *</label>
            <button type="button" class="btn btn-sm btn-outline-primary" id="addDealItemRow"><i class="fas fa-plus me-1"></i> Add Product</button>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-1" id="dealItemsTable">
                <thead class="table-light">
                    <tr><th>Product</th><th style="width:90px">Qty</th><th style="width:110px">Price</th><th style="width:40px"></th></tr>
                </thead>
                <tbody id="dealItemsBody">
                    @foreach($rows as $idx => $row)
                    <tr class="deal-item-row">
                        <td>
                            <select name="items[{{ $idx }}][product_id]" class="form-select form-select-sm product-select" required>
                                <option value="">-- Select Product --</option>
                                @foreach($products as $p)
                                    @php $pVars = $p->activeVariants ?? collect(); @endphp
                                    @if($pVars->count() > 0)
                                        @foreach($pVars as $v)
                                            @php
                                                $optVal = \App\Models\ProductVariant::encodeSelection($p->id, $v->id);
                                                $vPrice = (float) ($v->sale_price > 0 ? $v->sale_price : $productPrice($p));
                                            @endphp
                                            <option value="{{ $optVal }}" data-price="{{ $vPrice }}" {{ (string)($row['product_id'] ?? '') === $optVal ? 'selected' : '' }}>
                                                {{ $p->item_name }} — {{ $v->name }}{{ $p->item_code ? ' (' . $p->item_code . ')' : '' }}
                                            </option>
                                        @endforeach
                                    @else
                                        <option value="{{ $p->id }}" data-price="{{ $productPrice($p) }}" {{ (string)($row['product_id'] ?? '') === (string)$p->id ? 'selected' : '' }}>
                                            {{ $p->item_name }}{{ $p->item_code ? ' (' . $p->item_code . ')' : '' }}
                                        </option>
                                    @endif
                                @endforeach
                            </select>
                        </td>
                        <td><input type="number" step="0.01" min="0.01" name="items[{{ $idx }}][quantity]" class="form-control form-control-sm qty-input" value="{{ $row['quantity'] ?? 1 }}" required></td>
                        <td><span class="row-price text-muted small">0.00</span></td>
                        <td><button type="button" class="btn btn-sm btn-outline-danger remove-deal-row"><i class="fas fa-times"></i></button></td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="d-flex gap-4 small mt-2">
            <span>Original Total: <strong id="dealOriginalTotal">Rs 0.00</strong></span>
            <span>Deal Price: <strong class="text-success" id="dealFinalPrice">Rs 0.00</strong></span>
            <span>Customer Saves: <strong class="text-danger" id="dealSavings">Rs 0.00</strong></span>
        </div>
    </div>
</div>

@push('scripts')
<script>
    (function() {
        let rowIndex = {{ count($rows) }};

        function money(n) {
            return 'Rs ' + (Number(n) || 0).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
        }

        function updateRowPrice($row) {
            let price = parseFloat($row.find('.product-select option:selected').data('price')) || 0;
            let qty = parseFloat($row.find('.qty-input').val()) || 0;
            $row.find('.row-price').text((price * qty).toFixed(2));
        }

        function updateTotals() {
            let original = 0;
            $('#dealItemsBody .deal-item-row').each(function() {
                let price = parseFloat($(this).find('.product-select option:selected').data('price')) || 0;
                let qty = parseFloat($(this).find('.qty-input').val()) || 0;
                original += price * qty;
            });
            let dealPrice = parseFloat($('#dealPriceInput').val()) || 0;
            $('#dealOriginalTotal').text(money(original));
            $('#dealFinalPrice').text(money(dealPrice));
            $('#dealSavings').text(money(Math.max(0, original - dealPrice)));
        }

        function initSelect($select) {
            if (window.jQuery && $.fn.select2) {
                $select.select2({ width: '100%', placeholder: '-- Select Product --' });
            }
        }

        $('#dealItemsBody .product-select').each(function() { initSelect($(this)); });
        $('#dealItemsBody .deal-item-row').each(function() { updateRowPrice($(this)); });
        updateTotals();

        $('#addDealItemRow').on('click', function() {
            let idx = rowIndex++;
            let options = '<option value="">-- Select Product --</option>';
            $('#dealItemsBody .product-select').first().find('option').each(function() {
                let val = $(this).val();
                if (val) {
                    options += '<option value="' + val + '" data-price="' + $(this).data('price') + '">' + $(this).text() + '</option>';
                }
            });
            let html = '<tr class="deal-item-row">' +
                '<td><select name="items[' + idx + '][product_id]" class="form-select form-select-sm product-select" required>' + options + '</select></td>' +
                '<td><input type="number" step="0.01" min="0.01" name="items[' + idx + '][quantity]" class="form-control form-control-sm qty-input" value="1" required></td>' +
                '<td><span class="row-price text-muted small">0.00</span></td>' +
                '<td><button type="button" class="btn btn-sm btn-outline-danger remove-deal-row"><i class="fas fa-times"></i></button></td>' +
                '</tr>';
            let $tr = $(html);
            $('#dealItemsBody').append($tr);
            initSelect($tr.find('.product-select'));
            updateTotals();
        });

        $('#dealItemsBody').on('change', '.product-select, .qty-input', function() {
            let $row = $(this).closest('.deal-item-row');
            updateRowPrice($row);
            updateTotals();
        });

        $('#dealPriceInput').on('input', updateTotals);

        $('#dealItemsBody').on('click', '.remove-deal-row', function() {
            if ($('#dealItemsBody .deal-item-row').length <= 1) {
                alert('Deal must have at least one product.');
                return;
            }
            $(this).closest('.deal-item-row').remove();
            updateTotals();
        });
    })();
</script>
@endpush
