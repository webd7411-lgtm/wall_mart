<?php

namespace App\Http\Controllers;

use App\Helpers\BranchHelper;
use App\Models\Branch;
use App\Models\Product;
use App\Models\ShopStock;
use App\Models\ShopTransfer;
use App\Models\StockMovement;
use App\Services\ShopStockService;
use App\Services\UnitConversionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RestaurantStockActionController extends Controller
{
    private function products(int $branchId)
    {
        return Product::with([
                'unit',
                'activeVariants.shopStocks' => function ($q) use ($branchId) {
                    $q->withoutBranch()->where('branch_id', $branchId);
                },
                'shopStocks' => function ($q) use ($branchId) {
                    $q->withoutBranch()->where('branch_id', $branchId);
                },
            ])
            ->where('branch_id', $branchId)
            ->where('is_active', 1)
            ->orderBy('item_name')
            ->get();
    }

    public function wasteIndex()
    {
        $branchId = BranchHelper::getActiveBranchId();
        $products = $this->products($branchId);
        $unitService = app(UnitConversionService::class);
        $entries = StockMovement::with(['product', 'variant'])
            ->where('branch_id', $branchId)
            ->where('location_type', 'shop')
            ->whereIn('ref_type', ['WASTE', 'SHOP_WASTE'])
            ->latest('id')->limit(30)->get();
        return view('admin_panel.restaurant.stock_actions.waste', compact('products', 'entries', 'unitService'));
    }

    public function wasteStore(Request $request)
    {
        $branchId = BranchHelper::getActiveBranchId();
        $data = $request->validate([
            'product_id' => 'required|string|max:64',
            'quantity' => 'required|numeric|gt:0',
            'unit' => 'nullable|string|max:50',
            'note' => 'nullable|string|max:255',
        ]);
        $parsed = \App\Models\ProductVariant::parseSelection($data['product_id']);
        $product = Product::with('unit')->where('branch_id', $branchId)->findOrFail($parsed['product_id']);
        $variantId = $parsed['variant_id'];
        if ($variantId && ! \App\Models\ProductVariant::where('id', $variantId)->where('product_id', $product->id)->exists()) {
            $variantId = null;
        }
        $unitService = app(UnitConversionService::class);
        $baseQty = $unitService->toBaseQuantity($product, (float) $data['quantity'], $data['unit'] ?? null);
        $cn = $unitService->conversionNote($product, (float) $data['quantity'], $data['unit'] ?? null, $baseQty);
        $baseNote = trim((string) ($data['note'] ?? '')) ?: 'Waste entry';

        app(ShopStockService::class)->recordWaste(
            $branchId,
            (int) $product->id,
            $baseQty,
            Str::limit($cn !== '' ? $baseNote . ' ' . $cn : $baseNote, 250, ''),
            $variantId
        );
        return back()->with('success', 'Waste entry saved and stock deducted.');
    }

    public function adjustmentIndex()
    {
        $branchId = BranchHelper::getActiveBranchId();
        $products = $this->products($branchId);
        $unitService = app(UnitConversionService::class);
        $stocks = ShopStock::withoutBranch()->where('branch_id', $branchId)->pluck('quantity', 'product_id');
        $entries = StockMovement::with(['product', 'variant'])
            ->where('branch_id', $branchId)
            ->where('location_type', 'shop')
            ->where('type', 'adjustment')
            ->latest('id')->limit(30)->get();
        return view('admin_panel.restaurant.stock_actions.adjustment', compact('products', 'stocks', 'entries', 'unitService'));
    }

    public function adjustmentStore(Request $request)
    {
        $branchId = BranchHelper::getActiveBranchId();
        $data = $request->validate([
            'product_id' => 'required|string|max:64',
            'new_quantity' => 'required|numeric|min:0',
            'unit' => 'nullable|string|max:50',
            'note' => 'nullable|string|max:255',
        ]);
        $parsed = \App\Models\ProductVariant::parseSelection($data['product_id']);
        $product = Product::with('unit')->where('branch_id', $branchId)->findOrFail($parsed['product_id']);
        $variantId = $parsed['variant_id'];
        if ($variantId && ! \App\Models\ProductVariant::where('id', $variantId)->where('product_id', $product->id)->exists()) {
            $variantId = null;
        }
        $unitService = app(UnitConversionService::class);
        $baseQty = $unitService->toBaseQuantity($product, (float) $data['new_quantity'], $data['unit'] ?? null);
        $cn = $unitService->conversionNote($product, (float) $data['new_quantity'], $data['unit'] ?? null, $baseQty);
        $baseNote = trim((string) ($data['note'] ?? '')) ?: 'Stock adjustment';

        app(ShopStockService::class)->adjustStock(
            $branchId,
            (int) $product->id,
            $baseQty,
            Str::limit($cn !== '' ? $baseNote . ' ' . $cn : $baseNote, 250, ''),
            $variantId
        );
        return back()->with('success', 'Stock adjustment saved.');
    }

    public function transferIndex()
    {
        $branchId = BranchHelper::getActiveBranchId();
        $products = $this->products($branchId);
        $unitService = app(UnitConversionService::class);
        $stocks = ShopStock::withoutBranch()->where('branch_id', $branchId)->pluck('quantity', 'product_id');
        // Restaurant mode has only one shop: no other branch can be a transfer destination.
        $branches = BranchHelper::isRestaurantBranch()
            ? collect()
            : Branch::where('id', '!=', $branchId)->orderBy('name')->get();
        $transfers = ShopTransfer::with(['product', 'fromBranch', 'toBranch'])
            ->where('branch_id', $branchId)->orWhere('to_branch_id', $branchId)
            ->latest('id')->limit(50)->get();
        return view('admin_panel.restaurant.stock_actions.transfer', compact('products', 'stocks', 'branches', 'transfers', 'unitService'));
    }

    public function transferStore(Request $request)
    {
        $branchId = BranchHelper::getActiveBranchId();
        $data = $request->validate([
            'product_id' => 'required|string|max:64',
            'to_branch_id' => 'required|integer|exists:branches,id',
            'quantity' => 'required|numeric|gt:0',
            'unit' => 'nullable|string|max:50',
            'remarks' => 'nullable|string|max:255',
        ]);
        if ((int) $data['to_branch_id'] === $branchId) {
            return back()->withErrors(['to_branch_id' => 'Destination shop must be different.'])->withInput();
        }
        if (BranchHelper::isRestaurantBranch()) {
            return back()->withErrors(['to_branch_id' => 'Stock transfer is not available in restaurant mode.'])->withInput();
        }
        if (! Branch::where('id', (int) $data['to_branch_id'])->where('id', '!=', $branchId)->exists()) {
            return back()->withErrors(['to_branch_id' => 'Selected destination shop is not valid.'])->withInput();
        }
        $parsed = \App\Models\ProductVariant::parseSelection($data['product_id']);
        $product = Product::with('unit')->where('branch_id', $branchId)->findOrFail($parsed['product_id']);
        $variantId = $parsed['variant_id'];
        if ($variantId && ! \App\Models\ProductVariant::where('id', $variantId)->where('product_id', $product->id)->exists()) {
            $variantId = null;
        }
        $destProduct = Product::where('branch_id', (int) $data['to_branch_id'])
            ->where('item_code', $product->item_code)->first();
        if (! $destProduct) {
            return back()->withErrors(['product_id' => 'Destination shop has no product with matching code (' . $product->item_code . ').'])->withInput();
        }
        $destVariantId = null;
        if ($variantId) {
            $srcVar = \App\Models\ProductVariant::find($variantId);
            if ($srcVar) {
                $destVar = \App\Models\ProductVariant::where('product_id', $destProduct->id)
                    ->whereRaw('LOWER(TRIM(name)) = ?', [strtolower(trim($srcVar->name))])
                    ->first();
                $destVariantId = $destVar?->id;
            }
        }
        $unitService = app(UnitConversionService::class);
        $qty = $unitService->toBaseQuantity($product, (float) $data['quantity'], $data['unit'] ?? null);
        $cn = $unitService->conversionNote($product, (float) $data['quantity'], $data['unit'] ?? null, $qty);
        $remarksText = trim((string) ($data['remarks'] ?? ''));
        $fullRemarks = trim($remarksText . ($cn !== '' ? ' ' . $cn : '')) ?: null;

        $service = app(ShopStockService::class);

        // Do not allow a transfer that makes the source stock negative.
        $available = $service->getStock($branchId, (int) $product->id, $variantId);
        if ($available + 0.0001 < $qty) {
            return back()->withErrors([
                'quantity' => 'Not enough stock to transfer. Available: ' . rtrim(rtrim(number_format($available, 3, '.', ''), '0'), '.') . ', Required: ' . rtrim(rtrim(number_format($qty, 3, '.', ''), '0'), '.'),
            ])->withInput();
        }

        try {
            DB::transaction(function () use ($branchId, $data, $product, $destProduct, $service, $qty, $fullRemarks, $cn, $variantId, $destVariantId) {
                $transfer = ShopTransfer::create([
                    'branch_id' => $branchId,
                    'to_branch_id' => (int) $data['to_branch_id'],
                    'product_id' => $product->id,
                    'variant_id' => $variantId,
                    'to_product_id' => $destProduct->id,
                    'quantity' => $qty,
                    'remarks' => $fullRemarks,
                    'created_by' => auth()->id(),
                ]);
                $suffix = $cn !== '' ? ' ' . $cn : '';
                $service->deductStock($branchId, (int) $product->id, $qty, 'SHOP_TRANSFER_OUT', (int) $transfer->id, 'Transfer to ' . ($transfer->toBranch->name ?? 'Shop') . $suffix, false, null, null, null, $variantId);
                $service->addStock((int) $data['to_branch_id'], (int) $destProduct->id, $qty, 'SHOP_TRANSFER_IN', (int) $transfer->id, 'Transfer from ' . ($transfer->fromBranch->name ?? 'Shop') . $suffix, null, null, null, $destVariantId);
            });
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['quantity' => $e->getMessage()])->withInput();
        }
        return back()->with('success', 'Stock transferred successfully.');
    }
}
