<?php

namespace App\Http\Controllers;

use App\Models\PayOut;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PayOutController extends Controller
{
    public const CATEGORIES = [
        'Petty Cash',
        'Supplier / Market',
        'Staff / Advance',
        'Utilities & Bills',
        'Maintenance & Repair',
        'Owner Withdrawal',
        'Other',
    ];

    public const PAYMENT_METHODS = [
        'Cash',
        'Bank / Online',
        'POS Drawer',
    ];

    public function index(Request $request)
    {
        $query = PayOut::with('creator')->orderByDesc('payout_date')->orderByDesc('id');

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('payout_no', 'like', "%{$search}%")
                    ->orWhere('paid_to', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('payment_method')) {
            $query->where('payment_method', $request->payment_method);
        }

        if ($request->filled('from_date')) {
            $query->whereDate('payout_date', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('payout_date', '<=', $request->to_date);
        }

        $filteredTotal = (clone $query)->sum('amount');
        $payOuts = $query->paginate(20)->withQueryString();

        $todayTotal = PayOut::whereDate('payout_date', Carbon::today())->sum('amount');
        $monthTotal = PayOut::whereYear('payout_date', Carbon::now()->year)
            ->whereMonth('payout_date', Carbon::now()->month)
            ->sum('amount');
        $totalCount = PayOut::count();

        $lastId = (int) (PayOut::withoutGlobalScopes()->max('id') ?? 0);
        $nextPayoutNo = 'PO-' . str_pad($lastId + 1, 4, '0', STR_PAD_LEFT);

        return view('admin_panel.finance.pay_outs.index', [
            'payOuts' => $payOuts,
            'todayTotal' => $todayTotal,
            'monthTotal' => $monthTotal,
            'filteredTotal' => $filteredTotal,
            'totalCount' => $totalCount,
            'nextPayoutNo' => $nextPayoutNo,
            'categories' => self::CATEGORIES,
            'paymentMethods' => self::PAYMENT_METHODS,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'payout_no' => 'nullable|string|max:50',
            'payout_date' => 'required|date',
            'category' => 'required|string|max:100',
            'paid_to' => 'required|string|max:150',
            'payment_method' => 'required|string|max:50',
            'amount' => 'required|numeric|min:0.01',
            'description' => 'nullable|string|max:1000',
        ]);

        if (empty($validated['payout_no'])) {
            $lastId = (int) (PayOut::withoutGlobalScopes()->max('id') ?? 0);
            $validated['payout_no'] = 'PO-' . str_pad($lastId + 1, 4, '0', STR_PAD_LEFT);
        }

        $validated['created_by'] = auth()->id();

        PayOut::create($validated);

        return redirect()->route('pay_outs.index')->with('success', 'Pay Out recorded successfully.');
    }

    public function update(Request $request, $id)
    {
        $payOut = PayOut::findOrFail($id);

        $validated = $request->validate([
            'payout_no' => 'required|string|max:50',
            'payout_date' => 'required|date',
            'category' => 'required|string|max:100',
            'paid_to' => 'required|string|max:150',
            'payment_method' => 'required|string|max:50',
            'amount' => 'required|numeric|min:0.01',
            'description' => 'nullable|string|max:1000',
        ]);

        $payOut->update($validated);

        return redirect()->route('pay_outs.index')->with('success', 'Pay Out updated successfully.');
    }

    public function destroy($id)
    {
        $payOut = PayOut::findOrFail($id);
        $payOut->delete();

        return redirect()->route('pay_outs.index')->with('success', 'Pay Out deleted successfully.');
    }

    public function print($id)
    {
        $payOut = PayOut::with('creator')->findOrFail($id);

        return view('admin_panel.finance.pay_outs.print', compact('payOut'));
    }
}
