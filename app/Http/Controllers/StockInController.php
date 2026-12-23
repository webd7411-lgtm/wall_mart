<?php

namespace App\Http\Controllers;

use App\Helpers\BranchHelper;
use App\Models\Product;
use App\Models\ProductDepartment;
use App\Models\Vendor;
use App\Models\StockMovement;
use App\Services\ShopStockService;
use App\Services\UnitConversionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StockInController extends Controller
{
    private function reasons(): array
    {
        return [
            'opening_stock' => 'Opening Stock',
            'direct_stock_in' => 'Direct Stock In',
        ];
    }

    private function reasonRefType(string $reason): string
    {
        return match ($reason) {
            'opening_stock' => 'SHOP_OPENING',
            default => 'SHOP_STOCK_IN',
        };
    }

    /**
     * Stock In form (without purchase) for restaurant shop stock.
     */
    public function index()
    {
        $branchId = BranchHelper::getActiveBranchId();

        $products = Product::with([
                'department',
                'unit',
                'activeVariants.shopStocks' => function ($q) use ($branchId) {
                    $q->withoutBranch()->where('branch_id', $branchId);
                },
                'shopStocks' => function ($q) use ($branchId) {
                    $q->withoutBranch()->where('branch_id', $branchId);
                },
            ])
            ->where('is_active', 1)
            ->orderBy('item_name')
            ->get();

        $unitService = app(UnitConversionService::class);
        $reasons = $this->reasons();
        $vendors = Vendor::where('branch_id', $branchId)->orWhereNull('branch_id')->orderBy('name')->get();

        $recentEntries = StockMovement::with(['product.department'])
            ->where('branch_id', $branchId)
            ->where('location_type', ShopStockService::LOCATION_TYPE)
            ->where('type', 'in')
            ->latest('id')
            ->limit(5)
            ->get();

        return view('admin_panel.stock.in', compact('products', 'reasons', 'vendors', 'recentEntries', 'unitService'));
    }

    /**
     * Save one or multiple stock-in rows directly into shop_stocks.
     */
    public function store(Request $request)
    {
        $branchId = BranchHelper::getActiveBranchId();

        $validator = Validator::make($request->all(), [
            'reason' => ['required', Rule::in(array_keys($this->reasons()))],
            'note' => 'nullable|string|max:255',
            'supplier_id' => 'nullable|integer|exists:vendors,id',
            'bill_no' => 'nullable|string|max:100',
            'expiry_date' => 'nullable|date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|string|max:64',
            'items.*.quantity' => 'required|numeric|gt:0',
            'items.*.unit'     => 'nullable|string|max:50',
        ], [
            'items.required' => 'Kam az kam ek product add karein.',
            'items.*.product_id.required' => 'Har row me product select karein.',
            'items.*.product_id.exists' => 'Selected product restaurant branch me nahi mila.',
            'items.*.quantity.required' => 'Har row me quantity likhein.',
            'items.*.quantity.gt' => 'Quantity zero se zyada honi chahiye.',
        ]);

        if ($validator->fails()) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $validator->errors()->first(),
                    'errors' => $validator->errors(),
                ], 422);
            }

            return redirect()->back()->withErrors($validator)->withInput();
        }

        // Convert entered quantity (using sub-unit if chosen) to base stock unit and merge duplicates per (product, variant).
        $unitService = app(UnitConversionService::class);
        $rawItems = $request->input('items', []);
        $parsedIds = collect($rawItems)
            ->map(fn ($item) => \App\Models\ProductVariant::parseSelection($item['product_id'] ?? '')['product_id'])
            ->filter()
            ->unique()
            ->all();
        $productMap = Product::with('unit')
            ->where('branch_id', $branchId)
            ->whereIn('id', $parsedIds)
            ->get()
            ->keyBy('id');

        $quantities = [];
        $convNotes = [];
        foreach ($rawItems as $item) {
            $parsed = \App\Models\ProductVariant::parseSelection($item['product_id'] ?? '');
            $productId = $parsed['product_id'];
            $variantId = $parsed['variant_id'];
            $qty = (float) ($item['quantity'] ?? 0);
            $selectedUnit = isset($item['unit']) ? trim((string) $item['unit']) : null;
            $product = $productMap->get($productId);

            if ($productId > 0 && $qty > 0 && $product) {
                if ($variantId) {
                    $validVar = \App\Models\ProductVariant::where('id', $variantId)
                        ->where('product_id', $productId)
                        ->exists();
                    if (! $validVar) {
                        $variantId = null;
                    }
                }
                $baseQty = $unitService->toBaseQuantity($product, $qty, $selectedUnit);
                if ($baseQty <= 0) {
                    continue;
                }
                $key = \App\Models\ProductVariant::encodeSelection($productId, $variantId);
                $quantities[$key] = [
                    'product_id' => $productId,
                    'variant_id' => $variantId,
                    'qty' => round(($quantities[$key]['qty'] ?? 0) + $baseQty, 3),
                ];
                $cn = $unitService->conversionNote($product, $qty, $selectedUnit, $baseQty);
                if ($cn !== '') {
                    $convNotes[$key][] = $cn;
                }
            }
        }

        if (empty($quantities)) {
            return redirect()->back()
                ->withErrors(['items' => 'Kam az kam ek valid product aur quantity add karein.'])
                ->withInput();
        }

        $reason = $request->input('reason');
        $reasonLabel = $this->reasons()[$reason] ?? 'Direct Stock In';
        $refType = $this->reasonRefType($reason);
        $userNote = trim((string) $request->input('note', ''));
        $note = Str::limit($userNote !== '' ? $reasonLabel . ' - ' . $userNote : $reasonLabel, 250, '');

        $stockService = app(ShopStockService::class);
        $supplierId = $request->filled('supplier_id') ? (int) $request->input('supplier_id') : null;
        $billNo = trim((string) $request->input('bill_no', ''));
        $expiryDate = $request->filled('expiry_date') ? (string) $request->input('expiry_date') : null;

        DB::transaction(function () use ($quantities, $convNotes, $branchId, $refType, $note, $stockService, $supplierId, $billNo, $expiryDate) {
            foreach ($quantities as $key => $entry) {
                $rowNote = $note;
                if (! empty($convNotes[$key])) {
                    $rowNote = Str::limit($note . ' ' . implode(' ', $convNotes[$key]), 250, '');
                }
                $stockService->addStock(
                    $branchId,
                    (int) $entry['product_id'],
                    (float) $entry['qty'],
                    $refType,
                    null,
                    $rowNote,
                    $supplierId,
                    $billNo !== '' ? $billNo : null,
                    $expiryDate,
                    $entry['variant_id'] ? (int) $entry['variant_id'] : null
                );
            }
        });

        $count = count($quantities);
        $message = "Stock In saved successfully for {$count} item(s).";

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => $message,
            ]);
        }

        return redirect()->route('stock_in.index')->with('success', $message);
    }

    /**
     * Shop stock movement / stock-in history.
     */
    public function history(Request $request)
    {
        $branchId = BranchHelper::getActiveBranchId();

        $baseQuery = $this->historyQuery($request, $branchId);

        $totalIn = (clone $baseQuery)->where('type', 'in')->sum('qty');
        $totalOut = (clone $baseQuery)->where('type', 'out')->sum('qty');
        $totalAdjustment = (clone $baseQuery)->where('type', 'adjustment')->sum('qty');
        $totalEntries = (clone $baseQuery)->count();

        $movements = $baseQuery
            ->with(['product.department', 'variant'])
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $products = Product::with(['department', 'activeVariants'])->orderBy('item_name')->get();
        $departments = ProductDepartment::orderBy('name')->get();

        return view('admin_panel.stock.history', compact(
            'movements',
            'products',
            'departments',
            'totalIn',
            'totalOut',
            'totalAdjustment',
            'totalEntries'
        ));
    }

    private function historyQuery(Request $request, int $branchId)
    {
        $query = StockMovement::query()
            ->where('branch_id', $branchId)
            ->where('location_type', ShopStockService::LOCATION_TYPE);

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        if ($request->filled('product_id')) {
            $parsed = \App\Models\ProductVariant::parseSelection($request->product_id);
            if ($parsed['product_id'] > 0) {
                $query->where('product_id', $parsed['product_id']);
                if ($parsed['variant_id']) {
                    $query->where('variant_id', $parsed['variant_id']);
                }
            }
        }

        if ($request->filled('department_id')) {
            $departmentId = (int) $request->department_id;
            $query->whereHas('product', function ($q) use ($departmentId) {
                $q->where('department_id', $departmentId);
            });
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('note', 'like', "%{$s}%")
                    ->orWhere('ref_type', 'like', "%{$s}%");
            });
        }

        return $query;
    }
}
