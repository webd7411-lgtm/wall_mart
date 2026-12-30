<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Customer;
use App\Models\CustomerLedger;
use App\Models\Product;
use App\Models\ProductBooking;
use App\Models\ProductDeal;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleReturn;
use App\Models\Stock;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SaleController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $isOwnOnly = $user && !$user->can('sales.view') && $user->can('sales.view_own');

        $query = Sale::with(['user', 'customer_relation', 'items.product', 'returns']);

        // Apply User / Cashier Filter or Enforce Own-Only
        if ($isOwnOnly) {
            $query->where('user_id', $user->id);
        } elseif ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        // Apply Date and Time Filters
        if ($request->filled('from_date')) {
            $fromDate = $request->from_date;
            if ($request->filled('from_time')) {
                $fromDateTime = \Carbon\Carbon::parse($fromDate . ' ' . $request->from_time)->format('Y-m-d H:i:s');
                $query->where('created_at', '>=', $fromDateTime);
            } else {
                $query->whereDate('created_at', '>=', $fromDate);
            }
        }
        if ($request->filled('to_date')) {
            $toDate = $request->to_date;
            if ($request->filled('to_time')) {
                $toDateTime = \Carbon\Carbon::parse($toDate . ' ' . $request->to_time)->format('Y-m-d H:i:s');
                $query->where('created_at', '<=', $toDateTime);
            } else {
                $query->whereDate('created_at', '<=', $toDate);
            }
        }

        // Apply Mobile Number Filter
        if ($request->filled('mobile_no')) {
            $query->whereHas('customer_relation', function ($q) use ($request) {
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

        // Apply M.Bill # (Reference) Filter
        if ($request->filled('reference')) {
            $query->where('reference', 'like', "%{$request->reference}%");
        }

        // Apply Customer Filter
        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }

        // Cloned query for computing stats across all categories BEFORE status filtering
        $statsBaseQuery = clone $query;
        $allStatsSales = $statsBaseQuery->get(['id', 'sale_status', 'order_status', 'total_net', 'total_extradiscount']);

        $activeSales = $allStatsSales->filter(function($s) {
            return $s->sale_status !== 'cancelled' && $s->order_status !== 'cancelled';
        });

        $cancelledSalesCount = $allStatsSales->filter(function($s) {
            return $s->sale_status === 'cancelled' || $s->order_status === 'cancelled';
        })->count();

        $stats = [
            'total_count' => $activeSales->count(),
            'total_net' => (float) $activeSales->sum('total_net'),
            'total_discount' => (float) $activeSales->sum('total_extradiscount'),
            'posted_count' => $activeSales->where('sale_status', 'posted')->count(),
            'draft_count' => $activeSales->where('sale_status', 'draft')->count(),
            'booked_count' => $activeSales->where('sale_status', 'booked')->count(),
            'returned_count' => $activeSales->whereIn('sale_status', ['returned', 1])->count(),
            'cancelled_count' => $cancelledSalesCount,
        ];

        // Apply Status Filter to the main listing query
        $status = $request->input('status', 'all');
        if ($status === 'cancelled') {
            $query->where(function($q) {
                $q->where('sale_status', 'cancelled')
                  ->orWhere('order_status', 'cancelled');
            });
        } elseif ($status === 'returned') {
            $query->whereIn('sale_status', ['returned', 1]);
        } elseif (in_array($status, ['posted', 'draft', 'booked'])) {
            $query->where('sale_status', $status)
                  ->where('sale_status', '!=', 'cancelled')
                  ->where(function($q) {
                      $q->whereNull('order_status')->orWhere('order_status', '!=', 'cancelled');
                  });
        } else {
            // Default: 'all' - show all active sales, exclude cancelled
            $query->where('sale_status', '!=', 'cancelled')
                  ->where(function($q) {
                      $q->whereNull('order_status')->orWhere('order_status', '!=', 'cancelled');
                  });
        }

        // Order By
        $orderBy = $request->input('order_by', 'created_at');
        if ($orderBy === 'invoice_no') {
            $query->orderBy('invoice_no', 'desc');
        } else {
            $query->orderBy('created_at', 'desc');
        }

        $sales = $query->get();

        // If AJAX request, return only table rows partial & stats
        if ($request->ajax()) {
            return response()->json([
                'html' => view('admin_panel.sale.partials.sales_table_body', compact('sales'))->render(),
                'stats' => $stats
            ]);
        }

        // Load all customers and users for filter dropdown
        $customers = Customer::orderBy('customer_name')->get();
        $users = $isOwnOnly ? collect([$user]) : User::orderBy('name')->get();

        return view('admin_panel.sale.index', compact('sales', 'customers', 'stats', 'users', 'isOwnOnly'));
    }

    public function addsale()
    {
        $customer = Customer::all();
        $warehouse = Warehouse::all();
        
        $allSeries = \App\Models\InvoiceSeries::orderBy('prefix', 'asc')->get();
        $defaultSeries = $allSeries->where('is_default', 1)->first() ?: $allSeries->first();
        $activePrefix = $defaultSeries ? $defaultSeries->prefix : 'INV';
        $nextInvoiceNumber = \App\Models\InvoiceSeries::generateNextNo($activePrefix);

        $recentProducts = Product::latest()->take(12)->get();

        // Filter accounts (Cash/Bank) for Payment Voucher
        $accounts = \App\Models\Account::whereHas('head', function($q) {
            $q->whereIn('name', ['Cash', 'Bank']);
        })->where('status', 1)
            ->orderBy('title')
            ->get();

        return view('admin_panel.sale.add_sale222', compact(
            'warehouse', 'customer', 'nextInvoiceNumber', 'accounts', 
            'recentProducts', 'allSeries', 'activePrefix'
        ));
    }

    public function searchpname(Request $request)
    {
        $q = $request->get('q');
        $warehouseId = $request->get('warehouse_id', 1);

        $products = Product::with(['brand'])
            ->leftJoin('warehouse_stocks', function ($join) use ($warehouseId) {
                $join->on('products.id', '=', 'warehouse_stocks.product_id')
                    ->where('warehouse_stocks.warehouse_id', $warehouseId);
            })
            ->where('products.is_active', true) /* Only active products */
            ->where(function ($query) use ($q) {
                $query->where('products.item_name', 'like', "%{$q}%")
                    ->orWhere('products.item_code', 'like', "%{$q}%")
                    ->orWhere('products.barcode_path', 'like', "%{$q}%");
            })
            ->select(
                'products.*',
                'warehouse_stocks.total_pieces as wh_stock',
                'warehouse_stocks.quantity as wh_box_qty'
            )
            ->limit(50)
            ->get()
            ->map(function ($product) {
                return $product;
            });


        return response()->json($products);
    }

    public function scanBarcode(Request $request)
    {
        $barcode = trim($request->get('barcode', ''));
        if ($barcode === '') {
            return response()->json([
                'success' => false,
                'message' => 'Please provide a barcode.'
            ], 422);
        }

        $warehouseId = $request->get('warehouse_id', 1);

        // Find active products matching barcode in variant color JSON, barcode_path, or item_code
        $products = Product::where('is_active', true)
            ->where(function ($q) use ($barcode) {
                $q->where('color', 'like', "%{$barcode}%")
                    ->orWhere('barcode_path', $barcode)
                    ->orWhere('item_code', $barcode);
            })
            ->with(['unit'])
            ->withSum('warehouseStocks', 'total_pieces')
            ->get();

        if ($products->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => "Barcode [{$barcode}] not found in database."
            ]);
        }

        $matchedProduct = null;
        $matchedVariant = null;

        // 1. First priority: Check exact variant barcode match
        foreach ($products as $p) {
            $variants = [];
            if ($p->color) {
                try {
                    $parsed = is_string($p->color) ? json_decode($p->color, true) : $p->color;
                    if (is_array($parsed) && count($parsed) > 0 && isset($parsed[0]['name'])) {
                        $variants = $parsed;
                    }
                } catch (\Exception $e) {}
            }

            if (!empty($variants)) {
                foreach ($variants as $v) {
                    if (isset($v['barcode']) && trim((string)$v['barcode']) !== '' && trim((string)$v['barcode']) === (string)$barcode) {
                        $matchedProduct = $p;
                        $matchedVariant = $v;
                        break 2;
                    }
                }
            }
        }

        // 2. Second priority: If no specific variant barcode matched, check product barcode_path or item_code
        if (!$matchedProduct) {
            foreach ($products as $p) {
                if ((string)$p->barcode_path === (string)$barcode || (string)$p->item_code === (string)$barcode) {
                    $matchedProduct = $p;
                    $variants = [];
                    if ($p->color) {
                        try {
                            $parsed = is_string($p->color) ? json_decode($p->color, true) : $p->color;
                            if (is_array($parsed) && count($parsed) > 0 && isset($parsed[0]['name'])) {
                                $variants = $parsed;
                            }
                        } catch (\Exception $e) {}
                    }
                    if (!empty($variants)) {
                        foreach ($variants as $v) {
                            if (!empty($v['is_base_variant'])) {
                                $matchedVariant = $v;
                                break;
                            }
                        }
                        if (!$matchedVariant) {
                            $matchedVariant = $variants[0];
                        }
                    }
                    break;
                }
            }
        }

        if (!$matchedProduct) {
            return response()->json([
                'success' => false,
                'message' => "No exact product match found for barcode [{$barcode}]."
            ]);
        }

        $stockPieces = (float) ($matchedProduct->warehouse_stocks_sum_total_pieces ?? 0);
        $ppb = $matchedProduct->pieces_per_box > 0 ? (float)$matchedProduct->pieces_per_box : 1;

        $unitName = $matchedProduct->unit->name ?? match($matchedProduct->size_mode) {
            'by_kg' => 'Kg',
            'by_gm' => 'Gm',
            'by_ton' => 'Ton',
            'by_meter' => 'Meter',
            'by_feet' => 'Ft',
            'by_cartons' => 'Carton',
            'by_size' => 'M²',
            default => 'Pcs',
        };

        if ($matchedVariant) {
            // Live variant stock computation
            $computedList = app(ProductController::class)->computeVariantsWithAvailableStock($matchedProduct, [$matchedVariant]);
            $computedV = $computedList[0] ?? $matchedVariant;

            $vStockDisplay = $computedV['available_stock'] ?? ($computedV['stock'] ?? 0);
            $vBalance = (float)($computedV['stock'] ?? 0);
            $vUnitName = $computedV['unit'] ?? $unitName;

            $size = (isset($computedV['size']) && $computedV['size'] !== '-') ? " {$computedV['size']}" : '';
            $color = (isset($computedV['color']) && $computedV['color'] !== '-') ? " ({$computedV['color']})" : '';
            $vName = ($computedV['name'] ?? $matchedProduct->item_name) . $size . $color;

            $computedV['current_stock'] = $vStockDisplay;
            $variantJson = json_encode($computedV);
            $variantData = base64_encode($variantJson);

            return response()->json([
                'success' => true,
                'is_variant' => true,
                'id' => $matchedProduct->id . '|variant|' . $variantData,
                'product_id' => $matchedProduct->id,
                'text' => $vName . " (SKU: {$matchedProduct->item_code})",
                'sku' => $matchedProduct->item_code ?? '',
                'name' => $vName,
                'stock' => $vStockDisplay,
                'stock_pieces' => $vBalance,
                'size_mode' => $matchedProduct->size_mode,
                'unit_name' => $vUnitName,
                'pieces_per_box' => $ppb,
                'ppb' => $ppb,
                'trade_price' => (float)($computedV['purch_price'] ?? ($matchedProduct->purchase_price_per_piece ?? 0)),
                'retail_price' => (float)($computedV['sale_price'] ?? ($matchedProduct->sale_price_per_piece ?? 0)),
                'wholesale_price' => (float)($computedV['wholesale_price'] ?? ($matchedProduct->wholesale_price ?? 0)),
                'weight_per_piece' => (float)($computedV['weight_per_piece'] ?? ($matchedProduct->weight_per_piece ?? 0)),
                'height' => $matchedProduct->height ?? '-',
                'width' => $matchedProduct->width ?? '-',
                'sale_discount_percent' => (float)($matchedProduct->sale_discount_percent ?? 0),
                'variant_data' => $variantData,
                'variant_size' => (isset($computedV['size']) && $computedV['size'] !== '-') ? $computedV['size'] : '-',
                'variant_color' => (isset($computedV['color']) && $computedV['color'] !== '-') ? $computedV['color'] : '-',
                'variant_stock' => $vStockDisplay,
            ]);
        }

        // Simple product without variants
        $stockDisplay = $stockPieces;
        if (($matchedProduct->size_mode === 'by_cartons' || $matchedProduct->size_mode === 'by_size') && $ppb > 1) {
            $boxes = floor($stockPieces / $ppb);
            $loose = $stockPieces % $ppb;
            $stockDisplay = $loose > 0 ? "$boxes.$loose" : (string)$boxes;
        }

        return response()->json([
            'success' => true,
            'is_variant' => false,
            'id' => (string)$matchedProduct->id,
            'product_id' => $matchedProduct->id,
            'text' => $matchedProduct->item_name . " (SKU: {$matchedProduct->item_code})",
            'sku' => $matchedProduct->item_code ?? '',
            'name' => $matchedProduct->item_name,
            'stock' => $stockDisplay,
            'stock_pieces' => $stockPieces,
            'size_mode' => $matchedProduct->size_mode,
            'unit_name' => $unitName,
            'pieces_per_box' => $ppb,
            'ppb' => $ppb,
            'trade_price' => (float)($matchedProduct->purchase_price_per_piece ?? 0),
            'retail_price' => (float)($matchedProduct->sale_price_per_piece ?? 0),
            'wholesale_price' => (float)($matchedProduct->wholesale_price ?? 0),
            'weight_per_piece' => (float)($matchedProduct->weight_per_piece ?? 0),
            'height' => $matchedProduct->height ?? '-',
            'width' => $matchedProduct->width ?? '-',
            'sale_discount_percent' => (float)($matchedProduct->sale_discount_percent ?? 0),
            'variant_data' => '',
            'variant_size' => '-',
            'variant_color' => '-',
            'variant_stock' => $stockDisplay,
        ]);
    }

    public function store(Request $request)
    {
        return $this->processSale($request, new Sale);
    }

    public function edit(Sale $sale)
    {
        //
    }

    public function convertFromBooking($id)
    {
        $booking = ProductBooking::findOrFail($id);
        $customers = Customer::all();
        $products = explode(',', $booking->product);
        $codes = explode(',', $booking->product_code);
        $brands = explode(',', $booking->brand);
        $units = explode(',', $booking->unit);
        $prices = explode(',', $booking->per_price);
        $discounts = explode(',', $booking->per_discount);
        $qtys = explode(',', $booking->qty);
        $totals = explode(',', $booking->per_total);
        $colors_json = json_decode($booking->color, true);

        $items = [];
        foreach ($products as $index => $p) {
            $product = Product::where('item_name', trim($p))
                ->orWhere('item_code', trim($codes[$index] ?? ''))
                ->first();

            $items[] = [
                'product_id' => $product->id ?? '',
                'item_name' => $product->item_name ?? $p,
                'item_code' => $product->item_code ?? ($codes[$index] ?? ''),
                'uom' => $product->brand->name ?? ($brands[$index] ?? ''),
                'unit' => $product->unit_id ?? ($units[$index] ?? ''),
                'price' => floatval($prices[$index] ?? 0),
                'discount' => floatval($discounts[$index] ?? 0),
                'qty' => intval($qtys[$index] ?? 1),
                'total' => floatval($totals[$index] ?? 0),
                'color' => isset($colors_json[$index]) ? json_decode($colors_json[$index], true) : [],
            ];
        }

        return view('admin_panel.sale.booking_edit', [
            'Customer' => $customers,
            'booking' => $booking,
            'bookingItems' => $items,
        ]);
    }

    public function saleretun($id)
    {
        $sale = Sale::with(['items.product.unit', 'items.product.brand', 'customer_relation'])->findOrFail($id);
        $customers = Customer::all();
        $items = $this->_getSaleItems($sale);

        // Get Cash/Bank accounts for payment voucher
        $accounts = \App\Models\Account::whereHas('head', function($q) {
            $q->whereIn('name', ['Cash', 'Bank']);
        })->where('status', 1)
            ->orderBy('title')
            ->get();

        // Calculate return deadline from database settings
        $returnDeadlineDays = \App\Models\SystemSetting::get('return_deadline_days', 30, $sale->branch_id ?? null);
        $returnDeadline = $sale->created_at->copy()->addDays($returnDeadlineDays);
        $isWithinDeadline = now()->lte($returnDeadline);

        // Get already returned quantities for this sale
        $alreadyReturned = \App\Models\SaleReturn::where('sale_id', $sale->id)
            ->whereIn('return_status', ['approved', 'completed'])
            ->get();

        // Calculate max returnable for each item
        foreach ($items as &$item) {
            $returned = 0;
            foreach ($alreadyReturned as $return) {
                $returnProductIds = explode(',', $return->product_code);
                $returnQtys = explode(',', $return->qty);

                foreach ($returnProductIds as $idx => $code) {
                    if (trim($code) === $item['item_code']) {
                        $returned += (float) ($returnQtys[$idx] ?? 0);
                    }
                }
            }

            $item['already_returned'] = $returned;
            $item['max_returnable'] = max(0, $item['qty'] - $returned);
        }

        return view('admin_panel.sale.return.create', [
            'sale' => $sale,
            'Customer' => $customers,
            'saleItems' => $items,
            'accounts' => $accounts,
            'returnDeadline' => $returnDeadline,
            'isWithinDeadline' => $isWithinDeadline,
            'returnDeadlineDays' => $returnDeadlineDays,
        ]);
    }

    public function storeSaleReturn(Request $request)
    {
        // Validation
        $request->validate([
            'sale_id' => 'required|exists:sales,id',
            'customer' => 'required|exists:customers,id',
            'product_id' => 'required|array|min:1',
            'qty' => 'required|array',
            'payment_account_id' => 'required|array|min:1',
            'payment_amount' => 'required|array|min:1',
            'quality_status' => 'nullable|in:good,damaged,defective,pending_inspection',
        ]);

        // Load the sale
        $sale = Sale::findOrFail($request->sale_id);

        // --- VALIDATION 1: Return Deadline Policy ---
        $returnDeadlineDays = \App\Models\SystemSetting::get('return_deadline_days', 30, $sale->branch_id ?? null);

        // Check if returns are disabled (0 days = no returns allowed)
        if ($returnDeadlineDays == 0) {
            return back()->with('error', 'Returns are currently disabled by store policy.');
        }

        $returnDeadline = $sale->created_at->copy()->addDays($returnDeadlineDays);
        $isWithinDeadline = now()->lte($returnDeadline);

        // Check if return is past deadline
        if (! $isWithinDeadline) {
            $user = auth()->user();
            $isSuperAdmin = $user->hasRole('Super Admin');
            $canApprovePastDeadline = $user->can_approve_past_deadline_returns ?? false;

            // Only Super Admin or users with special permission can approve past deadline returns
            if (! $isSuperAdmin && ! $canApprovePastDeadline) {
                $daysLate = now()->diffInDays($returnDeadline);

                return back()->with('error', "Return period expired! This sale is {$daysLate} days past the {$returnDeadlineDays}-day return deadline (Sale Date: {$sale->created_at->format('d/m/Y')}). Only Super Admin can approve past deadline returns.");
            }

            // Log that this is a past-deadline return approved by authorized user
            \Log::info("Past deadline return approved by {$user->name} (ID: {$user->id}) for Sale #{$sale->id}");
        }

        // --- VALIDATION 2: Partial Return - Prevent returning more than sold ---
        $product_ids = $request->product_id ?? [];
        $quantities = $request->qty ?? [];

        // Get already returned quantities
        $alreadyReturned = \App\Models\SaleReturn::where('sale_id', $sale->id)
            ->whereIn('return_status', ['approved', 'completed', 'pending']) // Include pending to prevent duplicate submissions
            ->get();

        foreach ($product_ids as $index => $product_id) {
            $returnQty = (float) ($quantities[$index] ?? 0);

            if ($returnQty <= 0) {
                continue;
            }

            // Find original sale item
            $saleItem = $sale->items->where('product_id', $product_id)->first();

            if (! $saleItem) {
                return back()->with('error', "Product ID {$product_id} was not found in the original sale.");
            }

            // Calculate already returned quantity for this product
            $previouslyReturned = 0;
            foreach ($alreadyReturned as $return) {
                $returnProductIds = $request->product_id;
                $returnQtys = explode(',', $return->qty);

                // Match by product_id in the combined string
                $productCodes = explode(',', $return->product_code);
                foreach ($productCodes as $idx => $code) {
                    $product = \App\Models\Product::where('item_code', trim($code))->first();
                    if ($product && $product->id == $product_id) {
                        $previouslyReturned += (float) ($returnQtys[$idx] ?? 0);
                    }
                }
            }

            $maxReturnable = $saleItem->total_pieces - $previouslyReturned;

            if ($returnQty > $maxReturnable) {
                $productName = $saleItem->product_name ?? "Product #{$product_id}";

                return back()->with('error', "Cannot return {$returnQty} pieces of '{$productName}'. Maximum returnable: {$maxReturnable} pieces (Sold: {$saleItem->total_pieces}, Already Returned: {$previouslyReturned}).");
            }
        }

        DB::beginTransaction();

        try {
            $warehouseId = (int) ($request->input('warehouse_id', 1));

            $product_names = $request->product ?? [];
            $product_codes = $request->item_code ?? [];
            $brands = $request->uom ?? [];
            $units = $request->unit ?? [];
            $prices = $request->price ?? [];
            $discounts = $request->item_disc ?? [];
            $totals = $request->total ?? [];
            $colors = $request->color ?? [];

            $combined_products = $combined_codes = $combined_brands = $combined_units = [];
            $combined_prices = $combined_discounts = $combined_qtys = $combined_totals = $combined_colors = [];

            $jsonItems = [];
            $total_items = 0;

            // Process each returned item logic
            foreach ($product_ids as $index => $product_id) {
                $qty = max(0.0, (float) ($quantities[$index] ?? 0));
                $price = max(0.0, (float) ($prices[$index] ?? 0));

                if (! $product_id || $qty <= 0) {
                    continue;
                }

                // Add to JSON structure for later processing
                $jsonItems[] = [
                    'product_id' => $product_id,
                    'qty' => $qty,
                    'price' => $price,
                ];

                $combined_products[] = $product_names[$index] ?? '';
                $combined_codes[] = $product_codes[$index] ?? '';
                $combined_brands[] = $brands[$index] ?? '';
                $combined_units[] = $units[$index] ?? '';
                $combined_prices[] = $price;
                $combined_discounts[] = $discounts[$index] ?? 0;
                $combined_qtys[] = $qty;
                $combined_totals[] = $totals[$index] ?? 0;

                $decodedColor = $colors[$index] ?? [];
                $combined_colors[] = is_array($decodedColor) ? json_encode($decodedColor) : json_encode((array) json_decode($decodedColor, true));

                // NOTE: Stock updates are now deferred to the approval step
                $total_items += $qty;
            }

            // Prepare Payment Details
            $paymentAccountIds = $request->payment_account_id ?? [];
            $paymentAmounts = $request->payment_amount ?? [];
            $jsonPayments = [];

            foreach ($paymentAccountIds as $idx => $id) {
                if (($paymentAmounts[$idx] ?? 0) > 0) {
                    $jsonPayments[] = ['account_id' => $id, 'amount' => $paymentAmounts[$idx]];
                }
            }

            // Create Sale Return Record
            $saleReturn = new SaleReturn;
            $saleReturn->sale_id = $request->sale_id;
            $saleReturn->customer = $request->customer;
            $saleReturn->reference = $request->reference;
            $saleReturn->product = implode(',', $combined_products);
            $saleReturn->product_code = implode(',', $combined_codes);
            $saleReturn->brand = implode(',', $combined_brands);
            $saleReturn->unit = implode(',', $combined_units);
            $saleReturn->per_price = implode(',', $combined_prices);
            $saleReturn->per_discount = implode(',', $combined_discounts);
            $saleReturn->qty = implode(',', $combined_qtys);
            $saleReturn->per_total = implode(',', $combined_totals);
            $saleReturn->color = json_encode($combined_colors);
            $saleReturn->total_amount_Words = $request->total_amount_Words;
            $saleReturn->total_bill_amount = $request->total_subtotal;
            $saleReturn->total_extradiscount = $request->total_extra_cost;
            $saleReturn->total_net = $request->total_net;
            $saleReturn->cash = $request->cash;
            $saleReturn->card = $request->card;
            $saleReturn->change = $request->change;
            $saleReturn->total_items = $total_items;
            $saleReturn->return_note = $request->return_note;

            // Store comprehensive data for later processing
            $saleReturn->refund_details = json_encode([
                'items' => $jsonItems,
                'payments' => $jsonPayments,
                'warehouse_id' => $warehouseId,
                'customer_id' => $request->customer,
                'total_net' => $request->total_net,
            ]);

            // --- WORKFLOW STATUS FIELDS ---
            $autoApproveThreshold = \App\Models\SystemSetting::get('return_auto_approve_threshold', 0, $sale->branch_id ?? null);
            $returnAmount = (float) $request->total_net;
            $requireApproval = \App\Models\SystemSetting::get('return_require_approval', true, $sale->branch_id ?? null);

            if (($autoApproveThreshold > 0 && $returnAmount <= $autoApproveThreshold) || ! $requireApproval) {
                $saleReturn->return_status = 'approved';
                // Dates set in _processApproval
            } else {
                $saleReturn->return_status = 'pending';
            }

            // Quality Status
            $saleReturn->quality_status = $request->quality_status ?? 'pending_inspection';
            if ($request->quality_status && in_array($request->quality_status, ['good', 'damaged', 'defective'])) {
                $saleReturn->inspected_by = auth()->id();
            }

            // Return Deadline
            $saleReturn->return_deadline = $returnDeadline;
            $saleReturn->is_within_deadline = $isWithinDeadline;

            $saleReturn->save();

            // If Approved, process transactions immediately
            if ($saleReturn->return_status === 'approved') {
                $this->_processApproval($saleReturn);
            }

            DB::commit();

            // Create notification for super admins
            try {
                \App\Models\SystemNotification::createSaleReturnNotification($saleReturn, $sale);
            } catch (\Exception $e) {
                \Log::error('Notification creation failed: '.$e->getMessage());
                // Don't fail the return process if notification fails
            }

            return redirect()->route('sale.index')->with('success', 'Sale return processed successfully with journal entries and payment voucher.');
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Sale Return Error: '.$e->getMessage());

            return back()->with('error', 'Sale return failed: '.$e->getMessage());
        }
    }

    public function salereturnview()
    {
        $SaleReturns = SaleReturn::with(['sale.customer_relation', 'customer_relation'])->orderBy('created_at', 'desc')->get();

        // Calculate stats
        $stats = [
            'total' => $SaleReturns->count(),
            'pending' => $SaleReturns->where('return_status', 'pending')->count(),
            'approved' => $SaleReturns->where('return_status', 'approved')->count(),
            'rejected' => $SaleReturns->where('return_status', 'rejected')->count(),
            'completed' => $SaleReturns->where('return_status', 'completed')->count(),
        ];

        return view('admin_panel.sale.return.index', compact('SaleReturns', 'stats'));
    }

    /**
     * Approve a sale return
     */
    public function approveReturn($id)
    {
        try {
            $return = SaleReturn::findOrFail($id);

            // Check if already processed
            if ($return->return_status !== 'pending') {
                return back()->with('error', 'This return has already been processed.');
            }

            DB::beginTransaction();

            // If we have refund_details, it means we used the new workflow where
            // actions were deferred until approval.
            if (! empty($return->refund_details)) {
                $this->_processApproval($return);
            } else {
                // Legacy support: If no refund_details, it means stock/accounting
                // were likely done at creation time (old behavior), so just update status.
                $return->return_status = 'approved';
                $return->approved_by = auth()->id();
                $return->approved_at = now();
                $return->save();
            }

            DB::commit();

            return back()->with('success', 'Return approved successfully!');

        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Return approval failed: '.$e->getMessage());

            return back()->with('error', 'Failed to approve return: '.$e->getMessage());
        }
    }

    /**
     * Process the physical and financial transactions for a return
     */
    private function _processApproval($saleReturn)
    {
        $data = is_string($saleReturn->refund_details) ? json_decode($saleReturn->refund_details, true) : $saleReturn->refund_details;

        if (! $data) {
            throw new \Exception('Invalid return data for processing');
        }

        $warehouseId = $data['warehouse_id'] ?? 1; // Default to 1 if missing
        $items = $data['items'] ?? [];
        $payments = $data['payments'] ?? [];
        $srMovements = [];

        // 1. Update Stock & Original Sale Items
        $sale = Sale::find($saleReturn->sale_id);

        foreach ($items as $item) {
            $productId = $item['product_id'];
            $qty = (float) $item['qty'];

            if ($qty <= 0) {
                continue;
            }

            // Update Warehouse Stock
            $stock = \App\Models\WarehouseStock::where('product_id', $productId)
                ->where('warehouse_id', $warehouseId)
                ->first();

            // Find variant color from SaleItem
            $saleColor = null;
            if ($sale && $sale->items) {
                $sItem = $sale->items->where('product_id', $productId)->first();
                if ($sItem) $saleColor = $sItem->color;
            }

            $stockQty = $qty;
            if (!empty($saleColor)) {
                try {
                    $b64Decoded = base64_decode($saleColor, true);
                    $variantData = $b64Decoded !== false ? json_decode($b64Decoded, true) : null;
                    if (!is_array($variantData)) {
                        $variantData = is_string($saleColor) ? json_decode($saleColor, true) : $saleColor;
                    }
                    if (is_array($variantData) && isset($variantData['conv_factor'])) {
                        $factor = (float)$variantData['conv_factor'];
                        if ($factor > 0) {
                            $stockQty = $qty * $factor;
                        }
                    }
                } catch (\Exception $e) {}
            }

            if ($stock) {
                $stock->total_pieces += $stockQty;
                $prod = Product::find($productId);
                $ppb = $prod->pieces_per_box > 0 ? $prod->pieces_per_box : 1;
                $stock->quantity += ($stockQty / $ppb);
                $stock->save();
            }

            // Prepare Stock Movement
            $srMovements[] = [
                'product_id' => $productId,
                'type' => 'in',
                'qty' => $stockQty,
                'ref_type' => 'SR',
                'ref_id' => $saleReturn->id,
                'note' => 'Sale return approved',
                'created_at' => now(),
                'updated_at' => now(),
            ];

            // Update Sales Item (Decrement sold quantity and revenue)
            if ($sale && $sale->items) {
                $saleItem = $sale->items->where('product_id', $productId)->first();
                if ($saleItem) {
                    $returnPrice = (float) ($saleItem->price ?? 0);
                    // Calculate discount per piece to ensure net total is correctly reduced
                    $discountPerPiece = $saleItem->total_pieces > 0 ? ($saleItem->discount_amount / $saleItem->total_pieces) : 0;
                    
                    $saleItem->total_pieces = max(0, $saleItem->total_pieces - $qty);
                    $prod = Product::find($productId);
                    $ppb = $prod->pieces_per_box > 0 ? $prod->pieces_per_box : 1;
                    $saleItem->qty = $saleItem->total_pieces / $ppb;
                    $saleItem->loose_pieces = $saleItem->total_pieces % $ppb;
                    
                    // Recalculate item total after return
                    $newGross = $saleItem->total_pieces * $saleItem->price;
                    $newDiscount = $saleItem->total_pieces * $discountPerPiece;
                    $saleItem->discount_amount = $newDiscount;
                    $saleItem->total = max(0, $newGross - $newDiscount);
                    
                    $saleItem->save();
                }
            }
        }

        // 2. Update Sale Header Totals
        if ($sale) {
            $allSaleItems = \App\Models\SaleItem::where('sale_id', $sale->id)->get();
            $sale->total_bill_amount = $allSaleItems->sum('total');
            // Recalculate Net (Accounting for delivery charges and extra discount if any)
            $deliveryCharges = (float) ($sale->delivery_charges ?? 0);
            $sale->total_net = max(0, ($sale->total_bill_amount + $deliveryCharges) - ($sale->total_extradiscount ?? 0));
            $sale->total_items = $allSaleItems->sum('total_pieces');
            $sale->save();
        }

        // Inert Stock Movements
        if (! empty($srMovements)) {
            DB::table('stock_movements')->insert($srMovements);
        }

        // 2. Journal Entries
        $customer = Customer::find($data['customer_id'] ?? $saleReturn->customer);
        $returnAmount = (float) $saleReturn->total_net;
        $date = now()->format('Y-m-d');
        $journalService = app(\App\Services\JournalEntryService::class);
        $balanceService = app(\App\Services\BalanceService::class);

        // Accounts
        $arAccountId = $balanceService->getAccountsReceivableId();
        $salesAccountId = $balanceService->getSalesRevenueId();

        if ($returnAmount > 0) {
            // Debit Sales Return (or Sales Revenue)
            $journalService->recordEntry(
                $saleReturn,
                $salesAccountId,
                $returnAmount,
                0,
                "Sale Return #{$saleReturn->id} - Invoice #{$sale->invoice_no}",
                $date
            );

            // Credit Customer (AR)
            $journalService->recordEntry(
                $saleReturn,
                $arAccountId,
                0,
                $returnAmount,
                "Sale Return #{$saleReturn->id} - Invoice #{$sale->invoice_no}",
                $date,
                $customer
            );
        }

        // 3. Process Payments (Refunds)
        $totalPaid = 0;
        foreach ($payments as $payment) {
            $amount = (float) ($payment['amount'] ?? 0);
            $accountId = $payment['account_id'];

            if ($amount <= 0 || ! $accountId) {
                continue;
            }

            $totalPaid += $amount;

            // Credit Cash/Bank (Money Out)
            $journalService->recordEntry(
                $saleReturn,
                $accountId,
                0,
                $amount,
                "Refund Payment for Sale Return #{$saleReturn->id}",
                $date
            );
        }

        // Debit Customer (AR) for the refund amount (since we paid them back)
        // Logic: Return credited AR (balance down). Refund debits AR (balance up/neutralized).
        // Net result: Sales reversed, Cash paid out. Customer balance neutral.
        if ($totalPaid > 0) {
            $journalService->recordEntry(
                $saleReturn,
                $arAccountId,
                $totalPaid,
                0,
                "Refund Payment for Sale Return #{$saleReturn->id}",
                $date,
                $customer
            );

            // Create Payment Voucher Record
            \App\Models\CustomerPayment::create([
                'customer_id' => $customer->id,
                'admin_or_user_id' => auth()->id(),
                'voucher_no' => 'SR-'.$saleReturn->id,
                'payment_date' => $date,
                'payment_method' => 'Cash',
                'amount' => $totalPaid,
                'note' => "Refund for Sale Return #{$saleReturn->id}",
                'type' => 'refund',
            ]);

            // Auto-Generate Payment Voucher (PV) for Refund
            try {
                $pvid = \App\Models\PaymentVoucher::generateInvoiceNo();
                // Extract accounts and amounts
                $pvAccounts = [];
                $pvAmounts = [];
                foreach ($payments as $p) {
                    if (($p['amount'] ?? 0) > 0) {
                        $pvAccounts[] = $p['account_id'];
                        $pvAmounts[] = $p['amount'];
                    }
                }

                \App\Models\PaymentVoucher::create([
                    'pvid' => $pvid,
                    'party_id' => $customer->id,
                    'type' => 'customer',
                    'total_amount' => $totalPaid,
                    'payment_date' => $date,
                    'row_account_id' => json_encode($pvAccounts),
                    'row_account_head' => json_encode([]),
                    'row_amount' => json_encode($pvAmounts),
                    'remarks' => "Refund for Sale Return #{$saleReturn->id}",
                ]);
            } catch (\Exception $e) {
                \Log::error('Refund PV Creation Failed: '.$e->getMessage());
            }
        }

        // 4. Update Status
        $saleReturn->return_status = 'approved';
        $saleReturn->approved_by = auth()->id();
        $saleReturn->approved_at = now();
        $saleReturn->save();
    }

    /**
     * Reject a sale return
     */
    public function rejectReturn(Request $request, $id)
    {
        $request->validate([
            'rejection_reason' => 'required|string|min:10',
        ]);

        try {
            $return = SaleReturn::findOrFail($id);

            // Check if already processed
            if ($return->return_status !== 'pending') {
                return back()->with('error', 'This return has already been processed.');
            }

            // Update return status
            $return->return_status = 'rejected';
            $return->approved_by = auth()->id();
            $return->approved_at = now();
            $return->rejection_reason = $request->rejection_reason;
            $return->save();

            return back()->with('success', 'Return rejected successfully!');

        } catch (\Exception $e) {
            \Log::error('Return rejection failed: '.$e->getMessage());

            return back()->with('error', 'Failed to reject return: '.$e->getMessage());
        }
    }

    /**
     * Show detailed sale return information
     */
    public function saleReturnDetail($id)
    {
        $saleReturn = SaleReturn::with('customer_relation')->findOrFail($id);
        $sale = Sale::with(['customer_relation', 'items.product'])->findOrFail($saleReturn->sale_id);

        // Parse return items
        $returnItems = [];
        $productNames = explode(',', $saleReturn->product);
        $productCodes = explode(',', $saleReturn->product_code);
        $brands = explode(',', $saleReturn->brand);
        $units = explode(',', $saleReturn->unit);
        $prices = explode(',', $saleReturn->per_price);
        $discounts = explode(',', $saleReturn->per_discount);
        $quantities = explode(',', $saleReturn->qty);
        $totals = explode(',', $saleReturn->per_total);

        for ($i = 0; $i < count($productNames); $i++) {
            $returnItems[] = [
                'product_name' => $productNames[$i] ?? '',
                'product_code' => $productCodes[$i] ?? '',
                'brand' => $brands[$i] ?? '',
                'unit' => $units[$i] ?? '',
                'price' => $prices[$i] ?? 0,
                'discount' => $discounts[$i] ?? 0,
                'quantity' => $quantities[$i] ?? 0,
                'total' => $totals[$i] ?? 0,
            ];
        }

        // Get payment details
        $payments = \App\Models\CustomerPayment::where('note', 'like', "%Sale Return #{$saleReturn->id}%")->get();

        // Get journal entries
        $journalEntries = \App\Models\JournalEntry::where('source_type', 'App\Models\SaleReturn')
            ->where('source_id', $saleReturn->id)
            ->with('account')
            ->get();

        // Get approver and inspector info
        $approver = $saleReturn->approved_by ? \App\Models\User::find($saleReturn->approved_by) : null;
        $inspector = $saleReturn->inspected_by ? \App\Models\User::find($saleReturn->inspected_by) : null;

        return view('admin_panel.sale.return.detail', compact(
            'saleReturn',
            'sale',
            'returnItems',
            'payments',
            'journalEntries',
            'approver',
            'inspector'
        ));
    }

    private function checkSaleViewPermission(Sale $sale)
    {
        $user = auth()->user();
        if ($user && !$user->can('sales.view') && $user->can('sales.view_own')) {
            if ((int) $sale->user_id !== (int) $user->id) {
                abort(403, 'Unauthorized. You are only allowed to view your own sales.');
            }
        }
    }

    public function saleinvoice($id)
    {
        $sale = Sale::resolveByIdOrInvoice($id, ['customer_relation.salesOfficer']);
        if (!$sale) {
            abort(404, 'Sale invoice not found');
        }
        $this->checkSaleViewPermission($sale);

        $items = $this->_getSaleItems($sale);
        $isEstimate = request()->query('type') === 'estimate';

        // Calculate Balances for Invoice
        $previousBalance = 0;
        $currentBalance = 0;

        // Find the Journal Entry for this Sale (Debit side)
        // We look for the entry by its description which matches the invoice number
        $journalEntry = \App\Models\JournalEntry::where('party_type', \App\Models\Customer::class)
            ->where('party_id', $sale->customer_id)
            ->where('description', "Sale Invoice #{$sale->invoice_no}")
            ->first();

        if ($journalEntry && $sale->customer_id) {
            // Calculate Previous Balance: Sum of (Dr - Cr) for all entries BEFORE this one
            $previousBalance = \App\Models\JournalEntry::where('party_type', \App\Models\Customer::class)
                ->where('party_id', $sale->customer_id)
                ->where('id', '<', $journalEntry->id)
                ->sum(\Illuminate\Support\Facades\DB::raw('debit - credit'));
        } else {
            // Fallback if no journal entry (not posted yet)
            // The customer's current balance is effectively the previous balance before this sale is posted
            if ($sale->customer_id) {
                $balanceService = app(\App\Services\BalanceService::class);
                $previousBalance = $balanceService->getCustomerBalance($sale->customer_id);
            } else {
                $previousBalance = 0;
            }
        }
        $deliveryCharges = (float) ($sale->delivery_charges ?? 0);
        $netAmount = (float) $sale->total_net;
        $itemsNet = (float) $sale->total_bill_amount - (float) ($sale->total_extradiscount ?? 0);
        if ($deliveryCharges > 0 && abs($netAmount - $itemsNet) < 0.01) {
            $netAmount += $deliveryCharges;
        }
        $currentBalance = $previousBalance + $netAmount;

        return view('admin_panel.sale.saleinvoice', [
            'sale' => $sale,
            'saleItems' => $items,
            'previousBalance' => $previousBalance,
            'currentBalance' => $currentBalance,
            'isEstimate' => $isEstimate,
        ]);
    }

    public function saleedit($id)
    {
        // 1. Fetch Sale with relations (including nested items.product for pre-fill)
        // Eager load warehouseStocks to display stock in edit view
        $sale = Sale::resolveByIdOrInvoice($id, ['items.product.warehouseStocks', 'customer_relation']);
        if (!$sale) {
            abort(404, 'Sale not found');
        }
        $this->checkSaleViewPermission($sale);

        if (in_array($sale->sale_status, ['cancelled', 'returned'])) {
            return redirect()->route('sale.index')->with('error', 'Cannot edit a '.$sale->sale_status.' sale.');
        }

        // 2. Data for Dropdowns (Same as addsale)
        $customer = Customer::all();
        $warehouse = Warehouse::all();
        // Filter accounts (Cash/Bank) for Receipt Voucher
        $accounts = \App\Models\Account::whereHas('head', function($q) {
            $q->whereIn('name', ['Cash', 'Bank']);
        })->where('status', 1)
            ->orderBy('title')
            ->get();

        // 3. Reuse nextInvoiceNumber var for current invoice no (view expects this variable name)
        $nextInvoiceNumber = $sale->invoice_no;

        // 4. Return the Edit Sale View
        return view('admin_panel.sale.edit_sale', compact('warehouse', 'customer', 'nextInvoiceNumber', 'accounts', 'sale'));
    }

    public function updatesale(Request $request, $id)
    {
        $sale = Sale::resolveByIdOrInvoice($id);
        if (!$sale) {
            abort(404, 'Sale not found');
        }
        $this->checkSaleViewPermission($sale);
        if (in_array($sale->sale_status, ['cancelled', 'returned'])) {
            return redirect()->back()->with('error', 'Cannot edit a '.$sale->sale_status.' sale.');
        }

        return $this->processSale($request, $sale);
    }

    public function saledc($id)
    {
        $sale = Sale::resolveByIdOrInvoice($id, ['customer_relation']);
        if (!$sale) {
            abort(404, 'Sale not found');
        }
        $this->checkSaleViewPermission($sale);
        $items = $this->_getSaleItems($sale);

        return view('admin_panel.sale.saledc', ['sale' => $sale, 'saleItems' => $items]);
    }

    public function saledcThermal($id)
    {
        $sale = Sale::resolveByIdOrInvoice($id, ['customer_relation']);
        if (!$sale) {
            abort(404, 'Sale not found');
        }
        $this->checkSaleViewPermission($sale);
        $items = $this->_getSaleItems($sale);

        return view('admin_panel.sale.saledc_thermal', ['sale' => $sale, 'saleItems' => $items]);
    }

    public function kotReceipt($id)
    {
        $sale = Sale::resolveByIdOrInvoice($id, ['customer_relation', 'user']);
        if (!$sale) {
            abort(404, 'Order not found');
        }
        $this->checkSaleViewPermission($sale);
        $hadPrevKot = ! empty($sale->kot_printed_at);
        $rawSaleItems = $sale->items()->with('product')->get();
        $deltaItems = [];
        $fullItems = [];

        foreach ($rawSaleItems as $item) {
            $currentQty = (float) ($item->total_pieces > 0 ? $item->total_pieces : ($item->qty ?: 1));
            $prevPrinted = (float) ($item->kot_printed_qty ?? 0);
            $newQty = max(0, round($currentQty - $prevPrinted, 3));

            $dealItems = $item->deal_items;
            if (is_string($dealItems)) {
                $dealItems = json_decode($dealItems, true);
            }

            if (is_array($dealItems) && count($dealItems) > 0) {
                $dealLabel = $item->product_name ?: 'Deal';
                $dealNote = trim(($item->item_notes ? $item->item_notes . ' | ' : '') . 'Deal: ' . $dealLabel);
                $ratio = ($currentQty > 0 && $newQty > 0) ? ($newQty / $currentQty) : 0;

                foreach ($dealItems as $comp) {
                    $cFullQty = (float) ($comp['qty'] ?? 1);
                    $cNewQty = $ratio > 0 ? round($cFullQty * $ratio, 3) : 0;
                    $entry = [
                        'product_id' => (int) ($comp['product_id'] ?? 0),
                        'item_name'  => (string) ($comp['name'] ?? 'Item'),
                        'size_val'   => '',
                        'qty'        => $cFullQty,
                        'total_pieces' => $cFullQty,
                        'item_notes' => $dealNote,
                    ];
                    $fullItems[] = $entry;
                    if ($cNewQty > 0) {
                        $deltaEntry = $entry;
                        $deltaEntry['qty'] = $cNewQty;
                        $deltaEntry['total_pieces'] = $cNewQty;
                        $deltaItems[] = $deltaEntry;
                    }
                }
            } else {
                $displayName = trim((string) ($item->product_name ?? ''));
                if ($displayName === '') {
                    $displayName = optional($item->product)->item_name ?? 'Item';
                }
                $entry = [
                    'product_id' => $item->product_id,
                    'item_name'  => $displayName,
                    'size_val'   => '',
                    'qty'        => $currentQty,
                    'total_pieces' => $currentQty,
                    'item_notes' => $item->item_notes ?? '',
                ];
                $fullItems[] = $entry;
                if ($newQty > 0) {
                    $deltaEntry = $entry;
                    $deltaEntry['qty'] = $newQty;
                    $deltaEntry['total_pieces'] = $newQty;
                    $deltaItems[] = $deltaEntry;
                }
            }

            // Mark item as printed up to current quantity
            $item->kot_printed_qty = $currentQty;
            $item->save();
        }

        $sale->kot_printed_at = now();
        $sale->save();

        // Reprinting a previously printed bill must never send the old items to the kitchen again.
        $kotMode = 'normal';
        if ($hadPrevKot && count($deltaItems) > 0) {
            $kotMode = 'addon';
            $itemsToPrint = $deltaItems;
        } elseif ($hadPrevKot) {
            $kotMode = 'none';
            $itemsToPrint = [];
        } else {
            $itemsToPrint = $fullItems;
        }

        return view('admin_panel.sale.kot_thermal', [
            'sale' => $sale,
            'saleItems' => $itemsToPrint,
            'kotMode' => $kotMode,
        ]);
    }

    public function salereceipt($id)
    {
        $sale = Sale::resolveByIdOrInvoice($id, ['customer_relation']);
        if (!$sale) {
            abort(404, 'Sale receipt not found');
        }
        $this->checkSaleViewPermission($sale);
        $items = $this->_getSaleItems($sale);

        // Logic for Previous Balance (copied from saleinvoice)
        $journalEntry = \App\Models\JournalEntry::where('party_type', \App\Models\Customer::class)
            ->where('party_id', $sale->customer_id)
            ->where('description', "Sale Invoice #{$sale->invoice_no}")
            ->first();

        $previousBalance = 0;
        $currentBalance = 0;

        if ($journalEntry && $sale->customer_id) {
            // Calculate Previous Balance: Sum of (Dr - Cr) for all entries BEFORE this one
            $previousBalance = \App\Models\JournalEntry::where('party_type', \App\Models\Customer::class)
                ->where('party_id', $sale->customer_id)
                ->where('id', '<', $journalEntry->id)
                ->sum(\Illuminate\Support\Facades\DB::raw('debit - credit'));
        } else {
            // Fallback if no journal entry (legacy or draft)
            if ($sale->customer_id) {
                $balanceService = app(\App\Services\BalanceService::class);
                $previousBalance = $balanceService->getCustomerBalance($sale->customer_id);
            }
        }
        $deliveryCharges = (float) ($sale->delivery_charges ?? 0);
        $netAmount = (float) $sale->total_net;
        $itemsNet = (float) $sale->total_bill_amount - (float) ($sale->total_extradiscount ?? 0);
        if ($deliveryCharges > 0 && abs($netAmount - $itemsNet) < 0.01) {
            $netAmount += $deliveryCharges;
        }
        $currentBalance = $previousBalance + $netAmount;

        return view('admin_panel.sale.salereceipt', [
            'sale' => $sale,
            'saleItems' => $items,
            'previousBalance' => $previousBalance,
            'currentBalance' => $currentBalance,
        ]);
    }

    public function postFinal(Request $request)
    {
        // If the request contains full form data, we process it as an update + post
        // If it only contains an ID, we just transition state?
        // Based on previous code, it receives form data.
        $request->merge(['action' => 'post']);

        if ($request->booking_id) {
            $sale = Sale::findOrFail($request->booking_id);
            return $this->processSale($request, $sale);
        }

        return $this->processSale($request, new Sale);
    }

    private function processSale(Request $request, Sale $sale)
    {
        // Dine-In: Waiter is mandatory (no sale and no KOT without waiter)
        if ($request->input('order_type') === 'dine_in') {
            $waiterValid = $request->filled('waiter_id') && \App\Models\Waiter::whereKey($request->waiter_id)->exists();
            if (! $waiterValid) {
                $msg = 'Dine-In order ke lie Waiter select karna lazmi hai. Waiter ke bagair sale aur KOT nahi nikal sakti.';
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(['ok' => false, 'success' => false, 'message' => $msg], 422);
                }
                return redirect()->back()->withInput()->with('error', $msg);
            }
        }

        // Delivery: Rider is mandatory (no sale and no KOT without rider)
        if ($request->input('order_type') === 'delivery') {
            $riderValid = $request->filled('rider_id') && \App\Models\Rider::whereKey($request->rider_id)->exists();
            if (! $riderValid) {
                $msg = 'Delivery order ke lie Rider select karna lazmi hai. Rider ke bagair delivery ki sale aur KOT nahi nikal sakti.';
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(['ok' => false, 'success' => false, 'message' => $msg], 422);
                }
                return redirect()->back()->withInput()->with('error', $msg);
            }
        }

        $isWalkin = $request->input('is_walkin') == '1';

        $rules = [
            'product_id' => 'required|array|min:1',
            'product_id.*' => 'nullable|exists:products,id',
            'qty' => 'required|array|min:1',
            'warehouse_id' => 'nullable|array',
        ];

        if ($isWalkin) {
            if ($request->input('order_type') === 'delivery' && empty($request->input('walkin_name'))) {
                $phone = $request->input('rider_phone');
                $request->merge(['walkin_name' => $phone ? "Delivery ({$phone})" : 'Delivery Customer']);
            }
            $rules['walkin_name'] = 'required|string|max:255';
            $request->merge(['customer' => null]);
        } else {
            $rules['customer'] = 'required|exists:customers,id';
        }

        $request->validate($rules);

        // Block duplicate invoices on an already-occupied Dine-In table
        if (! $sale->exists && $request->input('order_type') === 'dine_in' && $request->filled('table_no')) {
            $activeBranchId = \App\Helpers\BranchHelper::getActiveBranchId();
            $existingTableSale = Sale::where('order_type', 'dine_in')
                ->where('table_no', $request->input('table_no'))
                ->where('sale_status', 'booked')
                ->whereIn('order_status', ['running', 'served'])
                ->when($activeBranchId, fn($q) => $q->where('branch_id', $activeBranchId))
                ->first();

            if ($existingTableSale) {
                $msg = 'Table ' . $request->input('table_no') . ' pehle se occupied hai (Invoice #' . $existingTableSale->invoice_no . '). Nayi invoice nahi ban sakti — existing order load karein.';
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'existing_sale_id' => $existingTableSale->id,
                        'message' => $msg,
                    ], 422);
                }
                return redirect()->back()->with('error', $msg);
            }
        }

        // Prevent duplicate products (removed to allow multiple variants of the same product)
        // if (count($request->product_id) !== count(array_unique($request->product_id))) {
        //     throw \Illuminate\Validation\ValidationException::withMessages(['product_id' => 'Duplicate products are not allowed in a single sale. Please merge quantities.']);
        // }

        $status = $request->action === 'post' ? 'posted' : 'booked';

        // Concurrency Safe Transaction
        try {
            return DB::transaction(function () use ($request, $sale, $status, $isWalkin) {

                // If this is an update to a previously posted sale, rollback its impact first
                if ($sale->exists && $sale->sale_status === 'posted') {
                    $this->rollbackPostedSale($sale);
                }

            // 2. Prepare Header Data
            $isNew = ! $sale->exists;
            $sale->customer_id = $request->customer;
            $sale->walkin_name = $isWalkin ? $request->walkin_name : null;
            $sale->reference = $request->reference;
            $sale->total_amount_Words = $request->total_amount_Words; // Consider auto-generating this too?
            $sale->sale_status = $status;

            // Restaurant Fields
            if ($request->filled('order_type')) {
                $sale->order_type = $request->order_type;
            }
            if ($request->filled('table_no')) {
                $sale->table_no = $request->table_no;
            }
            if ($request->filled('token_no')) {
                $sale->token_no = $request->token_no;
            }

            // Concurrency-safe Token No for new takeaway orders (prevents duplicate tokens across cashiers)
            if ($isNew && $sale->order_type === 'takeaway') {
                $tokenBranchId = $sale->branch_id ?: \App\Helpers\BranchHelper::getActiveBranchId();
                $dayWindow = \App\Helpers\BusinessDayHelper::getCurrentWindow($tokenBranchId);
                $requestedToken = trim((string) ($sale->token_no ?? ''));

                $tokenExists = $requestedToken !== '' && Sale::whereBetween('created_at', [$dayWindow['start'], $dayWindow['end']])
                    ->when($tokenBranchId, fn ($q) => $q->where('branch_id', $tokenBranchId))
                    ->where('token_no', $requestedToken)
                    ->lockForUpdate()
                    ->exists();

                if ($requestedToken === '' || $tokenExists) {
                    $maxToken = (int) (Sale::whereBetween('created_at', [$dayWindow['start'], $dayWindow['end']])
                        ->when($tokenBranchId, fn ($q) => $q->where('branch_id', $tokenBranchId))
                        ->whereNotNull('token_no')
                        ->where('token_no', '!=', '')
                        ->lockForUpdate()
                        ->selectRaw('MAX(CAST(token_no AS UNSIGNED)) as max_token')
                        ->value('max_token') ?? 0);
                    $sale->token_no = (string) ($maxToken + 1);
                }
            }
            if ($request->filled('order_status')) {
                $sale->order_status = $request->order_status;
            } elseif ($request->action === 'running' || $request->action === 'kot' || $request->action === 'hold') {
                $sale->order_status = 'running';
                $status = 'booked';
                $sale->sale_status = 'booked';
                $sale->is_booking = 1;
            } elseif ($request->action === 'post') {
                $sale->order_status = 'completed';
            }
            if ($request->filled('order_notes')) {
                $sale->order_notes = $request->order_notes;
            }
            if ($request->filled('waiter_id')) {
                $waiter = \App\Models\Waiter::find($request->waiter_id);
                $sale->waiter_id = $request->waiter_id;
                $sale->waiter_name = $waiter ? $waiter->name : $request->waiter_name;
            } else {
                $sale->waiter_id = null;
                $sale->waiter_name = null;
            }
            $sale->service_charge = max(0, (float) $request->input('service_charge', 0));
            $sale->is_complementary = $request->boolean('is_complementary') ? 1 : 0;
            $sale->order_deal_id = $request->filled('order_deal_id') ? (int) $request->order_deal_id : null;
            $sale->deal_discount = max(0, (float) $request->input('deal_discount', 0));
            if ($request->filled('rider_id')) {
                $sale->rider_id = $request->rider_id;
            }
            if ($request->filled('rider_name')) {
                $sale->rider_name = $request->rider_name;
            }
            if ($request->filled('rider_phone')) {
                $sale->rider_phone = $request->rider_phone;
            }
            if ($request->filled('delivery_address')) {
                $sale->delivery_address = $request->delivery_address;
            }
            if ($request->has('delivery_charges')) {
                $sale->delivery_charges = (float) $request->delivery_charges;
            }
            if ($request->filled('delivery_status')) {
                $sale->delivery_status = $request->delivery_status;
            } elseif ($request->order_type === 'delivery' && empty($sale->delivery_status)) {
                $sale->delivery_status = $request->filled('rider_id') ? 'dispatched' : 'pending';
                if ($request->filled('rider_id')) {
                    $sale->dispatched_at = now();
                }
            }

            // Auto-Save / Sync Delivery Customer into Customers table
            if ($request->order_type === 'delivery' && $request->filled('rider_phone')) {
                try {
                    $dPhone = trim($request->rider_phone);
                    $dName = trim($request->walkin_name ?: ($sale->walkin_name ?: 'Delivery Customer'));
                    $dAddress = trim($request->delivery_address ?: ($sale->delivery_address ?: ''));

                    $dDigits = preg_replace('/[^0-9]/', '', $dPhone);
                    $dLast7 = strlen($dDigits) >= 7 ? substr($dDigits, -7) : $dDigits;

                    $cust = \App\Models\Customer::where(function($q) use ($dPhone, $dLast7) {
                        $q->where('mobile', $dPhone)
                          ->orWhere('mobile_2', $dPhone);
                        if (strlen($dLast7) >= 7) {
                            $q->orWhere('mobile', 'like', "%{$dLast7}%")
                              ->orWhere('mobile_2', 'like', "%{$dLast7}%");
                        }
                    })->first();

                    if (!$cust) {
                        $newCustId = 'CUST-' . str_pad((\App\Models\Customer::max('id') ?? 0) + 1, 4, '0', STR_PAD_LEFT);
                        $branchId = session('active_branch_id') ?? (auth()->check() ? auth()->user()->branch_id : null);
                        $cust = \App\Models\Customer::create([
                            'customer_id'     => $newCustId,
                            'customer_name'   => $dName,
                            'mobile'          => $dPhone,
                            'address'         => $dAddress,
                            'opening_balance' => 0,
                            'customer_type'   => 'retail',
                            'status'          => 'active',
                            'branch_id'       => $branchId,
                        ]);
                    } else {
                        $updates = [];
                        if ($dAddress && (empty($cust->address) || $cust->address !== $dAddress)) {
                            $updates['address'] = $dAddress;
                        }
                        if ($dName && $dName !== 'Delivery Customer' && (empty($cust->customer_name) || $cust->customer_name === 'Delivery Customer')) {
                            $updates['customer_name'] = $dName;
                        }
                        if (!empty($updates)) {
                            $cust->update($updates);
                        }
                    }

                    if ($cust && empty($sale->customer_id)) {
                        $sale->customer_id = $cust->id;
                    }
                } catch (\Exception $e) {
                    \Log::warning('Auto-sync delivery customer failed: ' . $e->getMessage());
                }
            }

            if ($isNew || empty($sale->user_id)) {
                $sale->user_id = auth()->id();
            }

            // Credit Days & Due Date (Optional)
            if ($request->filled('credit_days') && $request->credit_days > 0) {
                $creditDays = (int) $request->credit_days;
                $sale->credit_days = $creditDays;

                // Use existing created_at for edits, or now() for new sales
                $baseDate = $sale->created_at ? $sale->created_at->copy() : now();
                $sale->due_date = $baseDate->addDays($creditDays);
            } else {
                // No credit days = no notification
                $sale->credit_days = null;
                $sale->due_date = null;
            }

            if ($isNew) {
                // Check if user provided manual invoice number or selected series
                $invInput = $request->input('Invoice_no') ?: $request->input('invoice_no');
                if (!empty($invInput)) {
                    $manualInvoice = trim($invInput);

                    // Check for duplicates across all branches
                    $exists = Sale::withoutGlobalScopes()->where('invoice_no', $manualInvoice)->exists();
                    if ($exists) {
                        if ($request->ajax() || $request->wantsJson()) {
                            $sale->invoice_no = Sale::generateInvoiceNo();
                        } else {
                            throw \Illuminate\Validation\ValidationException::withMessages([
                                'invoice_no' => "Invoice number '{$manualInvoice}' already exists. Please use a different number or click refresh.",
                            ]);
                        }
                    } else {
                        $sale->invoice_no = $manualInvoice;
                    }
                } else {
                    // Auto-generate unique collision-free invoice number
                    $sale->invoice_no = Sale::generateInvoiceNo();
                }
            }

            // We will calculate totals from verified items
            $total_bill = 0;
            $total_items = 0;

            // Determine if this is a booking transaction
            if ($request->action === 'booking' || ($sale->exists && $sale->is_booking)) {
                $sale->is_booking = 1;
            } else {
                $sale->is_booking = 0;
            }

            if ($request->filled('sale_date')) {
                $sale->created_at = \Carbon\Carbon::parse($request->sale_date)->format('Y-m-d H:i:s');
            }

            $sale->save(); // Save first to get ID

            // Increment Invoice Series counter if matching series prefix
            \App\Models\InvoiceSeries::incrementCounterForInvoice($sale->invoice_no);

            // 3. Process Items
            // Delete old items if updating
            $remainingPrintedPool = [];
            if (! $isNew) {
                // Restore stock if we were somehow editing a posted sale (should be blocked, but safety first)
                // For now, we blocked editing posted sales, so strictly 'booked'.
                $previousRunningItems = [];
                foreach (SaleItem::where('sale_id', $sale->id)->get() as $oldItem) {
                    $oldQty = (float) ($oldItem->total_pieces > 0 ? $oldItem->total_pieces : ($oldItem->qty ?: 1));
                    if ($oldItem->deal_id) {
                        $oldKey = 'deal:' . $oldItem->deal_id;
                    } elseif ($oldItem->is_manual) {
                        $oldKey = 'manual:' . (string) ($oldItem->product_name ?? 'Manual Product');
                    } else {
                        $oldKey = 'product:' . (int) $oldItem->product_id . '|color:' . (string) ($oldItem->color ?? '');
                    }
                    $previousRunningItems[$oldKey] = [
                        'qty' => ($previousRunningItems[$oldKey]['qty'] ?? 0) + $oldQty,
                        'printed_qty' => ($previousRunningItems[$oldKey]['printed_qty'] ?? 0) + (float) ($oldItem->kot_printed_qty ?? 0),
                    ];
                }

                foreach ($previousRunningItems as $k => $data) {
                    $remainingPrintedPool[$k] = (float) $data['printed_qty'];
                }

                $submittedRunningItems = [];
                $productIdsForEdit = $request->product_id ?? [];
                $quantitiesForEdit = $request->qty ?? [];
                foreach ($productIdsForEdit as $index => $editPid) {
                    $editDealId = (int) ($request->deal_id[$index] ?? 0);
                    $editManual = (isset($request->is_manual[$index]) && $request->is_manual[$index] == '1');
                    if ($editDealId > 0) {
                        $editKey = 'deal:' . $editDealId;
                    } elseif (! $editManual && $editPid) {
                        $editKey = 'product:' . (int) $editPid . '|color:' . (string) ($request->color[$index] ?? '');
                    } elseif ($editManual) {
                        $editKey = 'manual:' . (string) ($request->manual_product_name[$index] ?? 'Manual Product');
                    } else {
                        continue;
                    }

                    $editQty = (float) ($request->total_pieces[$index] ?? ($quantitiesForEdit[$index] ?? 0));
                    if ($editQty > 0) {
                        $submittedRunningItems[$editKey] = ($submittedRunningItems[$editKey] ?? 0) + $editQty;
                    }
                }

                $minusFound = false;
                foreach ($previousRunningItems as $editKey => $oldData) {
                    if (($submittedRunningItems[$editKey] ?? 0) < (float) $oldData['qty']) {
                        $minusFound = true;
                        break;
                    }
                }
                if ($minusFound) {
                    DB::rollBack();
                    $msg = 'Running order mein item ko minus/remove nahi kiya ja sakta. Minus ke liye Return / Refund chalein.';
                    if ($request->expectsJson() || $request->ajax()) {
                        return response()->json([
                            'ok' => false,
                            'success' => false,
                            'message' => $msg,
                            'requires_return_refund' => true,
                        ], 422);
                    }
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'qty' => $msg,
                    ]);
                }

                SaleItem::where('sale_id', $sale->id)->delete();
            }

            $productIds = $request->product_id;
            $quantities = $request->qty; // Assumed pieces based on previous context, or Box?
            // User: "qty > 0". Previous code used qty as boxes and total_pieces as real qty.
            // Let's stick to: Frontend sends 'qty' (Boxes) and we calculate total_pieces?
            // Or Frontend sends 'total_pieces'?
            // Looking at invoice blade: $item['qty'] is boxes.
            // Let's assume input 'qty' is BOXES.

            $defaultWhId = auth()->user()->warehouse_id ?? 1;
            $warehouses = $request->warehouse_id ?? [];
            $discounts = $request->item_disc ?? [];

            $manualItemsForLedger = [];

            foreach ($productIds as $index => $pid) {
                $isManual = (isset($request->is_manual[$index]) && $request->is_manual[$index] == '1');
                $isDealRow = ((int) ($request->deal_id[$index] ?? 0)) > 0;

                if (! $isManual && ! $pid && ! $isDealRow) {
                    continue;
                }

                $qtyInput = (float) ($quantities[$index] ?? 0);
                if ($qtyInput <= 0) {
                    continue;
                }

                $editItemKey = null;
                if (! $isNew) {
                    $editItemKey = $isDealRow
                        ? 'deal:' . (int) ($request->deal_id[$index] ?? 0)
                        : ($isManual
                            ? 'manual:' . (string) ($request->manual_product_name[$index] ?? 'Manual Product')
                            : 'product:' . (int) $pid . '|color:' . (string) ($request->color[$index] ?? ''));
                }

                // Product Deal: one bill line for the deal, component products stored for stock deduction
                $dealId = (int) ($request->deal_id[$index] ?? 0);
                if ($dealId > 0) {
                    $deal = ProductDeal::with(['items.product', 'items.variant'])->find($dealId);
                    if (! $deal) {
                        continue;
                    }

                    $dealCount = max(1, (int) $qtyInput);
                    $existingPrintedQty = 0.0;
                    if (! $isNew && $editItemKey !== null && isset($remainingPrintedPool[$editItemKey])) {
                        $existingPrintedQty = min((float) $dealCount, $remainingPrintedPool[$editItemKey]);
                        $remainingPrintedPool[$editItemKey] = max(0.0, $remainingPrintedPool[$editItemKey] - $existingPrintedQty);
                    }
                    $dealUnitPrice = (float) $deal->deal_price;
                    $dealLineTotal = round($dealUnitPrice * $dealCount, 2);
                    $components = [];
                    foreach ($deal->items as $dealItem) {
                        if (! $dealItem->product_id) {
                            continue;
                        }
                        $compName = $dealItem->product->item_name ?? 'Item';
                        if ($dealItem->variant) {
                            $compName .= ' — ' . $dealItem->variant->name;
                        }
                        $components[] = [
                            'product_id' => (int) $dealItem->product_id,
                            'variant_id' => $dealItem->variant_id ? (int) $dealItem->variant_id : null,
                            'name' => $compName,
                            'qty' => max(1, (int) $dealItem->quantity) * $dealCount,
                        ];
                    }

                    $saleItem = new SaleItem;
                    $saleItem->sale_id = $sale->id;
                    $saleItem->product_id = null;
                    $saleItem->deal_id = $deal->id;
                    $saleItem->deal_items = $components;
                    $saleItem->warehouse_id = $defaultWhId;
                    $saleItem->product_name = $deal->name;
                    $saleItem->qty = $dealCount;
                    $saleItem->total_pieces = $dealCount;
                    $saleItem->loose_pieces = 0;
                    $saleItem->price = $dealUnitPrice;
                    $saleItem->total = $dealLineTotal;
                    $saleItem->size_mode = 'by_pieces';
                    $saleItem->kot_printed_qty = $existingPrintedQty;
                    $saleItem->save();

                    $total_bill += $dealLineTotal;
                    $total_items += $dealCount;
                    continue;
                }

                if ($isManual) {
                    $inputPrice = (float) ($request->price_per_piece[$index] ?? 0);
                    $dbPrice = $inputPrice;
                    $ppb = 1;
                    $productName = $request->manual_product_name[$index] ?? 'Manual Product';
                    $brandId = null;
                    $unitId = null;
                    $sizeMode = 'pieces';
                    
                    $totalPieces = (float) ($request->total_pieces[$index] ?? 0);
                    if ($totalPieces <= 0) $totalPieces = $qtyInput;
                    $loose = 0;
                    $storedQtyBox = $totalPieces;
                    
                    $manualVendorId = $request->manual_vendor_id[$index] ?? null;
                    $manualPurchasePrice = (float) ($request->manual_purchase_price[$index] ?? 0);
                    $manualPaymentAmount = (float) ($request->manual_vendor_payment_amount[$index] ?? 0);
                    $manualAccountId = $request->manual_vendor_account_id[$index] ?? null;
                } else {
                    $product = Product::findOrFail($pid);

                    // USE INPUT PRICE (User might have changed it manually)
                    $inputPrice = (float) ($request->price_per_piece[$index] ?? 0);
                    $dbPrice = $inputPrice > 0 ? $inputPrice : ($product->sale_price_per_piece > 0 ? $product->sale_price_per_piece : 0);

                    \Log::info("SaleItem #{$index}: Product {$product->item_name}, InputPrice: {$inputPrice}, FinalPrice: {$dbPrice}");

                    $ppb = $product->pieces_per_box > 0 ? $product->pieces_per_box : 1;

                    $totalPieces = 0;
                    $loose = (float) ($request->loose_pieces[$index] ?? 0); // Legacy/Fallback

                    // Quantity Logic based on Size Mode
                    if ($product->size_mode === 'by_cartons' || $product->size_mode === 'by_size') {
                        // For Carton/Size modes, Frontend sends 'total_pieces' (Calculated Pieces)
                        // and 'qty' contains "Box.Loose" string.
                        $reqTotal = (float) ($request->total_pieces[$index] ?? 0);

                        if ($reqTotal > 0) {
                            $totalPieces = $reqTotal;
                        } else {
                            // Fallback: Parse "Box.Loose" manually if Frontend failed/missing
                            $qStr = (string) ($quantities[$index] ?? '');
                            $parts = explode('.', $qStr);
                            $boxes = (int) ($parts[0] ?? 0);
                            $l = isset($parts[1]) ? (int) $parts[1] : 0;
                            $totalPieces = ($boxes * $ppb) + $l;
                        }
                    } else {
                        // Start of By Piece
                        $reqTotal = (float) ($request->total_pieces[$index] ?? 0);
                        if ($reqTotal > 0) {
                            $totalPieces = $reqTotal;
                        } else {
                            $qStr = (string) ($quantities[$index] ?? '');
                            $parts = explode('.', $qStr);
                            $boxes = (int) ($parts[0] ?? 0);
                            $l = isset($parts[1]) ? (int) $parts[1] : 0;
                            // For by_pieces, both fields act as plain piece counts in frontend
                            $totalPieces = $boxes + $l;
                        }
                    }

                    // Calculate boxes for storage (reverse calculation)
                    $storedQtyBox = $ppb > 0 ? ($totalPieces / $ppb) : 0;
                    
                    $productName = $product->item_name;
                    $resolvedVariantId = null;
                    if (!empty($request->color[$index])) {
                        $decoded = base64_decode($request->color[$index], true);
                        $vData = $decoded !== false ? json_decode($decoded, true) : json_decode($request->color[$index], true);
                        if (is_array($vData)) {
                            if (!empty($vData['variant_id'])) {
                                $resolvedVariantId = (int) $vData['variant_id'];
                            }
                            $vLabel = '';
                            if (!empty($vData['size']) && $vData['size'] !== '-') {
                                $vLabel = trim((string) $vData['size']);
                            } elseif (!empty($vData['name'])) {
                                $vLabel = trim((string) $vData['name']);
                            }
                            if ($vLabel !== '' && strcasecmp($vLabel, $product->item_name) !== 0) {
                                if (stripos($vLabel, $product->item_name) === 0) {
                                    $vLabel = trim(substr($vLabel, strlen($product->item_name)));
                                    $vLabel = ltrim($vLabel, " -—(");
                                    $vLabel = rtrim($vLabel, ")");
                                }
                                $productName = $vLabel !== '' ? ($product->item_name . ' — ' . $vLabel) : $product->item_name;
                            }
                        }
                    }
                    $brandId = $product->brand_id;
                    $unitId = $product->unit_id;
                    $sizeMode = $product->size_mode;
                }

                $discount = (float) ($discounts[$index] ?? 0);
                // 'pkr' means fixed PKR amount;  anything else ('percent' or missing) = percentage
                $discType = $request->discount_type[$index] ?? 'percent';

                // Calculate Line Total (gross before discount)
                $frontendGross = (float) ($request->gross_amount[$index] ?? 0);
                if ($frontendGross > 0) {
                    $lineTotal = $frontendGross;
                } elseif (isset($product) && $product->size_mode === 'by_cartons' && $ppb > 1) {
                    $lineTotal = ($totalPieces / $ppb) * $dbPrice;
                } else {
                    $lineTotal = $totalPieces * $dbPrice;
                }

                // Apply Discount correctly
                if ($discType === 'pkr') {
                    // User entered a fixed PKR amount
                    $calcDiscountAmount  = $discount;
                    // Back-calculate the equivalent percent for storage/reporting (avoid division by zero)
                    $calcDiscountPercent = $lineTotal > 0 ? round(($discount / $lineTotal) * 100, 4) : 0;
                } else {
                    // User entered a percentage
                    $calcDiscountPercent = $discount;
                    $calcDiscountAmount  = round($lineTotal * $discount / 100, 2);
                }

                $lineTotal = max(0, $lineTotal - $calcDiscountAmount);

                $saleItem = new SaleItem;
                $saleItem->sale_id = $sale->id;
                $saleItem->product_id = $isManual ? null : $pid;
                $saleItem->variant_id = $isManual ? null : ($resolvedVariantId ?? null);
                $saleItem->color = $request->color[$index] ?? null;
                $saleItem->warehouse_id = !empty($warehouses[$index]) ? $warehouses[$index] : $defaultWhId;
                $saleItem->product_name = $productName; // Store name snapshot

                $saleItem->qty = $storedQtyBox; // Store as Box equivalent for consistency
                $saleItem->total_pieces = $totalPieces;
                $saleItem->loose_pieces = $loose;

                $existingPrintedQty = 0.0;
                if (! $isNew && $editItemKey !== null && isset($remainingPrintedPool[$editItemKey])) {
                    $existingPrintedQty = min((float) $totalPieces, $remainingPrintedPool[$editItemKey]);
                    $remainingPrintedPool[$editItemKey] = max(0.0, $remainingPrintedPool[$editItemKey] - $existingPrintedQty);
                }

                $saleItem->price = $dbPrice;
                $saleItem->discount_percent = $calcDiscountPercent;
                $saleItem->discount_amount = $calcDiscountAmount;
                $saleItem->total = $lineTotal;
                $saleItem->kot_printed_qty = $existingPrintedQty;

                // Meta
                $saleItem->brand_id = $brandId;
                $saleItem->unit_id = $unitId;
                $saleItem->size_mode = $sizeMode;

                if (!empty($request->item_notes[$index])) {
                    $saleItem->item_notes = $request->item_notes[$index];
                }

                if ($isManual) {
                    $saleItem->is_manual = 1;
                    $saleItem->vendor_id = $manualVendorId;
                    $saleItem->purchase_price = $manualPurchasePrice;

                    $manualItemsForLedger[] = [
                        'vendor_id' => $manualVendorId,
                        'product_name' => $productName,
                        'qty' => $totalPieces,
                        'purchase_price' => $manualPurchasePrice,
                        'payment_amount' => $manualPaymentAmount,
                        'account_id' => $manualAccountId,
                    ];
                }

                $saleItem->save();

                $total_bill += $lineTotal;
                $total_items += $totalPieces;
            }

            $deliveryCharges = (float) ($sale->delivery_charges ?? 0);

            // Enforce discount cap and restaurant POS discount lock
            $requestedExtraDiscount = max(0.0, (float) ($request->total_extra_cost ?? 0));
            $cappedExtraDiscount = min($requestedExtraDiscount, max(0.0, (float) $total_bill));
            $previousExtraDiscount = $isNew ? 0.0 : (float) ($sale->getOriginal('total_extradiscount') ?? 0);
            $manualDiscountPortion = max(0.0, $cappedExtraDiscount - (float) ($sale->deal_discount ?? 0));

            if (
                \App\Helpers\BranchHelper::isRestaurantBranch()
                && $manualDiscountPortion > 0.001
                && ($isNew || $cappedExtraDiscount > ($previousExtraDiscount + 0.001))
            ) {
                $discBranchId = $sale->branch_id ?: \App\Helpers\BranchHelper::getActiveBranchId();
                $posDiscountLocked = (bool) \App\Models\SystemSetting::get('restaurant_pos_discount_locked', true, $discBranchId);
                $currentUser = auth()->user();
                $canBypassLock = $currentUser && (
                    $currentUser->email === 'admin@admin.com'
                    || (method_exists($currentUser, 'hasRole') && $currentUser->hasRole(['Super Admin', 'Admin']))
                );

                if ($posDiscountLocked && ! $canBypassLock) {
                    $sessionUnlocked = (int) session('pos_discount_unlocked_until', 0) >= now()->timestamp;
                    $pwdVerified = false;
                    if (! $sessionUnlocked && $request->filled('discount_password')) {
                        $pwd = (string) $request->input('discount_password');
                        $admins = \App\Models\User::where('email', 'admin@admin.com')
                            ->orWhereHas('roles', fn ($q) => $q->whereIn('name', ['Super Admin', 'Admin']))
                            ->get();
                        foreach ($admins as $adm) {
                            if (\Illuminate\Support\Facades\Hash::check($pwd, $adm->password)) {
                                $pwdVerified = true;
                                break;
                            }
                        }
                    }

                    if (! $sessionUnlocked && ! $pwdVerified) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'total_extra_cost' => 'Discount is locked. Admin password is required.',
                        ]);
                    }
                }
            }

            // Update Sale Totals
            $sale->total_bill_amount = $total_bill;
            $sale->total_extradiscount = $cappedExtraDiscount;
            $isComplementary = (int) ($sale->is_complementary ?? 0) === 1;
            if ($isComplementary) {
                $sale->total_net = 0;
            } else {
                $sale->total_net = max(0, ($total_bill + $deliveryCharges + (float) $sale->service_charge) - $sale->total_extradiscount);
            }
            $sale->total_items = $total_items;
            if ($sale->waiter_id && ! $isComplementary) {
                $waiter = \App\Models\Waiter::find($sale->waiter_id);
                $commissionableAmount = max(0, $total_bill - (float) $sale->total_extradiscount);
                $sale->waiter_commission = $waiter ? round(($commissionableAmount * (float) $waiter->commission_rate) / 100, 2) : 0;
            } else {
                $sale->waiter_commission = 0;
            }

            if ($isComplementary || $sale->total_net <= 0) {
                $sale->cash = 0;
                $sale->card = 0;
                $sale->change = 0;
            } else {
                // Accurately split Cash vs Card/Bank payments based on payment_method and receipt_account_id
                $reqAccIds = array_values(array_filter((array) $request->input('receipt_account_id', []), fn ($v) => !empty($v)));
                $reqAmounts = (array) $request->input('receipt_amount', []);
                $paymentMethod = strtolower(trim((string) $request->input('payment_method', '')));

                $cashTendered = (float) ($request->cash ?? 0);
                $cashPortion = 0.0;
                $cardPortion = 0.0;
                $hasCashAcc = false;
                $hasNonCashAcc = false;

                if ($paymentMethod !== '' && $paymentMethod !== 'cash') {
                    $hasNonCashAcc = true;
                    $cardPortion = min($cashTendered > 0 ? $cashTendered : (float) $sale->total_net, (float) $sale->total_net);
                } elseif (!empty($reqAccIds)) {
                    $loadedAccounts = \App\Models\Account::with('head')->whereIn('id', $reqAccIds)->get()->keyBy('id');
                    foreach ($reqAccIds as $idx => $accId) {
                        $acc = $loadedAccounts->get($accId);
                        $accLabel = strtolower(($acc->title ?? '') . ' ' . ($acc->head->name ?? ''));
                        $isNonCashAcc = ($accLabel !== '' && !str_contains($accLabel, 'cash'));
                        $amt = (float) ($reqAmounts[$idx] ?? 0);
                        if ($isNonCashAcc) {
                            $hasNonCashAcc = true;
                            $cardPortion += $amt;
                        } else {
                            $hasCashAcc = true;
                            $cashPortion += $amt;
                        }
                    }
                }

                if ($hasNonCashAcc && !$hasCashAcc) {
                    $sale->cash = 0;
                    $sale->card = $cardPortion > 0 ? min($cardPortion, (float) $sale->total_net) : min($cashTendered, (float) $sale->total_net);
                    $sale->change = 0;
                } elseif ($hasNonCashAcc && $hasCashAcc) {
                    $sale->card = min($cardPortion, (float) $sale->total_net);
                    $sale->cash = $cashTendered > 0 ? max(0, $cashTendered - $sale->card) : $cashPortion;
                    $sale->change = max(0, ($sale->cash + $sale->card) - (float) $sale->total_net);
                } else {
                    $sale->cash = $cashTendered;
                    $sale->card = 0;
                    $sale->change = max(0, $sale->cash - (float) $sale->total_net);
                }
            }

            $sale->save();

            if ($status === 'posted') {
                session()->forget(['pos_discount_unlocked_until', 'pos_discount_approved_by']);
            }

            // Process returned/exchange items (if any)
            $returnProductIds = $request->input('return_product_id');
            $totalReturnAmountForNet = 0;
            if (is_array($returnProductIds) && count($returnProductIds) > 0) {
                $restaurantStock = app(\App\Services\RestaurantStockService::class);
                $exchangeRowsBySale = [];

                foreach ($returnProductIds as $idx => $rPid) {
                    $rQty = (float) ($request->return_qty[$idx] ?? 0);
                    if ($rQty <= 0) {
                        continue;
                    }
                    $origSaleId = (int) ($request->original_sale_id[$idx] ?? 0);
                    if ($origSaleId <= 0) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'return_qty' => 'Original sale is required for exchange return items.',
                        ]);
                    }
                    $exchangeRowsBySale[$origSaleId][] = [
                        'idx' => $idx,
                        'qty' => $rQty,
                        'product_id' => (int) ($rPid ?: 0),
                        'price' => (float) ($request->return_price[$idx] ?? 0),
                        'color' => $request->return_color[$idx] ?? null,
                        'is_manual' => isset($request->return_is_manual[$idx]) && (string) $request->return_is_manual[$idx] === '1',
                        'sale_item_id' => (int) ($request->return_sale_item_id[$idx] ?? 0),
                    ];
                }

                foreach ($exchangeRowsBySale as $origSaleId => $rows) {
                    $origSale = Sale::with('items')->lockForUpdate()->find($origSaleId);
                    if (!$origSale || strtolower((string) $origSale->sale_status) === 'cancelled') {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'return_qty' => 'Original sale is not available for exchange return.',
                        ]);
                    }

                    $isRestaurantOriginal = $restaurantStock->isRestaurantSale($origSale);

                    $soldByKey = [];
                    foreach ($origSale->items as $si) {
                        $k = \App\Support\SaleReturnIdentity::saleItemKey($si);
                        $soldByKey[$k] = ($soldByKey[$k] ?? 0) + (float) ($si->total_pieces > 0 ? $si->total_pieces : $si->qty);
                    }

                    $returnedByKey = [];
                    $pastReturns = \App\Models\SaleReturn::where('sale_id', $origSaleId)
                        ->whereRaw("LOWER(COALESCE(status, 'posted')) NOT IN ('rejected', 'cancelled')")
                        ->with('items')
                        ->get();
                    foreach ($pastReturns as $sr) {
                        foreach ($sr->items as $sri) {
                            $k = \App\Support\SaleReturnIdentity::returnItemKey($sri);
                            $returnedByKey[$k] = ($returnedByKey[$k] ?? 0) + (float) $sri->qty;
                        }
                    }

                    $requestedByKey = [];
                    $resolvedRows = [];
                    foreach ($rows as $row) {
                        $origSaleItem = null;
                        if ($row['sale_item_id'] > 0) {
                            $origSaleItem = $origSale->items->firstWhere('id', $row['sale_item_id']);
                        }
                        if (!$origSaleItem) {
                            $fallbackKey = \App\Support\SaleReturnIdentity::requestKey(
                                0,
                                $row['is_manual'],
                                null,
                                $row['product_id'],
                                $row['color']
                            );
                            $origSaleItem = $origSale->items->first(function ($si) use ($fallbackKey) {
                                return \App\Support\SaleReturnIdentity::saleItemKey($si) === $fallbackKey;
                            });
                        }
                        if (!$origSaleItem) {
                            throw \Illuminate\Validation\ValidationException::withMessages([
                                'return_qty' => 'A return item does not belong to the selected original invoice.',
                            ]);
                        }
                        $isManualItem = !empty($origSaleItem->is_manual);
                        if ($row['is_manual'] !== $isManualItem) {
                            throw \Illuminate\Validation\ValidationException::withMessages([
                                'return_qty' => 'Return item type does not match the original sale item.',
                            ]);
                        }
                        if (!$isManualItem && $row['product_id'] > 0 && (int) $origSaleItem->product_id !== $row['product_id']) {
                            throw \Illuminate\Validation\ValidationException::withMessages([
                                'return_qty' => 'Return product does not match the original sale item.',
                            ]);
                        }

                        $key = \App\Support\SaleReturnIdentity::saleItemKey($origSaleItem);
                        $requestedByKey[$key] = ($requestedByKey[$key] ?? 0) + $row['qty'];
                        $remaining = ($soldByKey[$key] ?? 0) - ($returnedByKey[$key] ?? 0);
                        if ($requestedByKey[$key] > ($remaining + 0.0001)) {
                            $productName = $origSaleItem->product_name ?? ('Item #' . $origSaleItem->id);
                            throw \Illuminate\Validation\ValidationException::withMessages([
                                'return_qty' => "Cannot return {$requestedByKey[$key]} pieces of '{$productName}'. Maximum returnable: " . max(0, $remaining) . ' pieces.',
                            ]);
                        }

                        $resolvedRows[] = $row + ['sale_item' => $origSaleItem];
                    }

                    $lastReturnId = \App\Models\SaleReturn::max('id') ?? 0;
                    do {
                        $lastReturnId++;
                        $nextInvoice = 'SR-' . str_pad($lastReturnId, 4, '0', STR_PAD_LEFT);
                    } while (\App\Models\SaleReturn::where('return_invoice', $nextInvoice)->exists());

                    $firstItemWarehouse = $resolvedRows[0]['sale_item']->warehouse_id ?? 1;
                    $returnHeader = \App\Models\SaleReturn::create([
                        'sale_id' => $origSaleId,
                        'return_invoice' => $nextInvoice,
                        'customer_id' => $sale->customer_id ?: null,
                        'warehouse_id' => $firstItemWarehouse ?: 1,
                        'branch_id' => $origSale->branch_id ?: \App\Helpers\BranchHelper::getActiveBranchId(),
                        'return_date' => now()->format('Y-m-d'),
                        'remarks' => 'POS Exchange Return (Sales Invoice #' . $sale->invoice_no . ')',
                        'status' => 'posted',
                    ]);

                    $movements = [];
                    $manualVendorReturnsForLedger = [];

                    foreach ($resolvedRows as $row) {
                        $rQty = (float) $row['qty'];
                        $rPrice = (float) $row['price'];
                        $origSaleItem = $row['sale_item'];
                        $rIsManual = !empty($origSaleItem->is_manual);
                        $rPid = (int) ($origSaleItem->product_id ?? 0);
                        $rColor = $origSaleItem->color ?? $row['color'];
                        $lineTotal = $rQty * $rPrice;
                        $totalReturnAmountForNet += $lineTotal;

                        if ($rIsManual) {
                            $ppb = 1;
                        } else {
                            $rProduct = \App\Models\Product::find($rPid);
                            $ppb = $rProduct && $rProduct->pieces_per_box > 0 ? $rProduct->pieces_per_box : 1;
                        }

                        $dealId = (int) ($origSaleItem->deal_id ?? 0);
                        $origDealItems = $origSaleItem->deal_items;
                        if (is_string($origDealItems)) {
                            $origDealItems = json_decode($origDealItems, true);
                        }
                        $isDealItem = $dealId > 0 || (!empty($origDealItems) && is_array($origDealItems) && empty($origSaleItem->product_id));

                        if ($isDealItem) {
                            $components = [];
                            $dealName = (string) ($origSaleItem->product_name ?? 'Deal');
                            if ($dealId > 0) {
                                $deal = \App\Models\ProductDeal::with(['items.product', 'items.variant'])->find($dealId);
                                if ($deal) {
                                    $dealName = $deal->name ?: $dealName;
                                    foreach ($deal->items as $di) {
                                        if (!$di->product_id) {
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
                                            'qty' => max(1, (int) $di->quantity) * $rQty,
                                        ];
                                    }
                                }
                            } elseif (is_array($origDealItems)) {
                                foreach ($origDealItems as $di) {
                                    $baseQty = max(1, (int) ($di['qty'] ?? 1));
                                    $components[] = [
                                        'product_id' => (int) ($di['product_id'] ?? 0),
                                        'variant_id' => !empty($di['variant_id']) ? (int) $di['variant_id'] : null,
                                        'name' => (string) ($di['name'] ?? ''),
                                        'qty' => $baseQty * $rQty,
                                    ];
                                }
                            }

                            \App\Models\SaleReturnItem::create([
                                'sale_return_id' => $returnHeader->id,
                                'product_id' => null,
                                'deal_id' => $dealId ?: null,
                                'deal_items' => $components,
                                'product_name' => $dealName,
                                'color' => $rColor,
                                'warehouse_id' => $returnHeader->warehouse_id,
                                'qty' => $rQty,
                                'boxes' => $rQty,
                                'loose_pieces' => 0,
                                'price' => $rPrice,
                                'item_discount' => 0,
                                'unit' => 'pc',
                                'line_total' => $lineTotal,
                            ]);

                            if (!$isRestaurantOriginal) {
                                foreach ($components as $comp) {
                                    $compQty = (float) $comp['qty'];
                                    if ($compQty <= 0 || empty($comp['product_id'])) {
                                        continue;
                                    }
                                    $compProd = \App\Models\Product::find($comp['product_id']);
                                    $compPpb = $compProd && $compProd->pieces_per_box > 0 ? $compProd->pieces_per_box : 1;
                                    $stock = \App\Models\WarehouseStock::where('warehouse_id', $returnHeader->warehouse_id)
                                        ->where('product_id', $comp['product_id'])
                                        ->lockForUpdate()
                                        ->first();
                                    if ($stock) {
                                        $stock->total_pieces = (float) $stock->total_pieces + $compQty;
                                        $stock->quantity = $stock->total_pieces / $compPpb;
                                        $stock->save();
                                    } else {
                                        \App\Models\WarehouseStock::create([
                                            'warehouse_id' => $returnHeader->warehouse_id,
                                            'product_id' => $comp['product_id'],
                                            'total_pieces' => $compQty,
                                            'quantity' => $compQty / $compPpb,
                                            'price' => 0,
                                        ]);
                                    }
                                    $movements[] = [
                                        'product_id' => $comp['product_id'],
                                        'type' => 'in',
                                        'qty' => $compQty,
                                        'ref_type' => 'SALE_RETURN',
                                        'ref_id' => $returnHeader->id,
                                        'note' => "Exchange Return #{$nextInvoice} on Sale #{$sale->invoice_no}",
                                        'created_at' => now(),
                                        'updated_at' => now(),
                                    ];
                                }
                            }
                            continue;
                        }

                        \App\Models\SaleReturnItem::create([
                            'sale_return_id' => $returnHeader->id,
                            'product_id' => $rIsManual ? null : $rPid,
                            'variant_id' => $rIsManual ? null : \App\Support\SaleReturnIdentity::variantIdFromColor($rColor),
                            'is_manual' => $rIsManual ? 1 : 0,
                            'product_name' => $rIsManual ? $origSaleItem->product_name : null,
                            'vendor_id' => $rIsManual ? $origSaleItem->vendor_id : null,
                            'purchase_price' => $rIsManual ? $origSaleItem->purchase_price : null,
                            'color' => $rColor,
                            'warehouse_id' => $returnHeader->warehouse_id,
                            'qty' => $rQty,
                            'boxes' => $rQty / $ppb,
                            'loose_pieces' => $rQty % $ppb,
                            'price' => $rPrice,
                            'item_discount' => 0,
                            'unit' => 'pc',
                            'line_total' => $lineTotal,
                        ]);

                        if ($rIsManual) {
                            $manualVendorReturnsForLedger[] = [
                                'vendor_id' => $origSaleItem->vendor_id,
                                'product_name' => $origSaleItem->product_name,
                                'qty' => $rQty,
                                'purchase_price' => $origSaleItem->purchase_price,
                            ];
                        } elseif (!$isRestaurantOriginal) {
                            $stockQty = $rQty * \App\Support\SaleReturnIdentity::convFactorFromColor($rColor);
                            $stock = \App\Models\WarehouseStock::where('warehouse_id', $returnHeader->warehouse_id)
                                ->where('product_id', $rPid)
                                ->lockForUpdate()
                                ->first();
                            if ($stock) {
                                $stock->total_pieces = (float) $stock->total_pieces + $stockQty;
                                $stock->quantity = $stock->total_pieces / $ppb;
                                $stock->save();
                            } else {
                                \App\Models\WarehouseStock::create([
                                    'warehouse_id' => $returnHeader->warehouse_id,
                                    'product_id' => $rPid,
                                    'total_pieces' => $stockQty,
                                    'quantity' => $stockQty / $ppb,
                                    'price' => 0,
                                ]);
                            }
                            $movements[] = [
                                'product_id' => $rPid,
                                'type' => 'in',
                                'qty' => $stockQty,
                                'ref_type' => 'SALE_RETURN',
                                'ref_id' => $returnHeader->id,
                                'note' => "Exchange Return #{$nextInvoice} on Sale #{$sale->invoice_no}",
                                'created_at' => now(),
                                'updated_at' => now(),
                            ];
                        }
                    }

                    if (!empty($movements)) {
                        DB::table('stock_movements')->insert($movements);
                    }
                    if ($isRestaurantOriginal) {
                        $restaurantStock->restoreForReturn($returnHeader);
                    }

                    // Recalculate true change based on net payable
                    $sale->change = $sale->cash - max(0, $sale->total_net - $totalReturnAmountForNet);
                    $sale->reference = "Exchange for " . $origSale->invoice_no;
                    $sale->save();

                    // --- MANUAL PRODUCT VENDOR RETURN LEDGER ---
                    if (count($manualVendorReturnsForLedger) > 0) {
                        try {
                            $journalService = app(\App\Services\JournalEntryService::class);
                            $balanceService = app(\App\Services\BalanceService::class);
                            $date = now()->format('Y-m-d');
                            $purchasesAccount = \App\Models\Account::where('title', 'like', '%Purchase%')->first();
                            $purchasesAccountId = $purchasesAccount ? $purchasesAccount->id : $balanceService->getSalesRevenueId();

                            foreach ($manualVendorReturnsForLedger as $mRetItem) {
                                $vendor = \App\Models\Vendor::find($mRetItem['vendor_id']);
                                if (!$vendor) continue;

                                $cogsReturnAmount = $mRetItem['qty'] * $mRetItem['purchase_price'];

                                $journalService->recordEntry(
                                    clone $returnHeader,
                                    $balanceService->getAccountsPayableId(),
                                    $cogsReturnAmount,
                                    0,
                                    "Manual Purchase Return for POS Sale Exchange #{$sale->invoice_no} ({$mRetItem['product_name']})",
                                    $date,
                                    $vendor
                                );
                                $journalService->recordEntry(
                                    clone $returnHeader,
                                    $purchasesAccountId,
                                    0,
                                    $cogsReturnAmount,
                                    "Manual Purchase Return for POS Sale Exchange #{$sale->invoice_no} ({$mRetItem['product_name']})",
                                    $date
                                );
                            }
                        } catch (\Exception $e) {
                            \Log::error('Exchange Return Vendor Ledger Error: '.$e->getMessage());
                        }
                    }
                }
            }

            // 4. Handle Status Logic
            if ($status === 'posted') {
                \Log::info('Proceeding to Auto-Receipt & Ledger logic for Sale #'.$sale->invoice_no);

                // 1. DEDUCT STOCK FROM WAREHOUSE
                $this->handleStockImpact($sale, 'out');

                $totalReturnVal = $totalReturnAmountForNet ?? 0;
                $isExchange = $totalReturnVal > 0;
                $trueNetPayable = $sale->total_net - $totalReturnVal;

                // 2. LEGACY LEDGER: Post Invoice First (Increases Balance)
                if ($isExchange) {
                    if ($trueNetPayable !== 0.0) {
                        $this->updateLedger($sale, $trueNetPayable);
                    }
                } else {
                    $this->updateLedger($sale);
                }

                try {
                    $journalService = app(\App\Services\JournalEntryService::class);
                    $balanceService = app(\App\Services\BalanceService::class);
                    $arAccountId = $balanceService->getAccountsReceivableId();
                    $salesAccountId = $balanceService->getSalesRevenueId();
                    $date = $sale->created_at->format('Y-m-d');
                    $custForVoucher = $sale->customer_relation ?? \App\Models\Customer::find($sale->customer_id);

                    // --- PROFESSIONAL LEDGER POSTING (ENTRY 1: THE INVOICE) ---
                    if ($isExchange) {
                        if ($trueNetPayable > 0 && $custForVoucher) {
                            $balanceService->createSaleVoucher(
                                $custForVoucher,
                                $trueNetPayable,
                                $sale->invoice_no,
                                $date
                            );
                        } elseif ($trueNetPayable < 0 && $custForVoucher) {
                            $refundAmt = abs($trueNetPayable);
                            
                            // Debit Sales Return (Reduce Revenue)
                            $journalService->recordEntry(
                                clone $sale,
                                $salesAccountId,
                                $refundAmt,
                                0,
                                "Refund for POS Exchange #{$sale->invoice_no}",
                                $date
                            );

                            // Credit Customer (AR)
                            $journalService->recordEntry(
                                clone $sale,
                                $arAccountId,
                                0,
                                $refundAmt,
                                "Refund for POS Exchange #{$sale->invoice_no}",
                                $date,
                                $custForVoucher
                            );
                        }
                    } else {
                        if ($custForVoucher) {
                            $balanceService->createSaleVoucher(
                                $custForVoucher,
                                $sale->total_net,
                                $sale->invoice_no,
                                $date
                            );
                        }
                    }

                    // --- AUTO RECEIPT (ENTRY 2: THE PAYMENT) ---
                    $transactionService = app(\App\Services\TransactionService::class);
                    $transactionService->createReceiptFromSale(
                        $sale,
                        $request->input('receipt_account_id', []),
                        $request->input('receipt_amount', [])
                    );

                    // --- AUTO REFUND (ENTRY 3: IF NET PAYABLE IS NEGATIVE) ---
                    if ($isExchange && $trueNetPayable < 0 && $custForVoucher) {
                        $refundAmt = abs($trueNetPayable);
                        
                        $cashAccountId = $balanceService->getCashAccountId();
                        
                        // Debit AR
                        $journalService->recordEntry(
                            clone $sale,
                            $arAccountId,
                            $refundAmt,
                            0,
                            "Refund Paid for POS Exchange #{$sale->invoice_no}",
                            $date,
                            $custForVoucher
                        );
                        
                        // Credit Cash
                        $journalService->recordEntry(
                            clone $sale,
                            $cashAccountId,
                            0,
                            $refundAmt,
                            "Refund Paid for POS Exchange #{$sale->invoice_no}",
                            $date
                        );

                        // Log refund voucher
                        \App\Models\CustomerPayment::create([
                            'customer_id' => $custForVoucher->id,
                            'admin_or_user_id' => auth()->id(),
                            'payment_date' => $date,
                            'payment_method' => 'Cash',
                            'amount' => $refundAmt,
                            'note' => "Refund Paid for POS Exchange #{$sale->invoice_no}"
                        ]);
                    }

                    // --- MANUAL PRODUCT VENDOR LEDGER ---
                    if (isset($manualItemsForLedger) && count($manualItemsForLedger) > 0) {
                        $purchasesAccount = \App\Models\Account::where('title', 'like', '%Purchase%')->first();
                        $purchasesAccountId = $purchasesAccount ? $purchasesAccount->id : $balanceService->getSalesRevenueId(); 

                        foreach ($manualItemsForLedger as $mItem) {
                            $vendor = \App\Models\Vendor::find($mItem['vendor_id']);
                            if (!$vendor) continue;

                            $cogsAmount = $mItem['qty'] * $mItem['purchase_price'];

                            // 1. Purchase (Vendor Payable)
                            $journalService->recordEntry(
                                clone $sale, // Clone to avoid overriding attributes
                                $purchasesAccountId,
                                $cogsAmount,
                                0,
                                "Manual Purchase for POS Sale #{$sale->invoice_no} ({$mItem['product_name']})",
                                $date
                            );

                            $journalService->recordEntry(
                                clone $sale,
                                $balanceService->getAccountsPayableId(), 
                                0,
                                $cogsAmount,
                                "Manual Purchase for POS Sale #{$sale->invoice_no} ({$mItem['product_name']})",
                                $date,
                                $vendor
                            );

                            // 2. Vendor Payment (if paid)
                            if ($mItem['payment_amount'] > 0 && $mItem['account_id']) {
                                $journalService->recordEntry(
                                    clone $sale,
                                    $balanceService->getAccountsPayableId(),
                                    $mItem['payment_amount'],
                                    0,
                                    "Payment for Manual Purchase - POS Sale #{$sale->invoice_no}",
                                    $date,
                                    $vendor
                                );

                                $journalService->recordEntry(
                                    clone $sale,
                                    $mItem['account_id'],
                                    0,
                                    $mItem['payment_amount'],
                                    "Payment for Manual Purchase - POS Sale #{$sale->invoice_no}",
                                    $date
                                );
                            }
                        }
                    }

                } catch (\Exception $e) {
                    \Log::error('Professional Ledger Posting Error: '.$e->getMessage());
                }
            }

            // If AJAX/JSON response needed
            if ($request->ajax() || $request->wantsJson()) {
                $receiptUrl = route('sales.receipt', $sale->id) . '?from=pos';
                $kotUrl = route('sales.kot', $sale->id);
                return response()->json([
                    'ok' => true,
                    'booking_id' => $sale->id,
                    'sale_id' => $sale->id,
                    'order_status' => $sale->order_status,
                    'table_no' => $sale->table_no,
                    'token_no' => $sale->token_no,
                    'msg' => 'Sale '.ucfirst($status).' Successfully',
                    'invoice_url' => $receiptUrl,
                    'receipt_url' => $receiptUrl,
                    'kot_url' => $kotUrl,
                ]);
            }

            return redirect()->route('sale.index')->with('success', 'Sale saved as '.$status);
        });
        } catch (\Exception $e) {
            $errorMsg = $e->getMessage();
            if ($e instanceof \Illuminate\Validation\ValidationException) {
                $errorMsg = 'Validation Error: ' . implode(', ', collect($e->errors())->flatten()->toArray());
            } else {
                \Log::error('Sale Save Error: ' . $errorMsg . "\n" . $e->getTraceAsString());
            }

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => $errorMsg
                ], 422);
            }
            return redirect()->back()->withInput()->with('error', $errorMsg);
        }
    }

    public function handleStockImpact(Sale $sale, $type = 'out')
    {
        // Type: 'out' (Sale Posted), 'in' (Sale Cancelled/Rollback), 'return' (Returned)

        // Restaurant branches use their own shop_stocks, never warehouse_stocks.
        $restaurantStock = app(\App\Services\RestaurantStockService::class);
        if ($restaurantStock->isRestaurantSale($sale)) {
            if ($type === 'out') {
                $restaurantStock->deductForSale($sale);
            } elseif ($type === 'in') {
                $restaurantStock->rollbackForSaleEdit($sale);
            } elseif ($type === 'return') {
                $restaurantStock->restoreForCancel($sale);
            }

            return;
        }

        // Load items relationship if not already loaded
        if (! $sale->relationLoaded('items')) {
            $sale->load('items.product');
        }

        $isRestaurant = ($sale->branch && strtolower(trim($sale->branch->type ?? '')) === 'restaurant')
                     || \App\Helpers\BranchHelper::isRestaurantBranch()
                     || !empty($sale->order_type)
                     || ($sale->branch_id == 2);

        foreach ($sale->items as $item) {
            // Outsourced / Manual products do not affect warehouse stock
            if ($item->is_manual) {
                continue;
            }

            // Calculate stock deduction quantity (for Kg products, total_pieces in WarehouseStock = total Kg)
            $productMode = $item->product->size_mode ?? '';
            $qtyPieces = (float)$item->total_pieces;

            if ($productMode === 'by_kg' || $productMode === 'by_gm') {
                $factor = 1.0;
                $unit = '';

                if (!empty($item->color)) {
                    try {
                        $itemColor = $item->color;
                        $b64Decoded = base64_decode($itemColor, true);
                        $variantData = $b64Decoded !== false ? json_decode($b64Decoded, true) : null;
                        if (!is_array($variantData)) {
                            $variantData = is_string($itemColor) ? json_decode($itemColor, true) : $itemColor;
                        }
                        if (is_array($variantData)) {
                            if (isset($variantData['conv_factor']) && (float)$variantData['conv_factor'] > 0) {
                                $factor = (float)$variantData['conv_factor'];
                            } elseif (isset($variantData['weight_per_piece']) && (float)$variantData['weight_per_piece'] > 0) {
                                $factor = (float)$variantData['weight_per_piece'] / 1000.0;
                            }
                            if (isset($variantData['unit'])) {
                                $unit = strtolower($variantData['unit']);
                            }
                        }
                    } catch (\Exception $e) {}
                }

                if ($unit === 'gm' || $unit === 'g') {
                    $qtyPieces = ((float)$item->qty) / 1000.0;
                } else if ($unit === 'pcs' || $unit === 'piece' || $unit === 'pieces' || ($factor > 0 && $factor != 1.0)) {
                    $qtyPieces = ((float)$item->qty) * $factor;
                } else {
                    $qtyPieces = (float)$item->qty > 0 ? (float)$item->qty : (float)$item->total_pieces;
                }
            }

            $targetWhId = $item->warehouse_id ?: (auth()->user()->warehouse_id ?? 1);
            $stock = WarehouseStock::where('product_id', $item->product_id)
                ->where('warehouse_id', $targetWhId)
                ->lockForUpdate() // LOCK ROW
                ->first();

            // Auto-recovery: if total_pieces is 0 but quantity (boxes) > 0
            $ppb = ($item->product && $item->product->pieces_per_box > 0) ? (float)$item->product->pieces_per_box : 1.0;
            if ($stock && (float)$stock->total_pieces <= 0 && (float)$stock->quantity > 0) {
                $stock->total_pieces = round($stock->quantity * $ppb, 2);
                $stock->save();
            }

            // Fallback: If target warehouse stock is missing or insufficient, check if another warehouse has stock
            if ($type === 'out' && (! $stock || (float)$stock->total_pieces < ((float)$qtyPieces - 0.0001))) {
                $altStock = WarehouseStock::where('product_id', $item->product_id)
                    ->where('total_pieces', '>=', $qtyPieces)
                    ->lockForUpdate()
                    ->first();

                if ($altStock && (! $stock || (float)$stock->total_pieces <= 0)) {
                    $stock = $altStock;
                    $item->warehouse_id = $stock->warehouse_id;
                    $item->save();
                }
            }

            if (! $stock) {
                if ($isRestaurant) {
                    $stock = WarehouseStock::firstOrCreate(
                        ['product_id' => $item->product_id, 'warehouse_id' => $targetWhId],
                        ['total_pieces' => 0, 'quantity' => 0, 'remarks' => 'Auto-created for Restaurant']
                    );
                } else {
                    $stock = WarehouseStock::where('product_id', $item->product_id)->lockForUpdate()->first();
                    if ($stock && (float)$stock->total_pieces <= 0 && (float)$stock->quantity > 0) {
                        $stock->total_pieces = round($stock->quantity * $ppb, 2);
                        $stock->save();
                    }
                }
            }

            if (! $stock) {
                if ($isRestaurant) {
                    continue;
                }
                throw new \Exception('Stock record not found in warehouse for product: '.$item->product_name);
            }

            if ($type === 'out') {
                // Deduct with float tolerance
                if ((float)$stock->total_pieces < ((float)$qtyPieces - 0.0001)) {
                    if (!$isRestaurant) {
                        $availFormatted = number_format($stock->total_pieces, 3);
                        $unitLabel = ($productMode === 'by_kg' || $productMode === 'by_gm') ? 'Kg' : 'Pcs';
                        $whObj = \App\Models\Warehouse::find($stock->warehouse_id);
                        $whName = $whObj ? $whObj->warehouse_name : "Warehouse #{$stock->warehouse_id}";

                        $otherStocks = WarehouseStock::where('product_id', $item->product_id)
                            ->where('warehouse_id', '!=', $stock->warehouse_id)
                            ->where('total_pieces', '>', 0)
                            ->get();

                        $otherInfo = '';
                        if ($otherStocks->isNotEmpty()) {
                            $whList = $otherStocks->map(function($ws) {
                                $name = \App\Models\Warehouse::find($ws->warehouse_id)->warehouse_name ?? "WH #{$ws->warehouse_id}";
                                return "{$name}: ".number_format($ws->total_pieces, 2);
                            })->join(', ');
                            $otherInfo = " (Stock in other warehouse(s): {$whList})";
                        }

                        throw new \Exception("Insufficient stock for {$item->product_name} in {$whName}. Available: {$availFormatted} {$unitLabel}, Required: {$qtyPieces} {$unitLabel}.{$otherInfo}");
                    }
                }
                $stock->total_pieces -= $qtyPieces;
                // Update approx boxes for display
                $ppb = $item->product->pieces_per_box ?? 1;
                $stock->quantity = round($stock->total_pieces / ($ppb > 0 ? $ppb : 1), 2);
                $stock->save();

                // Movement
                DB::table('stock_movements')->insert([
                    'product_id' => $item->product_id,
                    'type' => 'out',
                    'qty' => -$qtyPieces, // Negative for OUT
                    'ref_type' => 'sale',
                    'ref_id' => $sale->id,
                    'note' => 'Sale Posted #'.$sale->invoice_no,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } elseif ($type === 'in' || $type === 'return') {
                // Restore (Cancel or Return)
                $stock->total_pieces += $qtyPieces;
                // Update approx boxes
                $ppb = $item->product->pieces_per_box ?? 1;
                $stock->quantity = round($stock->total_pieces / ($ppb > 0 ? $ppb : 1), 2);
                $stock->save();

                // Movement
                DB::table('stock_movements')->insert([
                    'product_id' => $item->product_id,
                    'type' => 'in',
                    'qty' => $qtyPieces,
                    'ref_type' => 'sale_'.$type, // sale_in (cancel), sale_return
                    'ref_id' => $sale->id,
                    'note' => 'Sale '.ucfirst($type).' #'.$sale->invoice_no,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function updateLedger(Sale $sale, $customAmount = null)
    {
        $customer_id = $sale->customer_id;
        if (! $customer_id) {
            return;
        }

        $ledger = CustomerLedger::where('customer_id', $customer_id)->latest('id')->first();
        // Fallback: If no ledger, check Customer Master
        if (! $ledger) {
            $cust = \App\Models\Customer::find($customer_id);
            $prev_bal = $cust->previous_balance ?? 0;
        } else {
            $prev_bal = $ledger->closing_balance;
        }

        $amount = $customAmount !== null ? $customAmount : $sale->total_net;
        $new_bal = $prev_bal + $amount;

        \Log::info("Legacy Ledger (Invoice): Customer #{$customer_id}. Prev: {$prev_bal} + Sale: {$sale->total_net} = New: {$new_bal}");

        CustomerLedger::create([
            'customer_id' => $customer_id,
            'admin_or_user_id' => auth()->id() ?? 1,
            'description' => 'Sale Invoice #'.$sale->invoice_no,
            'previous_balance' => $prev_bal,
            'closing_balance' => $new_bal,
            'opening_balance' => 0, // Schema might require this
        ]);

        // Update Customer Master
        $cust = \App\Models\Customer::find($customer_id);
        if ($cust) {
            $cust->previous_balance = $new_bal;
            $cust->save();
        }
    }

    /**
     * Auto-generate receipt voucher when sale is posted
     */
    private function autoGenerateReceiptVoucher(Sale $sale, Request $request)
    {
        // Get account IDs from request (from receipt voucher section)
        $accountIds = $request->input('receipt_account_id', []);
        $amounts = $request->input('receipt_amount', []);

        // If no accounts selected, use default cash account
        if (empty($accountIds) || empty(array_filter($accountIds))) {
            $accountIds = [1]; // Default to account ID 1 (Cash)
            $amounts = [$sale->cash];
        }

        // Generate unique RVID
        $lastRV = \App\Models\ReceiptsVoucher::orderBy('id', 'desc')->first();
        $nextNumber = $lastRV ? (int) preg_replace('/[^0-9]/', '', $lastRV->rvid) + 1 : 1;
        $rvid = 'RV-'.str_pad($nextNumber, 4, '0', STR_PAD_LEFT);

        // Create receipt voucher
        \App\Models\ReceiptsVoucher::create([
            'rvid' => $rvid,
            'party_id' => $sale->customer_id,
            'type' => 'customer',
            'total_amount' => $sale->cash,
            'receipt_date' => now()->format('Y-m-d'),
            'row_account_id' => json_encode($accountIds),
            'row_account_head' => json_encode([]), // Can be populated if needed
            'row_amount' => json_encode($amounts),
            'remarks' => 'Auto-generated from Sale Invoice #'.$sale->invoice_no,
            'processed' => true, // Mark as processed since it's linked to sale
        ]);
    }

    private function _getSaleItems($sale)
    {
        // Legacy support wrapper or direct relation
        // Re-implementing correctly based on new structure
        return $sale->items->map(function ($item) {
            $variant = [];
            if (!empty($item->color)) {
                // Try base64 decode first (since frontend sends base64 variant_data in color field)
                $b64Decoded = base64_decode($item->color, true);
                if ($b64Decoded !== false) {
                    $json = json_decode($b64Decoded, true);
                    if (is_array($json)) {
                        $variant = $json;
                    }
                }
                // Fallback to normal JSON
                if (empty($variant)) {
                    $json = json_decode($item->color, true);
                    if (is_array($json)) {
                        $variant = $json;
                    } else {
                        $variant = ['color' => $item->color];
                    }
                }
            }

            return [
                'is_manual' => $item->is_manual,
                'product_id' => $item->product_id,
                'item_name' => $item->is_manual ? ($item->product_name ?? 'Manual Product') . ' (Manual)' : ($item->product_name ?? $item->product->item_name ?? 'Item'),
                'item_code' => $item->product->item_code ?? '',
                'brand' => $item->product->brand->name ?? '',
                'unit' => $item->product->unit->name ?? '', // Access name if relation exists
                'qty' => (int) $item->total_pieces, // Use Pieces for Return Logic (Matches Price-Per-Piece)
                'qty_box' => (float) $item->qty, // Store Box Count separately
                'total_pieces' => (int) $item->total_pieces,
                'loose_pieces' => (int) $item->loose_pieces,
                'price' => (float) $item->price, // Price Per Piece
                'discount' => (float) $item->discount_percent, // Legacy
                'discount_percent' => (float) $item->discount_percent,
                'discount_amount' => (float) $item->discount_amount,
                'total' => (float) $item->total,
                'color_val' => $variant['color'] ?? '',
                'size_val' => $variant['size'] ?? '',
                'variant_unit' => $variant['unit'] ?? '',
                'weight_per_piece' => $variant['weight_per_piece'] ?? $item->product->weight_per_piece ?? 0,
                'color' => is_array($variant) ? $variant : [$item->color], // for legacy compatibility
                'pieces_per_box' => $item->product->pieces_per_box ?? 1,
                'price_per_piece' => ($item->total_pieces > 0) ? ($item->total / $item->total_pieces) : 0,
                // Add dimension and m² data from product
                'height' => $item->product->height ?? 0,
                'width' => $item->product->width ?? 0,
                'pieces_per_m2' => $item->product->pieces_per_m2 ?? 0,
                'size_mode' => $item->size_mode ?? $item->product->size_mode ?? 'std',
                'item_notes' => $item->item_notes ?? '',
            ];
        });
    }

    /**
     * Generate a unique invoice number with duplicate checking
     */
    private function generateUniqueInvoiceNo()
    {
        $maxAttempts = 100;
        $attempt = 0;
        
        $lastId = \App\Models\Sale::max('id') ?? 0;

        do {
            $lastId++;
            $invoiceNo = 'INV-'.str_pad($lastId, 4, '0', STR_PAD_LEFT);

            // Check if this invoice number already exists
            $exists = \App\Models\Sale::where('invoice_no', $invoiceNo)->exists();

            if (! $exists) {
                return $invoiceNo;
            }

            $attempt++;
        } while ($attempt < $maxAttempts);

        // Fallback: use timestamp-based unique number
        return 'INV-'.date('YmdHis');
    }

    public function rollbackPostedSale(Sale $sale)
    {
        // 1. Restore Stock
        $this->handleStockImpact($sale, 'in');

        // Delete warehouse stock movements for this sale
        // (restaurant shop movements are cleared inside RestaurantStockService::rollbackForSaleEdit)
        DB::table('stock_movements')->where('ref_type', 'sale')->where('ref_id', $sale->id)->delete();

        // 2. Reverse and delete Vouchers & Journal Entries
        $journalService = app(\App\Services\JournalEntryService::class);

        // Find all VoucherMaster records related to this sale (JV and RV)
        $vouchers = \App\Models\VoucherMaster::where('remarks', 'like', "%#{$sale->invoice_no}%")->get();
        foreach ($vouchers as $voucher) {
            // Reverse account balances and delete journal entries
            $journalService->reverseEntriesForSource($voucher);

            // Delete details
            \App\Models\VoucherDetail::where('voucher_master_id', $voucher->id)->delete();

            // Delete master
            $voucher->delete();
        }

        // 3. Rollback Legacy Customer Ledger & Customer Master Balance
        $ledgerEntries = \App\Models\CustomerLedger::where('customer_id', $sale->customer_id)
            ->where('description', 'like', "%#{$sale->invoice_no}%")
            ->get();

        $totalNetImpact = 0;
        foreach ($ledgerEntries as $entry) {
            $totalNetImpact += ($entry->closing_balance - $entry->previous_balance);
            $entry->delete();
        }

        if ($totalNetImpact != 0) {
            $cust = \App\Models\Customer::find($sale->customer_id);
            if ($cust) {
                $cust->previous_balance -= $totalNetImpact;
                $cust->save();
            }
        }
    }

    public function confirmBooking($id)
    {
        $sale = Sale::findOrFail($id);

        if ($sale->sale_status !== 'booked') {
            return redirect()->back()->with('error', 'Only booked sales can be confirmed.');
        }

        DB::beginTransaction();
        try {
            // Update status to posted (which is the system-wide confirmed status)
            $sale->sale_status = 'posted';
            $sale->save();

            // 1. DEDUCT STOCK FROM WAREHOUSE
            $this->handleStockImpact($sale, 'out');

            // 2. LEGACY LEDGER: Post Invoice First (Increases Balance)
            $this->updateLedger($sale);

            // 3. PROFESSIONAL LEDGER POSTING (ENTRY 1: THE INVOICE)
            $journalService = app(\App\Services\JournalEntryService::class);
            $balanceService = app(\App\Services\BalanceService::class);

            $custForVoucher = $sale->customer_relation ?? \App\Models\Customer::find($sale->customer_id);

            if ($custForVoucher) {
                $balanceService->createSaleVoucher(
                    $custForVoucher,
                    $sale->total_net,
                    $sale->invoice_no,
                    $sale->created_at->format('Y-m-d')
                );
            }

            // 4. AUTO RECEIPT (ENTRY 2: THE PAYMENT)
            $transactionService = app(\App\Services\TransactionService::class);
            $transactionService->createReceiptFromSale($sale);

            DB::commit();

            return redirect()->back()->with('success', 'Booking confirmed and converted to sale successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Booking Confirmation Error: '.$e->getMessage());
            return redirect()->back()->with('error', 'Failed to confirm booking: '.$e->getMessage());
        }
    }

    /**
     * Fetch all invoice series and generated number
     */
    public function fetchInvoiceSeries(Request $request)
    {
        $seriesList = \App\Models\InvoiceSeries::orderBy('prefix', 'asc')->get();
        $activePrefix = $request->prefix ?: ($seriesList->where('is_default', 1)->first()->prefix ?? ($seriesList->first()->prefix ?? 'INV'));
        $invoiceNo = \App\Models\InvoiceSeries::generateNextNo($activePrefix);

        return response()->json([
            'series' => $seriesList,
            'active_prefix' => strtoupper($activePrefix),
            'invoice_no' => $invoiceNo
        ]);
    }

    /**
     * Create or update invoice series prefix
     */
    public function storeInvoiceSeries(Request $request)
    {
        $request->validate([
            'prefix' => 'required|string|max:20',
            'next_number' => 'required|numeric|min:1',
            'padding' => 'nullable|numeric|min:1|max:10',
        ]);

        $prefix = strtoupper(trim($request->prefix));
        $padding = (int) ($request->padding ?: 4);
        $nextNum = (int) $request->next_number;

        $series = \App\Models\InvoiceSeries::updateOrCreate(
            ['prefix' => $prefix],
            [
                'next_number' => $nextNum,
                'padding' => $padding,
                'updated_at' => now()
            ]
        );

        $generatedNo = \App\Models\InvoiceSeries::generateNextNo($prefix);

        return response()->json([
            'success' => true,
            'message' => "Invoice Series {$prefix} saved successfully!",
            'series' => $series,
            'prefix' => $prefix,
            'invoice_no' => $generatedNo
        ]);
    }

    /**
     * AJAX endpoint to generate next invoice number for selected prefix
     */
    public function generateInvoiceNoAjax(Request $request)
    {
        $prefix = $request->prefix;
        $invoiceNo = \App\Models\InvoiceSeries::generateNextNo($prefix);
        return response()->json(['invoice_no' => $invoiceNo]);
    }
}
