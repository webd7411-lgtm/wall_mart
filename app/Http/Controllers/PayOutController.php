<?php

namespace App\Http\Controllers;

use App\Helpers\BranchHelper;
use App\Models\Account;
use App\Models\AccountHead;
use App\Models\PayOut;
use App\Services\JournalEntryService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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

    /**
     * Resolve Cash or Bank account matching payment_method for double-entry posting.
     */
    private function resolvePaymentAccount(string $paymentMethod, ?int $branchId = null): ?Account
    {
        $isBank = str_contains(strtolower($paymentMethod), 'bank') || str_contains(strtolower($paymentMethod), 'online');
        $keyword = $isBank ? 'bank' : 'cash';

        $headIds = AccountHead::where('name', 'like', "%{$keyword}%")->pluck('id');

        $account = Account::where('status', 1)
            ->where(function ($q) use ($headIds, $keyword) {
                if ($headIds->isNotEmpty()) {
                    $q->whereIn('head_id', $headIds);
                }
                $q->orWhere('title', 'like', "%{$keyword}%");
            })
            ->when($branchId, function ($q) use ($branchId) {
                $q->where(function ($b) use ($branchId) {
                    $b->where('branch_id', $branchId)->orWhereNull('branch_id');
                });
            })
            ->orderBy('id')
            ->first();

        if (! $account) {
            // Fallback to any active Cash/Bank account
            $account = Account::where('status', 1)
                ->whereNotIn('account_code', ['AR', 'AP', 'SALES', 'PURCHASE', 'GEN-EXP'])
                ->orderBy('id')
                ->first();
        }

        return $account;
    }

    /**
     * Record double-entry journal entries for a Pay Out (Dr General Expense, Cr Cash/Bank).
     */
    private function postPayOutJournal(PayOut $payOut): void
    {
        $amount = (float) $payOut->amount;
        if ($amount <= 0) {
            return;
        }

        $branchId = $payOut->branch_id ?: BranchHelper::getActiveBranchId();
        $paymentAccount = $this->resolvePaymentAccount((string) $payOut->payment_method, $branchId);
        if (! $paymentAccount) {
            return;
        }

        $expenseHead = AccountHead::firstOrCreate(
            ['name' => 'Expense'],
            ['opening_balance' => 0]
        );

        $generalExpenseAccount = Account::firstOrCreate(
            ['account_code' => 'GEN-EXP'],
            [
                'head_id' => $expenseHead->id,
                'title' => 'General Expense',
                'opening_balance' => 0,
                'current_balance' => 0,
                'type' => 'Debit',
                'status' => 1,
            ]
        );

        $date = $payOut->payout_date ? Carbon::parse($payOut->payout_date)->format('Y-m-d') : date('Y-m-d');
        $desc = "Pay Out #{$payOut->payout_no} ({$payOut->category} — {$payOut->paid_to})";

        $journalService = app(JournalEntryService::class);

        // Dr General Expense
        $journalService->recordEntry($payOut, $generalExpenseAccount->id, $amount, 0, $desc, $date);
        // Cr Cash / Bank Account
        $journalService->recordEntry($payOut, $paymentAccount->id, 0, $amount, $desc, $date);
    }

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

        DB::transaction(function () use ($validated) {
            $payOut = PayOut::create($validated);
            $this->postPayOutJournal($payOut);
        });

        return redirect()->route('pay_outs.index')->with('success', 'Pay Out recorded & posted to accounts successfully.');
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

        DB::transaction(function () use ($payOut, $validated) {
            app(JournalEntryService::class)->reverseEntriesForSource($payOut);
            $payOut->update($validated);
            $this->postPayOutJournal($payOut);
        });

        return redirect()->route('pay_outs.index')->with('success', 'Pay Out updated & accounts synced successfully.');
    }

    public function destroy($id)
    {
        $payOut = PayOut::findOrFail($id);

        DB::transaction(function () use ($payOut) {
            app(JournalEntryService::class)->reverseEntriesForSource($payOut);
            $payOut->delete();
        });

        return redirect()->route('pay_outs.index')->with('success', 'Pay Out deleted & account balance reversed successfully.');
    }

    public function print($id)
    {
        $payOut = PayOut::with('creator')->findOrFail($id);

        return view('admin_panel.finance.pay_outs.print', compact('payOut'));
    }
}
