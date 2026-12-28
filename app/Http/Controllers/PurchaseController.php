<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Inwardgatepass;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnItem;
use App\Models\Stock;
use App\Models\Vendor;
use App\Models\VendorLedger;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PurchaseController extends Controller
{
    /** Keep stocks table in sync for a (branch,warehouse,product) */
    /** Keep warehouse_stocks (or shop_stocks for restaurant) in sync */
    /**
     * Resolve the product variant id from a purchase item color value
     * (JSON or base64 JSON: {variant_id} or {size/name}).
     */
    private function resolveVariantIdFromColor(int $productId, ?string $rawColor): ?int
    {
        if (empty($rawColor)) {
            return null;
        }

        $data = json_decode($rawColor, true);
        if (! is_array($data)) {
            $decoded = base64_decode($rawColor, true);
            $data = $decoded !== false ? json_decode($decoded, true) : null;
        }
        if (! is_array($data)) {
            return null;
        }

        if (! empty($data['variant_id'])) {
            return (int) $data['variant_id'];
        }

        $names = [];
        foreach (['size', 'name'] as $key) {
            if (! empty($data[$key]) && $data[$key] !== '-') {
                $names[] = strtolower(trim((string) $data[$key]));
            }
        }
        if (empty($names)) {
            return null;
        }

        $variants = \App\Models\ProductVariant::where('product_id', $productId)
            ->where('is_active', true)
            ->get(['id', 'name']);

        foreach ($variants as $variant) {
            $vName = strtolower(trim((string) $variant->name));
            foreach ($names as $candidate) {
                if ($vName === $candidate || str_ends_with($vName, ' ' . $candidate)) {
                    return (int) $variant->id;
                }
            }
        }

        return null;
    }

    private function isRestaurantBranchFor(int $branchId): bool
    {
        $branch = \App\Models\Branch::find($branchId);
        if ($branch) {
            return strtolower(trim((string) ($branch->type ?? ''))) === 'restaurant';
        }
        return \App\Helpers\BranchHelper::isRestaurantBranch()
            && $branchId === \App\Helpers\BranchHelper::getActiveBranchId();
    }

    private function basePurchaseQty(float $qty, ?string $unit = null, ?string $rawColor = null): float
    {
        $u = strtolower(trim((string) ($unit ?? '')));
        $factor = 1.0;
        $variant = [];
        if (! empty($rawColor)) {
            $decoded = base64_decode($rawColor, true);
            $variant = $decoded !== false ? json_decode($decoded, true) : null;
            if (! is_array($variant)) {
                $variant = json_decode($rawColor, true);
            }
            if (! is_array($variant)) {
                $variant = [];
            }
            if (! empty($variant['conv_factor']) && (float) $variant['conv_factor'] > 0) {
                $factor = (float) $variant['conv_factor'];
            }
            if ($u === '' && ! empty($variant['unit'])) {
                $u = strtolower(trim((string) $variant['unit']));
            }
        }
        if (in_array($u, ['gm', 'g', 'gram', 'grams'], true)) {
            return $qty / 1000.0;
        }
        return $qty * $factor;
    }

    private function reverseVoucherByRemarks(string $remarks): void
    {
        $vouchers = \App\Models\VoucherMaster::withoutBranch()
            ->where('remarks', $remarks)
            ->get();
        foreach ($vouchers as $voucher) {
            app(\App\Services\JournalEntryService::class)->reverseEntriesForSource($voucher);
            \App\Models\VoucherDetail::where('voucher_master_id', $voucher->id)->delete();
            $voucher->delete();
        }
    }

    private function reversePurchaseVoucher(string $invoiceNo): void
    {
        $this->reverseVoucherByRemarks("Purchase Voucher #{$invoiceNo}");
    }

    private function reversePurchasePaymentVouchers(string $invoiceNo): void
    {
        $this->reverseVoucherByRemarks("Auto-Payment for Purchase #{$invoiceNo}");
    }

    private function purchaseLineKey(int $productId, ?string $rawColor): string
    {
        $variantId = $this->resolveVariantIdFromColor($productId, $rawColor);
        if ($variantId) {
            return $productId . ':' . $variantId;
        }

        return $productId . ':' . (string) $rawColor;
    }

    private function purchaseItemBaseMap($items): array
    {
        $map = [];
        foreach ($items as $item) {
            $productId = (int) $item->product_id;
            if ($productId <= 0) {
                continue;
            }
            $key = $this->purchaseLineKey($productId, $item->color);
            $base = $this->basePurchaseQty((float) $item->qty, $item->unit, $item->color);
            $map[$key] = ($map[$key] ?? 0.0) + $base;
        }

        return $map;
    }

    private function purchaseReturnedBaseMap(int $purchaseId): array
    {
        $rows = DB::table('purchase_return_items as pri')
            ->join('purchase_returns as pr', 'pr.id', '=', 'pri.purchase_return_id')
            ->where('pr.purchase_id', $purchaseId)
            ->select('pri.product_id', 'pri.qty', 'pri.unit', 'pri.color')
            ->get();

        $map = [];
        foreach ($rows as $row) {
            $productId = (int) $row->product_id;
            if ($productId <= 0) {
                continue;
            }
            $key = $this->purchaseLineKey($productId, $row->color);
            $base = $this->basePurchaseQty((float) $row->qty, $row->unit, $row->color);
            $map[$key] = ($map[$key] ?? 0.0) + $base;
        }

        return $map;
    }

    private function adjustVendorLedger(?int $vendorId, float $delta): void
    {
        if (! $vendorId || abs($delta) < 0.00001) {
            return;
        }

        $last = VendorLedger::where('vendor_id', $vendorId)
            ->lockForUpdate()
            ->orderByDesc('id')
            ->first();
        $prev = $last ? (float) $last->closing_balance : 0.0;

        VendorLedger::updateOrCreate(
            ['vendor_id' => $vendorId],
            [
                'admin_or_user_id' => auth()->id(),
                'previous_balance' => $prev,
                'opening_balance' => $last ? $last->opening_balance : 0,
                'closing_balance' => $prev + $delta,
            ]
        );
    }

    private function upsertStocks(int $productId, float $qtyPiecesDelta, int $branchId, int $warehouseId, ?int $supplierId = null, ?string $billNo = null, ?int $refId = null, ?int $variantId = null): void
    {
        if ($this->isRestaurantBranchFor($branchId)) {
            if (abs($qtyPiecesDelta) < 0.0001) {
                return;
            }
            $restBranchId = $branchId;
            $shopStock = app(\App\Services\ShopStockService::class);
            if ($qtyPiecesDelta > 0) {
                $shopStock->addStock(
                    $restBranchId,
                    $productId,
                    $qtyPiecesDelta,
                    'SHOP_STOCK_IN',
                    $refId,
                    'Purchase Stock In',
                    $supplierId,
                    $billNo,
                    null,
                    $variantId
                );
            } else {
                $shopStock->deductStock(
                    $restBranchId,
                    $productId,
                    abs($qtyPiecesDelta),
                    'SHOP_PURCHASE_ROLLBACK',
                    $refId,
                    'Purchase Rollback / Edit / Delete',
                    true,
                    $supplierId,
                    $billNo,
                    null,
                    $variantId
                );
            }

            return;
        }

        // We ignore $branchId as WarehouseStock is warehouse-specific
        $stock = \App\Models\WarehouseStock::where('warehouse_id', $warehouseId)
            ->where('product_id', $productId)
            ->lockForUpdate()
            ->first();

        // Get Product Master Data for Box Calculation
        $product = Product::find($productId);
        $ppb = $product->pieces_per_box > 0 ? $product->pieces_per_box : 1;

        if ($stock) {
            // ✅ Add new pieces directly to existing balance to prevent precision/sync loss
            $stock->total_pieces += $qtyPiecesDelta;
            
            // Recalculate Boxes for display only
            $stock->quantity = $stock->total_pieces / $ppb;
            
            $stock->save();
        } else {
            \App\Models\WarehouseStock::create([
                'warehouse_id' => $warehouseId,
                'product_id' => $productId,
                'total_pieces' => $qtyPiecesDelta,
                'quantity' => $qtyPiecesDelta / $ppb, // Initial Box Qty
                'price' => 0, // Should be fetched from Product or Purchase Item? 
            ]);
        }
    }

    public function index(Request $request)
    {
        $query = Purchase::with(['branch', 'warehouse', 'vendor', 'items', 'returns']);

        if ($request->has('status') && $request->status != 'all') {
            $query->where('status_purchase', $request->status);
        }

        // Apply Date Filters
        if ($request->filled('from_date')) {
            $query->whereDate('purchase_date', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $query->whereDate('purchase_date', '<=', $request->to_date);
        }

        // Apply Mobile Number Filter
        if ($request->filled('mobile_no')) {
            $query->whereHas('vendor', function ($q) use ($request) {
                $q->where('mobile', 'like', "%{$request->mobile_no}%");
            });
        }

        // Apply Bill No (Invoice No / ID) Filter
        if ($request->filled('bill_no')) {
            $query->where(function ($q) use ($request) {
                $q->where('invoice_no', 'like', "%{$request->bill_no}%")
                  ->orWhere('id', 'like', "%{$request->bill_no}%");
            });
        }

        // Apply M.Bill # (Note) Filter
        if ($request->filled('reference')) {
            $query->where('note', 'like', "%{$request->reference}%");
        }

        // Apply Vendor Filter
        if ($request->filled('vendor_id')) {
            $query->where('vendor_id', $request->vendor_id);
        }

        // Order By
        $orderBy = $request->input('order_by', 'purchase_date');
        if ($orderBy === 'invoice_no') {
            $query->orderBy('invoice_no', 'desc');
        } else {
            $query->orderBy('purchase_date', 'desc');
        }

        $Purchase = $query->get();
        
        // Calculate updated amounts after returns
        $Purchase->each(function ($purchase) {
            // Calculate total returned amount for this purchase
            $totalReturned = $purchase->returns->sum('net_amount');
            
            // Store calculated values as attributes
            $purchase->total_returned = $totalReturned;
            $purchase->updated_net_amount = max(0, $purchase->net_amount - $totalReturned);
            $purchase->updated_due_amount = max(0, $purchase->due_amount - $totalReturned);
            
            // Check if fully returned
            $purchase->is_fully_returned = $purchase->net_amount > 0 && $totalReturned >= $purchase->net_amount;
            $purchase->has_partial_return = $totalReturned > 0 && $totalReturned < $purchase->net_amount;
        });

        // If AJAX request, return only table rows partial
        if ($request->ajax()) {
            return response()->json([
                'html' => view('admin_panel.purchase.partials.purchase_table_body', compact('Purchase'))->render()
            ]);
        }

        // Load all vendors for filter dropdown
        $vendors = Vendor::orderBy('name')->get();

        return view('admin_panel.purchase.index', compact('Purchase', 'vendors'));
    }

    public function addBill($gatepassId)
    {
        // Fetch the gatepass along with its related items and products
        $gatepass = InwardGatepass::with('items.product')->findOrFail($gatepassId);

        // Pass the gatepass data to the view
        return view('admin_panel.inward.add_bill', compact('gatepass'));
    }

    public function add_purchase()
    {
        // $userId = Auth::id();
        $Purchase = Purchase::get();
        $Vendor = Vendor::get();
        $Warehouse = Warehouse::get();
        // Filter accounts to only show Cash (1) and Bank (2) heads to prevent logic errors
        $accounts = \App\Models\Account::whereHas('head', function($q) {
            $q->whereIn('name', ['Cash', 'Bank']);
        })->where('status', 1)->orderBy('title')->get();

        $lastInvoice = Purchase::latest('id')->value('invoice_no');
        $nextInvoice = $lastInvoice
            ? 'PUR-'.str_pad(((int) preg_replace('/[^0-9]/', '', $lastInvoice)) + 1, 3, '0', STR_PAD_LEFT)
            : 'PUR-001';

        // Return new V2 view
        return view('admin_panel.purchase.add_purchase_v2', compact('Vendor', 'Warehouse', 'Purchase', 'accounts', 'nextInvoice'));
    }
    public function quickCreate()
    {
        $Vendor = Vendor::get();
        $Warehouse = Warehouse::get();
        $accounts = \App\Models\Account::whereHas('head', function($q) {
            $q->whereIn('name', ['Cash', 'Bank']);
        })->where('status', 1)->orderBy('title')->get();
        
        $categories = \App\Models\Category::get();

        $balanceService = app(\App\Services\BalanceService::class);
        $apId = $balanceService->getAccountsPayableId();
        $vendorBalances = \App\Models\JournalEntry::where('party_type', \App\Models\Vendor::class)
            ->where('account_id', $apId)
            ->selectRaw('party_id, COALESCE(SUM(credit) - SUM(debit), 0) as balance')
            ->groupBy('party_id')
            ->pluck('balance', 'party_id')
            ->toArray();

        return view('admin_panel.purchase.quick_create', compact('Vendor', 'Warehouse', 'accounts', 'categories', 'vendorBalances'));
    }

    public function quickSearchProducts(Request $request)
    {
        $term = trim($request->get('q', ''));
        if (empty($term)) {
            return response()->json([]);
        }

        $products = Product::with(['category_relation', 'sub_category_relation'])
            ->where('is_active', true)
            ->where(function ($q) use ($term) {
                $q->where('item_name', 'like', "%{$term}%")
                  ->orWhere('item_code', 'like', "%{$term}%")
                  ->orWhere('barcode_path', 'like', "%{$term}%");
            })
            ->limit(20)
            ->get();

        $results = $products->map(function ($p) use ($term) {
            $variants = [];
            if ($p->color) {
                try {
                    $parsed = is_string($p->color) ? json_decode($p->color, true) : $p->color;
                    if (is_array($parsed)) {
                        $variants = $parsed;
                    }
                } catch (\Exception $e) {}
            }

            $isExactMatch = strtolower(trim($p->item_name)) === strtolower($term) || strtolower(trim($p->item_code)) === strtolower($term);

            return [
                'id' => $p->id,
                'item_code' => $p->item_code,
                'item_name' => $p->item_name,
                'category_id' => $p->category_id,
                'category_name' => $p->category_relation->name ?? '',
                'sub_category_id' => $p->sub_category_id,
                'sub_category_name' => $p->sub_category_relation->name ?? '',
                'purchase_price' => (float) ($p->purchase_price_per_piece ?? 0),
                'sale_price' => (float) ($p->sale_price_per_piece ?? 0),
                'variants' => $variants,
                'is_exact' => $isExactMatch,
            ];
        });

        return response()->json($results);
    }

    public function quickStore(Request $request)
    {
        try {
            $validated = $request->validate([
                'vendor_id' => 'nullable',
                'new_vendor_name' => 'nullable|string',
                'opening_balance' => 'nullable|numeric',
                'product_id' => 'nullable|exists:products,id',
                'category_id' => 'required',
                'sub_category_id' => 'nullable',
                'base_product_name' => 'required|string',
                'payment_account_id' => 'nullable|exists:accounts,id',
                'payment_amount' => 'nullable|numeric|min:0',
                
                'variant_size' => 'required|array|min:1',
                'variant_color' => 'required|array|min:1',
                'variant_barcode' => 'nullable|array',
                'qty' => 'required|array|min:1',
                'qty.*' => 'required|numeric|min:0',
                'purchase_price' => 'required|array',
                'purchase_price.*' => 'required|numeric|min:0',
                'sale_price' => 'required|array',
                'sale_price.*' => 'required|numeric|min:0',
            ]);

            $hasPositiveQty = false;
            foreach ($validated['qty'] as $q) {
                if ((float)$q > 0) {
                    $hasPositiveQty = true;
                    break;
                }
            }

            if (!$hasPositiveQty) {
                if ($request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Please enter a quantity greater than 0 for at least one variant.',
                        'errors' => ['qty' => ['At least one variant must have quantity greater than 0.']]
                    ], 422);
                }
                return back()->withErrors(['qty' => 'At least one variant must have quantity greater than 0.'])->withInput();
            }
        } catch (\Illuminate\Validation\ValidationException $e) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'errors' => $e->errors(), 'message' => 'Validation Error'], 422);
            }
            throw $e;
        }

        $purchase = DB::transaction(function () use ($validated, $request) {
            // 1. Resolve Vendor
            $vendorId = $validated['vendor_id'] ?? null;
            if (!$vendorId && !empty($validated['new_vendor_name'])) {
                $vendor = Vendor::create([
                    'name' => $validated['new_vendor_name'],
                    'status' => 1
                ]);
                $vendorId = $vendor->id;

                if (!empty($validated['opening_balance']) && $validated['opening_balance'] != 0) {
                    \App\Models\VendorLedger::create([
                        'vendor_id' => $vendorId,
                        'admin_or_user_id' => auth()->id() ?? 1,
                        'previous_balance' => 0,
                        'opening_balance' => 0,
                        'closing_balance' => (float)$validated['opening_balance']
                    ]);
                }
            }

            // 2. Create Header
            $lastInvoice = Purchase::latest('id')->value('invoice_no');
            $nextInvoice = $lastInvoice
                ? 'PUR-'.str_pad(((int) preg_replace('/[^0-9]/', '', $lastInvoice)) + 1, 3, '0', STR_PAD_LEFT)
                : 'PUR-001';

            $isRestaurant = \App\Helpers\BranchHelper::isRestaurantBranch();
            $purchaseBranchId = $isRestaurant ? \App\Helpers\BranchHelper::getActiveBranchId() : 1;
            $purchaseWarehouseId = $isRestaurant
                ? (int) (Warehouse::query()->orderBy('id')->value('id') ?? 1)
                : 1;

            $purchase = Purchase::create([
                'branch_id' => $purchaseBranchId,
                'warehouse_id' => $purchaseWarehouseId, // Default warehouse
                'vendor_id' => $vendorId,
                'purchase_date' => now(),
                'invoice_no' => $nextInvoice,
                'note' => 'Quick Purchase: ' . $validated['base_product_name'],
                'subtotal' => 0,
                'discount' => 0,
                'extra_cost' => 0,
                'net_amount' => 0,
                'paid_amount' => 0,
                'due_amount' => 0,
                'status_purchase' => 'draft',
            ]);

            $subtotal = 0;
            $baseName = $validated['base_product_name'];
            $sizes = $request->variant_size;
            $colors = $request->variant_color;
            $barcodes = $request->variant_barcode ?? [];
            $qtys = $validated['qty'];
            $pPrices = $validated['purchase_price'];
            $sPrices = $validated['sale_price'];

            // 3. Build Catalog Variants (All defined variants in table to persist to product catalog)
            $catalogVariants = [];
            foreach ($sizes as $i => $sizeStr) {
                $sizeVal = trim($sizeStr ?? '');
                $colorVal = trim($colors[$i] ?? '');
                if ($sizeVal === '' && $colorVal === '') continue;

                $barcodeVal = trim($barcodes[$i] ?? '');
                if (empty($barcodeVal)) {
                    $barcodeVal = (string) rand(100000, 999999);
                }

                $catalogVariants[] = [
                    'name' => $baseName, // Ensure name is set for POS display
                    'size' => $sizeVal,
                    'color' => $colorVal,
                    'sale_price' => (float) ($sPrices[$i] ?? 0),
                    'wholesale_price' => (float) ($sPrices[$i] ?? 0),
                    'purch_price' => (float) ($pPrices[$i] ?? 0),
                    'weight_per_piece' => 0,
                    'stock' => 0,
                    'barcode' => $barcodeVal,
                    'conv_factor' => 1,
                    'is_base_variant' => ($i === 0 ? 1 : 0),
                    'unit' => 'Pcs',
                ];
            }

            // 3. Resolve Product (Existing vs New)
            if (!empty($validated['product_id'])) {
                $product = Product::findOrFail($validated['product_id']);

                // Merge variants into existing product
                $existingVariants = [];
                if ($product->color) {
                    $parsed = is_string($product->color) ? json_decode($product->color, true) : $product->color;
                    if (is_array($parsed)) {
                        $existingVariants = $parsed;
                    }
                }

                foreach ($catalogVariants as $inVar) {
                    $matched = false;
                    foreach ($existingVariants as &$exVar) {
                        $exSize = $exVar['size'] ?? '';
                        $exColor = $exVar['color'] ?? '';
                        if (strcasecmp(trim($exSize), trim($inVar['size'])) === 0 && strcasecmp(trim($exColor), trim($inVar['color'])) === 0) {
                            $exVar['sale_price'] = $inVar['sale_price'];
                            $exVar['purch_price'] = $inVar['purch_price'];
                            if (!empty($inVar['barcode'])) {
                                $exVar['barcode'] = $inVar['barcode'];
                            }
                            $matched = true;
                            break;
                        }
                    }
                    unset($exVar);

                    if (!$matched) {
                        $existingVariants[] = $inVar;
                    }
                }

                $product->color = json_encode(array_values($existingVariants));
                if (!empty($validated['category_id'])) {
                    $product->category_id = $validated['category_id'];
                }
                if (!empty($validated['sub_category_id'])) {
                    $product->sub_category_id = $validated['sub_category_id'];
                }
                $product->save();
            } else {
                // Create ONE master Product
                $lastProduct = Product::orderBy('id', 'desc')->first();
                $nextCode = $lastProduct ? ('ITEM-'.str_pad($lastProduct->id + 1, 4, '0', STR_PAD_LEFT)) : 'ITEM-0001';
                $masterBarcode = (!empty($catalogVariants) && !empty($catalogVariants[0]['barcode']))
                    ? $catalogVariants[0]['barcode']
                    : (string) rand(100000000000, 999999999999);

                $product = Product::create([
                    'item_name' => $baseName,
                    'category_id' => $validated['category_id'] ?? null,
                    'sub_category_id' => $validated['sub_category_id'] ?? null,
                    'color' => json_encode($catalogVariants), // Store all defined variants in catalog!
                    'item_code' => $nextCode,
                    'barcode_path' => $masterBarcode,
                    'purchase_price_per_piece' => (float) ($pPrices[0] ?? 0),
                    'sale_price_per_piece' => (float) ($sPrices[0] ?? 0),
                    'size_mode' => 'pieces',
                    'total_m2' => 0,
                    'is_active' => 1
                ]);
            }

            // 4. Create Purchase Items linking to the single master Product
            foreach ($sizes as $i => $sizeStr) {
                $qty = (float) $qtys[$i];
                $pPrice = (float) $pPrices[$i];
                if ($qty <= 0) continue;

                $colorStr = $colors[$i];
                $barcodeStr = $barcodes[$i] ?? ($catalogVariants[$i]['barcode'] ?? '');
                $lineTotal = $qty * $pPrice;

                // Create Purchase Item
                PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $product->id, // All point to the same master product
                    'price' => $pPrice,
                    'qty' => $qty,
                    'line_total' => $lineTotal,
                    // Store variant info in color field for the PurchaseItem as JSON
                    'color' => json_encode([
                        'size' => $sizeStr,
                        'color' => $colorStr,
                        'barcode' => $barcodeStr
                    ]), 
                    'size_mode' => 'pieces',
                    'pieces_per_box' => 1,
                ]);

                $subtotal += $lineTotal;
            }

            $purchase->update([
                'subtotal' => $subtotal,
                'net_amount' => $subtotal,
                'due_amount' => $subtotal,
            ]);

            // 4. Approve (Stock + Ledgers)
            $purchase->load('items');
            $this->approvePurchase($purchase);

            // 5. Payment
            if (!empty($validated['payment_account_id']) && $validated['payment_amount'] > 0) {
                $transactionService = app(\App\Services\TransactionService::class);
                $transactionService->createPaymentForPurchase(
                    $purchase,
                    [$validated['payment_account_id']],
                    [$validated['payment_amount']]
                );
            }

            return $purchase;
        });

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Quick Purchase saved successfully!',
                'redirect_url' => route('Purchase.home'),
            ]);
        }

        return redirect()->route('Purchase.home')->with('success', 'Quick Purchase saved successfully!');
    }

    private function approvePurchase(Purchase $purchase): void
    {
        DB::transaction(function () use ($purchase) {
            $fresh = Purchase::with('items')->lockForUpdate()->findOrFail($purchase->id);
            if ($fresh->status_purchase !== 'draft') {
                return;
            }

            $branchId = (int) ($fresh->branch_id ?: \App\Helpers\BranchHelper::getActiveBranchId());
            $warehouseId = (int) $fresh->warehouse_id;
            $isRestaurant = $this->isRestaurantBranchFor($branchId);
            $hasGatepass = \App\Models\InwardGatepass::where('purchase_id', $fresh->id)->exists();

            if (! $hasGatepass) {
                $movRows = [];
                foreach ($fresh->items as $item) {
                    $baseQty = $this->basePurchaseQty((float) $item->qty, $item->unit, $item->color);
                    if (! $isRestaurant) {
                        $movRows[] = [
                            'product_id' => $item->product_id,
                            'type' => 'in',
                            'qty' => $baseQty,
                            'ref_type' => 'PURCHASE',
                            'ref_id' => $fresh->id,
                            'note' => 'Purchase Confirmed',
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                    }
                    $this->upsertStocks(
                        (int) $item->product_id,
                        +$baseQty,
                        $branchId,
                        $warehouseId,
                        $fresh->vendor_id,
                        $fresh->invoice_no,
                        $fresh->id,
                        $this->resolveVariantIdFromColor((int) $item->product_id, $item->color)
                    );
                }
                if (! $isRestaurant && ! empty($movRows)) {
                    DB::table('stock_movements')->insert($movRows);
                }
            }

            // 2. Vendor Ledger
            $netAmount = (float) $fresh->net_amount;
            if ($fresh->vendor_id) {
                $prevClosing = (float) (\App\Models\VendorLedger::where('vendor_id', $fresh->vendor_id)
                    ->lockForUpdate()
                    ->latest('id')
                    ->value('closing_balance') ?? 0);

                \App\Models\VendorLedger::updateOrCreate(
                    ['vendor_id' => $fresh->vendor_id],
                    [
                        'admin_or_user_id' => auth()->id(),
                        'previous_balance' => $prevClosing,
                        'opening_balance' => $prevClosing,
                        'closing_balance' => $prevClosing + $netAmount,
                    ]
                );
            }

            // 3. Accounting (failures must propagate so caller can rollback)
            app(\App\Services\TransactionService::class)->createPurchaseVoucher($fresh);

            $fresh->update(['status_purchase' => 'approved']);
            $purchase->status_purchase = 'approved';
            $purchase->setRawAttributes($fresh->getAttributes(), true);
        });
    }

    public function confirm($id)
    {
        DB::transaction(function () use ($id) {
            $purchase = Purchase::with('items')->lockForUpdate()->findOrFail($id);
            if ($purchase->status_purchase !== 'draft') {
                return; // already approved or invalid state
            }

            $this->approvePurchase($purchase);
        });

        if (request()->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Purchase confirmed successfully.',
                'invoice_url' => route('purchase.invoice', $id),
                'redirect_url' => route('Purchase.home'),
            ]);
        }

        return redirect()->back()->with('success', 'Purchase confirmed successfully.');
    }

    public function bulkAdditionalDiscount(Request $request)
    {
        $request->validate([
            'purchase_ids' => 'required|array',
            'purchase_ids.*' => 'exists:purchases,id',
            'discount_percentage' => 'required|numeric|min:0|max:100',
        ]);

        $purchaseIds = $request->purchase_ids;
        $percentage = (float)$request->discount_percentage;

        try {
            DB::transaction(function () use ($purchaseIds, $percentage) {
                foreach ($purchaseIds as $id) {
                    $purchase = Purchase::findOrFail($id);
                    
                    // Original net amount is the current net_amount + current additional_discount
                    $originalNet = (float)$purchase->net_amount + (float)$purchase->additional_discount;
                    
                    // Calculate absolute discount based on user-supplied percentage
                    $newAdditionalDiscount = round($originalNet * ($percentage / 100), 2);
                    
                    $oldAdditionalDiscount = (float)$purchase->additional_discount;
                    $diff = $newAdditionalDiscount - $oldAdditionalDiscount;

                    if ($diff != 0) {
                        // Update purchase record
                        $purchase->additional_discount = $newAdditionalDiscount;
                        $purchase->net_amount = max(0, $purchase->net_amount - $diff);
                        $purchase->due_amount = max(0, $purchase->due_amount - $diff);
                        $purchase->save();

                        // If approved, update ledger & journal entries
                        if ($purchase->status_purchase === 'approved') {
                            // 1. Adjust legacy VendorLedger closing balance
                            $vendorLedger = \App\Models\VendorLedger::where('vendor_id', $purchase->vendor_id)->first();
                            if ($vendorLedger) {
                                $vendorLedger->closing_balance -= $diff;
                                $vendorLedger->save();
                            }

                            // 2. Adjust Journal Vouchers
                            $voucher = \App\Models\VoucherMaster::where('remarks', "Purchase Voucher #{$purchase->invoice_no}")->first();
                            if ($voucher) {
                                $voucher->total_amount = max(0, $voucher->total_amount - $diff);
                                $voucher->save();

                                $balanceService = app(\App\Services\BalanceService::class);
                                $expenseAccountId = $balanceService->getPurchaseExpenseId();
                                $apAccountId = $balanceService->getAccountsPayableId();

                                // Update debit for expense
                                \App\Models\JournalEntry::where('source_type', \App\Models\VoucherMaster::class)
                                    ->where('source_id', $voucher->id)
                                    ->where('account_id', $expenseAccountId)
                                    ->update(['debit' => $purchase->net_amount]);

                                // Update credit for accounts payable
                                \App\Models\JournalEntry::where('source_type', \App\Models\VoucherMaster::class)
                                    ->where('source_id', $voucher->id)
                                    ->where('account_id', $apAccountId)
                                    ->update(['credit' => $purchase->net_amount]);
                            }
                        }
                    }
                }
            });

            return response()->json([
                'status' => 'success',
                'message' => 'Additional discount percentage applied successfully.'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    public function store(Request $request, $gatepassId = null)
    {
        // (A) Gatepass fetch if provided
        $gatepass = null;
        if ($gatepassId) {
            $gatepass = \App\Models\InwardGatepass::with('purchase')->findOrFail($gatepassId);
            if ($gatepass->purchase) {
                if ($request->ajax()) {
                    return response()->json(['success' => false, 'message' => 'Gatepass already has a bill.'], 422);
                }

                return back()->with('error', 'This gatepass already has an associated bill.');
            }
        }

        // (B) Validation
        try {
            $validated = $request->validate([
                'invoice_no' => 'nullable|string',
                'vendor_id' => 'required|exists:vendors,id',
                'purchase_date' => 'nullable|date',
                'branch_id' => 'nullable|exists:branches,id',
                'warehouse_id' => 'required|exists:warehouses,id',
                'note' => 'nullable|string',
                'discount' => 'nullable|numeric|min:0',
                'extra_cost' => 'nullable|numeric|min:0',
                'product_id' => 'array',
                'product_id.*' => 'nullable|string|max:64',
                'qty' => 'array',
                'qty.*' => 'nullable|required_with:product_id.*|numeric|min:0.01',
                'price' => 'array',
                'price.*' => 'nullable|required_with:product_id.*|numeric|min:0',
                'price_per_carton' => 'array',
                'price_per_carton.*' => 'nullable|numeric|min:0',
                'unit' => 'array',
                'unit.*' => 'nullable|required_with:product_id.*|string',
                'item_discount' => 'nullable|array',
                'item_discount.*' => 'nullable|numeric|min:0',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'active' => false, 'errors' => $e->errors(), 'message' => 'Validation Error'], 422);
            }
            throw $e;
        }

        // Wrap in transaction... to allow returning $purchase outside
        $purchase = DB::transaction(function () use ($validated, $request, $gatepass) {

            // invoice number
            $lastInvoice = Purchase::latest('id')->value('invoice_no');
            $nextInvoice = $lastInvoice
                ? 'PUR-'.str_pad(((int) preg_replace('/[^0-9]/', '', $lastInvoice)) + 1, 3, '0', STR_PAD_LEFT)
                : 'PUR-001';

            $branchId = \App\Helpers\BranchHelper::isRestaurantBranch()
                ? \App\Helpers\BranchHelper::getActiveBranchId()
                : (int) ($validated['branch_id'] ?? 1);
            $warehouseId = (int) $validated['warehouse_id'];

            // Status Logic
            $status = ($request->action === 'save_only') ? 'draft' : 'approved';

            // create header
            $purchase = Purchase::create([
                'branch_id' => $branchId,
                'warehouse_id' => $warehouseId,
                'vendor_id' => $validated['vendor_id'] ?? null,
                'purchase_date' => $validated['purchase_date'] ?? now(),
                'invoice_no' => $validated['invoice_no'] ?? $nextInvoice,
                'note' => $validated['note'] ?? null,
                'subtotal' => 0,
                'discount' => 0,
                'extra_cost' => 0,
                'net_amount' => 0,
                'paid_amount' => 0,
                'due_amount' => 0,
                'status_purchase' => 'draft',
            ]);

            $subtotal = 0;
            $pids = $validated['product_id'] ?? [];
            $qtys = $validated['qty'] ?? [];
            $prices = $validated['price'] ?? [];
            $cartonPrices = $validated['price_per_carton'] ?? [];
            $units = $validated['unit'] ?? [];
            $itemDiscs = $validated['item_discount'] ?? [];

            // Snapshot fields
            $sizeModes = $request->size_mode ?? [];
            $ppbs = $request->pieces_per_box ?? [];
            $ppm2 = $request->pieces_per_m2 ?? [];
            $boxesQtys = $request->boxes_qty ?? [];
            $looseQtys = $request->loose_qty ?? [];
            $lengths = $request->length ?? [];
            $widths = $request->width ?? [];

            foreach ($pids as $i => $rawPid) {
                $parsedSel = \App\Models\ProductVariant::parseSelection($rawPid ?? '');
                $pid = $parsedSel['product_id'];
                $selVariantId = $parsedSel['variant_id'];
                $qty = (float) ($qtys[$i] ?? 0);
                $price = (float) ($prices[$i] ?? 0);
                if (! $pid || $qty <= 0 || $price < 0) {
                    continue;
                }

                $colorPayload = $request->color[$i] ?? null;
                if ($selVariantId && empty($colorPayload)) {
                    $vRow = \App\Models\ProductVariant::where('id', $selVariantId)->where('product_id', $pid)->first();
                    if ($vRow) {
                        $colorPayload = base64_encode(json_encode([
                            'variant_id' => $vRow->id,
                            'name' => $vRow->name,
                            'size' => $vRow->name,
                            'color' => '-',
                        ]));
                    }
                }

                $discPercent = (float) ($itemDiscs[$i] ?? 0);
                $unit = $units[$i] ?? null;

                // Calculate Line Total matching Frontend Logic
                $curSizeMode = $sizeModes[$i] ?? null;
                $curPPM2 = (float) ($ppm2[$i] ?? 0); // This is actually m2_per_piece if by_size

                if ($curSizeMode === 'by_size') {
                    // Frontend: pieces_per_m2 * totalPieces * price
                    // where pieces_per_m2 is effectively m2 per piece, and price is price per m2
                    $grossTotal = $curPPM2 * $qty * $price;
                } else {
                    // Standard: pieces * price_per_piece
                    $grossTotal = $qty * $price;
                }

                // Calculate absolute discount from percentage
                $discAmount = $grossTotal * ($discPercent / 100);
                $lineTotal = $grossTotal - $discAmount;

                PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $pid,
                    'unit' => $unit,
                    'price' => $price,
                    'item_discount' => $discAmount, // Store calculated amount
                    'qty' => $qty,
                    'line_total' => $lineTotal, // Fixed logic
                    'color' => $colorPayload, // Save variant details

                    // Snapshots
                    'size_mode' => $sizeModes[$i] ?? null,
                    'pieces_per_box' => $ppbs[$i] ?? 1,
                    'pieces_per_m2' => $ppm2[$i] ?? 0,
                    'boxes_qty' => $boxesQtys[$i] ?? 0,
                    'loose_qty' => $looseQtys[$i] ?? 0,
                    'length' => $lengths[$i] ?? null,
                    'width' => $widths[$i] ?? null,
                ]);

                $subtotal += $lineTotal;
            }

            // totals
            $discount = (float) ($request->discount ?? 0);
            $extraCost = (float) ($request->extra_cost ?? 0);
            $netAmount = ($subtotal - $discount) + $extraCost;

            $purchase->update([
                'subtotal' => $subtotal,
                'discount' => $discount,
                'additional_discount' => $discount,
                'extra_cost' => $extraCost,
                'net_amount' => $netAmount,
                'due_amount' => $netAmount,
            ]);

            // If NOT draft, run full approval
            if ($status === 'approved') {
                $purchase->load('items'); // Load items for approval logic logic

                $this->approvePurchase($purchase); // Basic Stock + Ledger + Voucher

                // B. Record Payment (Only available in immediate Request)
                $transactionService = app(\App\Services\TransactionService::class);
                $paymentAccountIds = $request->input('payment_account_id', []);
                $paymentAmounts = $request->input('payment_amount', []);

                if (! empty(array_filter($paymentAccountIds))) {
                    $transactionService->createPaymentForPurchase(
                        $purchase,
                        $paymentAccountIds,
                        $paymentAmounts
                    );
                }
            }

            // link gatepass -> purchase (and keep status)
            if ($gatepass) {
                $gatepass->purchase_id = $purchase->id;
                $gatepass->status = 'linked';
                $gatepass->save();
            }

            return $purchase;
        });

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Purchase saved successfully.',
                'invoice_url' => route('purchase.invoice', $purchase->id),
                'redirect_url' => route('Purchase.home'),
            ]);
        }

        return redirect()->route('Purchase.home')->with('success', 'Purchase saved successfully.');
    }

    // public function store(Request $request)
    // {
    //     // ✅ Validation
    //     $validated = $request->validate([
    //         'invoice_no'     => 'nullable|string',
    //         'vendor_id'      => 'nullable|exists:vendors,id',
    //         'purchase_date'  => 'nullable|date',
    //         'warehouse_id'   => 'nullable|exists:warehouses,id',
    //         'note'           => 'nullable|string',
    //         'discount'       => 'nullable|numeric|min:0',
    //         'extra_cost'     => 'nullable|numeric|min:0',

    //         // Purchase Items
    //         'product_id'       => 'nullable|array',
    //         'product_id.*'     => 'nullable|exists:products,id',
    //         'qty'              => 'nullable|array',
    //         'qty.*'            => 'nullable|numeric|min:1',
    //         'price'            => 'nullable|array',
    //         'price.*'          => 'nullable|numeric|min:0',
    //         'unit'             => 'nullable|array',
    //         'unit.*'           => 'nullable|string',
    //         'item_discount'    => 'nullable|array',
    //         'item_discount.*'  => 'nullable|numeric|min:0',
    //     ]);

    //     DB::transaction(function () use ($validated, $request) {

    //         // 🧾 Generate Next Invoice No
    //         $lastInvoice = Purchase::latest()->value('invoice_no');
    //         $nextInvoice = $lastInvoice
    //             ? 'INV-' . str_pad(((int) filter_var($lastInvoice, FILTER_SANITIZE_NUMBER_INT)) + 1, 5, '0', STR_PAD_LEFT)
    //             : 'INV-00001';

    //         // ✍️ Create Purchase with temporary values
    //         $purchase = Purchase::create([
    //             'branch_id'     => auth()->user()->id,
    //             'warehouse_id'  => $validated['warehouse_id'],
    //             'vendor_id'     => $validated['vendor_id'] ?? null,
    //             'purchase_date' => $validated['purchase_date'] ?? now(),
    //             'invoice_no'    => $validated['invoice_no'] ?? $nextInvoice,
    //             'note'          => $validated['note'] ?? null,
    //             'subtotal'      => 0,
    //             'discount'      => 0,
    //             'extra_cost'    => 0,
    //             'net_amount'    => 0,
    //             'paid_amount'   => 0,
    //             'due_amount'    => 0,
    //         ]);

    //         $subtotal = 0;

    //         // 🧾 Purchase Items
    //         $productIds = $validated['product_id'] ?? [];
    //         foreach ($productIds as $index => $productId) {
    //             $qty   = $validated['qty'][$index] ?? null;
    //             $price = $validated['price'][$index] ?? null;

    //             if (empty($productId) || empty($qty) || empty($price)) {
    //                 continue;
    //             }

    //             $disc = $validated['item_discount'][$index] ?? 0; // ✅ Correct name
    //             $unit = $validated['unit'][$index] ?? null;

    //             $lineTotal = ($price * $qty) - $disc;

    //             PurchaseItem::create([
    //                 'purchase_id'   => $purchase->id,
    //                 'product_id'    => $productId,
    //                 'unit'          => $unit,
    //                 'price'         => $price,
    //                 'item_discount' => $disc,
    //                 'qty'           => $qty,
    //                 'line_total'    => $lineTotal,
    //             ]);

    //             $subtotal += $lineTotal;

    //             // 📦 Update Stock
    //             $stock = Stock::where('branch_id', auth()->user()->id)
    //                 ->where('warehouse_id', $validated['warehouse_id'])
    //                 ->where('product_id', $productId)
    //                 ->first();

    //             if ($stock) {
    //                 $stock->qty += $qty;
    //                 $stock->save();
    //             } else {
    //                 Stock::create([
    //                     'branch_id'     => auth()->user()->id,
    //                     'warehouse_id'  => $validated['warehouse_id'],
    //                     'product_id'    => $productId,
    //                     'qty'           => $qty,
    //                 ]);
    //             }
    //         }

    //         // 💵 Final Calculations (use values from request safely)
    //         $discount   = $request->discount ?? 0;
    //         $extraCost  = $request->extra_cost ?? 0;
    //         $netAmount  = ($subtotal - $discount) + $extraCost;

    //         $purchase->update([
    //             'subtotal'    => $subtotal,
    //             'discount'    => $discount,
    //             'extra_cost'  => $extraCost,
    //             'net_amount'  => $netAmount,
    //             'due_amount'  => $netAmount,
    //         ]);

    //         // 📘 Vendor Ledger Update
    //         $previousBalance = VendorLedger::where('vendor_id', $validated['vendor_id'])
    //             ->value('closing_balance') ?? 0;

    //         $newClosingBalance = $previousBalance + $netAmount;

    //         VendorLedger::updateOrCreate(
    //             ['vendor_id' => $validated['vendor_id']],
    //             [
    //                 'vendor_id'         => $validated['vendor_id'],
    //                 'admin_or_user_id'  => auth()->id(),
    //                 'previous_balance'  => $subtotal,
    //                 'closing_balance'   => $newClosingBalance,
    //             ]
    //         );
    //     });

    //     return back()->with('success', 'Purchase saved successfully!');
    // }

    // public function store(Request $request)
    // {

    //         $validated = $request->validate([
    //             'invoice_no'     => 'nullable|string',
    //             'vendor_id'      => 'nullable|exists:vendors,id',
    //             // 'branch_id'      => 'required|exists:branches,id',
    //             'purchase_date'  => 'nullable|date',
    //             'warehouse_id'   => 'nullable|exists:warehouses,id',
    //             'note'           => 'nullable|string',
    //     'discount'       => 'nullable|numeric|min:0',
    //     'extra_cost'     => 'nullable|numeric|min:0',

    //             // Purchase Items
    //             'product_id'     => 'nullable|array',
    //             'product_id.*'   => 'nullable|exists:products,id',
    //             'qty'            => 'nullable|array',
    //             'qty.*'          => 'nullable|numeric|min:1',
    //             'price'          => 'nullable|array',
    //             'price.*'        => 'nullable|numeric|min:0',
    //             'unit'           => 'nullable|array',
    //             'unit.*'         => 'nullable|string',
    //             'item_discount'  => 'nullable|array',
    //             'item_discount.*'=> 'nullable|numeric|min:0',
    //         ]);
    // DB::transaction(function () use ($validated) {

    //     $lastInvoice = Purchase::latest()->value('invoice_no');

    //     $nextInvoice = $lastInvoice
    //         ? 'INV-' . str_pad(((int) filter_var($lastInvoice, FILTER_SANITIZE_NUMBER_INT)) + 1, 5, '0', STR_PAD_LEFT)
    //         : 'INV-00001';

    //     // 1️⃣ Create purchase
    //     $purchase = Purchase::create([
    //         'branch_id'     => Auth()->user()->id,
    //         'warehouse_id'  => $validated['warehouse_id'],
    //         'vendor_id'     => $validated['vendor_id'] ?? null,
    //         'purchase_date' => $validated['purchase_date'] ?? now(),
    //         'invoice_no'    => $validated['invoice_no'] ?? $nextInvoice,
    //         'note'          => $validated['note'] ?? null,
    //         'subtotal'      => $validated['subtotal'] ?? 0,
    //         'discount'      => $validated['discount'] ?? 0,
    //         'extra_cost'    => $validated['extra_cost'] ?? 0,
    //         'net_amount'    => $validated['net_amount'] ?? 0,
    //         'paid_amount'   => 0,
    //         'due_amount'    => 0,

    //     ]);

    //     $subtotal = 0;

    //     // 2️⃣ Loop & filter rows
    //     $productIds = $validated['product_id'] ?? [];
    //     foreach ($productIds as $index => $productId) {
    //         $qty   = $validated['qty'][$index] ?? null;
    //         $price = $validated['price'][$index] ?? null;

    //         // Skip row if any essential field is empty
    //         if (empty($productId) || empty($qty) || empty($price)) {
    //             continue;
    //         }

    //         $disc = $validated['item_disc'][$index] ?? 0;
    //         $unit = $validated['unit'][$index] ?? null;

    //         $lineTotal = ($price * $qty) - $disc;

    //         // Save item
    //         PurchaseItem::create([
    //             'purchase_id'   => $purchase->id,
    //             'product_id'    => $productId,
    //             'unit'          => $unit,
    //             'price'         => $price,
    //             'item_discount' => $disc,
    //             'qty'           => $qty,
    //             'line_total'    => $lineTotal,
    //         ]);

    //         $subtotal += $lineTotal;

    //         // 3️⃣ Update stock
    //         $stock = Stock::where('branch_id', Auth()->user()->id)
    //             ->where('warehouse_id', $validated['warehouse_id'])
    //             ->where('product_id', $productId)
    //             ->first();

    //         if ($stock) {
    //             $stock->qty += $qty;
    //             $stock->save();
    //         } else {
    //             Stock::create([
    //                 'branch_id'     => Auth()->user()->id,
    //                 'warehouse_id'  => $validated['warehouse_id'],
    //                 'product_id'    => $productId,
    //                 'qty'           => $qty,
    //             ]);
    //         }
    //     }

    //     // 4️⃣ Update totals
    //     $purchase->update([
    //         'subtotal'    => $subtotal,
    //         'net_amount'  => $subtotal,
    //         'due_amount'  => $subtotal,
    //     ]);

    //     // 5️⃣ Vendor ledger
    //     $previousBalance = VendorLedger::where('vendor_id', $validated['vendor_id'])
    //         ->value('closing_balance') ?? 0;

    //     $newClosingBalance = $previousBalance + $subtotal;

    //     VendorLedger::updateOrCreate(
    //         ['vendor_id' => $validated['vendor_id']],
    //         [
    //             'vendor_id' => $validated['vendor_id'],
    //             'admin_or_user_id' => Auth::id(),
    //             'previous_balance' => $subtotal,
    //             'closing_balance' => $newClosingBalance,
    //         ]
    //     );

    // });

    // // DB::transaction(function () use ($validated) {

    // // $lastInvoice = Purchase::latest()->value('invoice_no');

    // // // Agar last invoice mila to +1 karo, warna start karo INV-00001
    // // $nextInvoice = $lastInvoice
    // //     ? 'INV-' . str_pad(((int) filter_var($lastInvoice, FILTER_SANITIZE_NUMBER_INT)) + 1, 5, '0', STR_PAD_LEFT)
    // //     : 'INV-00001';

    // //     // 1️⃣ Save main Purchase
    // //     $purchase = Purchase::create([

    // //         'branch_id'     => Auth()->user()->id,
    // //         'warehouse_id'  => $validated['warehouse_id'],
    // //         'vendor_id'     => $validated['vendor_id'] ?? null,
    // //         'purchase_date' => $validated['purchase_date'] ?? now(),
    // //         'invoice_no'    => $validated['invoice_no'] ?? $nextInvoice,
    // //         'note'          => $validated['note'] ?? null,
    // //         'subtotal'      => 0,
    // //         'discount'      => 0,
    // //         'extra_cost'    => 0,
    // //         'net_amount'    => 0,
    // //         'paid_amount'   => 0,
    // //         'due_amount'    => 0,
    // //     ]);

    // //     $subtotal = 0;

    // //     // 2️⃣ Loop purchase items
    // //     foreach ($validated['product_id'] as $index => $productId) {
    // //         $qty     = $validated['qty'][$index];
    // //         $price   = $validated['price'][$index];
    // //         $disc    = $validated['item_discount'][$index] ?? 0;
    // //         $lineTotal = ($price * $qty) - $disc;

    // //         // Save purchase item
    // //         PurchaseItem::create([
    // //             'purchase_id'   => $purchase->id,
    // //             'product_id'    => $productId,
    // //             'unit'          => $validated['unit'][$index] ?? null,
    // //             'price'         => $price,
    // //             'item_discount' => $disc,
    // //             'qty'           => $qty,
    // //             'line_total'    => $lineTotal,
    // //         ]);

    // //         $subtotal += $lineTotal;

    // //         // 3️⃣ Update stock
    // //         $stock = Stock::where('branch_id',  Auth()->user()->id,)
    // //             ->where('warehouse_id', $validated['warehouse_id'])
    // //             ->where('product_id', $productId)
    // //             ->first();

    // //         if ($stock) {
    // //             $stock->qty += $qty;
    // //             $stock->save();
    // //         } else {
    // //             Stock::create([
    // //                 'branch_id'     => Auth()->user()->id,
    // //                 'warehouse_id'  => $validated['warehouse_id'],
    // //                 'product_id'    => $productId,
    // //                 'qty'           => $qty,
    // //             ]);
    // //         }
    // //     }

    // //     // 4️⃣ Update totals in purchase
    // //     $purchase->update([
    // //         'subtotal'    => $subtotal,
    // //         'net_amount'  => $subtotal,
    // //         'due_amount'  => $subtotal,
    // //     ]);

    // //     $previousBalance = VendorLedger::where('vendor_id', $validated['vendor_id'])
    // //         ->value('closing_balance') ?? 0; // If no previous balance, start from 0
    // //     // Calculate new balances

    // //     $newPreviousBalance = $subtotal;

    // //     $newClosingBalance = $previousBalance + $subtotal;
    // //     $userId = Auth::id();

    // //     // Update or create distributor ledger
    // //     VendorLedger::updateOrCreate(
    // //         ['vendor_id' => $validated['vendor_id']],
    // //         [
    // //             'vendor_id' => $validated['vendor_id'],
    // //             'admin_or_user_id' => $userId,
    // //             'previous_balance' => $newPreviousBalance,
    // //             'closing_balance' => $newClosingBalance,
    // //         ]
    // //     );

    // });

    //     return redirect()->back()->with('success', 'Purchase saved successfully!');
    // }

    public function edit($id)
    {
        $purchase = Purchase::with('items.product')->findOrFail($id);

        $Vendor = Vendor::all();
        $Warehouse = Warehouse::all();
        // Filter accounts to only show Cash (1) and Bank (2) heads
        $accounts = \App\Models\Account::whereHas('head', function($q) {
            $q->whereIn('name', ['Cash', 'Bank']);
        })->where('status', 1)->orderBy('title')->get();

        return view('admin_panel.purchase.edit', compact('purchase', 'Vendor', 'Warehouse', 'accounts'));
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'invoice_no' => 'nullable|string',
            'vendor_id' => 'nullable|exists:vendors,id',
            'purchase_date' => 'nullable|date',
            'branch_id' => 'nullable|exists:branches,id',
            'warehouse_id' => 'required|exists:warehouses,id',
            'note' => 'nullable|string',
            'discount' => 'nullable|numeric|min:0',
            'extra_cost' => 'nullable|numeric|min:0',

            'product_id' => 'array',
            'product_id.*' => 'nullable|exists:products,id',
            'qty' => 'array',
            'qty.*' => 'nullable|required_with:product_id.*|numeric|min:0',
            'price' => 'array',
            'price.*' => 'nullable|required_with:product_id.*|numeric|min:0',
            'unit' => 'array',
            'unit.*' => 'nullable|required_with:product_id.*|string',
            'item_discount' => 'nullable|array',
            'item_discount.*' => 'nullable|numeric|min:0',
        ]);

        try {
            DB::transaction(function () use ($validated, $request, $id) {
            $purchase = Purchase::withoutBranch()->with('items')->lockForUpdate()->findOrFail($id);
            $oldStatus = strtolower((string) $purchase->status_purchase);
            if ($oldStatus === 'returned') {
                throw new \Exception('Cannot edit a purchase that has already been fully returned.');
            }
            $wasApproved = $oldStatus !== 'draft';
            $oldBranchId = (int) ($purchase->branch_id ?: 1);
            $oldWarehouseId = (int) $purchase->warehouse_id;
            $oldNetAmount = (float) $purchase->net_amount;
            $oldVendorId = $purchase->vendor_id;
            $oldInvoiceNo = $purchase->invoice_no;
            $oldPaidAmount = (float) $purchase->paid_amount;

            $branchId = (int) ($validated['branch_id'] ?? $purchase->branch_id ?? 1);
            if ($this->isRestaurantBranchFor(\App\Helpers\BranchHelper::getActiveBranchId())
                && ! $this->isRestaurantBranchFor($branchId)) {
                $branchId = \App\Helpers\BranchHelper::getActiveBranchId();
            }
            $isRestaurant = $this->isRestaurantBranchFor($branchId);
            $warehouseId = (int) ($validated['warehouse_id'] ?? $purchase->warehouse_id);

            $returnedMap = $this->purchaseReturnedBaseMap((int) $purchase->id);
            $oldMap = $this->purchaseItemBaseMap($purchase->items);

            // Delete old items
            $purchase->items()->delete();

            $subtotal = 0;
            $newMap = [];

            // Arrays from request
            $pids = $validated['product_id'] ?? [];
            $qtys = $validated['qty'] ?? [];
            $prices = $validated['price'] ?? [];
            $units = $validated['unit'] ?? [];
            $itemDiscs = $validated['item_discount'] ?? [];

            // Snapshot fields (Raw Request)
            $sizeModes = $request->size_mode ?? [];
            $ppbs = $request->pieces_per_box ?? [];
            $ppm2 = $request->pieces_per_m2 ?? [];
            $boxesQtys = $request->boxes_qty ?? [];
            $looseQtys = $request->loose_qty ?? [];
            $lengths = $request->length ?? [];
            $widths = $request->width ?? [];

            foreach ($pids as $i => $pid) {
                $pid = (int) ($pid ?? 0);
                $qty = (float) ($qtys[$i] ?? 0);
                $price = (float) ($prices[$i] ?? 0);

                if (! $pid || $qty <= 0) {
                    continue;
                }

                $discPercent = (float) ($itemDiscs[$i] ?? 0);
                $unit = $units[$i] ?? null;

                // --- Calculation Logic (Matches store()) ---
                $curSizeMode = $sizeModes[$i] ?? null;
                $curPPM2 = (float) ($ppm2[$i] ?? 0);

                if ($curSizeMode === 'by_size') {
                    // price is per m2. Gross = TotalPieces * m2_per_piece * price_per_m2
                    $grossTotal = $curPPM2 * $qty * $price;
                } else {
                    // price is always treated as per-piece for purchase entry
                    $grossTotal = $qty * $price;
                }

                // Calculate absolute discount from percentage
                $discAmount = $grossTotal * ($discPercent / 100);
                $lineTotal = $grossTotal - $discAmount;
                // ------------------------------------------

                $itemColor = $request->color[$i] ?? null;
                $variantId = $this->resolveVariantIdFromColor($pid, $itemColor);

                PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $pid,
                    'unit' => $unit,
                    'price' => $price,
                    'item_discount' => $discAmount, // Store calculated amount
                    'qty' => $qty,
                    'line_total' => $lineTotal,
                    'color' => $itemColor,

                    // Snapshots
                    'size_mode' => $sizeModes[$i] ?? null,
                    'pieces_per_box' => $ppbs[$i] ?? 1,
                    'pieces_per_m2' => $ppm2[$i] ?? 0,
                    'boxes_qty' => $boxesQtys[$i] ?? 0,
                    'loose_qty' => $looseQtys[$i] ?? 0,
                    'length' => $lengths[$i] ?? null,
                    'width' => $widths[$i] ?? null,
                ]);

                $subtotal += $lineTotal;
                $newKey = $this->purchaseLineKey($pid, $itemColor);
                $newMap[$newKey] = ($newMap[$newKey] ?? 0) + $this->basePurchaseQty($qty, $unit, $itemColor);
            }

            // header update
            $purchase->update([
                'vendor_id' => $validated['vendor_id'] ?? $purchase->vendor_id,
                'branch_id' => $branchId,
                'warehouse_id' => $warehouseId,
                'purchase_date' => $validated['purchase_date'] ?? $purchase->purchase_date,
                'invoice_no' => $validated['invoice_no'] ?? $purchase->invoice_no,
                'note' => $validated['note'] ?? $purchase->note,
            ]);

            // totals
            $discount = (float) ($request->discount ?? 0);
            $extraCost = (float) ($request->extra_cost ?? 0);
            $netAmount = ($subtotal - $discount) + $extraCost;

            $purchase->update([
                'subtotal' => $subtotal,
                'discount' => $discount,
                'additional_discount' => $discount,
                'extra_cost' => $extraCost,
                'net_amount' => $netAmount,
                'due_amount' => $netAmount, // Assuming fully due? Or should we subtract paid?
                // Paid amount is separate (transactions).
                // The 'due_amount' usually tracks how much is left.
                // If we paid partial, tracking logic might need paid_amount check.
                // But standard approach here: due = net - paid
            ]);

            // Recalculate Due based on net - paid
            $paid = $purchase->paid_amount;
            $purchase->update(['due_amount' => $netAmount - $paid]);

            // New quantity must still cover everything already returned.
            foreach ($returnedMap as $retKey => $retQty) {
                $newAvailable = (float) ($newMap[$retKey] ?? 0);
                if ($newAvailable + 0.0001 < $retQty) {
                    throw new \Exception('Cannot reduce purchase quantity below already returned quantity.');
                }
            }

            // If this purchase is linked to a gatepass => NO stock changes here
            $isLinkedToGatepass = \App\Models\InwardGatepass::where('purchase_id', $purchase->id)->exists();

            if ($wasApproved && ! $isLinkedToGatepass) {
                $movs = [];
                $now = now();
                $applyStock = function (string $mapKey, float $delta, int $locBranchId, int $locWarehouseId, string $refType, string $note) use (&$movs, $now, $purchase) {
                    if (abs($delta) < 0.00001) {
                        return;
                    }
                    $parts = explode(':', $mapKey, 2);
                    $pid = (int) $parts[0];
                    $second = $parts[1] ?? '';
                    $varId = ctype_digit((string) $second)
                        ? (int) $second
                        : $this->resolveVariantIdFromColor($pid, (string) $second);
                    $type = $delta > 0 ? 'in' : 'out';
                    $qty = abs($delta);

                    if (! $this->isRestaurantBranchFor($locBranchId)) {
                        $movs[] = [
                            'product_id' => $pid,
                            'type' => $type,
                            'qty' => $qty,
                            'ref_type' => $refType,
                            'ref_id' => $purchase->id,
                            'note' => $note,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }

                    $this->upsertStocks(
                        $pid,
                        $delta,
                        $locBranchId,
                        $locWarehouseId,
                        $purchase->vendor_id,
                        $purchase->invoice_no,
                        $purchase->id,
                        $varId
                    );
                };

                if ($oldBranchId !== $branchId || $oldWarehouseId !== $warehouseId) {
                    foreach ($oldMap as $mapKey => $oldQ) {
                        $available = (float) $oldQ - (float) ($returnedMap[$mapKey] ?? 0);
                        if ($available > 0.00001) {
                            $applyStock((string) $mapKey, -$available, $oldBranchId, $oldWarehouseId, 'PURCHASE_EDIT', 'Purchase edit reverse (old branch)');
                        }
                    }
                    foreach ($newMap as $mapKey => $newQ) {
                        $available = (float) $newQ - (float) ($returnedMap[$mapKey] ?? 0);
                        if ($available > 0.00001) {
                            $applyStock((string) $mapKey, +$available, $branchId, $warehouseId, 'PURCHASE_EDIT', 'Purchase edit add (new branch)');
                        }
                    }
                } else {
                    $all = array_unique(array_merge(array_keys($oldMap), array_keys($newMap)));
                    foreach ($all as $mapKey) {
                        $delta = (float) ($newMap[$mapKey] ?? 0) - (float) ($oldMap[$mapKey] ?? 0);
                        $applyStock((string) $mapKey, $delta, $branchId, $warehouseId, 'PURCHASE_EDIT', 'Purchase edit delta');
                    }
                }

                if (! $this->isRestaurantBranchFor($branchId) && ! empty($movs)) {
                    DB::table('stock_movements')->insert($movs);
                }
            }

            if ($wasApproved) {
                $diff = $netAmount - $oldNetAmount;
                $purchase->load('vendor');

                if ((int) $oldVendorId !== (int) $purchase->vendor_id) {
                    $this->adjustVendorLedger($oldVendorId, -$oldNetAmount);
                    $this->adjustVendorLedger($purchase->vendor_id, $netAmount);
                    $this->reversePurchaseVoucher($oldInvoiceNo);
                    app(\App\Services\TransactionService::class)->createPurchaseVoucher($purchase);
                } else {
                    $this->adjustVendorLedger($purchase->vendor_id, $diff);

                    if ($oldInvoiceNo !== $purchase->invoice_no) {
                        $this->reversePurchaseVoucher($oldInvoiceNo);
                        app(\App\Services\TransactionService::class)->createPurchaseVoucher($purchase);
                    } else {
                        $voucher = \App\Models\VoucherMaster::withoutBranch()
                            ->where('remarks', "Purchase Voucher #{$purchase->invoice_no}")
                            ->first();
                        if ($voucher) {
                            $voucher->total_amount = max(0, $voucher->total_amount + $diff);
                            $voucher->save();

                            $balanceService = app(\App\Services\BalanceService::class);
                            $expenseAccountId = $balanceService->getPurchaseExpenseId();
                            $apAccountId = $balanceService->getAccountsPayableId();

                            \App\Models\JournalEntry::where('source_type', \App\Models\VoucherMaster::class)
                                ->where('source_id', $voucher->id)
                                ->where('account_id', $expenseAccountId)
                                ->update(['debit' => $purchase->net_amount]);

                            \App\Models\JournalEntry::where('source_type', \App\Models\VoucherMaster::class)
                                ->where('source_id', $voucher->id)
                                ->where('account_id', $apAccountId)
                                ->update(['credit' => $purchase->net_amount]);
                        } else {
                            app(\App\Services\TransactionService::class)->createPurchaseVoucher($purchase);
                        }
                    }
                }
            }
        });
        } catch (\Throwable $e) {
            \Log::error('Purchase update failed: '.$e->getMessage());
            return back()->with('error', 'Error updating purchase: '.$e->getMessage());
        }

        return redirect()->route('Purchase.home')->with('success', 'Purchase updated successfully!');
    }

    public function destroy($id)
    {
        try {
            DB::transaction(function () use ($id) {
                $purchase = Purchase::withoutBranch()->with('items')->lockForUpdate()->findOrFail($id);

                $hasReturns = \App\Models\PurchaseReturn::where('purchase_id', $purchase->id)->exists();
                if ($hasReturns) {
                    throw new \Exception('Cannot delete a purchase that has existing returns.');
                }

                $status = strtolower((string) $purchase->status_purchase);
                $wasApproved = $status !== 'draft';
                $branchId = (int) ($purchase->branch_id ?: 1);
                $warehouseId = (int) $purchase->warehouse_id;
                $isRestaurant = $this->isRestaurantBranchFor($branchId);
                $oldMap = $this->purchaseItemBaseMap($purchase->items);

                // linked to gatepass? then NO stock changes
                $isLinkedToGatepass = \App\Models\InwardGatepass::where('purchase_id', $purchase->id)->exists();

                if ($wasApproved && ! $isLinkedToGatepass) {
                    $movs = [];
                    $now = now();

                    foreach ($oldMap as $mapKey => $baseQty) {
                        if ($baseQty <= 0.00001) {
                            continue;
                        }
                        $parts = explode(':', (string) $mapKey, 2);
                        $pid = (int) $parts[0];
                        $second = $parts[1] ?? '';
                        $varId = ctype_digit((string) $second)
                            ? (int) $second
                            : $this->resolveVariantIdFromColor($pid, (string) $second);

                        if (! $isRestaurant) {
                            $movs[] = [
                                'product_id' => $pid,
                                'type' => 'out',
                                'qty' => $baseQty,
                                'ref_type' => 'PURCHASE_DELETE',
                                'ref_id' => $purchase->id,
                                'note' => 'Delete purchase (reverse)',
                                'created_at' => $now,
                                'updated_at' => $now,
                            ];
                        }

                        $this->upsertStocks(
                            $pid,
                            -$baseQty,
                            $branchId,
                            $warehouseId,
                            $purchase->vendor_id,
                            $purchase->invoice_no,
                            $purchase->id,
                            $varId
                        );
                    }

                    if (! $isRestaurant && ! empty($movs)) {
                        DB::table('stock_movements')->insert($movs);
                    }
                }

                if ($wasApproved) {
                    $this->reversePurchaseVoucher($purchase->invoice_no);
                    $this->reversePurchasePaymentVouchers($purchase->invoice_no);
                    $this->adjustVendorLedger(
                        $purchase->vendor_id,
                        -((float) $purchase->net_amount - (float) $purchase->paid_amount)
                    );
                }

                $purchase->items()->delete();
                $purchase->delete();
            });
        } catch (\Throwable $e) {
            \Log::error('Purchase delete failed: '.$e->getMessage());
            return redirect()->back()->with('error', 'Error deleting purchase: '.$e->getMessage());
        }

        return redirect()->back()->with('success', 'Purchase deleted successfully.');
    }

    public function Invoice($id)
    {
        $purchase = Purchase::with(['items.product', 'vendor', 'warehouse'])->findOrFail($id);
        
        $balanceService = app(\App\Services\BalanceService::class);
        $vendor_balance = $balanceService->getVendorBalance($purchase->vendor_id);

        $previousBalance = 0;
        if ($purchase->vendor_id) {
            $voucher = \App\Models\VoucherMaster::where('remarks', "Purchase Voucher #{$purchase->invoice_no}")
                ->orderByRaw("ABS(TIMESTAMPDIFF(SECOND, created_at, '{$purchase->created_at}'))")
                ->first();
            $journalEntry = null;
            if ($voucher) {
                $journalEntry = \App\Models\JournalEntry::where('source_type', \App\Models\VoucherMaster::class)
                    ->where('source_id', $voucher->id)
                    ->where('party_type', \App\Models\Vendor::class)
                    ->where('party_id', $purchase->vendor_id)
                    ->first();
            }

            if ($journalEntry) {
                $previousBalance = \App\Models\JournalEntry::where('party_type', \App\Models\Vendor::class)
                    ->where('party_id', $purchase->vendor_id)
                    ->where('id', '<', $journalEntry->id)
                    ->sum(\Illuminate\Support\Facades\DB::raw('credit - debit'));
            } else {
                $previousBalance = $balanceService->getVendorBalanceBeforeDate($purchase->vendor_id, $purchase->created_at->format('Y-m-d H:i:s'));
            }
        }
        $currentBalance = $previousBalance + $purchase->net_amount - $purchase->paid_amount;

        return view('admin_panel.purchase.Invoice', compact('purchase', 'vendor_balance', 'previousBalance', 'currentBalance'));
    }

    public function receipt($id)
    {
        $purchase = Purchase::with(['items.product', 'vendor'])->findOrFail($id);

        $balanceService = app(\App\Services\BalanceService::class);
        $previousBalance = 0;
        if ($purchase->vendor_id) {
            $voucher = \App\Models\VoucherMaster::where('remarks', "Purchase Voucher #{$purchase->invoice_no}")
                ->orderByRaw("ABS(TIMESTAMPDIFF(SECOND, created_at, '{$purchase->created_at}'))")
                ->first();
            $journalEntry = null;
            if ($voucher) {
                $journalEntry = \App\Models\JournalEntry::where('source_type', \App\Models\VoucherMaster::class)
                    ->where('source_id', $voucher->id)
                    ->where('party_type', \App\Models\Vendor::class)
                    ->where('party_id', $purchase->vendor_id)
                    ->first();
            }

            if ($journalEntry) {
                $previousBalance = \App\Models\JournalEntry::where('party_type', \App\Models\Vendor::class)
                    ->where('party_id', $purchase->vendor_id)
                    ->where('id', '<', $journalEntry->id)
                    ->sum(\Illuminate\Support\Facades\DB::raw('credit - debit'));
            } else {
                $previousBalance = $balanceService->getVendorBalanceBeforeDate($purchase->vendor_id, $purchase->created_at->format('Y-m-d H:i:s'));
            }
        }
        $currentBalance = $previousBalance + $purchase->net_amount - $purchase->paid_amount;

        return view('admin_panel.purchase.receipt', compact('purchase', 'previousBalance', 'currentBalance'));
    }

    // purchase_reutun

    public function showReturnForm($id)
    {
        $purchase = Purchase::withoutBranch()->with(['vendor', 'warehouse', 'items.product'])->findOrFail($id);
        if (strtolower((string) $purchase->status_purchase) === 'draft') {
            return redirect()->route('purchase.return.index')->with('error', 'Draft purchases cannot be returned.');
        }
        $accounts = \App\Models\Account::whereHas('head', function($q) {
            $q->whereIn('name', ['Cash', 'Bank']);
        })->where('status', 1)->orderBy('title')->get();
        // Identify max returnable qty: Purchase Qty - Already Returned Qty
        // 1. Get all previous returns for this purchase
        $pastReturns = \App\Models\PurchaseReturn::where('purchase_id', $id)
            ->with('items')
            ->get();
        
        $returnedQtyMap = [];
        foreach ($pastReturns as $pr) {
            foreach ($pr->items as $prItem) {
                $key = $this->purchaseLineKey((int) $prItem->product_id, $prItem->color);
                if (!isset($returnedQtyMap[$key])) {
                    $returnedQtyMap[$key] = 0;
                }
                $returnedQtyMap[$key] += (float) $prItem->qty;
            }
        }
        
        $purchaseItems = [];
        $hasReturnableItems = false;
        
        foreach ($purchase->items as $item) {
            $key = $this->purchaseLineKey((int) $item->product_id, $item->color);
            $alreadyReturned = (float) ($returnedQtyMap[$key] ?? 0);
            $remaining = max(0, (float) $item->qty - $alreadyReturned);
            
            if ($remaining > 0) {
                 $hasReturnableItems = true;
            }
            
            $itemName = optional($item->product)->item_name ?? 'Unknown Product';
            $colorStr = '';
            if (!empty($item->color)) {
                $decoded = base64_decode($item->color, true);
                if ($decoded !== false && is_string($decoded) && str_starts_with(trim($decoded), '{')) {
                    $parsed = json_decode($decoded, true);
                    if (json_last_error() === JSON_ERROR_NONE && is_array($parsed)) {
                        $parts = [];
                        if (!empty($parsed['size']) && $parsed['size'] !== '-') $parts[] = $parsed['size'];
                        if (!empty($parsed['color']) && $parsed['color'] !== '-') $parts[] = $parsed['color'];
                        $colorStr = implode(' | ', $parts);
                    } else {
                        $colorStr = $item->color;
                    }
                } else {
                    $colorStr = $item->color;
                }
            }
            if ($colorStr) {
                $itemName .= ' (' . $colorStr . ')';
            }
            
            $purchaseItems[] = [
                'product_id' => $item->product_id,
                'item_name' => $itemName,
                'brand' => optional(optional($item->product)->brand)->name ?? '',
                'item_code' => optional($item->product)->item_code ?? '',
                // Fix: Prioritize Product Master PPB to ensure correct Frontend Box calculation
                'pieces_per_box' => (optional($item->product)->pieces_per_box > 0) ? $item->product->pieces_per_box : ($item->pieces_per_box ?? 1),
                'size_mode' => $item->size_mode ?? optional($item->product)->size_mode ?? 'by_pieces',
                'pieces_per_m2' => $item->pieces_per_m2 ?? optional($item->product)->pieces_per_m2 ?? 0,
                'price' => $item->price,
                
                // Qty Logic for Partial Return
                'original_qty' => $item->qty,
                'returned_qty' => $alreadyReturned,
                'qty' => $remaining, // Current Limit
                
                'unit' => $item->unit ?? 'pc',
                'discount' => $item->item_discount,
                'color' => $item->color,
            ];
        }
        
        // Block access if nothing remains returnable
        if (! $hasReturnableItems) {
             return redirect()->route('purchase.return.index')->with('error', 'This purchase has already been fully returned.');
        }

        return view('admin_panel.purchase.purchase_return.create', compact('purchase', 'accounts', 'purchaseItems'));
    }

    // store return
    public function storeReturn(Request $request)
    {
        $validated = $request->validate([
            'purchase_id' => 'nullable|exists:purchases,id',
            'vendor_id' => 'required|exists:vendors,id',
            'warehouse_id' => 'required|exists:warehouses,id',
            'return_date' => 'required|date',
            'return_reason' => 'nullable|string|max:255',
            'product_id' => 'required|array',
            'product_id.*' => 'required|exists:products,id',
            'qty' => 'required|array', // Pieces (Total Pieces)
            'qty.*' => 'required|numeric|min:0', // Allow 0 if partial
            'price' => 'required|array',
            'payment_account_id' => 'nullable|array',
            'payment_amount' => 'nullable|array',
        ]);

        try {
            return DB::transaction(function () use ($validated, $request) {
            // 1. Lock purchase and compute cumulative returnable quantities server-side.
            $purchase = null;
            $remainingMap = [];
            if (! empty($request->purchase_id)) {
                $purchase = Purchase::withoutBranch()->with('items')->lockForUpdate()->find($request->purchase_id);
                if (! $purchase) {
                    throw new \Exception('Purchase not found.');
                }
                $purchaseStatus = strtolower((string) $purchase->status_purchase);
                if ($purchaseStatus === 'draft') {
                    throw new \Exception('Draft purchases cannot be returned.');
                }

                $alreadyReturned = [];
                $pastReturns = PurchaseReturn::where('purchase_id', $purchase->id)->with('items')->get();
                foreach ($pastReturns as $pr) {
                    foreach ($pr->items as $prItem) {
                        $k = $this->purchaseLineKey((int) $prItem->product_id, $prItem->color);
                        $alreadyReturned[$k] = ($alreadyReturned[$k] ?? 0.0) + (float) $prItem->qty;
                    }
                }
                foreach ($purchase->items as $purchaseItem) {
                    $k = $this->purchaseLineKey((int) $purchaseItem->product_id, $purchaseItem->color);
                    $remainingMap[$k] = ($remainingMap[$k] ?? 0.0) + (float) $purchaseItem->qty;
                }
                foreach ($remainingMap as $k => $q) {
                    $remainingMap[$k] = max(0.0, $q - (float) ($alreadyReturned[$k] ?? 0.0));
                }
            }

            $branchId = $purchase
                ? (int) ($purchase->branch_id ?: \App\Helpers\BranchHelper::getActiveBranchId())
                : \App\Helpers\BranchHelper::getActiveBranchId();
            $isRestaurant = $this->isRestaurantBranchFor($branchId);
            $vendorId = $purchase && $purchase->vendor_id
                ? (int) $purchase->vendor_id
                : (int) $validated['vendor_id'];
            $warehouseId = $purchase && $purchase->warehouse_id
                ? (int) $purchase->warehouse_id
                : (int) $validated['warehouse_id'];

            // 2. Generate Return Invoice #
            $lastReturn = PurchaseReturn::withoutBranch()->latest('id')->first();
            $nextInvoice = 'PRTN-'.str_pad((((int) optional($lastReturn)->id) + 1), 5, '0', STR_PAD_LEFT);

            // 3. Create Purchase Return Record
            $remarks = (string) $request->return_reason;
            if ($purchase) {
                $remarks .= ' (Ref Invoice: '.$purchase->invoice_no.')';
            }

            $return = PurchaseReturn::create([
                'purchase_id' => $purchase ? $purchase->id : null,
                'vendor_id' => $vendorId,
                'branch_id' => $branchId,
                'warehouse_id' => $warehouseId,
                'return_invoice' => $nextInvoice,
                'return_date' => $validated['return_date'],
                'return_reason' => $validated['return_reason'],
                'remarks' => $remarks,
                'bill_amount' => 0, // calculated below
                'item_discount' => 0,
                'extra_discount' => $request->extra_discount ?? 0,
                'net_amount' => 0,
                'paid' => 0,
                'balance' => 0,
            ]);

            $subtotal = 0;
            $totalItemDiscount = 0;
            $movements = [];
            $now = now();
            $requestedByKey = [];

            // 3. Process Items & Stock
            foreach ($validated['product_id'] as $index => $productId) {
                $qty = (float) ($validated['qty'][$index] ?? 0); // Pieces
                $price = (float) ($validated['price'][$index] ?? 0);

                if ($qty <= 0) {
                    continue;
                }

                $colorField = $request->color[$index] ?? null;
                $reqKey = $this->purchaseLineKey((int) $productId, $colorField);
                $origItem = null;
                if ($purchase) {
                    $origItem = $purchase->items->first(function ($pi) use ($productId, $reqKey) {
                        return (int) $pi->product_id === (int) $productId
                            && $this->purchaseLineKey((int) $pi->product_id, $pi->color) === $reqKey;
                    });
                    if (! $origItem) {
                        throw new \Exception('Returned item does not belong to the selected purchase.');
                    }
                    $requestedByKey[$reqKey] = ($requestedByKey[$reqKey] ?? 0.0) + $qty;
                    $allowed = (float) ($remainingMap[$reqKey] ?? 0.0);
                    if ($requestedByKey[$reqKey] > $allowed + 0.0001) {
                        throw new \Exception("Return quantity ({$requestedByKey[$reqKey]}) exceeds remaining returnable quantity ({$allowed}).");
                    }
                    $remainingMap[$reqKey] = max(0.0, $allowed - $qty);
                }

                $product = Product::find($productId);
                if (! $product) {
                    throw new \Exception('Product not found.');
                }
                $ppb = $origItem ? ($origItem->pieces_per_box ?? 1) : ($product->pieces_per_box ?? 1);
                $sizeMode = $origItem ? ($origItem->size_mode ?? 'by_pieces') : ($product->size_mode ?? 'by_pieces');
                
                // Fallback to m2_of_box if pieces_per_m2 is 0 or missing in old data
                $ppm2 = $origItem && $origItem->pieces_per_m2 > 0 ? $origItem->pieces_per_m2 : ($product->m2_of_box ?? 0);

                // Calculate Line Total Logic (Same as Purchase Store)
                if ($sizeMode === 'by_size') {
                    // price is per m2. Gross = TotalPieces * m2_per_piece * price_per_m2
                    $lineTotal = round($ppm2 * $qty * $price, 2);
                } elseif ($sizeMode === 'by_cartons' || $sizeMode === 'by_carton') {
                    $lineTotal = $qty * $price;
                } else {
                    $lineTotal = $qty * $price;
                }

                $itemDisc = 0;
                $origUnit = $origItem->unit ?? ($product->unit_label ?? 'pc');

                PurchaseReturnItem::create([
                    'purchase_return_id' => $return->id,
                    'product_id' => $productId,
                    'qty' => $qty, // Purchase quantity units
                    'price' => $price,
                    'item_discount' => $itemDisc,
                    'unit' => $origUnit,
                    'line_total' => $lineTotal,
                    'color' => $colorField,
                ]);

                $stockQty = $this->basePurchaseQty($qty, $origUnit, $colorField);
                $variantId = $this->resolveVariantIdFromColor((int) $productId, $colorField);

                if ($isRestaurant) {
                    app(\App\Services\ShopStockService::class)->deductStock(
                        $branchId,
                        (int) $productId,
                        (float) $stockQty,
                        'SHOP_PURCHASE_RETURN',
                        (int) $return->id,
                        'Purchase Return #' . ($return->return_invoice ?? $return->id),
                        true,
                        $vendorId,
                        $return->return_invoice,
                        null,
                        $variantId
                    );
                } else {
                    // Update Stock (DECREMENT)
                    $stock = WarehouseStock::where('warehouse_id', $warehouseId)
                        ->where('product_id', $productId)
                        ->lockForUpdate()
                        ->first();

                    if ($stock) {
                        $ppbVal = $product->pieces_per_box > 0 ? $product->pieces_per_box : 1;
                        $currentTotalPieces = $stock->total_pieces;
                        if ($currentTotalPieces == 0 && $stock->quantity > 0) {
                            $currentTotalPieces = $stock->quantity * $ppbVal;
                        }
                        $newTotalPieces = $currentTotalPieces - $stockQty;
                        $stock->total_pieces = $newTotalPieces;
                        $stock->quantity = $newTotalPieces / $ppbVal;
                        $stock->save();
                    } else {
                        $ppbVal = $product->pieces_per_box > 0 ? $product->pieces_per_box : 1;
                        WarehouseStock::create([
                            'warehouse_id' => $warehouseId,
                            'product_id' => $productId,
                            'total_pieces' => -$stockQty,
                            'quantity' => -$stockQty / $ppbVal,
                            'price' => 0
                        ]);
                    }

                    $movements[] = [
                        'product_id' => $productId,
                        'type' => 'out',
                        'qty' => $stockQty,
                        'ref_type' => 'PURCHASE_RETURN',
                        'ref_id' => $return->id,
                        'note' => "Purchase Return",
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                $subtotal += $lineTotal;
                $totalItemDiscount += $itemDisc;
            }

            // Bulk Insert Movements
            if (! empty($movements)) {
                DB::table('stock_movements')->insert($movements);
            }

            $netAmount = ($subtotal - $totalItemDiscount) - ($request->extra_discount ?? 0);

            // 4. Handle Refund Payment
            $totalPaid = 0;
            if (! empty($request->payment_account_id)) {
                $voucherService = app(\App\Services\VoucherService::class);
                $apId = app(\App\Services\BalanceService::class)->getAccountsPayableId();

                foreach ($request->payment_account_id as $idx => $accId) {
                    $amt = (float) ($request->payment_amount[$idx] ?? 0);
                    if ($accId && $amt > 0) {
                        $totalPaid += $amt;
                        
                        // Create Receipt Voucher via Service (Cash In)
                        $voucherData = [
                            'voucher_type' => \App\Models\VoucherMaster::TYPE_RECEIPT,
                            'date' => $validated['return_date'],
                            'status' => \App\Models\VoucherMaster::STATUS_POSTED,
                            'party_type' => \App\Models\Vendor::class,
                            'party_id' => $vendorId,
                            'remarks' => "Refund for Return #{$nextInvoice}",
                        ];

                        $lines = [
                            [
                                'account_id' => $accId, 
                                'debit' => $amt,
                                'credit' => 0,
                                'narration' => 'Cash Refund Received'
                            ],
                            [
                                'account_id' => $apId,
                                'debit' => 0,
                                'credit' => $amt,
                                'narration' => 'Refund from Vendor'
                            ]
                        ];
                        
                        $voucherService->createVoucher($voucherData, $lines, auth()->id());
                    }
                }
            }

            $return->update([
                'bill_amount' => $subtotal,
                'item_discount' => $totalItemDiscount,
                'net_amount' => $netAmount,
                'paid' => $totalPaid,
                'balance' => $netAmount - $totalPaid,
            ]);

            // Update Purchase Status (only if full return)
            if ($purchase) {
                $totalBought = $purchase->items->sum('qty');
                $totalReturned = \App\Models\PurchaseReturnItem::join('purchase_returns', 'purchase_returns.id', '=', 'purchase_return_items.purchase_return_id')
                    ->where('purchase_returns.purchase_id', $purchase->id)
                    ->sum('purchase_return_items.qty');
                
                if ($totalBought > 0 && $totalReturned >= ($totalBought - 0.0001)) {
                    $purchase->update(['status_purchase' => 'Returned']);
                }
            }

            // 5. Update Vendor Ledger & Accounting
            $transactionService = app(\App\Services\TransactionService::class);
            if (method_exists($transactionService, 'createPurchaseReturnVoucher')) {
                 $transactionService->createPurchaseReturnVoucher($return);
            }

            $this->adjustVendorLedger($vendorId, -($netAmount - $totalPaid));

            return redirect()->route('purchase.return.index')->with('success', 'Purchase return processed successfully.');
            });
        } catch (\Throwable $e) {
            \Log::error('Purchase return failed: '.$e->getMessage());
            return back()->with('error', 'Error processing return: '.$e->getMessage());
        }
    }

    public function purchaseReturnIndex()
    {
        $returns = \App\Models\PurchaseReturn::with(['vendor', 'warehouse', 'purchase'])->latest()->get();
        
        // Calculate updated financial details for each return
        $returns->each(function ($return) {
            if ($return->purchase) {
                $purchase = $return->purchase;
                
                // Original Purchase Amounts
                $return->original_net_amount = $purchase->net_amount;
                $return->original_paid_amount = $purchase->paid_amount;
                $return->original_due_amount = $purchase->due_amount;
                
                // Calculate total returns for this purchase
                $totalReturned = \App\Models\PurchaseReturn::where('purchase_id', $purchase->id)
                    ->sum('net_amount');
                
                // New amounts after return(s)
                $return->new_net_amount = max(0, $purchase->net_amount - $totalReturned);
                $return->new_due_amount = max(0, $purchase->due_amount - $return->net_amount);
                $return->total_returned = $totalReturned;
            }
        });

        return view('admin_panel.purchase.purchase_return.index', compact('returns'));
    }

    public function viewReturn($id)
    {
        $return = \App\Models\PurchaseReturn::with(['vendor', 'warehouse', 'items.product'])->findOrFail($id);
        return view('admin_panel.purchase.purchase_return.show', compact('return'));
    }
}
