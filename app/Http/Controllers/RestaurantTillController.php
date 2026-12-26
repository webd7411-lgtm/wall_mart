<?php

namespace App\Http\Controllers;

use App\Helpers\BranchHelper;
use App\Models\DayClosing;
use App\Models\DrawerTransaction;
use Illuminate\Http\Request;

class RestaurantTillController extends Controller
{
    private function activeShift(int $branchId)
    {
        return DayClosing::where('branch_id', $branchId)->where('status', 'open')->latest('id')->first();
    }

    private function shiftTotals(int $branchId, DayClosing $shift): array
    {
        $windowStart = $shift->opened_at;
        $windowEnd = $shift->closed_at ?? now();
        $hasVoucherMasters = \Illuminate\Support\Facades\Schema::hasTable('voucher_masters');

        $cashSales = (float) \App\Models\Sale::withoutBranch()
            ->where('branch_id', $branchId)
            ->where('sale_status', 'posted')
            ->where(function ($q) {
                $q->whereNull('order_status')->orWhere('order_status', '!=', 'cancelled');
            })
            ->where(function ($q) {
                $q->whereNull('is_complementary')->orWhere('is_complementary', 0);
            })
            ->where(function ($q) use ($windowStart, $windowEnd, $hasVoucherMasters) {
                // Sales created & posted during this shift
                $q->whereBetween('created_at', [$windowStart, $windowEnd])
                    // Or running orders booked earlier that were actually settled/delivered during this shift
                    ->orWhere(function ($prev) use ($windowStart, $windowEnd, $hasVoucherMasters) {
                        $prev->where('created_at', '<', $windowStart)
                            ->whereBetween('updated_at', [$windowStart, $windowEnd])
                            ->where(function ($settled) use ($windowStart, $windowEnd, $hasVoucherMasters) {
                                $settled->whereBetween('delivered_at', [$windowStart, $windowEnd]);
                                if ($hasVoucherMasters) {
                                    $settled->orWhereExists(function ($vm) use ($windowStart, $windowEnd) {
                                        $vm->select(\Illuminate\Support\Facades\DB::raw(1))
                                            ->from('voucher_masters')
                                            ->where('voucher_masters.voucher_type', \App\Models\VoucherMaster::TYPE_RECEIPT)
                                            ->where('voucher_masters.status', \App\Models\VoucherMaster::STATUS_POSTED)
                                            ->whereBetween('voucher_masters.created_at', [$windowStart, $windowEnd])
                                            ->whereRaw("voucher_masters.remarks LIKE CONCAT('%#', sales.invoice_no, '%')");
                                    });
                                }
                            });
                    });
            })
            ->selectRaw('COALESCE(SUM(GREATEST(0, COALESCE(cash, 0) - COALESCE(`change`, 0))), 0) as net_cash')
            ->value('net_cash');

        $cashPayouts = (float) \Illuminate\Support\Facades\DB::table('pay_outs')
            ->where('branch_id', $branchId)
            ->whereBetween('created_at', [$windowStart, $windowEnd])
            ->whereRaw("LOWER(COALESCE(payment_method, 'cash')) IN ('cash', 'pos drawer', '')")
            ->sum('amount');

        $cashRefunds = (float) \Illuminate\Support\Facades\DB::table('sale_returns')
            ->where('branch_id', $branchId)
            ->whereIn('status', ['approved', 'posted', 'completed'])
            ->whereBetween('created_at', [$windowStart, $windowEnd])
            ->sum('paid');

        $manualIn = (float) DrawerTransaction::where('day_closing_id', $shift->id)->where('type', 'in')->sum('amount');
        $manualOut = (float) DrawerTransaction::where('day_closing_id', $shift->id)->where('type', 'out')->sum('amount');
        $cashOutflows = $cashPayouts + $cashRefunds;
        $expected = (float) $shift->opening_balance + $cashSales + $manualIn - $manualOut - $cashOutflows;

        return compact('cashSales', 'cashPayouts', 'cashRefunds', 'cashOutflows', 'manualIn', 'manualOut', 'expected');
    }

    public function index()
    {
        $branchId = BranchHelper::getActiveBranchId();
        $activeShift = $this->activeShift($branchId);
        $closings = DayClosing::where('branch_id', $branchId)->latest('id')->limit(30)->get();
        $drawerLogs = $activeShift
            ? DrawerTransaction::where('branch_id', $branchId)->where('day_closing_id', $activeShift->id)->latest('id')->get()
            : collect();
        $totals = $activeShift ? $this->shiftTotals($branchId, $activeShift) : [
            'cashSales' => 0, 'cashPayouts' => 0, 'cashRefunds' => 0,
            'cashOutflows' => 0, 'manualIn' => 0, 'manualOut' => 0, 'expected' => 0,
        ];
        $cashSales = $totals['cashSales'];

        return view('admin_panel.restaurant.till.index', compact('activeShift', 'closings', 'drawerLogs', 'cashSales', 'totals'));
    }

    public function openTill(Request $request)
    {
        $branchId = BranchHelper::getActiveBranchId();
        $data = $request->validate(['opening_balance' => 'required|numeric|min:0']);
        if ($this->activeShift($branchId)) {
            return back()->with('error', 'A till/shift is already open for this shop.');
        }
        DayClosing::create([
            'branch_id' => $branchId,
            'opening_balance' => $data['opening_balance'],
            'opened_at' => now(),
            'status' => 'open',
        ]);
        return back()->with('success', 'Till opened with cash float.');
    }

    public function storeTransaction(Request $request)
    {
        $branchId = BranchHelper::getActiveBranchId();
        $shift = $this->activeShift($branchId);
        if (! $shift) {
            return back()->with('error', 'Open the till first.');
        }
        $data = $request->validate([
            'type' => 'required|in:in,out',
            'category' => 'required|string|max:255',
            'amount' => 'required|numeric|gt:0',
            'description' => 'nullable|string',
        ]);
        DrawerTransaction::create([
            'day_closing_id' => $shift->id,
            'branch_id' => $branchId,
            'type' => $data['type'],
            'category' => $data['category'],
            'amount' => $data['amount'],
            'description' => $data['description'] ?? null,
            'status' => 'settled',
        ]);
        return back()->with('success', 'Cash float / drawer entry saved.');
    }

    public function closeTill(Request $request)
    {
        $branchId = BranchHelper::getActiveBranchId();
        $shift = $this->activeShift($branchId);
        if (! $shift) {
            return back()->with('error', 'No open till found.');
        }
        $data = $request->validate(['actual_balance' => 'required|numeric|min:0']);

        // Auto-complete any remaining running orders as Cash before closing the day/till
        $autoSettled = app(\App\Http\Controllers\RestaurantController::class)->autoCompleteRunningOrdersAsCash($branchId);

        $totals = $this->shiftTotals($branchId, $shift);
        $expected = $totals['expected'];
        $shift->update([
            'inflow_amount' => $totals['cashSales'],
            'outflow_amount' => $totals['cashOutflows'],
            'expected_balance' => $expected,
            'actual_balance' => $data['actual_balance'],
            'difference' => $data['actual_balance'] - $expected,
            'closed_at' => now(),
            'status' => 'closed',
        ]);

        $msg = 'Till closed successfully.';
        if (($autoSettled['count'] ?? 0) > 0) {
            $msg .= " {$autoSettled['count']} running order(s) auto-completed in Cash (Rs. " . number_format($autoSettled['amount'], 0) . ").";
        }

        return back()->with('success', $msg);
    }
}
