<?php

namespace App\Http\Controllers;

use App\Helpers\BranchHelper;
use App\Models\Product;
use App\Models\ProductDiscount;
use App\Models\ProductRecipe;
use App\Models\ProductVariant;
use App\Services\ShopStockService;
use App\Services\UnitConversionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ProductQuickActionController extends Controller
{
    private function baseSalePrice(Product $product): float
    {
        return (float) ($product->sale_price_per_piece ?: $product->sale_price_per_box ?: 0);
    }

    public function offerInfo(Product $product)
    {
        $discount = ProductDiscount::where('product_id', $product->id)->first();

        return response()->json([
            'status' => 'success',
            'product' => [
                'id' => $product->id,
                'name' => $product->item_name,
                'base_price' => round($this->baseSalePrice($product), 2),
            ],
            'offer' => $discount ? [
                'id' => $discount->id,
                'actual_price' => (float) $discount->actual_price,
                'discount_percentage' => (float) $discount->discount_percentage,
                'discount_amount' => (float) $discount->discount_amount,
                'total_discount' => (float) ($discount->total_discount ?? 0),
                'final_price' => (float) $discount->final_price,
                'date' => $discount->date,
                'status' => (int) $discount->status,
            ] : null,
        ]);
    }

    public function offerStore(Request $request, Product $product)
    {
        $data = $request->validate([
            'discount_percentage' => 'nullable|numeric|min:0|max:100',
            'discount_amount' => 'nullable|numeric|min:0',
            'date' => 'nullable|date',
            'status' => 'nullable|in:0,1',
        ]);

        $basePrice = $this->baseSalePrice($product);
        $percentage = (float) ($data['discount_percentage'] ?? 0);
        $amount = (float) ($data['discount_amount'] ?? 0);

        $percDiscount = round($basePrice * $percentage / 100, 2);
        $totalDiscount = round($percDiscount + $amount, 2);

        if ($totalDiscount > $basePrice + 0.001) {
            return response()->json([
                'status' => 'error',
                'message' => 'Total discount cannot exceed the sale price (Rs. ' . number_format($basePrice, 2) . ').',
            ], 422);
        }

        $finalPrice = round(max(0, $basePrice - $totalDiscount), 2);

        $discount = ProductDiscount::firstOrNew(['product_id' => $product->id]);
        $discount->actual_price = round($basePrice, 2);
        $discount->discount_percentage = $percentage;
        $discount->discount_amount = $amount;
        $discount->total_discount = $totalDiscount;
        $discount->final_price = $finalPrice;
        $discount->date = $data['date'] ?? now()->toDateString();
        $discount->status = isset($data['status']) ? (int) $data['status'] : 1;
        $discount->save();

        return response()->json([
            'status' => 'success',
            'message' => $discount->status ? 'Offer saved successfully.' : 'Offer saved as inactive.',
            'offer' => [
                'total_discount' => $totalDiscount,
                'final_price' => $finalPrice,
                'status' => (int) $discount->status,
            ],
        ]);
    }

    public function stockInfo(Product $product)
    {
        $branchId = BranchHelper::getActiveBranchId();
        $unitService = app(UnitConversionService::class);
        $stockService = app(ShopStockService::class);

        $variants = ProductVariant::where('product_id', $product->id)
            ->where('is_active', true)
            ->orderByRaw('sort_order IS NULL ASC')
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'asc')
            ->get()
            ->map(function ($variant) use ($branchId, $product, $stockService) {
                return [
                    'id' => $variant->id,
                    'name' => $variant->name,
                    'stock' => round($stockService->getStock($branchId, $product->id, $variant->id), 3),
                ];
            })->values();

        $defaultStock = round($stockService->getStock($branchId, $product->id, null), 3);

        return response()->json([
            'status' => 'success',
            'product' => [
                'id' => $product->id,
                'name' => $product->item_name,
                'unit' => $unitService->baseUnitLabel($product),
                'stock' => $defaultStock,
            ],
            'variants' => $variants,
            'units' => $unitService->configuredUnits($product),
        ]);
    }

    public function adjustStock(Request $request, Product $product)
    {
        $data = $request->validate([
            'variant_id' => 'nullable|integer',
            'new_quantity' => 'required|numeric|min:0',
            'unit' => 'nullable|string|max:50',
            'note' => 'nullable|string|max:255',
        ]);

        $variantId = $this->validVariantId($product, $data['variant_id'] ?? null);
        $branchId = BranchHelper::getActiveBranchId();
        $unitService = app(UnitConversionService::class);

        $unit = $this->resolveConfiguredUnit($product, $unitService, $data['unit'] ?? null);
        if ($unit === false) {
            return response()->json([
                'status' => 'error',
                'message' => 'Selected unit is not configured for this product.',
            ], 422);
        }

        $baseQty = $unitService->toBaseQuantity($product, (float) $data['new_quantity'], $unit);
        $conversion = $unitService->conversionNote($product, (float) $data['new_quantity'], $unit, $baseQty);
        $note = trim((string) ($data['note'] ?? '')) ?: 'Stock adjustment';
        $note = Str::limit($conversion !== '' ? $note . ' ' . $conversion : $note, 250, '');

        $stockService = app(ShopStockService::class);
        $stockService->adjustStock($branchId, (int) $product->id, $baseQty, $note, $variantId);

        return response()->json([
            'status' => 'success',
            'message' => 'Stock adjusted successfully.',
            'stock' => round($stockService->getStock($branchId, $product->id, $variantId), 3),
        ]);
    }

    public function wasteStore(Request $request, Product $product)
    {
        $data = $request->validate([
            'variant_id' => 'nullable|integer',
            'quantity' => 'required|numeric|gt:0',
            'unit' => 'nullable|string|max:50',
            'note' => 'nullable|string|max:255',
        ]);

        $variantId = $this->validVariantId($product, $data['variant_id'] ?? null);
        $branchId = BranchHelper::getActiveBranchId();
        $unitService = app(UnitConversionService::class);

        $unit = $this->resolveConfiguredUnit($product, $unitService, $data['unit'] ?? null);
        if ($unit === false) {
            return response()->json([
                'status' => 'error',
                'message' => 'Selected unit is not configured for this product.',
            ], 422);
        }

        $baseQty = $unitService->toBaseQuantity($product, (float) $data['quantity'], $unit);
        $conversion = $unitService->conversionNote($product, (float) $data['quantity'], $unit, $baseQty);
        $note = trim((string) ($data['note'] ?? '')) ?: 'Waste entry';
        $note = Str::limit($conversion !== '' ? $note . ' ' . $conversion : $note, 250, '');

        $stockService = app(ShopStockService::class);
        $stockService->recordWaste($branchId, (int) $product->id, $baseQty, $note, $variantId);

        return response()->json([
            'status' => 'success',
            'message' => 'Waste entry saved and stock deducted.',
            'stock' => round($stockService->getStock($branchId, $product->id, $variantId), 3),
        ]);
    }

    public function history(Product $product)
    {
        $branchId = BranchHelper::getActiveBranchId();
        $hasVariant = Schema::hasColumn('sale_items', 'variant_id');

        $query = DB::table('sale_items as si')
            ->join('sales as s', 's.id', '=', 'si.sale_id')
            ->leftJoin('customers as c', 'c.id', '=', 's.customer_id');

        if ($hasVariant) {
            $query->leftJoin('product_variants as pv', 'pv.id', '=', 'si.variant_id')
                ->addSelect('pv.name as variant_name');
        }

        $rows = $query
            ->where('si.product_id', $product->id)
            ->where(function ($q) use ($branchId) {
                $q->where('s.branch_id', $branchId)->orWhereNull('s.branch_id');
            })
            ->where(function ($q) {
                $q->whereNull('s.sale_status')->orWhere('s.sale_status', '!=', 'cancelled');
            })
            ->orderByDesc('s.created_at')
            ->orderByDesc('si.id')
            ->limit(200)
            ->select([
                'si.id',
                'si.qty',
                'si.total_pieces',
                'si.price',
                'si.total',
                'si.discount_amount',
                'si.created_at as item_created_at',
                's.id as sale_id',
                's.invoice_no',
                's.created_at as sale_created_at',
                's.order_type',
                's.walkin_name',
                'c.customer_name',
            ])
            ->get();

        $items = $rows->map(function ($row) use ($product) {
            $qty = (float) $row->total_pieces > 0 ? (float) $row->total_pieces : (float) $row->qty;
            $date = $row->sale_created_at ?: $row->item_created_at;
            $customer = trim((string) ($row->customer_name ?: $row->walkin_name)) ?: 'Walk-in';

            return [
                'id' => $row->id,
                'sale_id' => $row->sale_id,
                'invoice_no' => $row->invoice_no ?: ('#' . $row->sale_id),
                'date' => $date,
                'qty' => $qty,
                'price' => (float) $row->price,
                'total' => (float) $row->total,
                'discount' => (float) ($row->discount_amount ?? 0),
                'customer' => $customer,
                'order_type' => $row->order_type ?: 'takeaway',
                'variant' => $row->variant_name ?? null,
            ];
        })->values();

        return response()->json([
            'status' => 'success',
            'product' => [
                'id' => $product->id,
                'name' => $product->item_name,
                'unit' => app(UnitConversionService::class)->baseUnitLabel($product),
            ],
            'summary' => [
                'entries' => $items->count(),
                'total_qty' => round($items->sum('qty'), 3),
                'total_amount' => round($items->sum('total'), 2),
            ],
            'items' => $items,
        ]);
    }

    public function recipeInfo(Product $product)
    {
        $branchId = BranchHelper::getActiveBranchId();
        $unitService = app(UnitConversionService::class);

        if (($product->product_type ?? Product::TYPE_MENU_DIRECT) === Product::TYPE_RAW_MATERIAL) {
            return response()->json([
                'status' => 'error',
                'message' => 'Raw material ke liye recipe add nahi ho sakti. Sirf menu items ki recipe banti hai.',
            ], 422);
        }

        $recipe = ProductRecipe::with('items')
            ->where('product_id', $product->id)
            ->first();

        $rawMaterials = Product::with(['department', 'unit'])
            ->where('product_type', Product::TYPE_RAW_MATERIAL)
            ->withSum(['shopStocks as shop_stock_quantity' => function ($q) use ($branchId) {
                $q->withoutBranch()->where('shop_stocks.branch_id', $branchId);
            }], 'quantity')
            ->orderBy('item_name')
            ->get()
            ->map(function ($material) use ($unitService) {
                return [
                    'id' => $material->id,
                    'name' => $material->item_name,
                    'base_unit' => $unitService->baseUnitLabel($material),
                    'stock' => round((float) ($material->shop_stock_quantity ?? 0), 3),
                    'units' => $unitService->availableUnits($material),
                ];
            })->values();

        return response()->json([
            'status' => 'success',
            'product' => [
                'id' => $product->id,
                'name' => $product->item_name,
                'branch_id' => $branchId,
            ],
            'recipe' => $recipe ? [
                'id' => $recipe->id,
                'notes' => $recipe->notes,
                'is_active' => (bool) $recipe->is_active,
                'items' => $recipe->items->map(function ($item) use ($unitService) {
                    return [
                        'raw_material_id' => $item->raw_material_id,
                        'quantity' => $item->input_quantity ?: $item->quantity,
                        'unit' => $item->unit_label ?: '',
                    ];
                })->values(),
            ] : null,
            'raw_materials' => $rawMaterials,
        ]);
    }

    /**
     * Returns the matched configured unit label, or base unit when none given.
     * Returns false when the submitted unit was not configured on the product.
     */
    private function resolveConfiguredUnit(Product $product, UnitConversionService $unitService, $unit)
    {
        $units = $unitService->configuredUnits($product);
        $baseLabel = $units[0]['label'] ?? $unitService->baseUnitLabel($product);
        $requested = trim((string) ($unit ?? ''));

        if ($requested === '') {
            return $baseLabel;
        }

        foreach ($units as $configured) {
            if (strtolower($configured['label']) === strtolower($requested)) {
                return $configured['label'];
            }
        }

        return false;
    }

    private function validVariantId(Product $product, $variantId): ?int
    {
        if (! $variantId) {
            return null;
        }

        $exists = ProductVariant::where('id', (int) $variantId)
            ->where('product_id', $product->id)
            ->exists();

        return $exists ? (int) $variantId : null;
    }
}
