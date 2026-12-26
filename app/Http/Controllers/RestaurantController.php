<?php

namespace App\Http\Controllers;

use App\Helpers\BranchHelper;
use App\Models\Account;
use App\Models\AccountHead;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductDeal;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RestaurantController extends Controller
{
    /**
     * Display the Restaurant POS Terminal.
     */
    public function pos(Request $request)
    {
        // If current active branch is not a restaurant branch, redirect to standard POS
        if (!BranchHelper::isRestaurantBranch()) {
            return redirect()->route('pos.index');
        }

        $activeBranchId = BranchHelper::getActiveBranchId();
        $branch = BranchHelper::getActiveBranch();

        // 1. Fetch Categories for this branch
        $categoriesQuery = Category::query();
        if ($activeBranchId) {
            $categoriesQuery->where(function($q) use ($activeBranchId) {
                $q->where('branch_id', $activeBranchId)->orWhereNull('branch_id');
            });
        }
        $categories = $categoriesQuery
            ->orderByRaw('sort_order IS NULL ASC')
            ->orderBy('sort_order', 'asc')
            ->orderBy('name', 'asc')
            ->get();

        // 2. Fetch Products for this branch (raw materials are hidden from the selling POS)
        $productsQuery = Product::where('is_active', true)->menuItems();
        if ($activeBranchId) {
            $productsQuery->where('branch_id', $activeBranchId);
        }
        $products = $productsQuery
            ->with([
                'category_relation',
                'activeVariants.shopStocks' => function ($q) use ($activeBranchId) {
                    $q->withoutBranch()->when($activeBranchId, fn ($sub) => $sub->where('branch_id', $activeBranchId));
                },
            ])
            ->orderByRaw('sort_order IS NULL ASC')
            ->orderBy('sort_order', 'asc')
            ->orderBy('item_name', 'asc')
            ->get();

        $menuItems = $products->map(function ($p) {
            $variantItems = [];
            $dbVariants = $p->activeVariants ?? collect();

            if ($dbVariants->count() > 0) {
                foreach ($dbVariants as $v) {
                    $vStock = (float) ($v->shopStocks->sum('quantity') ?? 0);
                    $variantPayload = [
                        'variant_id' => $v->id,
                        'name' => $v->name,
                        'size' => $v->name,
                        'color' => '-',
                        'sale_price' => (float) $v->sale_price,
                        'multiplier' => (float) ($v->multiplier ?: 1),
                    ];
                    $variantItems[] = [
                        'id' => $p->id,
                        'variant_id' => $v->id,
                        'name' => $p->item_name . ' ' . $v->name,
                        'size_val' => $v->name,
                        'color_val' => '-',
                        'price' => (float) ($v->sale_price > 0 ? $v->sale_price : ($p->sale_price_per_piece > 0 ? $p->sale_price_per_piece : 0)),
                        'stock' => $vStock,
                        'variant_data' => base64_encode(json_encode($variantPayload)),
                    ];
                }
            } else {
                $variants = [];
                if ($p->color) {
                    try {
                        $parsed = is_string($p->color) ? json_decode($p->color, true) : $p->color;
                        if (is_string($parsed)) {
                            $parsed = json_decode($parsed, true);
                        }
                        if (is_array($parsed) && count($parsed) > 0 && (isset($parsed[0]['name']) || isset($parsed[0]['size']))) {
                            $variants = $parsed;
                        }
                    } catch (\Exception $e) {}
                }

                if (!empty($variants)) {
                    foreach ($variants as $v) {
                        $size = (isset($v['size']) && $v['size'] !== '-') ? " {$v['size']}" : '';
                        $color = (isset($v['color']) && $v['color'] !== '-') ? " ({$v['color']})" : '';
                        $vName = $v['name'] ?? ($p->item_name . $size . $color);
                        $vPrice = (float) (!empty($v['sale_price']) ? $v['sale_price'] : ($p->sale_price_per_piece > 0 ? $p->sale_price_per_piece : 0));
                        $vStock = (float) ($v['stock'] ?? 0);
                        $variantJson = json_encode($v);

                        $variantItems[] = [
                            'id' => $p->id,
                            'variant_id' => null,
                            'name' => $vName,
                            'size_val' => $v['size'] ?? '-',
                            'color_val' => $v['color'] ?? '-',
                            'price' => $vPrice,
                            'stock' => $vStock,
                            'variant_data' => base64_encode($variantJson),
                        ];
                    }
                }
            }

            $flavours = [];
            if (\Illuminate\Support\Facades\Schema::hasTable('product_flavours')) {
                $flavours = \Illuminate\Support\Facades\DB::table('product_flavours')
                    ->where('product_id', $p->id)
                    ->where('is_active', 1)
                    ->orderBy('id')
                    ->get(['id', 'name', 'extra_price'])
                    ->map(fn ($f) => [
                        'id' => $f->id,
                        'name' => $f->name,
                        'extra_price' => (float) $f->extra_price,
                    ])
                    ->values()
                    ->toArray();
            }

            return [
                'id' => $p->id,
                'name' => $p->item_name,
                'category_id' => $p->category_id,
                'department_id' => $p->department_id,
                'category_name' => optional($p->category_relation)->name ?? 'General',
                'sku' => $p->item_code ?? '',
                'price' => (float) ($p->sale_price_per_piece > 0 ? $p->sale_price_per_piece : ($p->wholesale_price ?? 0)),
                'image' => $p->image ? asset('uploads/products/' . $p->image) : null,
                'is_active' => (bool) $p->is_active,
                'has_variants' => count($variantItems) > 0,
                'variants' => $variantItems,
                'has_flavours' => count($flavours) > 0,
                'flavours' => $flavours,
            ];
        });

        // 3. Fetch Active Running Orders (Dine-In tables, Takeaways, Deliveries in progress)
        $runningOrders = Sale::whereIn('order_status', ['running', 'served', 'on_delivery'])
            ->where('sale_status', 'booked')
            ->when($activeBranchId, function($q) use ($activeBranchId) {
                $q->where('branch_id', $activeBranchId);
            })
            ->with(['items.product', 'customer_relation'])
            ->orderBy('updated_at', 'desc')
            ->get();

        // 4. Accounts (Cash/Bank)
        $cashAndBankHeads = AccountHead::where(function ($q) {
            $q->whereIn('name', ['Cash', 'Bank', 'cash', 'bank'])
              ->orWhere('name', 'like', '%cash%')
              ->orWhere('name', 'like', '%bank%');
        })->pluck('id');

        $accounts = Account::where(function ($q) use ($cashAndBankHeads) {
            if ($cashAndBankHeads->isNotEmpty()) {
                $q->whereIn('head_id', $cashAndBankHeads);
            }
            $q->orWhere('title', 'like', '%cash%')
              ->orWhere('title', 'like', '%bank%');
        })->where('status', 1)->orderBy('title')->get();

        if ($accounts->isEmpty()) {
            $accounts = Account::where('status', 1)->orderBy('title')->get();
        }

        // 5. Customers
        $customersQuery = Customer::query();
        if ($activeBranchId) {
            $customersQuery->where(function($q) use ($activeBranchId) {
                $q->where('branch_id', $activeBranchId)->orWhereNull('branch_id');
            });
        }
        $customers = $customersQuery->where('status', '!=', 'inactive')->orderBy('customer_name')->get();

        // 6. Next Token Number for current business day (e.g. 12:00 PM -> 4:00 AM)
        $businessDayWindow = \App\Helpers\BusinessDayHelper::getCurrentWindow($activeBranchId);
        $maxTokenNo = (int) (Sale::whereBetween('created_at', [$businessDayWindow['start'], $businessDayWindow['end']])
            ->when($activeBranchId, function($q) use ($activeBranchId) {
                $q->where('branch_id', $activeBranchId);
            })
            ->whereNotNull('token_no')
            ->where('token_no', '!=', '')
            ->selectRaw('MAX(CAST(token_no AS UNSIGNED)) as max_token')
            ->value('max_token') ?? 0);
        $nextTokenNo = $maxTokenNo + 1;

        // 7. Fetch Restaurant Tables for this branch
        $tables = \App\Models\RestaurantTable::where('is_active', true)
            ->when($activeBranchId, function($q) use ($activeBranchId) {
                $q->where('branch_id', $activeBranchId);
            })
            ->orderBy('floor_area')
            ->orderBy('sort_order')
            ->orderBy('table_no')
            ->get();

        $runningOrdersKeyed = $runningOrders->keyBy('table_no');
        foreach ($tables as $t) {
            $t->is_occupied = $runningOrdersKeyed->has($t->table_no);
            $t->active_order = $runningOrdersKeyed->get($t->table_no);
        }

        // 8. Fetch Active Riders for this branch & Auto-Sync Duty Status
        \App\Models\Rider::syncDutyStatus();
        $riders = \App\Models\Rider::where('is_active', true)
            ->when($activeBranchId, function($q) use ($activeBranchId) {
                $q->where('branch_id', $activeBranchId);
            })
            ->orderBy('name')
            ->get();

        // 9. Waiters & Order Deals for restaurant POS
        $waiters = \App\Models\Waiter::where('branch_id', $activeBranchId)->where('is_active', 1)->orderBy('name')->get();
        $deals = \App\Models\OrderDeal::where('branch_id', $activeBranchId)->where('is_active', 1)->orderBy('name')->get();

        // 10. Active Product Deals (combo bundles) for one-click add in POS
        $productDeals = ProductDeal::where('branch_id', $activeBranchId)
            ->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('start_date')->orWhereDate('start_date', '<=', today());
            })
            ->where(function ($q) {
                $q->whereNull('end_date')->orWhereDate('end_date', '>=', today());
            })
            ->with(['items.product', 'items.variant'])
            ->orderBy('name')
            ->get()
            ->map(function ($deal) {
                $rows = [];
                $origTotal = 0;
                foreach ($deal->items as $it) {
                    $p = $it->product;
                    if (! $p) {
                        continue;
                    }
                    $v = $it->variant;
                    $regularUnit = ($v && (float) $v->sale_price > 0)
                        ? (float) $v->sale_price
                        : (float) ($p->sale_price_per_piece > 0 ? $p->sale_price_per_piece : ($p->wholesale_price ?? 0));
                    $qty = max(1, (int) $it->quantity);
                    $origTotal += $regularUnit * $qty;
                    $rows[] = [
                        'product' => $p,
                        'variant' => $v,
                        'qty' => $qty,
                        'regular_unit' => $regularUnit,
                        'regular_line' => $regularUnit * $qty,
                    ];
                }
                if (empty($rows)) {
                    return null;
                }

                $dealPrice = max(0, (float) $deal->deal_price);
                $count = count($rows);
                $allocated = 0;
                foreach ($rows as $i => &$r) {
                    if ($dealPrice <= 0) {
                        $line = 0;
                    } elseif ($i === $count - 1) {
                        $line = max(0, $dealPrice - $allocated);
                    } elseif ($origTotal > 0) {
                        $line = round($dealPrice * ($r['regular_line'] / $origTotal), 2);
                        $allocated += $line;
                    } else {
                        $line = round($dealPrice / $count, 2);
                        $allocated += $line;
                    }
                    $r['unit_price'] = round($line / $r['qty'], 2);
                }
                unset($r);

                return [
                    'id' => $deal->id,
                    'name' => $deal->name,
                    'image' => $deal->image ? asset('uploads/deals/' . $deal->image) : null,
                    'deal_price' => round($dealPrice, 2),
                    'original_total' => round($origTotal, 2),
                    'savings' => round(max(0, $origTotal - $dealPrice), 2),
                    'items' => array_map(function ($r) {
                        $itemName = $r['product']->item_name . (! empty($r['variant']) ? ' — ' . $r['variant']->name : '');
                        return [
                            'product_id' => $r['product']->id,
                            'variant_id' => ! empty($r['variant']) ? $r['variant']->id : null,
                            'name' => $itemName,
                            'image' => $r['product']->image ? asset('uploads/products/' . $r['product']->image) : null,
                            'qty' => $r['qty'],
                            'price' => $r['unit_price'],
                            'regular_price' => round($r['regular_unit'], 2),
                        ];
                    }, $rows),
                ];
            })
            ->filter()
            ->values();

        // Product Departments that have active menu items in this branch
        $departments = \App\Models\ProductDepartment::whereHas('products', function ($q) use ($activeBranchId) {
            $q->where('is_active', true)->menuItems();
            if ($activeBranchId) {
                $q->where('branch_id', $activeBranchId);
            }
        })->orderByRaw('sort_order IS NULL ASC')->orderBy('sort_order', 'asc')->orderBy('name', 'asc')->get();

        // Discount lock setting (default locked so cashier needs admin password)
        $posDiscountLocked = (bool) \App\Models\SystemSetting::get('restaurant_pos_discount_locked', true, $activeBranchId);

        return view('admin_panel.pos.restaurant_pos', compact(
            'branch',
            'categories',
            'departments',
            'menuItems',
            'runningOrders',
            'accounts',
            'customers',
            'nextTokenNo',
            'tables',
            'riders',
            'waiters',
            'deals',
            'productDeals',
            'posDiscountLocked',
            'businessDayWindow'
        ));
    }

    /**
     * Return live active running orders for ajax polling / updates.
     */
    public function activeOrders()
    {
        $activeBranchId = BranchHelper::getActiveBranchId();

        $waiterNameMap = \App\Models\Waiter::pluck('name', 'id')->all();

        $orders = Sale::whereIn('order_status', ['running', 'served', 'on_delivery'])
            ->where('sale_status', 'booked')
            ->when($activeBranchId, function($q) use ($activeBranchId) {
                $q->where('branch_id', $activeBranchId);
            })
            ->with(['items.product', 'customer_relation', 'rider'])
            ->orderBy('updated_at', 'desc')
            ->get()
            ->map(function ($s) use ($waiterNameMap) {
                $itemsSummary = $s->items->map(function ($it) {
                    $qty = (int) ($it->total_pieces > 0 ? $it->total_pieces : ($it->qty > 0 ? $it->qty : 1));
                    $name = trim((string) ($it->product_name ?? ''));
                    if ($name === '') {
                        $name = $it->product->item_name ?? 'Item';
                    }
                    if (!empty($it->color)) {
                        $decoded = base64_decode($it->color, true);
                        $vData = $decoded !== false ? json_decode($decoded, true) : json_decode($it->color, true);
                        if (is_array($vData)) {
                            $vLabel = trim((string) ($vData['size'] ?? $vData['name'] ?? ''));
                            if ($vLabel !== '' && $vLabel !== '-' && stripos($name, $vLabel) === false) {
                                $name .= ' — ' . $vLabel;
                            }
                        }
                    }
                    return "{$qty}x {$name}";
                })->implode(', ');

                $isComplementary = (int) ($s->is_complementary ?? 0) === 1;
                $netTotal = $isComplementary
                    ? 0.0
                    : (float) ($s->total_net ?: max(0, (float)$s->total_bill_amount + (float)($s->delivery_charges ?? 0) + (float)($s->service_charge ?? 0) - (float)($s->total_extradiscount ?? 0)));
                $paidTotal = max(0.0, (float)($s->cash ?? 0) - (float)($s->change ?? 0)) + (float)($s->card ?? 0);
                $isPaid = $netTotal > 0 ? ($paidTotal >= ($netTotal - 0.01)) : $isComplementary;
                $orderStatus = $s->order_status ?: 'running';
                if ($s->order_type === 'delivery' && $s->delivery_status === 'dispatched') {
                    $orderStatus = 'on_delivery';
                }

                $waiterName = trim((string) ($s->waiter_name ?? ''));
                if ($waiterName === '' && $s->waiter_id && isset($waiterNameMap[$s->waiter_id])) {
                    $waiterName = $waiterNameMap[$s->waiter_id];
                }
                $riderName = trim((string) ($s->rider_name ?? ''));
                if ($riderName === '' && $s->rider) {
                    $riderName = (string) $s->rider->name;
                }
                $hasPendingKot = $s->items->contains(function ($it) {
                    $currentQty = (float) ($it->total_pieces > 0 ? $it->total_pieces : ($it->qty ?: 1));
                    $printedQty = (float) ($it->kot_printed_qty ?? 0);
                    return $currentQty > $printedQty;
                });

                return [
                    'id' => $s->id,
                    'invoice_no' => $s->invoice_no,
                    'order_type' => $s->order_type ?: 'takeaway',
                    'table_no' => $s->table_no,
                    'token_no' => $s->token_no,
                    'customer_name' => $s->walkin_name ?: (optional($s->customer_relation)->customer_name ?: 'Walk-in'),
                    'customer_phone' => optional($s->customer_relation)->mobile ?: (optional($s->customer_relation)->mobile_2 ?: ($s->rider_phone ?: '')),
                    'waiter_id' => $s->waiter_id,
                    'waiter_name' => $waiterName !== '' ? $waiterName : null,
                    'rider_id' => $s->rider_id,
                    'rider_name' => $riderName !== '' ? $riderName : null,
                    'delivery_address' => $s->delivery_address,
                    'order_status' => $orderStatus,
                    'delivery_status' => $s->delivery_status ?: 'pending',
                    'payment_status' => $isPaid ? 'paid' : 'unpaid',
                    'total_bill' => (float) $s->total_bill_amount,
                    'total_net' => (float) ($s->total_net ?: ((float)$s->total_bill_amount + (float)($s->delivery_charges ?? 0) - (float)($s->total_extradiscount ?? 0))),
                    'items_count' => $s->items->count(),
                    'items_summary' => $itemsSummary,
                    'has_pending_kot' => $hasPendingKot,
                    'elapsed_time' => $s->created_at ? $s->created_at->diffForHumans(null, true) : 'just now',
                    'created_at' => $s->created_at ? $s->created_at->format('h:i A') : '',
                ];
            });

        return response()->json([
            'success' => true,
            'orders' => $orders,
            'count' => $orders->count(),
        ]);
    }

    /**
     * Dedicated Running Orders Page (Simple Clean List View).
     */
    public function runningOrdersIndex(Request $request)
    {
        $activeBranchId = BranchHelper::getActiveBranchId();
        $branch = BranchHelper::getActiveBranch();

        $query = Sale::whereIn('order_status', ['running', 'served', 'on_delivery'])
            ->where('sale_status', 'booked')
            ->when($activeBranchId, function($q) use ($activeBranchId) {
                $q->where('branch_id', $activeBranchId);
            })
            ->with(['items.product', 'customer_relation', 'rider']);

        // Type filter: all, dine_in, takeaway, delivery, unpaid
        $typeFilter = $request->get('type', 'all');
        if ($typeFilter === 'dine_in') {
            $query->where('order_type', 'dine_in');
        } elseif ($typeFilter === 'takeaway') {
            $query->where('order_type', 'takeaway');
        } elseif ($typeFilter === 'delivery') {
            $query->where('order_type', 'delivery');
        } elseif ($typeFilter === 'unpaid') {
            $query->where(function ($q) {
                $q->whereNull('is_complementary')->orWhere('is_complementary', 0);
            })->whereRaw(
                '(GREATEST(0, COALESCE(cash, 0) - COALESCE(`change`, 0)) + COALESCE(card, 0)) < COALESCE(total_net, 0)'
            )->where('total_net', '>', 0);
        }

        // Search filter
        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function($q) use ($s) {
                $q->where('invoice_no', 'like', "%{$s}%")
                  ->orWhere('table_no', 'like', "%{$s}%")
                  ->orWhere('token_no', 'like', "%{$s}%")
                  ->orWhere('walkin_name', 'like', "%{$s}%")
                  ->orWhere('waiter_name', 'like', "%{$s}%")
                  ->orWhere('rider_name', 'like', "%{$s}%")
                  ->orWhereHas('customer_relation', function($cq) use ($s) {
                      $cq->where('customer_name', 'like', "%{$s}%")
                         ->orWhere('mobile', 'like', "%{$s}%")
                         ->orWhere('mobile_2', 'like', "%{$s}%");
                  });
            });
        }

        $orders = $query->orderBy('updated_at', 'desc')->paginate(30)->withQueryString();

        // Stats summary
        $baseStatQuery = Sale::whereIn('order_status', ['running', 'served', 'on_delivery'])
            ->where('sale_status', 'booked')
            ->when($activeBranchId, function($q) use ($activeBranchId) {
                $q->where('branch_id', $activeBranchId);
            });

        $unpaidAmount = (float) (clone $baseStatQuery)
            ->where(function ($q) {
                $q->whereNull('is_complementary')->orWhere('is_complementary', 0);
            })
            ->selectRaw('COALESCE(SUM(GREATEST(0, COALESCE(total_net, 0) - GREATEST(0, COALESCE(cash, 0) - COALESCE(`change`, 0)) - COALESCE(card, 0))), 0) as unpaid_total')
            ->value('unpaid_total');

        $stats = [
            'total' => (clone $baseStatQuery)->count(),
            'dine_in' => (clone $baseStatQuery)->where('order_type', 'dine_in')->count(),
            'takeaway' => (clone $baseStatQuery)->where('order_type', 'takeaway')->count(),
            'delivery' => (clone $baseStatQuery)->where('order_type', 'delivery')->count(),
            'unpaid_amount' => round($unpaidAmount, 2),
        ];

        // Riders for modal & Auto-Sync Duty Status
        \App\Models\Rider::syncDutyStatus();
        $riders = \App\Models\Rider::where('is_active', true)
            ->when($activeBranchId, function($q) use ($activeBranchId) {
                $q->where('branch_id', $activeBranchId);
            })
            ->orderBy('name')
            ->get();

        // Accounts for complete payment
        $cashAndBankHeads = AccountHead::where(function ($q) {
            $q->whereIn('name', ['Cash', 'Bank', 'cash', 'bank'])
              ->orWhere('name', 'like', '%cash%')
              ->orWhere('name', 'like', '%bank%');
        })->pluck('id');

        $accounts = Account::where(function ($q) use ($cashAndBankHeads) {
            if ($cashAndBankHeads->isNotEmpty()) {
                $q->whereIn('head_id', $cashAndBankHeads);
            }
            $q->orWhere('title', 'like', '%cash%')
              ->orWhere('title', 'like', '%bank%');
        })->where('status', 1)->orderBy('title')->get();

        if ($accounts->isEmpty()) {
            $accounts = Account::where('status', 1)->orderBy('title')->get();
        }

        // Active bills/tables that can receive a transferred item
        $transferTargets = Sale::whereIn('order_status', ['running', 'served', 'on_delivery'])
            ->where('sale_status', 'booked')
            ->when($activeBranchId, function($q) use ($activeBranchId) {
                $q->where('branch_id', $activeBranchId);
            })
            ->orderBy('invoice_no')
            ->get(['id', 'invoice_no', 'order_type', 'table_no', 'token_no', 'total_net', 'total_bill_amount']);

        return view('admin_panel.restaurant.running_orders.index', compact(
            'orders',
            'stats',
            'typeFilter',
            'riders',
            'accounts',
            'branch',
            'transferTargets'
        ));
    }

    /**
     * Fetch full order details JSON for Details Modal.
     */
    public function orderDetailsJson($id)
    {
        $sale = Sale::with(['items.product', 'customer_relation', 'rider'])->find($id);
        if (!$sale) {
            return response()->json(['success' => false, 'message' => 'Order not found.'], 404);
        }

        $items = $sale->items->map(function ($it) {
            $p = $it->product;
            $qty = (int) ($it->total_pieces > 0 ? $it->total_pieces : ($it->qty > 0 ? $it->qty : 1));
            $displayName = trim((string) ($it->product_name ?? ''));
            if ($displayName === '') {
                $displayName = $p->item_name ?? 'Item';
            }
            $variant = '';
            if (!empty($it->color)) {
                $decoded = base64_decode($it->color, true);
                $vData = $decoded !== false ? json_decode($decoded, true) : json_decode($it->color, true);
                if (is_array($vData)) {
                    $vLabel = trim((string) ($vData['size'] ?? $vData['name'] ?? ''));
                    if ($vLabel !== '' && $vLabel !== '-' && stripos($displayName, $vLabel) === false) {
                        $variant = $vLabel;
                    }
                }
            }

            return [
                'id' => $it->id,
                'name' => $displayName,
                'variant' => $variant,
                'qty' => $qty,
                'price' => (float)$it->price,
                'total' => (float)$it->total,
                'notes' => $it->item_notes ?? '',
                'kot_printed_qty' => (float) ($it->kot_printed_qty ?? 0),
                'has_pending_kot' => $qty > (float) ($it->kot_printed_qty ?? 0),
            ];
        });

        $isComplementary = (int) ($sale->is_complementary ?? 0) === 1;
        $netTotal = $isComplementary
            ? 0.0
            : (float) ($sale->total_net ?: max(0, (float)$sale->total_bill_amount + (float)($sale->delivery_charges ?? 0) + (float)($sale->service_charge ?? 0) - (float)($sale->total_extradiscount ?? 0)));
        $paidTotal = max(0.0, (float)($sale->cash ?? 0) - (float)($sale->change ?? 0)) + (float)($sale->card ?? 0);
        $isPaid = $netTotal > 0 ? ($paidTotal >= ($netTotal - 0.01)) : $isComplementary;
        $orderStatus = $sale->order_status ?: 'running';
        if ($sale->order_type === 'delivery' && $sale->delivery_status === 'dispatched') {
            $orderStatus = 'on_delivery';
        }

        $waiterName = trim((string) ($sale->waiter_name ?? ''));
        if ($waiterName === '' && $sale->waiter_id) {
            $waiterName = (string) (optional(\App\Models\Waiter::find($sale->waiter_id))->name ?? '');
        }
        $riderName = trim((string) ($sale->rider_name ?? ''));
        if ($riderName === '' && $sale->rider) {
            $riderName = (string) $sale->rider->name;
        }
        $hasPendingKot = $sale->items->contains(function ($it) {
            $currentQty = (float) ($it->total_pieces > 0 ? $it->total_pieces : ($it->qty ?: 1));
            return $currentQty > (float) ($it->kot_printed_qty ?? 0);
        });

        return response()->json([
            'success' => true,
            'order' => [
                'id' => $sale->id,
                'invoice_no' => $sale->invoice_no,
                'order_type' => $sale->order_type ?: 'takeaway',
                'table_no' => $sale->table_no,
                'token_no' => $sale->token_no,
                'customer_name' => $sale->walkin_name ?: (optional($sale->customer_relation)->customer_name ?: 'Walk-in Customer'),
                'customer_phone' => optional($sale->customer_relation)->mobile ?: (optional($sale->customer_relation)->mobile_2 ?: ($sale->rider_phone ?: '')),
                'waiter_id' => $sale->waiter_id,
                'waiter_name' => $waiterName !== '' ? $waiterName : null,
                'rider_id' => $sale->rider_id,
                'rider_name' => $riderName !== '' ? $riderName : null,
                'rider_phone' => $sale->rider_phone,
                'delivery_address' => $sale->delivery_address,
                'delivery_charges' => (float)$sale->delivery_charges,
                'order_notes' => $sale->order_notes ?? '',
                'order_status' => $orderStatus,
                'delivery_status' => $sale->delivery_status ?: 'pending',
                'payment_status' => $isPaid ? 'paid' : 'unpaid',
                'has_pending_kot' => $hasPendingKot,
                'subtotal' => (float)$sale->total_bill_amount,
                'discount' => (float)$sale->total_extradiscount,
                'net_total' => (float)($sale->total_net ?: ((float)$sale->total_bill_amount + (float)($sale->delivery_charges ?? 0) - (float)($sale->total_extradiscount ?? 0))),
                'cash_paid' => (float)$sale->cash,
                'change' => (float)$sale->change,
                'created_at' => $sale->created_at ? $sale->created_at->format('d M Y, h:i A') : '',
                'elapsed' => $sale->created_at ? $sale->created_at->diffForHumans() : '',
                'items' => $items,
            ]
        ]);
    }

    /**
     * Mark Dine-In Order as Served (No waiter selection required).
     */
    public function serveOrder($id)
    {
        $sale = Sale::findOrFail($id);
        $sale->order_status = 'served';
        $sale->save();

        return response()->json([
            'success' => true,
            'message' => 'Order #' . $sale->invoice_no . ' marked as Served.',
            'order_status' => 'served',
        ]);
    }

    /**
     * Assign Rider to Delivery Order (Sets status to on_delivery and syncs to EcommerceOrder if applicable).
     */
    public function assignRider(Request $request, $id)
    {
        $request->validate([
            'rider_id' => 'required|exists:riders,id',
        ]);

        $sale = Sale::findOrFail($id);

        if ($sale->sale_status === 'cancelled' || $sale->order_status === 'cancelled' || $sale->delivery_status === 'cancelled') {
            return response()->json([
                'success' => false,
                'message' => "Order #{$sale->invoice_no} is cancelled and cannot be assigned to a rider.",
            ], 422);
        }

        if ($sale->delivery_status === 'delivered') {
            return response()->json([
                'success' => false,
                'message' => "Order #{$sale->invoice_no} is already delivered.",
            ], 422);
        }

        $rider = \App\Models\Rider::findOrFail($request->rider_id);
        $previousRiderId = $sale->rider_id;

        $sale->rider_id = $rider->id;
        $sale->rider_name = $rider->name;
        if (empty($sale->rider_phone)) {
            $sale->rider_phone = $rider->phone;
        }
        $sale->delivery_status = 'dispatched';
        $sale->order_status = 'on_delivery';
        $sale->dispatched_at = $sale->dispatched_at ?: now();
        $sale->save();

        // Update rider duty status & sync previous rider if reassigned
        $rider->duty_status = 'on_delivery';
        $rider->save();

        if ($previousRiderId && (int) $previousRiderId !== (int) $rider->id) {
            \App\Models\Rider::syncDutyStatus($previousRiderId);
        }

        // BIDIRECTIONAL SYNC: Update linked EcommerceOrder so Online Orders page reflects assigned rider
        try {
            $ecomOrder = null;
            if ($sale->ecommerce_order_id) {
                $ecomOrder = \App\Models\EcommerceOrder::find($sale->ecommerce_order_id);
            }
            if (!$ecomOrder) {
                $ecomOrder = \App\Models\EcommerceOrder::where('sale_id', $sale->id)->first();
            }
            if ($ecomOrder) {
                $ecomOrder->rider_id = $rider->id;
                $ecomOrder->rider_name = $rider->name;
                $ecomOrder->rider_phone = $rider->phone;
                $ecomOrder->order_status = 'shipped';
                $ecomOrder->save();
            }
        } catch (\Exception $e) {
            \Log::warning('EcommerceOrder rider sync error: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => "Order #{$sale->invoice_no} assigned to {$rider->name} (On Delivery).",
            'rider_name' => $rider->name,
            'order_status' => 'on_delivery',
        ]);
    }

    /**
     * Unified Complete & Settle Action for Dine-In, Takeaway, and Delivery.
     * Receives payment, selects account, clears table/rider, and prints final receipt.
     */
    public function completeAndSettle(Request $request, $id)
    {
        $sale = Sale::with(['items', 'customer_relation'])->findOrFail($id);

        if ($sale->sale_status === 'posted') {
            return response()->json([
                'success' => true,
                'message' => 'Order is already completed.',
                'receipt_url' => route('sales.receipt', $sale->id),
                'sale_id' => $sale->id,
            ]);
        }

        DB::beginTransaction();
        try {
            // Apply optional extra discount (enforce POS discount lock + cap to bill amount)
            $discount = (float)($sale->total_extradiscount ?? 0);
            if ($request->filled('discount') && (float)$request->discount > 0 && abs((float)$request->discount - $discount) > 0.001) {
                $activeBranchId = $sale->branch_id ?? BranchHelper::getActiveBranchId();
                $posDiscountLocked = (bool) \App\Models\SystemSetting::get('restaurant_pos_discount_locked', true, $activeBranchId);
                $user = auth()->user();
                $canBypassLock = $user && ($user->email === 'admin@admin.com' || (method_exists($user, 'hasRole') && $user->hasRole(['Super Admin', 'Admin'])));

                if ($posDiscountLocked && ! $canBypassLock) {
                    $pwd = (string) $request->input('discount_password', '');
                    if ($pwd === '') {
                        DB::rollBack();
                        return response()->json([
                            'success' => false,
                            'message' => 'Discount is locked. Admin password is required.',
                        ], 403);
                    }
                    $admins = \App\Models\User::where('email', 'admin@admin.com')
                        ->orWhereHas('roles', fn ($q) => $q->whereIn('name', ['Super Admin', 'Admin']))
                        ->get();
                    $verified = false;
                    foreach ($admins as $adm) {
                        if (\Illuminate\Support\Facades\Hash::check($pwd, $adm->password)) {
                            $verified = true;
                            break;
                        }
                    }
                    if (! $verified) {
                        DB::rollBack();
                        return response()->json([
                            'success' => false,
                            'message' => 'Invalid admin password for discount.',
                        ], 403);
                    }
                }

                $discount = min((float)$request->discount, max(0, (float)$sale->total_bill_amount));
                $sale->total_extradiscount = $discount;
            }

            $isComplementary = (int) ($sale->is_complementary ?? 0) === 1;
            if ($isComplementary) {
                $sale->total_net = 0;
            } else {
                $sale->total_net = max(0, (float)$sale->total_bill_amount - $discount + (float)($sale->delivery_charges ?? 0) + (float)($sale->service_charge ?? 0));
            }

            $totalNet = $isComplementary ? 0.0 : (float) $sale->total_net;
            $cashReceived = $isComplementary ? 0.0 : ($request->filled('cash_received') ? (float)$request->cash_received : $totalNet);
            $payAmount = min($cashReceived, $totalNet);
            $change = max(0, $cashReceived - $totalNet);

            // Detect whether selected payment account is Card/Bank/Online or Cash
            $isNonCash = false;
            $accountId = $request->account_id;
            if ($request->filled('payment_method') && strtolower((string)$request->payment_method) !== 'cash') {
                $isNonCash = true;
            } elseif ($accountId) {
                $acc = \App\Models\Account::with('head')->find($accountId);
                $accLabel = strtolower(($acc->title ?? '') . ' ' . ($acc->head->name ?? ''));
                if ($accLabel !== '' && ! str_contains($accLabel, 'cash')) {
                    $isNonCash = true;
                }
            }

            if ($isComplementary || $totalNet <= 0) {
                $sale->cash = 0;
                $sale->card = 0;
                $sale->change = 0;
            } elseif ($isNonCash) {
                $sale->cash = 0;
                $sale->card = $payAmount;
                $sale->change = 0;
            } else {
                $sale->cash = $cashReceived;
                $sale->card = 0;
                $sale->change = $change;
            }
            $sale->sale_status = 'posted';
            $sale->order_status = 'completed';
            $sale->is_booking = 0;

            if ($sale->order_type === 'delivery') {
                $sale->delivery_status = 'delivered';
                $sale->delivered_at = now();
                $sale->rider_cash_settled = 1;
            }

            $sale->save();

            // BIDIRECTIONAL SYNC: Update linked EcommerceOrder status to delivered
            try {
                $ecomOrder = null;
                if ($sale->ecommerce_order_id) {
                    $ecomOrder = \App\Models\EcommerceOrder::find($sale->ecommerce_order_id);
                }
                if (!$ecomOrder) {
                    $ecomOrder = \App\Models\EcommerceOrder::where('sale_id', $sale->id)->first();
                }
                if ($ecomOrder) {
                    $ecomOrder->order_status = 'delivered';
                    $ecomOrder->save();
                }
            } catch (\Exception $e) {
                \Log::warning('EcommerceOrder delivery complete sync error: ' . $e->getMessage());
            }

            // Release rider if any
            if ($sale->rider_id) {
                $activeRiderDeliveries = Sale::where('rider_id', $sale->rider_id)
                    ->where('id', '!=', $sale->id)
                    ->where('delivery_status', 'dispatched')
                    ->count();
                if ($activeRiderDeliveries === 0) {
                    \App\Models\Rider::where('id', $sale->rider_id)->update(['duty_status' => 'available']);
                }
            }

            // Deduct stock. If stock deduction fails, abort the whole completion (outer catch rolls back).
            app(\App\Http\Controllers\SaleController::class)->handleStockImpact($sale, 'out');

            // Ledger & Receipt updates — must succeed atomically with sale posting (outer catch rolls back on failure)
            $saleController = app(\App\Http\Controllers\SaleController::class);
            $saleController->updateLedger($sale);

            $balanceService = app(\App\Services\BalanceService::class);
            $cust = $sale->customer_relation ?? \App\Models\Customer::find($sale->customer_id);
            if ($cust && $totalNet > 0) {
                $balanceService->createSaleVoucher(
                    $cust,
                    $totalNet,
                    $sale->invoice_no,
                    $sale->created_at ? $sale->created_at->format('Y-m-d') : date('Y-m-d')
                );
            }

            // Auto receipt transaction
            $accountId = $request->account_id;
            if ($payAmount > 0 && $accountId) {
                $transactionService = app(\App\Services\TransactionService::class);
                $transactionService->createReceiptFromSale($sale, [$accountId], [$payAmount]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Order #{$sale->invoice_no} completed & settled successfully.",
                'receipt_url' => route('sales.receipt', $sale->id),
                'sale_id' => $sale->id,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to settle order: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Thermal Provisional Bill / Slip (Print before payment).
     */
    public function billSlip($id)
    {
        return redirect()->route('sales.receipt', ['id' => $id, 'provisional' => 1]);
    }

    /**
     * Fetch a specific order to load back into POS cart.
     */
    public function getOrder($id)
    {
        $sale = Sale::with(['items.product', 'customer_relation'])->find($id);

        if (!$sale) {
            return response()->json(['success' => false, 'message' => 'Order not found.'], 404);
        }

        $items = $sale->items->map(function ($item) {
            $p = $item->product;
            $qty = (int) ($item->total_pieces > 0 ? $item->total_pieces : ($item->qty > 0 ? $item->qty : 1));
            $displayName = $item->product_name ?? ($p->item_name ?? 'Item');
            if (!empty($item->color)) {
                $decoded = base64_decode($item->color, true);
                $vData = $decoded !== false ? json_decode($decoded, true) : json_decode($item->color, true);
                if (is_array($vData)) {
                    if (!empty($vData['name'])) {
                        $displayName = $vData['name'];
                    } elseif (!empty($vData['size']) && $vData['size'] !== '-') {
                        $displayName .= ' (' . $vData['size'] . ')';
                    }
                }
            }

            return [
                'id' => $item->product_id,
                'name' => $displayName,
                'price' => (float) $item->price,
                'qty' => $qty,
                'item_notes' => $item->item_notes ?? '',
                'line_total' => (float) $item->total,
                'kot_printed_qty' => (float) ($item->kot_printed_qty ?? 0),
                'variant_data' => $item->color ?? '',
                'deal_id' => $item->deal_id,
                'is_deal' => $item->deal_id ? 1 : 0,
            ];
        });

        $phone = $sale->rider_phone;
        if (empty($phone) && $sale->customer_relation) {
            $phone = $sale->customer_relation->mobile ?: ($sale->customer_relation->mobile_2 ?: '');
        }
        if (empty($phone) && !empty($sale->ecommerce_order_id)) {
            $eOrder = \Illuminate\Support\Facades\DB::table('ecommerce_orders')->where('id', $sale->ecommerce_order_id)->first();
            if ($eOrder) {
                $phone = $eOrder->shipping_phone ?? '';
            }
        }

        $address = $sale->delivery_address;
        if (empty($address) && $sale->customer_relation) {
            $address = $sale->customer_relation->address ?? '';
        }
        if (empty($address) && !empty($sale->ecommerce_order_id)) {
            $eOrder = isset($eOrder) ? $eOrder : \Illuminate\Support\Facades\DB::table('ecommerce_orders')->where('id', $sale->ecommerce_order_id)->first();
            if ($eOrder) {
                $address = $eOrder->shipping_address ?? '';
            }
        }

        $customerDisplayName = optional($sale->customer_relation)->name ?: ($sale->walkin_name ?: 'Walk-in Customer');
        $hasPendingKot = $sale->items->contains(function ($it) {
            $currentQty = (float) ($it->total_pieces > 0 ? $it->total_pieces : ($it->qty ?: 1));
            return $currentQty > (float) ($it->kot_printed_qty ?? 0);
        });

        return response()->json([
            'success' => true,
            'sale' => [
                'id' => $sale->id,
                'invoice_no' => $sale->invoice_no,
                'order_type' => $sale->order_type ?: 'takeaway',
                'table_no' => $sale->table_no,
                'token_no' => $sale->token_no,
                'customer_id' => $sale->customer_id,
                'customer_name' => $customerDisplayName,
                'walkin_name' => $sale->walkin_name ?: ($sale->customer_id ? optional($sale->customer_relation)->name : 'Walk-in Customer'),
                'order_notes' => $sale->order_notes ?? '',
                'waiter_id' => $sale->waiter_id,
                'waiter_name' => $sale->waiter_name ?? '',
                'service_charge' => (float) ($sale->service_charge ?? 0),
                'is_complementary' => (int) ($sale->is_complementary ?? 0),
                'order_deal_id' => $sale->order_deal_id,
                'deal_discount' => (float) ($sale->deal_discount ?? 0),
                'rider_id' => $sale->rider_id,
                'rider_name' => $sale->rider_name ?? '',
                'rider_phone' => $sale->rider_phone ?? '',
                'customer_phone' => $phone ?: '',
                'delivery_address' => $address ?: '',
                'delivery_charges' => (float) ($sale->delivery_charges ?? 0),
                'delivery_status' => $sale->delivery_status ?? 'pending',
                'total_extradiscount' => (float) ($sale->total_extradiscount ?? 0),
                'total_discount' => (float) ($sale->total_extradiscount ?? 0),
                'total_bill' => (float) $sale->total_bill_amount,
                'has_pending_kot' => $hasPendingKot,
                'items' => $items,
            ],
        ]);
    }

    /**
     * Cancel / Void a running order.
     */
    public function cancelOrder($id, Request $request)
    {
        $sale = Sale::find($id);
        if (!$sale) {
            return response()->json(['success' => false, 'message' => 'Order not found.'], 404);
        }

        if ($sale->sale_status === 'cancelled' || $sale->order_status === 'cancelled') {
            return response()->json([
                'success' => true,
                'message' => 'Order #' . $sale->invoice_no . ' is already cancelled.',
            ]);
        }

        if ($sale->sale_status === 'posted') {
            return response()->json([
                'success' => false,
                'message' => 'Completed/paid bill cancel ya delete nahi ho sakta. Return / Refund option use karein.',
            ], 422);
        }

        $cancelReason = trim((string) $request->input('reason', ''));
        if ($cancelReason === '') {
            return response()->json([
                'success' => false,
                'message' => 'Cancel karne ke liye reason zaroori hai.',
            ], 422);
        }

        DB::beginTransaction();
        try {
            $sale->order_status = 'cancelled';
            $sale->sale_status = 'cancelled';
            if ($sale->order_type === 'delivery') {
                $sale->delivery_status = 'cancelled';
            }
            $sale->order_notes = ($sale->order_notes ? $sale->order_notes . ' | ' : '') . 'Cancelled: ' . ($request->reason ?? 'By cashier');
            $sale->save();

            // Restore restaurant shop stock if this sale had been posted/deducted.
            app(\App\Services\RestaurantStockService::class)->restoreForCancel($sale);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Restaurant order cancel error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to cancel order: ' . $e->getMessage(),
            ], 500);
        }

        // BIDIRECTIONAL SYNC: Cancel linked EcommerceOrder
        try {
            if ($sale->ecommerce_order_id) {
                \App\Models\EcommerceOrder::where('id', $sale->ecommerce_order_id)->update(['order_status' => 'cancelled']);
            }
            \App\Models\EcommerceOrder::where('sale_id', $sale->id)->update(['order_status' => 'cancelled']);
        } catch (\Exception $e) {
            \Log::warning('EcommerceOrder cancel sync error: ' . $e->getMessage());
        }

        if ($sale->rider_id) {
            \App\Models\Rider::syncDutyStatus($sale->rider_id);
        }

        return response()->json([
            'success' => true,
            'message' => 'Order #' . $sale->invoice_no . ' cancelled successfully.',
        ]);
    }

    /**
     * Transfer one item line from an active bill/table to another active bill/table.
     * The item leaves the source bill, joins the destination bill, and both bills are recalculated.
     */
    public function transferItem(Request $request, $id)
    {
        $request->validate([
            'item_id' => 'required|integer',
            'destination_sale_id' => 'required|integer',
        ]);

        $activeBranchId = BranchHelper::getActiveBranchId();
        $destinationId = (int) $request->destination_sale_id;

        if ($destinationId === (int) $id) {
            return response()->json([
                'success' => false,
                'message' => 'Source aur destination bill ek hi nahi ho sakte. Doosra bill/table select karein.',
            ], 422);
        }

        DB::beginTransaction();
        try {
            $source = Sale::where('id', $id)->lockForUpdate()->first();
            $destination = Sale::where('id', $destinationId)->lockForUpdate()->first();
            if (!$source || !$destination) {
                DB::rollBack();

                return response()->json(['success' => false, 'message' => 'Bill not found.'], 404);
            }

            $isActive = function (Sale $s) {
                return $s->sale_status === 'booked'
                    && in_array($s->order_status, ['running', 'served', 'on_delivery'], true);
            };

            if (!$isActive($source)) {
                DB::rollBack();

                return response()->json(['success' => false, 'message' => 'Sirf active bill se item transfer ho sakta hai.'], 422);
            }
            if (!$isActive($destination)) {
                DB::rollBack();

                return response()->json(['success' => false, 'message' => 'Destination bill active nahi hai. Running bill/table select karein.'], 422);
            }
            if ($activeBranchId && ((int) $source->branch_id !== (int) $activeBranchId || (int) $destination->branch_id !== (int) $activeBranchId)) {
                DB::rollBack();

                return response()->json(['success' => false, 'message' => 'Transfer sirf same branch ke bills mein ho sakta hai.'], 422);
            }

            $item = SaleItem::where('sale_id', $source->id)->where('id', $request->item_id)->first();
            if (!$item) {
                DB::rollBack();

                return response()->json(['success' => false, 'message' => 'Item is bill mein nahi mila.'], 404);
            }

            $itemLabel = trim((string) ($item->product_name ?? ''));
            if ($itemLabel === '') {
                $itemLabel = optional($item->product)->item_name ?? 'Item';
            }

            // Move the line to the destination bill. Preserve kot_printed_qty so already-printed
            // items are not sent to the kitchen a second time; unprinted items (0) will still print.
            $item->sale_id = $destination->id;
            $item->save();

            $this->recalculateSaleTotals($destination);

            $sourceRemaining = SaleItem::where('sale_id', $source->id)->count();
            if ($sourceRemaining === 0) {
                // Source bill has no items left: close it so the table becomes free.
                $source->total_bill_amount = 0;
                $source->total_net = 0;
                $source->total_items = 0;
                $source->order_status = 'cancelled';
                $source->sale_status = 'cancelled';
                $source->order_notes = ($source->order_notes ? $source->order_notes . ' | ' : '')
                    . 'All items transferred to bill #' . $destination->invoice_no;
                $source->save();
            } else {
                $this->recalculateSaleTotals($source);
            }

            $source->refresh();
            $destination->refresh();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => $itemLabel . ' bill #' . $source->invoice_no . ' se bill #' . $destination->invoice_no . ' mein transfer ho gaya.',
                'source' => [
                    'id' => $source->id,
                    'invoice_no' => $source->invoice_no,
                    'subtotal' => (float) $source->total_bill_amount,
                    'total_net' => (float) $source->total_net,
                    'cancelled' => $source->sale_status === 'cancelled',
                ],
                'destination' => [
                    'id' => $destination->id,
                    'invoice_no' => $destination->invoice_no,
                    'subtotal' => (float) $destination->total_bill_amount,
                    'total_net' => (float) $destination->total_net,
                ],
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Restaurant item transfer error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Transfer failed: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Recalculate bill header totals (subtotal, net total, items, waiter commission).
     */
    private function recalculateSaleTotals(Sale $sale): void
    {
        $items = SaleItem::where('sale_id', $sale->id)->get();
        $totalBill = (float) $items->sum('total');

        $sale->total_bill_amount = $totalBill;
        $sale->total_items = (float) $items->sum('total_pieces');

        $isComplementary = (int) ($sale->is_complementary ?? 0) === 1;
        if ($isComplementary) {
            $sale->total_net = 0;
        } else {
            $sale->total_net = max(0, $totalBill
                + (float) ($sale->delivery_charges ?? 0)
                + (float) ($sale->service_charge ?? 0)
                - (float) ($sale->total_extradiscount ?? 0));
        }

        if ($sale->waiter_id && !$isComplementary) {
            $waiter = \App\Models\Waiter::find($sale->waiter_id);
            $commissionableAmount = max(0, $totalBill - (float) $sale->total_extradiscount);
            $sale->waiter_commission = $waiter ? round(($commissionableAmount * (float) $waiter->commission_rate) / 100, 2) : 0;
        } else {
            $sale->waiter_commission = 0;
        }

        $sale->save();
    }

    /**
     * Verify admin password to unlock POS discount for the current order.
     */
    public function verifyDiscountPassword(Request $request)
    {
        $password = (string) $request->input('password', '');
        if ($password === '') {
            return response()->json(['success' => false, 'message' => 'Password enter karein.'], 422);
        }

        $matchedUser = $this->findAuthorizedDiscountUser($password);
        if (!$matchedUser) {
            return response()->json(['success' => false, 'message' => 'Ghalat admin password! Discount unlock nahi hua.'], 403);
        }

        // Persist short-lived server-side unlock for SaleController::processSale validation
        session([
            'pos_discount_unlocked_until' => now()->addMinutes(15)->timestamp,
            'pos_discount_approved_by' => $matchedUser->name,
        ]);

        return response()->json([
            'success' => true,
            'approved_by' => $matchedUser->name,
            'message' => 'Discount unlocked by ' . $matchedUser->name,
        ]);
    }

    /**
     * Toggle branch-level POS discount lock (requires admin password).
     */
    public function toggleDiscountLock(Request $request)
    {
        $password = (string) $request->input('password', '');
        if ($password === '') {
            return response()->json(['success' => false, 'message' => 'Admin password enter karein.'], 422);
        }

        $matchedUser = $this->findAuthorizedDiscountUser($password);
        if (!$matchedUser) {
            return response()->json(['success' => false, 'message' => 'Ghalat admin password!'], 403);
        }

        $activeBranchId = BranchHelper::getActiveBranchId();
        $locked = filter_var($request->input('locked', true), FILTER_VALIDATE_BOOLEAN);

        $setting = \App\Models\SystemSetting::updateOrCreate(
            ['key' => 'restaurant_pos_discount_locked', 'branch_id' => $activeBranchId ?: 1],
            [
                'value' => $locked ? '1' : '0',
                'type' => 'boolean',
                'group' => 'restaurant_pos',
                'label' => 'Lock POS Discount (Password Required)',
            ]
        );
        \Illuminate\Support\Facades\Cache::forget('sys_setting_restaurant_pos_discount_locked_branch_' . ($activeBranchId ?: 1));
        \Illuminate\Support\Facades\Cache::forget('sys_setting_restaurant_pos_discount_locked_branch_1');

        return response()->json([
            'success' => true,
            'locked' => $locked,
            'approved_by' => $matchedUser->name,
            'message' => $locked ? 'Discount Lock ON kar diya gaya.' : 'Discount Lock OFF kar diya gaya.',
        ]);
    }

    /**
     * Get Business Day Close summary (sales, returns, and pending/due orders).
     */
    public function dayCloseSummary()
    {
        $branchId = BranchHelper::getActiveBranchId();
        $window = \App\Helpers\BusinessDayHelper::getCurrentWindow($branchId);

        $completedSales = Sale::whereBetween('created_at', [$window['start'], $window['end']])
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->where('sale_status', 'posted')
            ->where(function ($q) {
                $q->whereNull('order_status')->orWhere('order_status', '!=', 'cancelled');
            })
            ->get(['id', 'total_net', 'cash', 'card', 'change']);

        $totalSalesAmount = (float) $completedSales->sum('total_net');
        $totalSalesCount = $completedSales->count();

        $pendingOrders = Sale::whereIn('order_status', ['running', 'served', 'on_delivery'])
            ->where('sale_status', 'booked')
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->get(['id', 'invoice_no', 'table_no', 'order_type', 'total_net', 'created_at']);

        $returnsAmount = 0;
        $returnsCount = 0;
        if (\Illuminate\Support\Facades\Schema::hasTable('sale_returns')) {
            $srQuery = DB::table('sale_returns')
                ->whereIn('status', ['approved', 'posted', 'completed'])
                ->whereBetween('created_at', [$window['start'], $window['end']]);
            if ($branchId && in_array('branch_id', \Illuminate\Support\Facades\Schema::getColumnListing('sale_returns'))) {
                $srQuery->where('branch_id', $branchId);
            }
            $returnsCount = $srQuery->count();
            $returnsAmount = (float) $srQuery->sum('net_amount');
        }

        return response()->json([
            'success' => true,
            'window_label' => $window['start']->format('d M h:i A') . ' → ' . $window['end']->format('d M h:i A'),
            'start_time' => $window['start_time'],
            'close_time' => $window['close_time'],
            'total_sales_count' => $totalSalesCount,
            'total_sales_amount' => round($totalSalesAmount, 2),
            'returns_count' => $returnsCount,
            'returns_amount' => round($returnsAmount, 2),
            'net_day_total' => round(max(0, $totalSalesAmount - $returnsAmount), 2),
            'pending_count' => $pendingOrders->count(),
            'pending_amount' => round((float) $pendingOrders->sum('total_net'), 2),
            'pending_orders' => $pendingOrders->map(fn($p) => [
                'id' => $p->id,
                'invoice_no' => $p->invoice_no,
                'label' => $p->table_no ? ('Table ' . $p->table_no) : ucfirst($p->order_type ?? 'Order'),
                'amount' => (float) $p->total_net,
                'created_at' => \Carbon\Carbon::parse($p->created_at)->format('d M h:i A'),
            ])->values(),
        ]);
    }

    /**
     * Auto-complete all active running orders as Cash (used on Day Close / Till Close).
     *
     * @return array{count: int, amount: float}
     */
    public function autoCompleteRunningOrdersAsCash(?int $branchId = null): array
    {
        $branchId = $branchId ?: BranchHelper::getActiveBranchId();

        $pendingOrders = Sale::whereIn('order_status', ['running', 'served', 'on_delivery'])
            ->where('sale_status', 'booked')
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->get();

        if ($pendingOrders->isEmpty()) {
            return ['count' => 0, 'amount' => 0.0];
        }

        // Resolve default Cash account for this branch
        $cashHeadIds = AccountHead::where('name', 'like', '%cash%')->pluck('id');
        $cashAccount = Account::where('status', 1)
            ->where(function ($q) use ($cashHeadIds) {
                if ($cashHeadIds->isNotEmpty()) {
                    $q->whereIn('head_id', $cashHeadIds);
                }
                $q->orWhere('title', 'like', '%cash%');
            })
            ->when($branchId, function ($q) use ($branchId) {
                $q->where(function ($b) use ($branchId) {
                    $b->where('branch_id', $branchId)->orWhereNull('branch_id');
                });
            })
            ->orderBy('id')
            ->first();

        if (! $cashAccount) {
            $cashAccount = Account::where('status', 1)->orderBy('id')->first();
        }

        $completedCount = 0;
        $completedAmount = 0.0;

        foreach ($pendingOrders as $order) {
            $isComplementary = (int) ($order->is_complementary ?? 0) === 1;
            $payable = $isComplementary
                ? 0.0
                : max(0.0, (float) ($order->total_net ?: ((float) $order->total_bill_amount - (float) ($order->total_extradiscount ?? 0) + (float) ($order->delivery_charges ?? 0) + (float) ($order->service_charge ?? 0))));

            $subReq = new Request([
                'payment_method' => 'cash',
                'account_id'     => $cashAccount?->id,
                'cash_received'  => $payable,
                'discount'       => 0,
            ]);

            $resp = $this->completeAndSettle($subReq, $order->id);
            $payload = method_exists($resp, 'getData') ? $resp->getData(true) : null;
            if (is_array($payload) && ! empty($payload['success'])) {
                $completedCount++;
                $completedAmount += $payable;
            }
        }

        return [
            'count'  => $completedCount,
            'amount' => round($completedAmount, 2),
        ];
    }

    /**
     * POS Day Close endpoint: auto-completes all running orders in Cash.
     */
    public function dayCloseSettle(Request $request)
    {
        $branchId = BranchHelper::getActiveBranchId();
        $result = $this->autoCompleteRunningOrdersAsCash($branchId);

        return response()->json([
            'success'          => true,
            'completed_count'  => $result['count'],
            'completed_amount' => $result['amount'],
            'message'          => $result['count'] > 0
                ? "{$result['count']} running order(s) (Rs. " . number_format($result['amount'], 0) . ") automatically completed in Cash!"
                : 'Koi pending running order nahi tha.',
        ]);
    }

    /**
     * Check entered password against admin/owner users (or fallback to current user if no roles exist).
     */
    protected function findAuthorizedDiscountUser(string $password)
    {
        $users = \App\Models\User::all();
        $adminCandidates = $users->filter(function ($u) {
            if (method_exists($u, 'roles')) {
                try {
                    $roleNames = $u->getRoleNames()->map(fn($r) => strtolower($r))->toArray();
                    foreach ($roleNames as $rn) {
                        if (str_contains($rn, 'admin') || str_contains($rn, 'owner') || str_contains($rn, 'manager')) {
                            return true;
                        }
                    }
                } catch (\Exception $e) {}
            }
            return isset($u->email) && str_contains(strtolower($u->email), 'admin');
        });

        if ($adminCandidates->isEmpty()) {
            $current = auth()->user();
            if ($current && \Illuminate\Support\Facades\Hash::check($password, $current->password)) {
                return $current;
            }
            return null;
        }

        foreach ($adminCandidates as $candidate) {
            if (\Illuminate\Support\Facades\Hash::check($password, $candidate->password)) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * Search and auto-fill customer details by phone number (for delivery orders).
     */
    public function lookupCustomerByPhone(Request $request)
    {
        $phone = trim($request->input('phone', ''));
        if (!$phone) {
            return response()->json(['found' => false]);
        }

        // Clean digits
        $digits = preg_replace('/[^0-9]/', '', $phone);
        if (strlen($digits) < 1 && strlen($phone) < 1) {
            return response()->json(['found' => false]);
        }

        $last7 = strlen($digits) >= 7 ? substr($digits, -7) : null;

        // 1. Search in Customers table
        $customerQuery = Customer::query();
        if (method_exists(Customer::class, 'bootBelongsToBranch')) {
            $customerQuery->withoutGlobalScope(\App\Scopes\BranchScope::class);
        }

        $customer = $customerQuery->where(function ($q) use ($phone, $digits, $last7) {
            $q->where('mobile', $phone)
              ->orWhere('mobile', $digits)
              ->orWhere('mobile_2', $phone)
              ->orWhere('mobile_2', $digits);
            if ($last7) {
                $q->orWhere('mobile', 'like', "%{$last7}%")
                  ->orWhere('mobile_2', 'like', "%{$last7}%");
            }
        })
        ->where('status', '!=', 'inactive')
        ->first();

        if ($customer) {
            // Also check latest delivery sale for this customer for recent address/remarks
            $latestSale = Sale::withoutGlobalScope(\App\Scopes\BranchScope::class)
                ->where('customer_id', $customer->id)
                ->where('order_type', 'delivery')
                ->whereNotNull('delivery_address')
                ->where('delivery_address', '!=', '')
                ->latest('id')
                ->first();

            $custAddress = $customer->address ?: ($latestSale->delivery_address ?? '');

            return response()->json([
                'found' => true,
                'source' => 'customer',
                'customer_id' => $customer->id,
                'name' => $customer->customer_name,
                'phone' => $customer->mobile ?: $phone,
                'address' => $custAddress ?: '',
                'remarks' => $latestSale->order_notes ?? '',
            ]);
        }

        // 2. Fallback: Search past delivery sales history
        $pastSale = Sale::withoutGlobalScope(\App\Scopes\BranchScope::class)
            ->where('order_type', 'delivery')
            ->where(function ($q) use ($phone, $digits, $last7) {
                $q->where('rider_phone', $phone)
                  ->orWhere('rider_phone', $digits);
                if ($last7) {
                    $q->orWhere('rider_phone', 'like', "%{$last7}%");
                }
            })
            ->whereNotNull('delivery_address')
            ->where('delivery_address', '!=', '')
            ->latest('id')
            ->first();

        if ($pastSale) {
            $pastName = trim($pastSale->walkin_name ?: '');
            if (in_array(strtolower($pastName), ['walk-in customer', 'walkin customer', 'delivery customer'])) {
                $pastName = '';
            }

            return response()->json([
                'found' => true,
                'source' => 'past_sale',
                'customer_id' => $pastSale->customer_id,
                'name' => $pastName,
                'phone' => $pastSale->rider_phone ?: $phone,
                'address' => $pastSale->delivery_address ?: '',
                'remarks' => $pastSale->order_notes ?: '',
            ]);
        }

        return response()->json(['found' => false]);
    }

    /**
     * Search completed restaurant bills for the POS Return modal.
     */
    public function searchReturnBills(Request $request)
    {
        $term = trim((string) $request->input('q', ''));
        if ($term === '') {
            return response()->json(['success' => true, 'bills' => []]);
        }

        $billsQuery = Sale::with(['customer_relation', 'items.product'])
            ->whereIn('sale_status', ['posted', 'returned'])
            ->where(function ($q) use ($term) {
                $q->where('invoice_no', 'like', "%{$term}%")
                    ->orWhere('table_no', 'like', "%{$term}%")
                    ->orWhere('token_no', 'like', "%{$term}%")
                    ->orWhere('walkin_name', 'like', "%{$term}%")
                    ->orWhere('rider_name', 'like', "%{$term}%")
                    ->orWhere('rider_phone', 'like', "%{$term}%")
                    ->orWhereHas('customer_relation', function ($cq) use ($term) {
                        $cq->where('customer_name', 'like', "%{$term}%")
                            ->orWhere('mobile', 'like', "%{$term}%");
                    });
            });

        $activeBranchId = BranchHelper::getActiveBranchId();
        if ($activeBranchId) {
            $billsQuery->where('branch_id', $activeBranchId);
        }

        $bills = $billsQuery->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(25)
            ->get()
            ->map(function ($sale) {
                $itemsSummary = $sale->items->map(function ($it) {
                    $qty = (float) ($it->total_pieces > 0 ? $it->total_pieces : ($it->qty > 0 ? $it->qty : 1));
                    $qty = fmod($qty, 1.0) == 0.0 ? (int) $qty : $qty;
                    $name = $it->product_name ?? ($it->product->item_name ?? 'Item');
                    return "{$qty}x {$name}";
                })->implode(', ');

                $customerName = optional($sale->customer_relation)->customer_name
                    ?: ($sale->walkin_name ?: ($sale->rider_name ?: 'Walk-in'));
                $customerPhone = optional($sale->customer_relation)->mobile ?: ($sale->rider_phone ?: '');

                return [
                    'id' => $sale->id,
                    'invoice_no' => $sale->invoice_no ?: ('#' . $sale->id),
                    'date' => $sale->created_at ? $sale->created_at->format('d M Y, h:i A') : '',
                    'order_type' => $sale->order_type ?: 'takeaway',
                    'table_no' => $sale->table_no,
                    'token_no' => $sale->token_no,
                    'customer_name' => $customerName,
                    'customer_phone' => $customerPhone,
                    'total' => (float) ($sale->total_net ?: $sale->total_bill_amount ?: 0),
                    'total_items' => (float) ($sale->total_items ?: $sale->items->count()),
                    'items_summary' => $itemsSummary,
                    'sale_status' => $sale->sale_status,
                ];
            });

        return response()->json([
            'success' => true,
            'bills' => $bills,
        ]);
    }

    /**
     * Return a completed bill with returnable items for the POS Return modal.
     */
    public function returnBillDetails($id)
    {
        $sale = Sale::with(['items.product.brand', 'customer_relation'])->find($id);
        if (! $sale) {
            return response()->json(['success' => false, 'message' => 'Bill not found.'], 404);
        }
        if ($sale->sale_status === 'cancelled' || $sale->order_status === 'cancelled') {
            return response()->json(['success' => false, 'message' => 'Cancelled bills cannot be returned.'], 422);
        }

        $returnController = app(\App\Http\Controllers\SaleReturnController::class);
        $returnController->prepareReturnableSaleItems($sale);

        $items = $sale->items->values()->map(function ($it) {
            $isManual = (bool) ($it->is_manual && ! $it->deal_id);
            $maxReturnable = $isManual ? 0.0 : (float) ($it->max_returnable ?? 0);
            $variantBits = [];
            if (! empty($it->size_val) && $it->size_val !== '-') {
                $variantBits[] = $it->size_val;
            }
            if (! empty($it->color_val) && $it->color_val !== '-') {
                $variantBits[] = $it->color_val;
            }

            $soldQty = (float) ($it->original_qty ?? 0);
            $discountTotal = (float) ($it->discount_amount ?? 0);
            $unitPrice = (float) ($it->price ?? 0);
            if ($soldQty > 0 && $discountTotal > 0) {
                // Refund only the net amount actually charged for the sold quantity.
                $unitPrice = max(0, round((($unitPrice * $soldQty) - $discountTotal) / $soldQty, 2));
            }

            return [
                'name' => $it->item_name ?: 'Item',
                'variant' => implode(' / ', $variantBits),
                'product_id' => $it->is_deal ? null : $it->product_id,
                'deal_id' => $it->is_deal ? ($it->deal_id ?: null) : null,
                'is_deal' => (bool) $it->is_deal,
                'is_manual' => $isManual,
                'color' => $it->color,
                'qty' => $soldQty,
                'returned_qty' => (float) ($it->returned_qty ?? 0),
                'max_returnable' => $maxReturnable,
                'price' => $unitPrice,
                'discount_total' => 0,
            ];
        })->filter(function ($item) {
            // Manual (non-catalogue) lines have no stock/product to return against.
            return ! $item['is_manual'];
        })->values();

        $warehouseId = (int) (optional($sale->items->first())->warehouse_id ?: (auth()->user()->warehouse_id ?? 1));
        if (! \App\Models\Warehouse::withoutBranch()->whereKey($warehouseId)->exists()) {
            $warehouseId = (int) (\App\Models\Warehouse::withoutBranch()->orderBy('id')->value('id') ?: 1);
        }

        $customerName = optional($sale->customer_relation)->customer_name
            ?: ($sale->walkin_name ?: ($sale->rider_name ?: 'Walk-in'));
        $customerPhone = optional($sale->customer_relation)->mobile ?: ($sale->rider_phone ?: '');

        return response()->json([
            'success' => true,
            'sale' => [
                'id' => $sale->id,
                'invoice_no' => $sale->invoice_no ?: ('#' . $sale->id),
                'date' => $sale->created_at ? $sale->created_at->format('d M Y, h:i A') : '',
                'order_type' => $sale->order_type ?: 'takeaway',
                'table_no' => $sale->table_no,
                'token_no' => $sale->token_no,
                'customer_id' => $sale->customer_id,
                'customer_name' => $customerName,
                'customer_phone' => $customerPhone,
                'total' => (float) ($sale->total_net ?: $sale->total_bill_amount ?: 0),
                'warehouse_id' => $warehouseId,
                'return_date' => now()->format('Y-m-d'),
                'sale_status' => $sale->sale_status,
            ],
            'items' => $items,
        ]);
    }
}
