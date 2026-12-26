<?php

namespace App\Http\Controllers;

use App\Helpers\BranchHelper;
use App\Models\Account;
use App\Models\AccountHead;
use App\Models\Customer;
use App\Models\CustomerLedger;
use App\Models\PayIn;
use App\Services\BalanceService;
use App\Services\JournalEntryService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PayInController extends Controller
{
    public const CATEGORIES = [
        'Customer Payment',
        'Advance / Booking',
        'Catering / Event',
        'Owner Capital',
        'Refund / Rebate',
        'Other Income',
    ];

    public const PAYMENT_METHODS = [
        'Cash',
        'Bank / Online',
        'POS Drawer',
    ];

    private function resolveReceiveAccount(PayIn $payIn): ?Account
    {
        if ($payIn->account_id) {
            $acc = Account::find($payIn->account_id);
            if ($acc) {
                return $acc;
            }
        }

        $branchId = $payIn->branch_id ?: BranchHelper::getActiveBranchId();
        $method = strtolower((string) $payIn->payment_method);
        $isBank = str_contains($method, 'bank') || str_contains($method, 'online');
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
            $account = Account::where('status', 1)
                ->whereNotIn('account_code', ['AR', 'AP', 'SALES', 'PURCHASE', 'GEN-EXP', 'OTH-INC'])
                ->orderBy('id')
                ->first();
        }

        return $account;
    }

    private function postPayInJournal(PayIn $payIn): void
    {
        $amount = (float) $payIn->amount;
        if ($amount <= 0) {
            return;
        }

        $receiveAccount = $this->resolveReceiveAccount($payIn);
        if (! $receiveAccount) {
            return;
        }

        $date = $payIn->receipt_date ? Carbon::parse($payIn->receipt_date)->format('Y-m-d') : date('Y-m-d');
        $desc = "Payment Received #{$payIn->receipt_no} ({$payIn->category} — {$payIn->received_from})";

        $journalService = app(JournalEntryService::class);
        $balanceService = app(BalanceService::class);

        // Dr Cash / Bank Account
        $journalService->recordEntry($payIn, $receiveAccount->id, $amount, 0, $desc, $date);

        // Cr Customer Receivable (if linked customer) OR Other Income
        $customer = $payIn->customer_id ? Customer::find($payIn->customer_id) : null;
        if ($customer) {
            $journalService->recordEntry(
                $payIn,
                $balanceService->getAccountsReceivableId(),
                0,
                $amount,
                $desc,
                $date,
                $customer
            );

            $lastLedger = CustomerLedger::where('customer_id', $customer->id)->latest('id')->first();
            $prevBal = $lastLedger ? (float) $lastLedger->closing_balance : (float) ($customer->opening_balance ?? 0);
            $newBal = $prevBal - $amount;

            CustomerLedger::create([
                'customer_id' => $customer->id,
                'admin_or_user_id' => auth()->id() ?? 1,
                'description' => $desc,
                'previous_balance' => $prevBal,
                'closing_balance' => $newBal,
                'opening_balance' => 0,
            ]);

            $customer->previous_balance = $newBal;
            $customer->save();
        } else {
            $incomeHead = AccountHead::firstOrCreate(
                ['name' => 'Income'],
                ['opening_balance' => 0]
            );

            $otherIncomeAccount = Account::firstOrCreate(
                ['account_code' => 'OTH-INC'],
                [
                    'head_id' => $incomeHead->id,
                    'title' => 'Other Income',
                    'opening_balance' => 0,
                    'current_balance' => 0,
                    'type' => 'Credit',
                    'status' => 1,
                ]
            );

            $journalService->recordEntry($payIn, $otherIncomeAccount->id, 0, $amount, $desc, $date);
        }
    }

    private function reverseCustomerLedgerForPayIn(PayIn $payIn): void
    {
        if (! $payIn->customer_id) {
            return;
        }

        $entries = CustomerLedger::where('customer_id', $payIn->customer_id)
            ->where('description', 'like', "%#{$payIn->receipt_no}%")
            ->get();

        $netImpact = 0.0;
        foreach ($entries as $entry) {
            $netImpact += ((float) $entry->closing_balance - (float) $entry->previous_balance);
            $entry->delete();
        }

        if ($netImpact != 0.0) {
            $customer = Customer::find($payIn->customer_id);
            if ($customer) {
                $customer->previous_balance = (float) ($customer->getRawOriginal('previous_balance') ?? 0) - $netImpact;
                $customer->save();
            }
        }
    }

    public function index(Request $request)
    {
        $query = PayIn::with(['creator', 'account', 'customer'])->orderByDesc('receipt_date')->orderByDesc('id');

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('receipt_no', 'like', "%{$search}%")
                    ->orWhere('received_from', 'like', "%{$search}%")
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
            $query->whereDate('receipt_date', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('receipt_date', '<=', $request->to_date);
        }

        $filteredTotal = (clone $query)->sum('amount');
        $payIns = $query->paginate(20)->withQueryString();

        $todayTotal = PayIn::whereDate('receipt_date', Carbon::today())->sum('amount');
        $monthTotal = PayIn::whereYear('receipt_date', Carbon::now()->year)
            ->whereMonth('receipt_date', Carbon::now()->month)
            ->sum('amount');
        $totalCount = PayIn::count();

        $lastId = (int) (PayIn::withoutGlobalScopes()->max('id') ?? 0);
        $nextReceiptNo = 'PI-' . str_pad($lastId + 1, 4, '0', STR_PAD_LEFT);

        $accounts = Account::with('head')
            ->where('status', 1)
            ->whereNotIn('account_code', ['AR', 'AP', 'SALES', 'PURCHASE', 'GEN-EXP', 'OTH-INC'])
            ->orderBy('id')
            ->get();

        $customers = Customer::where('status', '!=', 'inactive')
            ->orderBy('customer_name')
            ->get(['id', 'customer_name', 'mobile']);

        return view('admin_panel.finance.pay_ins.index', [
            'payIns' => $payIns,
            'todayTotal' => $todayTotal,
            'monthTotal' => $monthTotal,
            'filteredTotal' => $filteredTotal,
            'totalCount' => $totalCount,
            'nextReceiptNo' => $nextReceiptNo,
            'categories' => self::CATEGORIES,
            'paymentMethods' => self::PAYMENT_METHODS,
            'accounts' => $accounts,
            'customers' => $customers,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'receipt_no' => 'nullable|string|max:50',
            'receipt_date' => 'required|date',
            'category' => 'required|string|max:100',
            'received_from' => 'required|string|max:150',
            'customer_id' => 'nullable|exists:customers,id',
            'account_id' => 'nullable|exists:accounts,id',
            'payment_method' => 'required|string|max:50',
            'amount' => 'required|numeric|min:0.01',
            'description' => 'nullable|string|max:1000',
        ]);

        if (empty($validated['receipt_no'])) {
            $lastId = (int) (PayIn::withoutGlobalScopes()->max('id') ?? 0);
            $validated['receipt_no'] = 'PI-' . str_pad($lastId + 1, 4, '0', STR_PAD_LEFT);
        }

        $validated['created_by'] = auth()->id();

        DB::transaction(function () use ($validated) {
            $payIn = PayIn::create($validated);
            $this->postPayInJournal($payIn);
        });

        return redirect()->route('pay_ins.index')->with('success', 'Payment received & posted to accounts successfully.');
    }

    public function update(Request $request, $id)
    {
        $payIn = PayIn::findOrFail($id);

        $validated = $request->validate([
            'receipt_no' => 'required|string|max:50',
            'receipt_date' => 'required|date',
            'category' => 'required|string|max:100',
            'received_from' => 'required|string|max:150',
            'customer_id' => 'nullable|exists:customers,id',
            'account_id' => 'nullable|exists:accounts,id',
            'payment_method' => 'required|string|max:50',
            'amount' => 'required|numeric|min:0.01',
            'description' => 'nullable|string|max:1000',
        ]);

        DB::transaction(function () use ($payIn, $validated) {
            app(JournalEntryService::class)->reverseEntriesForSource($payIn);
            $this->reverseCustomerLedgerForPayIn($payIn);
            $payIn->update($validated);
            $this->postPayInJournal($payIn);
        });

        return redirect()->route('pay_ins.index')->with('success', 'Payment receipt updated & accounts synced successfully.');
    }

    public function destroy($id)
    {
        $payIn = PayIn::findOrFail($id);

        DB::transaction(function () use ($payIn) {
            app(JournalEntryService::class)->reverseEntriesForSource($payIn);
            $this->reverseCustomerLedgerForPayIn($payIn);
            $payIn->delete();
        });

        return redirect()->route('pay_ins.index')->with('success', 'Payment receipt deleted & account balance reversed successfully.');
    }

    public function print($id)
    {
        $payIn = PayIn::with(['creator', 'account', 'customer'])->findOrFail($id);

        return view('admin_panel.finance.pay_ins.print', compact('payIn'));
    }
}
