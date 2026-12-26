<?php

namespace App\Http\Controllers;

use App\Helpers\BranchHelper;
use App\Models\Branch;
use App\Models\Rider;
use App\Models\Sale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DeliveryOrderController extends Controller
{
    /**
     * Display listing of delivery orders.
     */
    public function index(Request $request)
    {
        $activeBranchId = BranchHelper::getActiveBranchId();
        $activeBranch = BranchHelper::getActiveBranch();
        $branches = Branch::where('status', 1)->get();

        $query = Sale::where('order_type', 'delivery')
            ->with(['items.product', 'rider', 'customer_relation']);

        if ($activeBranchId) {
            $query->where('branch_id', $activeBranchId);
        } elseif ($request->filled('branch_id') && $request->branch_id !== 'all') {
            $query->where('branch_id', $request->branch_id);
        }

        // Status tab filter
        $currentStatus = $request->get('status', 'all');
        if ($currentStatus === 'cancelled') {
            $query->where(function ($q) {
                $q->where('delivery_status', 'cancelled')
                  ->orWhere('sale_status', 'cancelled')
                  ->orWhere('order_status', 'cancelled');
            });
        } elseif ($currentStatus === 'pending') {
            $query->whereNotIn('sale_status', ['cancelled'])
                  ->where(function ($q) {
                      $q->whereNull('order_status')->orWhere('order_status', '!=', 'cancelled');
                  })
                  ->where(function ($q) {
                      $q->where('delivery_status', 'pending')->orWhereNull('delivery_status');
                  });
        } elseif (in_array($currentStatus, ['dispatched', 'delivered'])) {
            $query->whereNotIn('sale_status', ['cancelled'])
                  ->where(function ($q) {
                      $q->whereNull('order_status')->orWhere('order_status', '!=', 'cancelled');
                  })
                  ->where('delivery_status', $currentStatus);
        }

        // Search filter (Invoice, Customer name, Phone, Address, Rider)
        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function($q) use ($s) {
                $q->where('invoice_no', 'LIKE', "%{$s}%")
                  ->orWhere('walkin_name', 'LIKE', "%{$s}%")
                  ->orWhere('rider_name', 'LIKE', "%{$s}%")
                  ->orWhere('delivery_address', 'LIKE', "%{$s}%")
                  ->orWhere('rider_phone', 'LIKE', "%{$s}%");
            });
        }

        $orders = $query->orderBy('created_at', 'desc')->paginate(25)->appends($request->query());

        // Fetch active riders for this branch
        $riders = Rider::where('is_active', true)
            ->when($activeBranchId, function($q) use ($activeBranchId) {
                $q->where('branch_id', $activeBranchId);
            })
            ->orderBy('name')
            ->get();

        // Metrics
        $baseQuery = Sale::where('order_type', 'delivery')
            ->when($activeBranchId, function($q) use ($activeBranchId) {
                $q->where('branch_id', $activeBranchId);
            });

        $pendingCount = (clone $baseQuery)
            ->whereNotIn('sale_status', ['cancelled'])
            ->where(function ($q) {
                $q->whereNull('order_status')->orWhere('order_status', '!=', 'cancelled');
            })
            ->where(function ($q) {
                $q->where('delivery_status', 'pending')->orWhereNull('delivery_status');
            })
            ->count();
        $dispatchedCount = (clone $baseQuery)
            ->where('delivery_status', 'dispatched')
            ->whereNotIn('sale_status', ['cancelled'])
            ->where(function ($q) {
                $q->whereNull('order_status')->orWhere('order_status', '!=', 'cancelled');
            })
            ->count();
        $deliveredTodayCount = (clone $baseQuery)
            ->where('delivery_status', 'delivered')
            ->whereNotIn('sale_status', ['cancelled'])
            ->whereDate(DB::raw('COALESCE(delivered_at, updated_at)'), today())
            ->count();
        $deliveredTodayRevenue = (float) (clone $baseQuery)
            ->where('delivery_status', 'delivered')
            ->whereNotIn('sale_status', ['cancelled'])
            ->whereDate(DB::raw('COALESCE(delivered_at, updated_at)'), today())
            ->sum(DB::raw('COALESCE(total_net, total_bill_amount)'));

        return view('admin_panel.restaurant.deliveries.index', compact(
            'orders',
            'riders',
            'activeBranch',
            'activeBranchId',
            'branches',
            'currentStatus',
            'pendingCount',
            'dispatchedCount',
            'deliveredTodayCount',
            'deliveredTodayRevenue'
        ));
    }

    /**
     * Assign a rider and dispatch order.
     */
    public function assignRider(Request $request, $orderId)
    {
        $request->validate([
            'rider_id' => 'required|exists:riders,id',
        ]);

        $order = Sale::findOrFail($orderId);

        if ($order->sale_status === 'cancelled' || $order->order_status === 'cancelled' || $order->delivery_status === 'cancelled') {
            $msg = "Order #{$order->invoice_no} is cancelled and cannot be dispatched.";
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['status' => 'error', 'message' => $msg], 422);
            }
            return redirect()->back()->with('error', $msg);
        }

        if ($order->delivery_status === 'delivered') {
            $msg = "Order #{$order->invoice_no} is already delivered.";
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['status' => 'error', 'message' => $msg], 422);
            }
            return redirect()->back()->with('error', $msg);
        }

        $rider = Rider::findOrFail($request->rider_id);
        $previousRiderId = $order->rider_id;

        $order->rider_id        = $rider->id;
        $order->rider_name      = $rider->name;
        if (empty($order->rider_phone)) {
            $order->rider_phone = $rider->phone;
        }
        $order->delivery_status = 'dispatched';
        $order->order_status    = 'on_delivery';
        $order->dispatched_at   = $order->dispatched_at ?: now();
        $order->save();

        // Update new rider duty status & release previous rider if reassigned
        $rider->duty_status = 'on_delivery';
        $rider->save();

        if ($previousRiderId && (int) $previousRiderId !== (int) $rider->id) {
            Rider::syncDutyStatus($previousRiderId);
        }

        // Sync linked EcommerceOrder if present
        try {
            $ecomOrder = $order->ecommerce_order_id
                ? \App\Models\EcommerceOrder::find($order->ecommerce_order_id)
                : \App\Models\EcommerceOrder::where('sale_id', $order->id)->first();
            if ($ecomOrder) {
                $ecomOrder->rider_id    = $rider->id;
                $ecomOrder->rider_name  = $rider->name;
                $ecomOrder->rider_phone = $rider->phone;
                $ecomOrder->order_status = 'shipped';
                $ecomOrder->save();
            }
        } catch (\Exception $e) {
            \Log::warning('EcommerceOrder assignRider sync error: ' . $e->getMessage());
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => "Order #{$order->invoice_no} assigned to {$rider->name} and dispatched.",
                'reload'  => true,
            ]);
        }

        return redirect()->back()->with('success', "Order #{$order->invoice_no} assigned to {$rider->name}.");
    }

    /**
     * Mark an order as Delivered.
     * If the sale is still booked (unposted), settle & post it via RestaurantController::completeAndSettle
     * so stock deduction, customer ledger, receipt voucher, and EcommerceOrder sync all run atomically.
     */
    public function markDelivered(Request $request, $orderId)
    {
        $order = Sale::findOrFail($orderId);

        if ($order->delivery_status === 'cancelled' || $order->sale_status === 'cancelled') {
            $msg = "Order #{$order->invoice_no} is cancelled and cannot be marked as delivered.";
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['status' => 'error', 'message' => $msg], 422);
            }
            return redirect()->back()->with('error', $msg);
        }

        if ($order->sale_status !== 'posted') {
            $branchId = $order->branch_id ?: BranchHelper::getActiveBranchId();
            $accountId = $request->input('account_id');
            if (!$accountId) {
                $cashHeadIds = \App\Models\AccountHead::where('name', 'like', '%cash%')->pluck('id');
                $cashAccount = \App\Models\Account::where('status', 1)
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

                if (!$cashAccount) {
                    $cashAccount = \App\Models\Account::where('status', 1)->orderBy('id')->first();
                }
                $accountId = $cashAccount?->id;
            }

            $isComplementary = (int) ($order->is_complementary ?? 0) === 1;
            $payable = $isComplementary
                ? 0.0
                : max(0.0, (float) ($order->total_net ?: ((float) $order->total_bill_amount - (float) ($order->total_extradiscount ?? 0) + (float) ($order->delivery_charges ?? 0) + (float) ($order->service_charge ?? 0))));

            $settleRequest = new Request([
                'payment_method' => $request->input('payment_method', 'cash'),
                'account_id'     => $accountId,
                'cash_received'  => $request->filled('cash_received') ? (float) $request->input('cash_received') : $payable,
                'discount'       => 0,
            ]);

            $resp = app(\App\Http\Controllers\RestaurantController::class)->completeAndSettle($settleRequest, $order->id);
            $payload = method_exists($resp, 'getData') ? $resp->getData(true) : null;

            if (!is_array($payload) || empty($payload['success'])) {
                $errMsg = (is_array($payload) && !empty($payload['message']))
                    ? $payload['message']
                    : "Failed to complete & settle order #{$order->invoice_no}.";
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['status' => 'error', 'message' => $errMsg], 500);
                }
                return redirect()->back()->with('error', $errMsg);
            }

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'status'  => 'success',
                    'message' => "Order #{$order->invoice_no} marked as Delivered & settled.",
                    'reload'  => true,
                ]);
            }

            return redirect()->back()->with('success', "Order #{$order->invoice_no} marked as Delivered & settled.");
        }

        // Sale is already posted — just mark delivery fields, sync EcommerceOrder, and release rider
        $order->delivery_status    = 'delivered';
        $order->delivered_at       = $order->delivered_at ?: now();
        $order->order_status       = 'completed';
        $order->rider_cash_settled = 1;
        $order->save();

        try {
            $ecomOrder = $order->ecommerce_order_id
                ? \App\Models\EcommerceOrder::find($order->ecommerce_order_id)
                : \App\Models\EcommerceOrder::where('sale_id', $order->id)->first();
            if ($ecomOrder) {
                $ecomOrder->order_status = 'delivered';
                $ecomOrder->save();
            }
        } catch (\Exception $e) {
            \Log::warning('EcommerceOrder markDelivered sync error: ' . $e->getMessage());
        }

        // Check if rider has any more active deliveries
        if ($order->rider_id) {
            Rider::syncDutyStatus($order->rider_id);
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => "Order #{$order->invoice_no} marked as Delivered.",
                'reload'  => true,
            ]);
        }

        return redirect()->back()->with('success', "Order #{$order->invoice_no} marked as Delivered.");
    }

    /**
     * Cancel / Return delivery order.
     */
    public function cancelDelivery(Request $request, $orderId)
    {
        $order = Sale::findOrFail($orderId);

        if ($order->delivery_status === 'cancelled' || $order->order_status === 'cancelled' || $order->sale_status === 'cancelled') {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'status'  => 'success',
                    'message' => "Order #{$order->invoice_no} delivery is already cancelled.",
                    'reload'  => true,
                ]);
            }

            return redirect()->back()->with('success', "Order #{$order->invoice_no} delivery is already cancelled.");
        }

        DB::beginTransaction();
        try {
            $wasPosted = ($order->sale_status === 'posted');

            if ($wasPosted) {
                // Reverse stock, vouchers, journal entries, and customer ledger atomically
                app(\App\Http\Controllers\SaleController::class)->rollbackPostedSale($order);
            } else {
                // Safety net: restore restaurant shop stock if somehow deducted
                app(\App\Services\RestaurantStockService::class)->restoreForCancel($order);
            }

            $order->delivery_status = 'cancelled';
            $order->order_status    = 'cancelled';
            $order->sale_status     = 'cancelled';
            if ($request->filled('reason')) {
                $order->order_notes = ($order->order_notes ? $order->order_notes . ' | ' : '') . 'Cancelled: ' . $request->reason;
            }
            $order->save();

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Delivery cancel error: ' . $e->getMessage());

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Failed to cancel delivery: ' . $e->getMessage(),
                ], 500);
            }

            return redirect()->back()->with('error', 'Failed to cancel delivery: ' . $e->getMessage());
        }

        // Bidirectional sync: cancel linked EcommerceOrder if present
        try {
            if ($order->ecommerce_order_id) {
                \App\Models\EcommerceOrder::where('id', $order->ecommerce_order_id)->update(['order_status' => 'cancelled']);
            }
            \App\Models\EcommerceOrder::where('sale_id', $order->id)->update(['order_status' => 'cancelled']);
        } catch (\Exception $e) {
            \Log::warning('EcommerceOrder cancelDelivery sync error: ' . $e->getMessage());
        }

        // Update rider if needed
        if ($order->rider_id) {
            Rider::syncDutyStatus($order->rider_id);
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => "Order #{$order->invoice_no} delivery cancelled.",
                'reload'  => true,
            ]);
        }

        return redirect()->back()->with('success', "Order #{$order->invoice_no} delivery cancelled.");
    }

    /**
     * Print Delivery Order Receipt (Standard Sales Bill with customer & delivery details).
     */
    public function deliverySlip($id)
    {
        return redirect()->route('sales.receipt', $id);
    }
}
