<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\SaleReturnItem;
use App\Models\Customer;
use App\Models\Warehouse;
use App\Models\Product;
use App\Models\ProductDeal;
use App\Models\WarehouseStock;
use App\Models\StockMovement;
use App\Models\Account;
use App\Services\RestaurantStockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class SaleReturnController extends Controller
{
    public function showReturnForm($id)
    {
        $sale = Sale::resolveByIdOrInvoice($id, ['customer_relation', 'items.product.brand']);
        if (!$sale) {
            abort(404, 'Sale not found');
        }
        if ($sale->sale_status === 'cancelled' || $sale->order_status === 'cancelled') {
            return redirect()->route('sale.index')->with('error', 'Cancelled orders cannot be returned.');
        }
        $id = $sale->id;
        $accounts = Account::whereHas('head', function($q) {
            $q->whereIn('name', ['Cash', 'Bank']);
        })->where('status', 1)->orderBy('title')->get();
        
        $returnedQtyMap = $this->prepareReturnableSaleItems($sale);

        return view('admin_panel.sale.sale_return.create', compact('sale', 'accounts', 'returnedQtyMap'));
    }

    /**
     * Calculate already-returned quantities and decorate each sale item with
     * returnable quantity/pricing data. Returns the returned-qty map.
     */
    public function prepareReturnableSaleItems(Sale $sale): array
    {
        $sale->loadMissing(['items.product.brand']);

        $pastReturns = SaleReturn::where('sale_id', $sale->id)
            ->whereNotIn('status', ['rejected', 'cancelled'])
            ->with('items')
            ->get();

        $returnedQtyMap = [];
        foreach ($pastReturns as $sr) {
            foreach ($sr->items as $srItem) {
                if ($srItem->deal_id) {
                    $key = 'DEAL_' . $srItem->deal_id;
                } elseif ($srItem->is_manual) {
                    $key = 'MANUAL_' . strtolower(trim($srItem->product_name));
                } else {
                    $key = $srItem->product_id . '_' . ($srItem->color ?? '');
                }
                if (!isset($returnedQtyMap[$key])) {
                    $returnedQtyMap[$key] = 0;
                }
                $returnedQtyMap[$key] += $srItem->qty;
            }
        }

        // Format sale items with complete product data
        $sale->items->each(function ($item) use ($returnedQtyMap) {
            $product = $item->product;
            $isDeal = !empty($item->deal_id) || (!empty($item->deal_items) && empty($item->product_id));

            if ($isDeal) {
                $dealId = (int) ($item->deal_id ?? 0);
                $key = 'DEAL_' . $dealId;
            } elseif ($item->is_manual) {
                $key = 'MANUAL_' . strtolower(trim($item->product_name));
            } else {
                $key = $item->product_id . '_' . ($item->color ?? '');
            }
            $alreadyReturned = $returnedQtyMap[$key] ?? 0;

            if ($isDeal) {
                $dealName = $item->product_name ?: (ProductDeal::find($item->deal_id)->name ?? 'Deal');
                $item->size_val = '-';
                $item->color_val = '-';
                $item->item_name = $dealName;
                $item->item_code = '';
                $item->brand = '';
                $item->pieces_per_box = 1;
                $item->size_mode = 'by_pieces';
                $item->pieces_per_m2 = 0;
                $item->unit = 'pc';
                $item->deal_id = $item->deal_id;
                $item->is_deal = 1;
            } else {
                // Extract variant information from sale item color field
                $variant = [];
                if (!empty($item->color)) {
                    $b64Decoded = base64_decode($item->color, true);
                    if ($b64Decoded !== false) {
                        $json = json_decode($b64Decoded, true);
                        if (is_array($json)) {
                            $variant = $json;
                        }
                    }
                    if (empty($variant)) {
                        $json = json_decode($item->color, true);
                        if (is_array($json)) {
                            $variant = $json;
                        }
                    }
                }

                $sizeStr = $variant['size'] ?? ($variant['size_val'] ?? '-');
                $colorStr = $variant['color'] ?? ($variant['color_val'] ?? '-');

                $item->size_val = $sizeStr;
                $item->color_val = $colorStr;

                // Add product details
                $item->item_name = $product->product_name ?? $product->item_name ?? ($item->product_name ?? 'Unknown');
                $item->item_code = $product->product_code ?? $product->item_code ?? '';

                // Fix brand - get name from relationship
                if ($product && $product->brand && is_object($product->brand)) {
                    $item->brand = $product->brand->name ?? '';
                } else {
                    $item->brand = $product->brand_name ?? '';
                }

                // Ensure pieces_per_box is numeric and valid
                $item->pieces_per_box = (int) ($product->pieces_per_box ?? $product->packet_size ?? 1);
                if ($item->pieces_per_box <= 0) {
                    $item->pieces_per_box = 1;
                }

                $item->size_mode = $product->size_mode ?? 'by_pieces';
                $item->pieces_per_m2 = $product->m2_of_box ?? 0;
                $item->unit = $item->unit ?? 'pc';
                $item->is_deal = 0;
                $item->deal_id = null;
            }

            // Quantity calculations
            $item->qty = $item->total_pieces ?? $item->qty ?? 0;
            $item->original_qty = $item->qty;
            $item->returned_qty = $alreadyReturned;
            $item->max_returnable = max(0, $item->qty - $alreadyReturned);

            // Pricing: use actual sale price (price_per_piece from POS/Sale), not product master price
            $item->price = (!empty($item->price_per_piece) && $item->price_per_piece > 0)
                ? $item->price_per_piece
                : ($item->price ?? $item->per_price ?? 0);
            $item->discount = $item->discount ?? $item->per_discount ?? 0;
        });

        return $returnedQtyMap;
    }

    /**
     * Process the sale return
     */
    public function processSaleReturn(Request $request)
    {
        $validated = $request->validate([
            'sale_id' => 'nullable|exists:sales,id',
            'customer_id' => 'nullable',
            'warehouse_id' => 'required|exists:warehouses,id',
            'return_date' => 'required|date',
            'product_id' => 'required|array',
            'product_id.*' => 'nullable|exists:products,id',
            'deal_id' => 'nullable|array',
            'deal_id.*' => 'nullable|integer',
            'color' => 'nullable|array',
            'qty' => 'required|array',
            'qty.*' => 'required|numeric|min:0',
            'price' => 'required|array',
            'price.*' => 'required|numeric|min:0',
            'item_disc' => 'nullable|array',
            'extra_discount' => 'nullable|numeric|min:0',
            'return_reason' => 'nullable|string',
            'payment_account_id' => 'nullable|array',
            'payment_amount' => 'nullable|array',
        ]);

        DB::beginTransaction();

        try {
            // Generate Return Invoice Number
            $lastReturnId = SaleReturn::max('id') ?? 0;
            do {
                $lastReturnId++;
                $nextInvoice = 'SR-' . str_pad($lastReturnId, 4, '0', STR_PAD_LEFT);
            } while (SaleReturn::where('return_invoice', $nextInvoice)->exists());

            // Resolve Customer ID (fallback to Walking Customer if empty/null)
            $customerId = $validated['customer_id'] ?? null;
            if (!$customerId) {
                $walkingCustomer = \App\Models\Customer::where('customer_type', 'Walking Customer')->first();
                if ($walkingCustomer) {
                    $customerId = $walkingCustomer->id;
                } else {
                    $walkingCustomer = \App\Models\Customer::create([
                        'customer_id' => 'CUST-WALK',
                        'customer_name' => 'Walking Customer',
                        'customer_type' => 'Walking Customer',
                        'mobile' => '-',
                        'status' => 'active',
                        'opening_balance' => 0,
                    ]);
                    $customerId = $walkingCustomer->id;
                }
            }

            // Validate that at least one item has return quantity > 0
            $hasItems = false;
            foreach ($request->product_id as $idx => $productId) {
                $qty = (float) $request->qty[$idx];
                if ($qty > 0) {
                    $hasItems = true;
                    break;
                }
            }
            if (!$hasItems) {
                throw new \Exception("Please enter a return quantity for at least one item.");
            }

            $sale = $validated['sale_id'] ? Sale::withoutBranch()->with('items')->find($validated['sale_id']) : null;
            $restaurantStock = app(RestaurantStockService::class);
            $isRestaurantSale = $sale && $restaurantStock->isRestaurantSale($sale);

            // Create Sale Return Header
            $return = SaleReturn::create([
                'sale_id' => $validated['sale_id'] ?? null,
                'return_invoice' => $nextInvoice,
                'customer_id' => $customerId,
                'warehouse_id' => $validated['warehouse_id'],
                'branch_id' => $sale->branch_id ?? \App\Helpers\BranchHelper::getActiveBranchId(),
                'return_date' => $validated['return_date'],
                'remarks' => $validated['return_reason'] ?? null,
                'status' => 'posted',
            ]);

            $now = Carbon::now();
            $movements = [];
            $subtotal = 0;
            $totalItemDiscount = 0;

            // Server-side over-return protection when returning against an existing sale
            $maxReturnableByKey = null;
            if (! empty($sale)) {
                $this->prepareReturnableSaleItems($sale);
                $maxReturnableByKey = [];
                foreach ($sale->items as $sItem) {
                    $sIsDeal = ! empty($sItem->deal_id) || (! empty($sItem->deal_items) && empty($sItem->product_id));
                    if ($sIsDeal) {
                        $sKey = 'DEAL_' . ((int) ($sItem->deal_id ?? 0));
                    } elseif ($sItem->is_manual) {
                        $sKey = 'MANUAL_' . strtolower(trim((string) $sItem->product_name));
                    } else {
                        $sKey = ((int) $sItem->product_id) . '_' . ((string) ($sItem->color ?? ''));
                    }
                    $maxReturnableByKey[$sKey] = ($maxReturnableByKey[$sKey] ?? 0.0) + (float) ($sItem->max_returnable ?? 0);
                }
            }

            // Process Each Return Item
            foreach ($request->product_id as $idx => $productId) {
                $qty = (float) $request->qty[$idx]; // Total pieces
                if ($qty <= 0) continue;

                $price = (float) $request->price[$idx];
                $itemDisc = (float) ($request->item_disc[$idx] ?? 0);

                // Product Deal return: keep one return line with deal name, expand products for stock restore
                $dealId = (int) ($request->deal_id[$idx] ?? 0);
                if ($maxReturnableByKey !== null) {
                    $reqKey = $dealId > 0
                        ? ('DEAL_' . $dealId)
                        : (((int) $productId) . '_' . ((string) ($request->color[$idx] ?? '')));
                    $allowedQty = (float) ($maxReturnableByKey[$reqKey] ?? 0);
                    if ($qty > ($allowedQty + 0.0001)) {
                        throw new \Exception("Return quantity ({$qty}) exceeds remaining returnable quantity ({$allowedQty}).");
                    }
                    $maxReturnableByKey[$reqKey] = max(0.0, $allowedQty - $qty);
                }
                if ($dealId > 0) {
                    $deal = ProductDeal::with(['items.product', 'items.variant'])->find($dealId);
                    if (! $deal) {
                        continue;
                    }
                    $components = [];
                    foreach ($deal->items as $di) {
                        if (! $di->product_id) {
                            continue;
                        }
                        $compName = $di->product->item_name ?? 'Item';
                        if ($di->variant) {
                            $compName .= ' — ' . $di->variant->name;
                        }
                        $components[] = [
                            'product_id' => (int) $di->product_id,
                            'variant_id' => $di->variant_id ? (int) $di->variant_id : null,
                            'name' => $compName,
                            'qty' => max(1, (int) $di->quantity) * $qty,
                        ];
                    }
                    $lineTotal = ($qty * $price) - $itemDisc;
                    SaleReturnItem::create([
                        'sale_return_id' => $return->id,
                        'product_id' => null,
                        'deal_id' => $deal->id,
                        'deal_items' => $components,
                        'product_name' => $deal->name,
                        'color' => $request->color[$idx] ?? null,
                        'warehouse_id' => $validated['warehouse_id'],
                        'qty' => $qty,
                        'boxes' => $qty,
                        'loose_pieces' => 0,
                        'price' => $price,
                        'item_discount' => $itemDisc,
                        'unit' => 'pc',
                        'line_total' => $lineTotal,
                    ]);

                    if (! $isRestaurantSale) {
                        foreach ($components as $comp) {
                            $cQty = (float) $comp['qty'];
                            $stock = WarehouseStock::where('warehouse_id', $validated['warehouse_id'])
                                ->where('product_id', $comp['product_id'])
                                ->lockForUpdate()
                                ->first();
                            if ($stock) {
                                $stock->total_pieces = (float) $stock->total_pieces + $cQty;
                                $stock->quantity = (float) $stock->quantity + $cQty;
                                $stock->save();
                            } else {
                                WarehouseStock::create([
                                    'warehouse_id' => $validated['warehouse_id'],
                                    'product_id' => $comp['product_id'],
                                    'total_pieces' => $cQty,
                                    'quantity' => $cQty,
                                    'price' => 0,
                                ]);
                            }
                            $movements[] = [
                                'product_id' => $comp['product_id'],
                                'type' => 'in',
                                'qty' => $cQty,
                                'ref_type' => 'SALE_RETURN',
                                'ref_id' => $return->id,
                                'note' => "Return #{$nextInvoice} (Deal: {$deal->name})",
                                'created_at' => $now,
                                'updated_at' => $now,
                            ];
                        }
                    }

                    $subtotal += $lineTotal;
                    $totalItemDiscount += $itemDisc;
                    continue;
                }

                // Get product for PPB and size_mode calculation
                $product = Product::find($productId);
                $ppb = $product->pieces_per_box > 0 ? $product->pieces_per_box : 1;
                $sizeMode = $product->size_mode ?? 'by_pieces';
                $ppm2 = $product->m2_of_box ?? 0;

                // Calculate Line Total Logic based on size mode
                if ($sizeMode === 'by_size') {
                    $lineTotal = round($ppm2 * $qty * $price, 2);
                } elseif ($sizeMode === 'by_cartons' || $sizeMode === 'by_carton') {
                    $lineTotal = $qty * $price;
                } else {
                    $lineTotal = $qty * $price;
                }
                
                $lineTotal -= $itemDisc;

                // Calculate boxes and loose pieces
                $boxes = floor($qty / $ppb);
                $loosePieces = $qty % $ppb;

                // Create Return Item
                $resolvedRetVariantId = null;
                $rawRetColor = $request->color[$idx] ?? null;
                if (!empty($rawRetColor)) {
                    $decColor = base64_decode($rawRetColor, true);
                    $vArr = $decColor !== false ? json_decode($decColor, true) : json_decode($rawRetColor, true);
                    if (is_array($vArr) && !empty($vArr['variant_id'])) {
                        $resolvedRetVariantId = (int) $vArr['variant_id'];
                    }
                }

                SaleReturnItem::create([
                    'sale_return_id' => $return->id,
                    'product_id' => $productId,
                    'variant_id' => $resolvedRetVariantId,
                    'color' => $rawRetColor,
                    'warehouse_id' => $validated['warehouse_id'],
                    'qty' => $qty,
                    'boxes' => $boxes + ($loosePieces / $ppb), // Decimal boxes
                    'loose_pieces' => $loosePieces,
                    'price' => $price,
                    'item_discount' => $itemDisc,
                    'unit' => 'pc',
                    'line_total' => $lineTotal,
                ]);

                // Calculate Stock Qty with Variant Conv Factor
                $stockQty = $qty;
                $rColor = $request->color[$idx] ?? null;
                if (!empty($rColor)) {
                    try {
                        $variantData = is_string($rColor) ? json_decode($rColor, true) : $rColor;
                        if (is_array($variantData) && isset($variantData['conv_factor'])) {
                            $factor = (float)$variantData['conv_factor'];
                            if ($factor > 0) {
                                $stockQty = $qty * $factor;
                            }
                        }
                    } catch (\Exception $e) {}
                }

                // Restaurant returns restore shop stock; mart returns restore warehouse stock.
                if (! $isRestaurantSale) {
                    $stock = WarehouseStock::where('warehouse_id', $validated['warehouse_id'])
                        ->where('product_id', $productId)
                        ->lockForUpdate()
                        ->first();

                    if ($stock) {
                        // Use total_pieces as primary source of truth to avoid losing loose pieces, fallback only if zero
                        $currentTotalPieces = $stock->total_pieces;
                        if ($currentTotalPieces == 0 && $stock->quantity > 0) {
                            $currentTotalPieces = $stock->quantity * $ppb;
                        }
                        $newTotalPieces = $currentTotalPieces + $stockQty;
                        
                        $stock->total_pieces = $newTotalPieces;
                        $stock->quantity = $newTotalPieces / $ppb;
                        $stock->save();
                    } else {
                        // Create new stock entry
                        WarehouseStock::create([
                            'warehouse_id' => $validated['warehouse_id'],
                            'product_id' => $productId,
                            'total_pieces' => $stockQty,
                            'quantity' => $stockQty / $ppb,
                            'price' => 0
                        ]);
                    }

                    // Stock Movement (IN - goods returned to warehouse)
                    $movements[] = [
                        'product_id' => $productId,
                        'type' => 'in',
                        'qty' => $stockQty,
                        'ref_type' => 'SALE_RETURN',
                        'ref_id' => $return->id,
                        'note' => "Return #{$nextInvoice}",
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                $subtotal += $lineTotal;
                $totalItemDiscount += $itemDisc;
            }

            // Bulk Insert Stock Movements (mart warehouse)
            if (!empty($movements)) {
                DB::table('stock_movements')->insert($movements);
            }

            if ($isRestaurantSale) {
                $restaurantStock->restoreForReturn($return);
            }

            $netAmount = ($subtotal - $totalItemDiscount) - ($request->extra_discount ?? 0);

            // Handle Refund Payment (Payment Voucher)
            $totalPaid = 0;
            if (!empty($request->payment_account_id)) {
                // Calculate total refund amount submitted
                $tempTotalPaid = 0;
                foreach ($request->payment_amount as $pAmt) {
                    $tempTotalPaid += (float)$pAmt;
                }
                
                if ($tempTotalPaid > $netAmount) {
                    throw new \Exception("Refund amount cannot exceed the Net Return Amount of " . number_format($netAmount, 2));
                }

                $voucherService = app(\App\Services\VoucherService::class);
                $arId = app(\App\Services\BalanceService::class)->getAccountsReceivableId();

                foreach ($request->payment_account_id as $idx => $accId) {
                    $amt = (float) ($request->payment_amount[$idx] ?? 0);
                    if ($accId && $amt > 0) {
                        $totalPaid += $amt;
                        
                        // Create Payment Voucher via Service
                        $voucherData = [
                            'voucher_type' => \App\Models\VoucherMaster::TYPE_PAYMENT,
                            'date' => $validated['return_date'],
                            'status' => \App\Models\VoucherMaster::STATUS_POSTED,
                            'party_type' => \App\Models\Customer::class,
                            'party_id' => $customerId,
                            'remarks' => "Refund for Return #{$nextInvoice}",
                        ];

                        $lines = [
                            [
                                'account_id' => $accId, 
                                'debit' => 0,
                                'credit' => $amt,
                                'narration' => 'Cash Refund Paid'
                            ],
                            [
                                'account_id' => $arId, 
                                'debit' => $amt,
                                'credit' => 0,
                                'narration' => 'Refund to Customer'
                            ]
                        ];

                        $voucherService->createVoucher($voucherData, $lines, auth()->id());
                    }
                }
            }

            // Update Return Totals
            $return->update([
                'bill_amount' => $subtotal,
                'item_discount' => $totalItemDiscount,
                'net_amount' => $netAmount,
                'paid' => $totalPaid,
                'balance' => $netAmount - $totalPaid,
            ]);

            // Update Sale Status (only if it is a full return)
            if ($sale) {
                $totalSold = $sale->items->sum('total_pieces');
                $totalReturned = SaleReturnItem::join('sale_returns', 'sale_returns.id', '=', 'sale_return_items.sale_return_id')
                    ->where('sale_returns.sale_id', $sale->id)
                    ->sum('sale_return_items.qty');
                
                if ($totalReturned >= $totalSold) {
                    $sale->update(['sale_status' => 'returned']);
                }
            }

            // Create Journal Voucher (Credit Note)
            $transactionService = app(\App\Services\TransactionService::class);
            if (method_exists($transactionService, 'createSaleReturnVoucher')) {
                $transactionService->createSaleReturnVoucher($return);
            }

            // Update Customer Ledger (if exists)
            // Sale Return increases customer balance (they owe less or we owe them)
            $balanceChange = $netAmount - $totalPaid;

            DB::commit();

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Sale return processed successfully.',
                    'return_id' => $return->id,
                    'return_invoice' => $return->return_invoice,
                    'net_amount' => (float) $return->net_amount,
                ]);
            }

            return redirect()->route('sale.return.index')->with('success', 'Sale return processed successfully.');

        } catch (\Exception $e) {
            DB::rollBack();

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Error processing return: ' . $e->getMessage(),
                ], 422);
            }

            return back()->with('error', 'Error processing return: ' . $e->getMessage());
        }
    }

    /**
     * Display all sale returns
     */
    public function saleReturnIndex()
    {
        $returns = SaleReturn::with(['customer', 'sale'])->latest()->get();
        
        // Calculate updated financial details
        $returns->each(function ($return) {
            if ($return->sale) {
                $sale = $return->sale;
                
                $return->original_net_amount = $sale->total_net;
                
                $totalReturned = SaleReturn::where('sale_id', $sale->id)
                    ->sum('net_amount');
                
                $return->new_net_amount = max(0, $sale->total_net - $totalReturned);
                $return->total_returned = $totalReturned;

                $originalPaid = max(0, (float) $sale->cash - (float) ($sale->change ?? 0)) + (float) ($sale->card ?? 0);
                $originalDue = max(0, (float) $sale->total_net - $originalPaid);
                $return->new_due_amount = max(0, $originalDue - $totalReturned);
            }
        });

        return view('admin_panel.sale.sale_return.index', compact('returns'));
    }

    /**
     * View a specific sale return
     */
    public function viewReturn($id)
    {
        $return = SaleReturn::with(['customer', 'sale', 'items.product'])->findOrFail($id);
        return view('admin_panel.sale.sale_return.show', compact('return'));
    }
}
