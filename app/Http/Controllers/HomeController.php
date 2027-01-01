<?php

namespace App\Http\Controllers;

use App\Models\Stock;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    public function index()
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();
        if ($user && method_exists($user, 'hasRole') && $user->hasRole('Rider')) {
            return redirect()->route('rider.portal');
        }
        $usertype = $user->usertype;
        $userId = Auth::id();

        // Check Dashboard permission: if user lacks dashboard.view and home.view
        if (!$user->can('dashboard.view') && !$user->can('home.view')) {
            if ($user->can('restaurant.pos.view')) {
                return redirect()->route('restaurant.pos');
            } elseif ($user->can('sales.create')) {
                return redirect()->route('pos.index');
            } elseif ($user->can('sales.view') || $user->can('sales.view_own')) {
                return redirect()->route('sale.index');
            } elseif ($user->can('restaurant.pos.running_orders')) {
                return redirect()->route('restaurant.running_orders');
            } elseif ($user->can('restaurant.tables.view')) {
                return redirect()->route('restaurant.tables.index');
            } elseif ($user->can('restaurant.deliveries.view')) {
                return redirect()->route('restaurant.deliveries.index');
            } elseif ($user->can('restaurant.riders.view')) {
                return redirect()->route('restaurant.riders.index');
            } elseif ($user->can('products.view')) {
                return redirect()->route('product');
            } elseif ($user->can('purchases.view')) {
                return redirect()->route('Purchase.home');
            } elseif ($user->can('customers.view')) {
                return redirect()->route('customers.index');
            } elseif ($user->can('expense.voucher.view')) {
                return redirect()->route('all_expense_vochers');
            } else {
                abort(403, 'Unauthorized access to dashboard.');
            }
        }

        if ($usertype == 'user') {
            return view('user_panel.dashboard', compact('userId'));
        } elseif ($usertype == 'admin') {
            $branchId = \App\Helpers\BranchHelper::getActiveBranchId();
            $isRestaurantBranch = \App\Helpers\BranchHelper::isRestaurantBranch();

            // Restaurant dashboard follows the configured business day (e.g. 12:00 PM -> 04:00 AM)
            // instead of resetting at calendar midnight.
            $businessDayWindow = $isRestaurantBranch
                ? \App\Helpers\BusinessDayHelper::getCurrentWindow($branchId)
                : [
                    'start' => Carbon::today()->startOfDay(),
                    'end' => Carbon::today()->endOfDay(),
                    'start_time' => '00:00',
                    'close_time' => '23:59',
                    'business_date' => Carbon::today()->toDateString(),
                ];
            $businessDayStart = $businessDayWindow['start'];
            $businessDayEnd = $businessDayWindow['end'];
            $businessDayStartDb = $businessDayStart->format('Y-m-d H:i:s');
            $businessDayEndDb = $businessDayEnd->format('Y-m-d H:i:s');
            $businessDayDateFrom = $businessDayStart->toDateString();
            $businessDayDateTo = $businessDayEnd->toDateString();

            // Counts
            $categoryCount = Auth::user()->can('categories.view') ? DB::table('categories')->when($branchId, fn($q) => $q->where('branch_id', $branchId))->count() : 0;
            $subcategoryCount = Auth::user()->can('subcategories.view') ? DB::table('subcategories')->count() : 0;
            $productCount = Auth::user()->can('products.view') ? DB::table('products')->when($branchId, fn($q) => $q->where('branch_id', $branchId))->count() : 0;
            $customerscount = (!$isRestaurantBranch && Auth::user()->can('customers.view')) ? DB::table('customers')->when($branchId, fn($q) => $q->where('branch_id', $branchId))->count() : 0;

            // Stats
            $totalPurchases = 0;
            $totalPurchaseReturns = 0;
            if (!$isRestaurantBranch) {
                $totalPurchases = Auth::user()->can('purchases.view') ? DB::table('purchases')->when($branchId, fn($q) => $q->where('branch_id', $branchId))->sum('net_amount') : 0;
                $totalPurchaseReturns = Auth::user()->can('purchase.returns.view') ? DB::table('purchase_returns')->when($branchId, fn($q) => $q->where('branch_id', $branchId))->sum('net_amount') : 0;
            }
            
            $canAllSales = Auth::user()->can('sales.view');
            $canOwnSales = Auth::user()->can('sales.view_own');
            $totalSales = 0;
            if ($canAllSales) {
                $totalSales = DB::table('sales')->when($branchId, fn($q) => $q->where('branch_id', $branchId))->sum('total_net');
            } elseif ($canOwnSales) {
                $totalSales = DB::table('sales')->where('user_id', $userId)->when($branchId, fn($q) => $q->where('branch_id', $branchId))->sum('total_net');
            }

            $totalSalesReturns = Auth::user()->can('sales.returns.view') ? DB::table('sale_returns')->when($branchId, fn($q) => $q->where('branch_id', $branchId))->sum('net_amount') : 0;

            // Financial Summary (Accounting Based)
            $financialSummary = [];
            if (!$isRestaurantBranch && (Auth::user()->can('purchases.view') || $canAllSales || $canOwnSales)) {
                try {
                    $balanceService = app(\App\Services\BalanceService::class);
                    $fromDate = request('from_date', now()->startOfMonth()->format('Y-m-d'));
                    $toDate = request('to_date', now()->endOfMonth()->format('Y-m-d'));
                    $financialSummary = $balanceService->getFinancialSummary($fromDate, $toDate);
                } catch (\Exception $e) {
                     \Log::error("Dashboard Financial Summary Error: " . $e->getMessage());
                }
            }

            // ===== SALES REPORT CHARTS =====
            $salesChartStats = ['daily' => ['series' => [], 'categories' => []]];
            if ($canAllSales || $canOwnSales) {
                // DAILY (last 7 days) - one grouped query instead of 7
                $dailyLabels = collect(range(6, 0))->map(fn($i) => \Carbon\Carbon::today()->subDays($i)->format('Y-m-d'));
                $dailyTotals = DB::table('sales')
                    ->whereBetween('created_at', [
                        \Carbon\Carbon::today()->subDays(6)->startOfDay(),
                        \Carbon\Carbon::today()->endOfDay(),
                    ])
                    ->when($branchId, fn($sq) => $sq->where('branch_id', $branchId))
                    ->when(!$canAllSales, fn($sq) => $sq->where('user_id', $userId))
                    ->selectRaw('DATE(created_at) as sale_date, COALESCE(SUM(total_net), 0) as total')
                    ->groupBy('sale_date')
                    ->pluck('total', 'sale_date');
                $dailyData = $dailyLabels->map(fn($date) => (float) ($dailyTotals[$date] ?? 0));

                // WEEKLY (This + Last 2 weeks)
                $weeklyLabels = ['This Week', 'Last Week', '2 Weeks Ago'];
                $weeklyData = collect([0, 1, 2])->map(function ($i) use ($canAllSales, $userId, $branchId) {
                    $start = \Carbon\Carbon::now()->startOfWeek()->subWeeks($i);
                    $end = $start->copy()->endOfWeek();
                    $q = DB::table('sales')->whereBetween('created_at', [$start, $end])->when($branchId, fn($sq) => $sq->where('branch_id', $branchId));
                    if (!$canAllSales) {
                        $q->where('user_id', $userId);
                    }
                    return $q->sum('total_net');
                })->reverse()->values();

                // MONTHLY (Jan → Current month)
                $months = range(1, \Carbon\Carbon::now()->month);
                $monthLabels = collect($months)->map(fn($m) => \Carbon\Carbon::create()->month($m)->format('F'));
                // one grouped query instead of one query per month
                $monthlyTotals = DB::table('sales')
                    ->whereYear('created_at', \Carbon\Carbon::now()->year)
                    ->when($branchId, fn($sq) => $sq->where('branch_id', $branchId))
                    ->when(!$canAllSales, fn($sq) => $sq->where('user_id', $userId))
                    ->selectRaw('MONTH(created_at) as sale_month, COALESCE(SUM(total_net), 0) as total')
                    ->groupBy('sale_month')
                    ->pluck('total', 'sale_month');
                $monthlyData = collect($months)->map(fn($month) => (float) ($monthlyTotals[$month] ?? 0));

                $salesChartStats = [
                    'daily' => [
                        'categories' => $dailyLabels,
                        'series' => [['name' => 'Sales', 'data' => $dailyData]]
                    ],
                    'weekly' => [
                        'categories' => $weeklyLabels,
                        'series' => [['name' => 'Sales', 'data' => $weeklyData]]
                    ],
                    'monthly' => [
                        'categories' => $monthLabels,
                        'series' => [['name' => 'Sales', 'data' => $monthlyData]]
                    ]
                ];
            }

            // ===== PURCHASE CHARTS =====
            $purchaseChartStats = ['daily' => ['series' => [], 'categories' => []], 'weekly' => ['series' => [], 'categories' => []], 'monthly' => ['series' => [], 'categories' => []]];
            if (!$isRestaurantBranch && Auth::user()->can('purchases.view')) {
                // DAILY
                $purchaseDailyLabels = collect(range(6, 0))->map(fn($i) => Carbon::today()->subDays($i)->format('Y-m-d'));
                $purchaseDailyTotals = DB::table('purchases')
                    ->whereBetween('created_at', [
                        Carbon::today()->subDays(6)->startOfDay(),
                        Carbon::today()->endOfDay(),
                    ])
                    ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                    ->selectRaw('DATE(created_at) as purchase_date, COALESCE(SUM(net_amount), 0) as total')
                    ->groupBy('purchase_date')
                    ->pluck('total', 'purchase_date');
                $purchaseDailySeries = [[
                    'name' => 'Purchases',
                    'data' => $purchaseDailyLabels->map(fn($date) => (float) ($purchaseDailyTotals[$date] ?? 0))
                ]];

                // WEEKLY
                $purchaseWeeklyLabels = ['This Week', 'Last Week', '2 Weeks Ago'];
                $purchaseWeeklySeries = [[
                    'name' => 'Purchases',
                    'data' => collect([0, 1, 2])->map(function ($i) use ($branchId) {
                        $start = Carbon::now()->startOfWeek()->subWeeks($i);
                        $end = $start->copy()->endOfWeek();
                        return DB::table('purchases')
                            ->whereBetween('created_at', [$start, $end])
                            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                            ->sum('net_amount');
                    })->reverse()->values()
                ]];

                // MONTHLY
                $months = range(1, Carbon::now()->month);
                $purchaseMonthLabels = collect($months)->map(fn($m) => Carbon::create()->month($m)->format('F'));
                $purchaseMonthlyTotals = DB::table('purchases')
                    ->whereYear('created_at', Carbon::now()->year)
                    ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                    ->selectRaw('MONTH(created_at) as purchase_month, COALESCE(SUM(net_amount), 0) as total')
                    ->groupBy('purchase_month')
                    ->pluck('total', 'purchase_month');
                $purchaseMonthlySeries = [[
                    'name' => 'Purchases',
                    'data' => collect($months)->map(fn($month) => (float) ($purchaseMonthlyTotals[$month] ?? 0))
                ]];

                $purchaseChartStats = [
                    'daily' => [
                        'categories' => $purchaseDailyLabels,
                        'series' => $purchaseDailySeries
                    ],
                    'weekly' => [
                        'categories' => $purchaseWeeklyLabels,
                        'series' => $purchaseWeeklySeries
                    ],
                    'monthly' => [
                        'categories' => $purchaseMonthLabels,
                        'series' => $purchaseMonthlySeries
                    ]
                ];
            }

            // ===== PAYMENT IN / OUT STATS =====
            $todayStart = $businessDayDateFrom;
            $todayEnd = $businessDayDateTo;

            // 1. Payment IN (Today)
            $v2ReceiptsMonth = DB::table('voucher_masters')->where('voucher_type', 'receipt')->whereBetween('date', [$todayStart, $todayEnd])->when($branchId, fn($q) => $q->where('branch_id', $branchId))->sum('total_amount');
            $v1ReceiptsMonth = DB::table('receipts_vouchers')->whereBetween('receipt_date', [$todayStart, $todayEnd])->when($branchId, fn($q) => $q->where('branch_id', $branchId))->sum('total_amount');
            $custPaymentsMonth = DB::table('customer_payments')->whereBetween('payment_date', [$todayStart, $todayEnd])->when($branchId, fn($q) => $q->where('branch_id', $branchId))->sum('amount');
            $paymentInMonth = $v2ReceiptsMonth + $v1ReceiptsMonth + $custPaymentsMonth;

            // 2. Payment IN (Overall)
            $v2ReceiptsAll = DB::table('voucher_masters')->where('voucher_type', 'receipt')->when($branchId, fn($q) => $q->where('branch_id', $branchId))->sum('total_amount');
            $v1ReceiptsAll = DB::table('receipts_vouchers')->when($branchId, fn($q) => $q->where('branch_id', $branchId))->sum('total_amount');
            $custPaymentsAll = DB::table('customer_payments')->when($branchId, fn($q) => $q->where('branch_id', $branchId))->sum('amount');
            $paymentInOverall = $v2ReceiptsAll + $v1ReceiptsAll + $custPaymentsAll;

            // 3. Payment OUT (Today)
            $v2PaymentsMonth = DB::table('voucher_masters')->whereIn('voucher_type', ['payment', 'expense'])->whereBetween('date', [$todayStart, $todayEnd])->when($branchId, fn($q) => $q->where('branch_id', $branchId))->sum('total_amount');
            $v1PaymentsMonth = DB::table('payment_vouchers')->whereBetween('receipt_date', [$todayStart, $todayEnd])->when($branchId, fn($q) => $q->where('branch_id', $branchId))->sum('total_amount');
            $v1ExpensesMonth = DB::table('expense_vouchers')->whereBetween('entry_date', [$todayStart, $todayEnd])->when($branchId, fn($q) => $q->where('branch_id', $branchId))->sum('total_amount');
            $vendorPaymentsMonth = DB::table('vendor_payments')->whereBetween('payment_date', [$todayStart, $todayEnd])->when($branchId, fn($q) => $q->where('branch_id', $branchId))->sum('amount');
            $paymentOutMonth = $v2PaymentsMonth + $v1PaymentsMonth + $v1ExpensesMonth + $vendorPaymentsMonth;

            // 4. Payment OUT (Overall)
            $v2PaymentsAll = DB::table('voucher_masters')->whereIn('voucher_type', ['payment', 'expense'])->when($branchId, fn($q) => $q->where('branch_id', $branchId))->sum('total_amount');
            $v1PaymentsAll = DB::table('payment_vouchers')->when($branchId, fn($q) => $q->where('branch_id', $branchId))->sum('total_amount');
            $v1ExpensesAll = DB::table('expense_vouchers')->when($branchId, fn($q) => $q->where('branch_id', $branchId))->sum('total_amount');
            $vendorPaymentsAll = DB::table('vendor_payments')->when($branchId, fn($q) => $q->where('branch_id', $branchId))->sum('amount');
            $paymentOutOverall = $v2PaymentsAll + $v1PaymentsAll + $v1ExpensesAll + $vendorPaymentsAll;

            // ===== TOP 10 PRODUCTS & CUSTOMERS (Needs Sales Permission) =====
            $topProducts = collect();
            $topCustomers = collect();

            if (Auth::user()->can('sales.view')) {
                $topProducts = DB::table('sale_items')
                    ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
                    ->when($branchId, fn($q) => $q->where('sales.branch_id', $branchId))
                    ->select('sale_items.product_name', DB::raw('SUM(sale_items.qty) as total_qty'), DB::raw('SUM(sale_items.total) as total_revenue'))
                    ->groupBy('sale_items.product_name')
                    ->orderByDesc('total_qty')
                    ->limit(10)
                    ->get();

                $topCustomers = DB::table('sales')
                    ->join('customers', 'sales.customer_id', '=', 'customers.id')
                    ->when($branchId, fn($q) => $q->where('sales.branch_id', $branchId))
                    ->select('customers.customer_name', DB::raw('COUNT(sales.id) as total_orders'), DB::raw('SUM(sales.total_net) as total_sales'))
                    ->groupBy('customers.id', 'customers.customer_name')
                    ->orderByDesc('total_sales')
                    ->limit(10)
                    ->get();
            }

            $cashAndBankAccounts = \App\Models\Account::whereHas('head', function ($query) {
                $query->whereIn('name', ['Cash', 'Bank']);
            })->where('status', 1)->get();

            $totalCashAndBankBalance = $cashAndBankAccounts->sum('current_balance');

            // ===== LOW STOCK PRODUCTS =====
            $lowStockProducts = collect();
            if ($isRestaurantBranch && Auth::user()->can('products.view')) {
                // Restaurant uses shop_stocks: alert when stock is below product alert_quantity.
                $lowStockProducts = DB::table('shop_stocks')
                    ->join('products', 'products.id', '=', 'shop_stocks.product_id')
                    ->leftJoin('product_variants', 'product_variants.id', '=', 'shop_stocks.variant_id')
                    ->where('shop_stocks.branch_id', $branchId)
                    ->where('products.is_active', 1)
                    ->whereNotNull('products.alert_quantity')
                    ->whereRaw('shop_stocks.quantity < products.alert_quantity')
                    ->select(
                        'products.item_name',
                        'product_variants.name as variant_name',
                        'shop_stocks.quantity',
                        'products.alert_quantity'
                    )
                    ->orderBy('shop_stocks.quantity')
                    ->limit(15)
                    ->get();
            } elseif (!$isRestaurantBranch && Auth::user()->can('products.view')) {
                $lowStockProducts = \App\Models\Product::withSum('warehouseStocks', 'total_pieces')
                    ->whereNotNull('alert_carton_quantity')
                    ->where('is_active', 1)
                    ->get()
                    ->filter(function ($p) {
                        $stock = (float) ($p->warehouse_stocks_sum_total_pieces ?? 0);
                        $ppb = $p->pieces_per_box > 0 ? $p->pieces_per_box : 1;
                        $cartons = floor($stock / $ppb);
                        $p->current_cartons = $cartons;
                        return $cartons < $p->alert_carton_quantity;
                    })
                    ->sortBy(function ($p) {
                        return $p->current_cartons - $p->alert_carton_quantity; // most critical (most negative) first
                    })
                    ->take(15)
                    ->values();
            }

            $startOfMonth = \Carbon\Carbon::now()->startOfMonth()->format('Y-m-d 00:00:00');
            $endOfMonth   = \Carbon\Carbon::now()->endOfMonth()->format('Y-m-d 23:59:59');

            $salesThisMonth = DB::table('sales')
                ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                ->whereNotIn('sale_status', ['cancelled', 'returned'])
                ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                ->sum('total_net');

            $purchasesThisMonth = !$isRestaurantBranch ? DB::table('purchases')
                ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                ->sum('net_amount') : 0;

            $salesToday = DB::table('sales')
                ->whereBetween('created_at', [$businessDayStartDb, $businessDayEndDb])
                ->whereNotIn('sale_status', ['cancelled', 'returned'])
                ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                ->sum('total_net');

            $purchasesToday = !$isRestaurantBranch ? DB::table('purchases')
                ->whereBetween('created_at', [$businessDayStartDb, $businessDayEndDb])
                ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                ->sum('net_amount') : 0;

            $totalCostThisMonth = 0;
            $totalRevenueThisMonth = 0;
            $profitThisMonth = 0;
            $totalReceivables = 0;
            $totalPayables = 0;
            $totalStockValue = 0;

            if (!$isRestaurantBranch) {
                // Calculate real profit for current month (matching Profit & Loss Report)
                $saleItemsThisMonth = DB::table('sale_items')
                    ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
                    ->leftJoin('products', 'products.id', '=', 'sale_items.product_id')
                    ->whereBetween('sales.created_at', [$startOfMonth, $endOfMonth])
                    ->where('sales.sale_status', '!=', 'cancelled')
                    ->when($branchId, fn($q) => $q->where('sales.branch_id', $branchId))
                    ->select(
                        'sale_items.price',
                        'sale_items.color',
                        'sale_items.total_pieces',
                        'sale_items.total',
                        'sale_items.is_manual',
                        'sale_items.purchase_price as manual_purchase_price',
                        'sales.total_extradiscount',
                        'sales.total_bill_amount',
                        'products.size_mode',
                        'products.pieces_per_m2',
                        'products.purchase_price_per_m2',
                        'products.purchase_price_per_piece'
                    )->get();

                foreach ($saleItemsThisMonth as $si) {
                    $qty = (float)($si->total_pieces ?? 1);
                    
                    if ($si->is_manual) {
                        $purchPrice = (float) $si->manual_purchase_price;
                    } else {
                        $purchPrice = 0;
                        if (!empty($si->color)) {
                            $decoded = base64_decode($si->color, true);
                            $json = $decoded ? json_decode($decoded, true) : json_decode($si->color, true);
                            if (is_array($json)) {
                                $purchPrice = (float)($json['purch_price'] ?? 0);
                            }
                        }

                        if ($purchPrice <= 0) {
                            if ($si->size_mode === 'by_size') {
                                $m2PerPiece = (float) ($si->pieces_per_m2 ?? 0);
                                $purchPerM2 = (float) ($si->purchase_price_per_m2 ?? 0);
                                $purchPrice = $m2PerPiece * $purchPerM2;
                            } else {
                                $purchPrice = (float) ($si->purchase_price_per_piece ?? 0);
                            }
                        }
                    }

                    $itemNet = (float) $si->total;
                    if ($si->total_bill_amount > 0 && $si->total_extradiscount > 0) {
                        $proportion = $itemNet / (float) $si->total_bill_amount;
                        $itemNet -= ($si->total_extradiscount * $proportion);
                    }

                    $totalRevenueThisMonth += $itemNet;
                    $totalCostThisMonth    += $purchPrice * $qty;
                }

                // Accurately deduct any returned items in current month
                $saleReturnsThisMonth = DB::table('sale_return_items')
                    ->join('sale_returns', 'sale_returns.id', '=', 'sale_return_items.sale_return_id')
                    ->leftJoin('products', 'products.id', '=', 'sale_return_items.product_id')
                    ->whereBetween('sale_returns.created_at', [$startOfMonth, $endOfMonth])
                    ->when($branchId, fn($q) => $q->where('sale_returns.branch_id', $branchId))
                    ->select(
                        'sale_return_items.qty',
                        'sale_return_items.line_total',
                        'sale_return_items.color',
                        'sale_return_items.is_manual',
                        'sale_return_items.purchase_price as manual_purchase_price',
                        'products.size_mode',
                        'products.pieces_per_m2',
                        'products.purchase_price_per_m2',
                        'products.purchase_price_per_piece'
                    )->get();

                foreach ($saleReturnsThisMonth as $sr) {
                    $qty = (float)($sr->qty ?? 1);
                    
                    if ($sr->is_manual) {
                        $purchPrice = (float) $sr->manual_purchase_price;
                    } else {
                        $purchPrice = 0;
                        if (!empty($sr->color)) {
                            $decoded = base64_decode($sr->color, true);
                            $json = $decoded ? json_decode($decoded, true) : json_decode($sr->color, true);
                            if (is_array($json)) {
                                $purchPrice = (float)($json['purch_price'] ?? 0);
                            }
                        }

                        if ($purchPrice <= 0) {
                            if ($sr->size_mode === 'by_size') {
                                $m2PerPiece = (float) ($sr->pieces_per_m2 ?? 0);
                                $purchPerM2 = (float) ($sr->purchase_price_per_m2 ?? 0);
                                $purchPrice = $m2PerPiece * $purchPerM2;
                            } else {
                                $purchPrice = (float) ($sr->purchase_price_per_piece ?? 0);
                            }
                        }
                    }

                    $totalRevenueThisMonth -= (float) $sr->line_total;
                    $totalCostThisMonth    -= $purchPrice * $qty;
                }
                $profitThisMonth = $totalRevenueThisMonth - $totalCostThisMonth;

                // Accurate Accounting Receivables & Payables in Single SQL Queries (Instant Execution)
                $totalReceivables = DB::table('journal_entries')
                    ->where('party_type', \App\Models\Customer::class)
                    ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                    ->selectRaw('COALESCE(SUM(debit) - SUM(credit), 0) as total')
                    ->value('total') ?? 0;

                $apId = app(\App\Services\BalanceService::class)->getAccountsPayableId();
                $totalPayables = DB::table('journal_entries')
                    ->where('party_type', \App\Models\Vendor::class)
                    ->where('account_id', $apId)
                    ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                    ->selectRaw('COALESCE(SUM(credit) - SUM(debit), 0) as total')
                    ->value('total') ?? 0;

                // Total Stock Valuation in Single SQL Query
                $totalStockValue = DB::table('warehouse_stocks')
                    ->join('products', 'products.id', '=', 'warehouse_stocks.product_id')
                    ->when($branchId, fn($q) => $q->where('products.branch_id', $branchId))
                    ->selectRaw('COALESCE(SUM(warehouse_stocks.total_pieces * (CASE WHEN products.size_mode = "by_size" THEN COALESCE(products.pieces_per_m2, 0) * COALESCE(products.purchase_price_per_m2, 0) ELSE COALESCE(products.purchase_price_per_piece, 0) END)), 0) as total')
                    ->value('total') ?? 0;
            }

            if ($isRestaurantBranch) {
                // Restaurant stock value from shop_stocks. Variant purchase price wins over product price.
                $totalStockValue = DB::table('shop_stocks')
                    ->join('products', 'products.id', '=', 'shop_stocks.product_id')
                    ->leftJoin('product_variants', 'product_variants.id', '=', 'shop_stocks.variant_id')
                    ->where('shop_stocks.branch_id', $branchId)
                    ->selectRaw('COALESCE(SUM(GREATEST(shop_stocks.quantity, 0) * (CASE WHEN COALESCE(product_variants.purchase_price, 0) > 0 THEN product_variants.purchase_price ELSE COALESCE(products.purchase_price_per_piece, 0) END)), 0) as total')
                    ->value('total') ?? 0;
            }

            // Restaurant Specific Stats
            $restaurantStats = [];
            if ($isRestaurantBranch) {
                // 1. Overall Today & Month Counts & Sales
                $todayOrdersCount = DB::table('sales')
                    ->whereBetween('created_at', [$businessDayStartDb, $businessDayEndDb])
                    ->whereNotIn('sale_status', ['cancelled'])
                    ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                    ->count();

                // Group by order_type for today in single query
                $todayOrderTypeStats = DB::table('sales')
                    ->whereBetween('created_at', [$businessDayStartDb, $businessDayEndDb])
                    ->whereNotIn('sale_status', ['cancelled'])
                    ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                    ->select('order_type', DB::raw('COUNT(*) as orders_count'), DB::raw('COALESCE(SUM(total_net), 0) as total_sales'))
                    ->groupBy('order_type')
                    ->get()
                    ->keyBy('order_type');

                $dineInOrdersCount = (int) ($todayOrderTypeStats['dine_in']->orders_count ?? 0);
                $dineInSales       = (float) ($todayOrderTypeStats['dine_in']->total_sales ?? 0);

                $takeawayOrdersCount = (int) ($todayOrderTypeStats['takeaway']->orders_count ?? 0);
                $takeawaySales       = (float) ($todayOrderTypeStats['takeaway']->total_sales ?? 0);

                $deliveryOrdersCount = (int) ($todayOrderTypeStats['delivery']->orders_count ?? 0);
                $deliverySales       = (float) ($todayOrderTypeStats['delivery']->total_sales ?? 0);

                // Month Order Type Stats (in single query)
                $monthOrderTypeStats = DB::table('sales')
                    ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                    ->whereNotIn('sale_status', ['cancelled'])
                    ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                    ->select('order_type', DB::raw('COUNT(*) as orders_count'), DB::raw('COALESCE(SUM(total_net), 0) as total_sales'))
                    ->groupBy('order_type')
                    ->get()
                    ->keyBy('order_type');

                $dineInMonthSales   = (float) ($monthOrderTypeStats['dine_in']->total_sales ?? 0);
                $takeawayMonthSales = (float) ($monthOrderTypeStats['takeaway']->total_sales ?? 0);
                $deliveryMonthSales = (float) ($monthOrderTypeStats['delivery']->total_sales ?? 0);

                // 2. Delivery Pipeline Stats
                $deliveryPendingCount = DB::table('sales')
                    ->whereBetween('created_at', [$businessDayStartDb, $businessDayEndDb])
                    ->where('order_type', 'delivery')
                    ->whereNotIn('sale_status', ['cancelled'])
                    ->where(function($q) {
                        $q->whereNull('delivery_status')->orWhereIn('delivery_status', ['pending', 'preparing']);
                    })
                    ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                    ->count();

                $deliveryOutCount = DB::table('sales')
                    ->whereBetween('created_at', [$businessDayStartDb, $businessDayEndDb])
                    ->where('order_type', 'delivery')
                    ->whereNotIn('sale_status', ['cancelled'])
                    ->whereIn('delivery_status', ['assigned', 'out_for_delivery'])
                    ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                    ->count();

                $deliveryDeliveredCount = DB::table('sales')
                    ->whereBetween('created_at', [$businessDayStartDb, $businessDayEndDb])
                    ->where('order_type', 'delivery')
                    ->whereNotIn('sale_status', ['cancelled'])
                    ->where('delivery_status', 'delivered')
                    ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                    ->count();

                // Unsettled Rider Cash Today (net of returned change)
                $riderUnsettledCash = (float) (DB::table('sales')
                    ->whereBetween('created_at', [$businessDayStartDb, $businessDayEndDb])
                    ->where('order_type', 'delivery')
                    ->whereNotIn('sale_status', ['cancelled'])
                    ->where(function($q) {
                        $q->whereNull('rider_cash_settled')->orWhere('rider_cash_settled', 0);
                    })
                    ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                    ->selectRaw('COALESCE(SUM(GREATEST(0, COALESCE(cash, 0) - COALESCE(`change`, 0))), 0) as net_cash')
                    ->value('net_cash') ?? 0);

                // 3. Riders Stats (single query + cached table check)
                $hasRiders = \Illuminate\Support\Facades\Cache::remember('schema_has_table_riders', 86400, fn () => \Illuminate\Support\Facades\Schema::hasTable('riders'));
                $riderStatsRow = $hasRiders
                    ? DB::table('riders')
                        ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                        ->selectRaw('COUNT(*) as total_count, COALESCE(SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END), 0) as active_count')
                        ->first()
                    : null;
                $totalRiders = (int) ($riderStatsRow->total_count ?? 0);
                $activeRiders = (int) ($riderStatsRow->active_count ?? 0);

                // 4. Tables Stats (single query + cached table check)
                $hasRestaurantTables = \Illuminate\Support\Facades\Cache::remember('schema_has_table_restaurant_tables', 86400, fn () => \Illuminate\Support\Facades\Schema::hasTable('restaurant_tables'));
                $tableStatsRow = $hasRestaurantTables
                    ? DB::table('restaurant_tables')
                        ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                        ->selectRaw("COUNT(*) as total_count, COALESCE(SUM(CASE WHEN status = 'occupied' THEN 1 ELSE 0 END), 0) as occupied_count")
                        ->first()
                    : null;
                $totalTables = (int) ($tableStatsRow->total_count ?? 0);
                $occupiedFromStatus = (int) ($tableStatsRow->occupied_count ?? 0);
                $occupiedFromSales = (int) DB::table('sales')
                    ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                    ->where('order_type', 'dine_in')
                    ->where('sale_status', 'booked')
                    ->whereIn('order_status', ['running', 'served'])
                    ->whereNotNull('table_no')
                    ->where('table_no', '!=', '')
                    ->distinct('table_no')
                    ->count('table_no');
                $occupiedTables = max($occupiedFromStatus, $occupiedFromSales);
                if ($totalTables > 0) {
                    $occupiedTables = min($totalTables, $occupiedTables);
                }

                $availableTables = max(0, $totalTables - $occupiedTables);
                $tableOccupancyRate = $totalTables > 0 ? round(($occupiedTables / $totalTables) * 100) : 0;

                // 5. Website Online Orders Stats
                $onlineOrdersPending = 0;
                $onlineOrdersToday = 0;
                $onlineSalesToday = 0;
                $hasEcommerceOrders = \Illuminate\Support\Facades\Cache::remember('schema_has_table_ecommerce_orders', 86400, fn () => \Illuminate\Support\Facades\Schema::hasTable('ecommerce_orders'));
                if ($hasEcommerceOrders) {
                    $onlineRow = DB::table('ecommerce_orders')
                        ->selectRaw(
                            "COALESCE(SUM(CASE WHEN order_status = 'pending' THEN 1 ELSE 0 END), 0) as pending_count, " .
                            "COALESCE(SUM(CASE WHEN created_at BETWEEN ? AND ? AND order_status != 'cancelled' THEN 1 ELSE 0 END), 0) as today_count, " .
                            "COALESCE(SUM(CASE WHEN created_at BETWEEN ? AND ? AND order_status != 'cancelled' THEN total ELSE 0 END), 0) as today_sales",
                            [$businessDayStartDb, $businessDayEndDb, $businessDayStartDb, $businessDayEndDb]
                        )
                        ->first();
                    $onlineOrdersPending = (int) ($onlineRow->pending_count ?? 0);
                    $onlineOrdersToday = (int) ($onlineRow->today_count ?? 0);
                    $onlineSalesToday = (float) ($onlineRow->today_sales ?? 0);
                }

                // 6. Cash & Card Breakdown Today (net of returned change)
                $todayPaymentStats = DB::table('sales')
                    ->whereBetween('created_at', [$businessDayStartDb, $businessDayEndDb])
                    ->whereNotIn('sale_status', ['cancelled'])
                    ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                    ->select(
                        DB::raw('COALESCE(SUM(GREATEST(0, COALESCE(cash, 0) - COALESCE(`change`, 0))), 0) as total_cash'),
                        DB::raw('COALESCE(SUM(card), 0) as total_card'),
                        DB::raw('COALESCE(SUM(delivery_charges), 0) as total_delivery_charges')
                    )
                    ->first();

                $cashSalesToday = (float) ($todayPaymentStats->total_cash ?? 0);
                $cardSalesToday = (float) ($todayPaymentStats->total_card ?? 0);
                $deliveryChargesToday = (float) ($todayPaymentStats->total_delivery_charges ?? 0);

                // 7. Recent Live Restaurant Orders (Detailed)
                $recentRestaurantSales = DB::table('sales')
                    ->whereNotIn('sale_status', ['cancelled'])
                    ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                    ->latest()
                    ->limit(8)
                    ->get();

                $restaurantStats = [
                    'todayOrdersCount'       => $todayOrdersCount,
                    'dineInOrdersCount'      => $dineInOrdersCount,
                    'dineInSales'            => $dineInSales,
                    'dineInMonthSales'       => $dineInMonthSales,
                    'takeawayOrdersCount'    => $takeawayOrdersCount,
                    'takeawaySales'          => $takeawaySales,
                    'takeawayMonthSales'     => $takeawayMonthSales,
                    'deliveryOrdersCount'    => $deliveryOrdersCount,
                    'deliverySales'          => $deliverySales,
                    'deliveryMonthSales'     => $deliveryMonthSales,
                    'deliveryPendingCount'   => $deliveryPendingCount,
                    'deliveryOutCount'       => $deliveryOutCount,
                    'deliveryDeliveredCount' => $deliveryDeliveredCount,
                    'riderUnsettledCash'     => $riderUnsettledCash,
                    'totalRiders'            => $totalRiders,
                    'activeRiders'           => $activeRiders,
                    'totalTables'            => $totalTables,
                    'occupiedTables'         => $occupiedTables,
                    'availableTables'        => $availableTables,
                    'tableOccupancyRate'     => $tableOccupancyRate,
                    'onlineOrdersPending'    => $onlineOrdersPending,
                    'onlineOrdersToday'      => $onlineOrdersToday,
                    'onlineSalesToday'       => $onlineSalesToday,
                    'cashSalesToday'         => $cashSalesToday,
                    'cardSalesToday'         => $cardSalesToday,
                    'deliveryChargesToday'   => $deliveryChargesToday,
                    'recentRestaurantSales'  => $recentRestaurantSales,
                ];
            }

            $vendorCount = !$isRestaurantBranch ? DB::table('vendors')->when($branchId, fn($q) => $q->where('branch_id', $branchId))->count() : 0;
            $employeeCount = !$isRestaurantBranch ? (\Illuminate\Support\Facades\Cache::remember('schema_has_table_hr_employees', 86400, fn () => \Illuminate\Support\Facades\Schema::hasTable('hr_employees')) ? DB::table('hr_employees')->count() : DB::table('users')->when($branchId, fn($q) => $q->where('branch_id', $branchId))->count()) : 0;

            // Sales by Category (Current Month)
            $salesByCategory = DB::table('sale_items')
                ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
                ->join('products', 'products.id', '=', 'sale_items.product_id')
                ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
                ->whereBetween('sales.created_at', [$startOfMonth, $endOfMonth])
                ->where('sales.sale_status', '!=', 'cancelled')
                ->when($branchId, fn($q) => $q->where('sales.branch_id', $branchId))
                ->select(DB::raw('COALESCE(categories.name, "General") as category_name'), DB::raw('SUM(sale_items.total) as total_amount'))
                ->groupBy('category_name')
                ->orderByDesc('total_amount')
                ->limit(5)
                ->get();

            // Expenses Today (respects restaurant business day)
            $expensesTodayV1 = DB::table('expense_vouchers')->whereBetween('entry_date', [$businessDayDateFrom, $businessDayDateTo])->when($branchId, fn($q) => $q->where('branch_id', $branchId))->sum('total_amount');
            $expensesTodayV2 = DB::table('voucher_masters')->where('voucher_type', 'expense')->whereBetween('date', [$businessDayDateFrom, $businessDayDateTo])->when($branchId, fn($q) => $q->where('branch_id', $branchId))->sum('total_amount');
            $expensesToday = $expensesTodayV1 + $expensesTodayV2;

            // Expenses This Month
            $expensesThisMonthV1 = DB::table('expense_vouchers')->whereBetween('entry_date', [substr($startOfMonth, 0, 10), substr($endOfMonth, 0, 10)])->when($branchId, fn($q) => $q->where('branch_id', $branchId))->sum('total_amount');
            $expensesThisMonthV2 = DB::table('voucher_masters')->where('voucher_type', 'expense')->whereBetween('date', [$startOfMonth, $endOfMonth])->when($branchId, fn($q) => $q->where('branch_id', $branchId))->sum('total_amount');
            $expensesThisMonth = $expensesThisMonthV1 + $expensesThisMonthV2;

            $grossProfitThisMonth = $profitThisMonth;
            $netProfitThisMonth = $grossProfitThisMonth - $expensesThisMonth;

            // Expense Breakdown by type (column name is 'type', not 'expense_type')
            $expenseBreakdown = DB::table('expense_vouchers')
                ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                ->select('type as name', DB::raw('SUM(total_amount) as total'))
                ->groupBy('type')
                ->orderByDesc('total')
                ->limit(5)
                ->get();

            // Recent Activities Feed
            if ($isRestaurantBranch) {
                $recentActivities = DB::table('sales')
                    ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                    ->latest()
                    ->limit(8)
                    ->get()
                    ->map(function($s) {
                        $orderType = strtolower($s->order_type ?? 'counter');
                        $icon = 'fa-receipt text-primary';
                        $bg = '#eff6ff';
                        $subtitle = $s->walkin_name ?: 'Walk-in Customer';

                        if ($orderType === 'dine_in') {
                            $type = 'Dine-In';
                            $icon = 'fa-chair text-warning';
                            $bg = '#fffbeb';
                            $subtitle = !empty($s->table_no) ? 'Table ' . $s->table_no : ($s->walkin_name ?: 'Dine-In Customer');
                        } elseif ($orderType === 'delivery') {
                            $type = 'Delivery';
                            $icon = 'fa-motorcycle text-purple';
                            $bg = '#f5f3ff';
                            $subtitle = !empty($s->rider_name) ? 'Rider: ' . $s->rider_name : (!empty($s->delivery_address) ? $s->delivery_address : 'Home Delivery');
                        } elseif ($orderType === 'takeaway') {
                            $type = 'Takeaway';
                            $icon = 'fa-bag-shopping text-info';
                            $bg = '#ecfeff';
                            $subtitle = !empty($s->token_no) ? 'Token #' . $s->token_no : ($s->walkin_name ?: 'Takeaway Pickup');
                        } elseif ($s->ecommerce_order_id) {
                            $type = 'Website Order';
                            $icon = 'fa-globe text-success';
                            $bg = '#ecfdf5';
                            $subtitle = 'Online Website Order';
                        } else {
                            $type = ucfirst($orderType);
                        }

                        return [
                            'icon' => $icon,
                            'bg' => $bg,
                            'title' => 'Invoice #' . $s->invoice_no . ' (' . $type . ')',
                            'subtitle' => $subtitle,
                            'amount' => 'Rs ' . number_format($s->total_net, 0),
                            'time' => \Carbon\Carbon::parse($s->created_at)->diffForHumans()
                        ];
                    });
            } else {
                $recentSales = DB::table('sales')->when($branchId, fn($q) => $q->where('branch_id', $branchId))->latest()->limit(3)->get()->map(function($s) {
                    return [
                        'icon' => 'fa-receipt text-success',
                        'bg' => '#ecfdf5',
                        'title' => 'New Sale Invoice #' . $s->invoice_no,
                        'subtitle' => 'Sale Transaction',
                        'amount' => 'Rs ' . number_format($s->total_net, 0),
                        'time' => \Carbon\Carbon::parse($s->created_at)->diffForHumans()
                    ];
                });

                $recentPurchases = DB::table('purchases')->when($branchId, fn($q) => $q->where('branch_id', $branchId))->latest()->limit(2)->get()->map(function($p) {
                    return [
                        'icon' => 'fa-cart-shopping text-primary',
                        'bg' => '#eef2ff',
                        'title' => 'Purchase Bill #' . $p->invoice_no,
                        'subtitle' => 'Procurement',
                        'amount' => 'Rs ' . number_format($p->net_amount, 0),
                        'time' => \Carbon\Carbon::parse($p->created_at)->diffForHumans()
                    ];
                });

                $recentActivities = $recentSales->concat($recentPurchases)->values();
            }

            // Return / Refund & Cancelled audit stats for owner dashboard
            $returnRefundStats = [
                'today_return_count' => 0,
                'today_return_amount' => 0,
                'today_refund_count' => 0,
                'today_refund_amount' => 0,
                'today_cancelled_count' => 0,
                'month_total_amount' => 0,
                'recent' => collect(),
            ];
            try {
                if (\Illuminate\Support\Facades\Schema::hasTable('sale_returns')) {
                    $srCols = \Illuminate\Support\Facades\Schema::getColumnListing('sale_returns');
                    $hasReasonCol = in_array('return_reason', $srCols);
                    $hasBranchCol = in_array('branch_id', $srCols);

                    $todaySr = DB::table('sale_returns')
                        ->when($hasBranchCol && $branchId, fn($q) => $q->where('branch_id', $branchId))
                        ->whereBetween('created_at', [$businessDayStartDb, $businessDayEndDb])
                        ->get();

                    foreach ($todaySr as $sr) {
                        $reason = $hasReasonCol ? strtolower((string) ($sr->return_reason ?? '')) : '';
                        $amt = (float) ($sr->net_amount ?? 0);
                        if (str_contains($reason, 'refund')) {
                            $returnRefundStats['today_refund_count']++;
                            $returnRefundStats['today_refund_amount'] += $amt;
                        } else {
                            $returnRefundStats['today_return_count']++;
                            $returnRefundStats['today_return_amount'] += $amt;
                        }
                    }

                    $returnRefundStats['month_total_amount'] = (float) DB::table('sale_returns')
                        ->when($hasBranchCol && $branchId, fn($q) => $q->where('branch_id', $branchId))
                        ->whereMonth('created_at', now()->month)
                        ->whereYear('created_at', now()->year)
                        ->sum('net_amount');

                    $returnRefundStats['recent'] = DB::table('sale_returns')
                        ->when($hasBranchCol && $branchId, fn($q) => $q->where('branch_id', $branchId))
                        ->latest('id')
                        ->limit(5)
                        ->get()
                        ->map(function ($sr) use ($hasReasonCol) {
                            $reason = $hasReasonCol ? (string) ($sr->return_reason ?? '') : '';
                            $isRefund = str_contains(strtolower($reason), 'refund');
                            return [
                                'id' => $sr->id,
                                'return_no' => $sr->return_invoice ?? ('RET-' . $sr->id),
                                'type' => $isRefund ? 'Refund' : 'Return',
                                'reason' => $reason ?: '—',
                                'amount' => (float) ($sr->net_amount ?? 0),
                                'time' => \Carbon\Carbon::parse($sr->created_at)->diffForHumans(),
                            ];
                        });
                }

                $returnRefundStats['today_cancelled_count'] = (int) DB::table('sales')
                    ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                    ->whereBetween('updated_at', [$businessDayStartDb, $businessDayEndDb])
                    ->where(function ($q) {
                        $q->where('sale_status', 'cancelled')->orWhere('order_status', 'cancelled');
                    })
                    ->count();
            } catch (\Exception $e) {
                \Log::warning('Dashboard return/refund stats error: ' . $e->getMessage());
            }

            return view('admin_panel.dashboard', compact(
                'isRestaurantBranch',
                'businessDayWindow',
                'restaurantStats',
                'returnRefundStats',
                'categoryCount',
                'subcategoryCount',
                'productCount',
                'customerscount',
                'vendorCount',
                'employeeCount',
                'totalPurchases',
                'totalPurchaseReturns',
                'totalSales',
                'totalSalesReturns',
                'salesChartStats',
                'purchaseChartStats',
                'financialSummary',
                'paymentInMonth',
                'paymentInOverall',
                'paymentOutMonth',
                'paymentOutOverall',
                'topProducts',
                'topCustomers',
                'cashAndBankAccounts',
                'totalCashAndBankBalance',
                'lowStockProducts',
                'salesThisMonth',
                'purchasesThisMonth',
                'salesToday',
                'purchasesToday',
                'profitThisMonth',
                'totalRevenueThisMonth',
                'totalCostThisMonth',
                'totalReceivables',
                'totalPayables',
                'expensesToday',
                'expensesThisMonth',
                'grossProfitThisMonth',
                'netProfitThisMonth',
                'totalStockValue',
                'salesByCategory',
                'expenseBreakdown',
                'recentActivities'
            ));
        } else {
            return redirect()->back()->with('error', 'Unauthorized access');
        }
    }
}
