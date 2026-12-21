<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\CustomerLedger;
use App\Models\CustomerPayment;
use App\Models\SalesOfficer;
use App\Models\Zone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CustomerController extends Controller
{
    // ////////////
    // 🔹 Load customers list by type
    public function saleindex(Request $request)
    {
        $type   = $request->type   ?? 'Main Customer';
        $search = $request->search ?? '';

        $query = Customer::where('customer_type', $type);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('customer_name', 'like', "%{$search}%")
                  ->orWhere('customer_id',   'like', "%{$search}%");
            });
        }

        $customers = $query->orderBy('customer_name')->get();

        return response()->json($customers);
    }

    // 🔹 Single customer detail
    public function show($id)
    {
        $customer = Customer::findOrFail($id);

        $data = $customer->toArray();
        $data['previous_balance'] = $customer->previous_balance;
        $data['balance_range'] = $customer->balance_range ?? 0;

        // Map status to remarks if needed by frontend
        $data['remarks'] = $customer->status ?? '';

        return response()->json($data);
    }

    // //////////

    public function index()
    {
        $customers = Customer::latest()->get(); // no status filter

        // echo "<pre>";
        // print_r($customers);
        // echo "</pre>";
        // dd();
        return view('admin_panel.customers.index', compact('customers'));
    }

    public function toggleStatus($id)
    {
        $customer = Customer::findOrFail($id);
        $customer->status = $customer->status === 'active' ? 'inactive' : 'active';
        $customer->save();

        return redirect()->back()->with('success', 'Customer status updated.');
    }

    // Add this in CustomerController
    public function getCustomerLedger($id)
    {
        $ledger = CustomerLedger::where('customer_id', $id)->latest()->first();
        if ($ledger) {
            $balance = $ledger->closing_balance;
        } else {
            $customer = Customer::find($id);
            $balance = $customer ? ($customer->opening_balance ?? 0) : 0;
        }

        return response()->json([
            'closing_balance' => (float)$balance,
        ]);
    }

    public function markInactive($id)
    {
        $customer = Customer::findOrFail($id);
        $customer->status = 'inactive';
        $customer->save();

        return redirect()->route('customers.index')->with('success', 'Customer marked as inactive.');
    }

    public function inactiveCustomers()
    {
        $customers = Customer::where('status', 'inactive')->latest()->get();

        return view('admin_panel.customers.inactive', compact('customers'));
    }

    public function create()
    {
        $latestId = 'CUST-'.str_pad(Customer::max('id') + 1, 4, '0', STR_PAD_LEFT);
        $salesOfficers = SalesOfficer::orderBy('name')->get();
        $zones = Zone::orderBy('zone')->get();

        return view('admin_panel.customers.create', compact('latestId', 'salesOfficers', 'zones'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'customer_id'      => 'nullable|unique:customers',
            'customer_name'    => 'nullable',
            'customer_name_ur' => 'nullable',
            'cnic'             => 'nullable',
            'filer_type'       => 'nullable',
            'zone'             => 'nullable',
            'contact_person'   => 'nullable',
            'mobile'           => 'nullable',
            'email_address'    => 'nullable|email',
            'contact_person_2' => 'nullable',
            'mobile_2'         => 'nullable',
            'email_address_2'  => 'nullable|email',
            'opening_balance'  => 'nullable|numeric',
            'balance_range'    => 'nullable|numeric',
            'address'          => 'nullable',
            'customer_type'    => 'nullable',
            'sales_officer_id' => 'nullable|exists:sales_officers,id',
            'payment_reminder_date' => 'nullable|date',
            'reminder_day'     => 'nullable|string',
        ]);

        if (empty($data['customer_id'])) {
            $data['customer_id'] = 'CUST-'.str_pad(\App\Models\Customer::max('id') + 1, 4, '0', STR_PAD_LEFT);
        }

        // Customer create
        $customer = Customer::create($data);

        // Ledger me entry agar opening balance dia gaya ho
        $opening = $data['opening_balance'] ?? 0;

        if ($opening > 0) {
            CustomerLedger::create([
                'customer_id' => $customer->id,
                'admin_or_user_id' => Auth::id(),
                'previous_balance' => 0,
                'opening_balance' => $opening,
                'closing_balance' => $opening,
            ]);

            // ✅ Record Journal Entry for Opening Balance (Accounting)
            try {
                $balanceService = app(\App\Services\BalanceService::class);
                $journalService = app(\App\Services\JournalEntryService::class);
                $arId = $balanceService->getAccountsReceivableId();

                $journalService->recordEntry(
                    $customer,
                    $arId,
                    $opening, // Debit (Asset)
                    0,        // Credit
                    "Opening Balance",
                    now()->format('Y-m-d'),
                    $customer
                );
            } catch (\Exception $e) {
                \Log::error("Customer Opening Balance Journal Error: " . $e->getMessage());
            }
        }

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Customer created successfully.',
                'customer' => $customer
            ]);
        }

        return redirect()->route('customers.index')->with('success', 'Customer created successfully.');
    }

    public function edit($id)
    {
        $customer = Customer::findOrFail($id);
        $salesOfficers = SalesOfficer::orderBy('name')->get();
        $zones = Zone::orderBy('zone')->get();

        return view('admin_panel.customers.edit', compact('customer', 'salesOfficers', 'zones'));
    }

    public function update(Request $request, $id)
    {
        $customer = Customer::findOrFail($id);
        $data = $request->except('_token');

        $customer->update($data);

        return redirect()->route('customers.index')->with('success', 'Customer updated successfully.');
    }

    public function destroy($id)
    {
        $customer = Customer::findOrFail($id);
        $customer->delete();

        return redirect()->route('customers.index')->with('success', 'Customer deleted successfully.');
    }

    // customer ledger start

    // Customer Ledger View
    public function customer_ledger(Request $request)
    {
        if (Auth::check()) {
            
            $customers = Customer::all();
            $ledgerData = collect([]);
            $openingBalance = 0;
            $closingBalance = 0;
            
            if ($request->filled('customer_id')) {
                // Use Balance Service for accurate Statement
                $balanceService = app(\App\Services\BalanceService::class);
                
                $startDate = $request->from_date ?? '2000-01-01';
                $endDate = $request->to_date ?? date('Y-m-d');
                
                $data = $balanceService->getCustomerLedger($request->customer_id, $startDate, $endDate);
                
                $openingBalance = $data['opening_balance'];
                $closingBalance = $data['closing_balance'];
                
                // transform for view
                $ledgerData = collect($data['transactions'])->map(function($t) use ($data) {
                    return (object) [
                        'created_at' => \Carbon\Carbon::parse($t['date']),
                        'customer' => $data['customer'],
                        'description' => $t['description'],
                        'debit' => $t['debit'],
                        'credit' => $t['credit'],
                        'closing_balance' => $t['balance'],
                        // We act as if previous balance is calculated, but views usually use these explicitly now
                        'previous_balance' => $t['balance'] - ($t['debit'] - $t['credit']) 
                    ];
                });
                
            }

            return view('admin_panel.customers.customer_ledger', [
                'CustomerLedgers' => $ledgerData,
                'customers' => $customers,
                'opening_balance' => $openingBalance,
                'closing_balance' => $closingBalance,
            ]);
            
        } else {
            return redirect()->back();
        }
    }
    // customer payment start

    // View all customer payments
    public function customer_payments()
    {
        $branchId = session('active_branch_id') ?? (auth()->check() ? auth()->user()->branch_id : null);

        $payments = CustomerPayment::with('customer')
            ->when($branchId, function ($query, $bId) {
                return $query->where(function ($q) use ($bId) {
                    $q->where('branch_id', $bId)->orWhereNull('branch_id');
                });
            })
            ->orderByDesc('id')
            ->get();

        $customers = Customer::when($branchId, function ($query, $bId) {
                return $query->where(function ($q) use ($bId) {
                    $q->where('branch_id', $bId)->orWhereNull('branch_id');
                });
            })
            ->where('status', 'active')
            ->orderBy('customer_name')
            ->get();

        $accounts = \App\Models\Account::where('status', 1)
            ->where(function ($q) {
                $q->where('type', 'cash')
                    ->orWhere('type', 'bank')
                    ->orWhere('title', 'like', '%cash%')
                    ->orWhere('title', 'like', '%bank%')
                    ->orWhere('title', 'like', '%easypaisa%')
                    ->orWhere('title', 'like', '%jazzcash%');
            })
            ->whereNotIn('title', ['Accounts Payable', 'Accounts Receivable', 'General Expense', 'Sales Revenue'])
            ->orderBy('title')
            ->get();

        return view('admin_panel.customers.customer_payments', compact('payments', 'customers', 'accounts'));
    }

    // Store a customer payment
    public function store_customer_payment(Request $request)
    {
        $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'account_id' => 'required|exists:accounts,id',
            'amount' => 'required|numeric|min:0.01',
            'payment_date' => 'required|date',
            'note' => 'nullable|string',
        ]);

        $userId = Auth::id();
        $branchId = session('active_branch_id') ?? (auth()->check() ? auth()->user()->branch_id : null);
        $account = \App\Models\Account::findOrFail($request->account_id);
        $amount = (float) $request->amount;

        \Illuminate\Support\Facades\DB::transaction(function () use ($request, $userId, $branchId, $account, $amount) {
            // Save the payment (store selected account title in payment_method for existing table display)
            CustomerPayment::create([
                'customer_id' => $request->customer_id,
                'admin_or_user_id' => $userId,
                'branch_id' => $branchId,
                'amount' => $amount,
                'payment_method' => $account->title,
                'payment_date' => $request->payment_date,
                'note' => $request->note,
            ]);

            // Post Receipt Voucher so Cash/Bank account and Customer Receivable journal both update
            try {
                $balanceService = app(\App\Services\BalanceService::class);
                $voucherService = app(\App\Services\VoucherService::class);
                $arAccountId = $balanceService->getAccountsReceivableId();
                $narration = 'Customer payment received' . ($request->note ? ': ' . $request->note : '');

                $voucherService->createVoucher(
                    [
                        'voucher_type' => \App\Models\VoucherMaster::TYPE_RECEIPT,
                        'date' => $request->payment_date,
                        'status' => \App\Models\VoucherMaster::STATUS_POSTED,
                        'payment_from' => 'Customer',
                        'party_type' => Customer::class,
                        'party_id' => $request->customer_id,
                        'remarks' => $narration,
                    ],
                    [
                        [
                            'account_id' => $account->id,
                            'debit' => $amount,
                            'credit' => 0,
                            'narration' => $narration,
                        ],
                        [
                            'account_id' => $arAccountId,
                            'debit' => 0,
                            'credit' => $amount,
                            'narration' => $narration,
                        ],
                    ],
                    $userId
                );
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error('Customer Payment Voucher Error: ' . $e->getMessage());
            }

            // Get latest ledger record with row lock to calculate new balance
            $latestLedger = CustomerLedger::where('customer_id', $request->customer_id)
                ->lockForUpdate()
                ->latest('id')
                ->first();

            $previousBalance = 0;
            if ($latestLedger) {
                $previousBalance = (float) $latestLedger->closing_balance;
            } else {
                $cust = Customer::find($request->customer_id);
                $previousBalance = (float) ($cust->opening_balance ?? 0);
            }

            // Payment received always reduces customer udhar/balance
            $newBalance = $previousBalance - $amount;

            // Create NEW ledger record (Preserve History)
            CustomerLedger::create([
                'customer_id' => $request->customer_id,
                'admin_or_user_id' => $userId,
                'branch_id' => $branchId,
                'previous_balance' => $previousBalance,
                'opening_balance' => 0,
                'closing_balance' => $newBalance,
                'description' => 'Payment (' . $account->title . ')' . ($request->note ? ': ' . $request->note : ''),
            ]);

            // Update customer reminder & master previous_balance
            $cust = Customer::whereKey($request->customer_id)->lockForUpdate()->first();
            if ($cust) {
                $updateData = [
                    'reminder_snoozed_at' => null,
                    'previous_balance' => $newBalance,
                ];

                if ($newBalance > 0) {
                    if (!$cust->reminder_day) {
                        $updateData['payment_reminder_date'] = date('Y-m-d', strtotime('+7 days'));
                    }
                } else {
                    $updateData['payment_reminder_date'] = null;
                }

                $cust->update($updateData);
            }
        });

        return back()->with('success', 'Payment received, account updated and ledger synced.');
    }

    public function snoozeReminder($id)
    {
        $customer = Customer::findOrFail($id);
        $customer->update([
            'reminder_snoozed_at' => date('Y-m-d'),
            // Re-appear next day means we keep the scheduled date as today or past, 
            // but the snooze logic will prevent it from showing today.
        ]);

        return response()->json(['success' => true]);
    }

    public function getReminders()
    {
        $today = date('Y-m-d');
        $todayDay = date('l'); // Monday, Tuesday, etc.
        
        $customers = Customer::where(function($q) use ($today, $todayDay) {
                $q->where(function($sq) use ($today) {
                    $sq->whereNotNull('payment_reminder_date')
                       ->where('payment_reminder_date', '<=', $today);
                })
                ->orWhere('reminder_day', $todayDay);
            })
            ->where(function($q) use ($today) {
                $q->whereNull('reminder_snoozed_at')
                  ->orWhere('reminder_snoozed_at', '<', $today);
            })
            ->get();

        $customerIds = $customers->pluck('id')->toArray();
        $balances = \App\Models\JournalEntry::where('party_type', Customer::class)
            ->whereIn('party_id', $customerIds)
            ->selectRaw('party_id, COALESCE(SUM(debit) - SUM(credit), 0) as balance')
            ->groupBy('party_id')
            ->pluck('balance', 'party_id');

        $reminders = $customers->map(function($c) use ($balances) {
            $balance = (float) ($balances[$c->id] ?? 0);
            if ($balance > 0) {
                return [
                    'id' => $c->id,
                    'name' => $c->customer_name,
                    'balance' => $balance,
                    'date' => $c->reminder_day ?? $c->payment_reminder_date
                ];
            }
            return null;
        })->filter()->values();

        return response()->json(['reminders' => $reminders]);
    }

    public function destroy_payment($id)
    {
        $payment = CustomerPayment::findOrFail($id);

        $customerId = $payment->customer_id;
        $amount = $payment->amount;

        // Latest ledger record for that customer
        $ledger = CustomerLedger::where('customer_id', $customerId)
            ->orderBy('id', 'desc')
            ->first();
        if ($ledger) {
            $ledger->closing_balance += $amount;
            $ledger->save();
        }

        // Delete the payment entry
        $payment->delete();

        return redirect()->back()->with('success', 'Payment deleted and customer ledger updated successfully.');
    }

    public function getByType(Request $request)
    {
        $type = $request->get('type');

        $customers = Customer::where('customer_type', $type)->get(['id', 'customer_name']);

        return response()->json(['customers' => $customers]);
    }
}
