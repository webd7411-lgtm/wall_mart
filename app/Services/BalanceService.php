<?php

namespace App\Services;

use App\Models\Account;
use App\Models\AccountHead;
use App\Models\Customer;
use App\Models\JournalEntry;
use App\Models\VoucherDetail;
use App\Models\VoucherMaster;
use Illuminate\Support\Facades\DB;

class BalanceService
{
    /**
     * Get customer balance from journal entries
     * Positive = Customer owes money (Dr)
     * Negative = Customer has advance/credit (Cr)
     */
    public function getCustomerBalance($customer): float
    {
        if (!($customer instanceof Customer)) {
            $customer = Customer::find($customer);
        }

        if (! $customer) {
            return 0;
        }

        // Sum of all journal entries for this customer (includes Opening Balance journal entry)
        $journalBalance = JournalEntry::where('party_type', Customer::class)
            ->where('party_id', $customer->id)
            ->selectRaw('COALESCE(SUM(debit) - SUM(credit), 0) as balance')
            ->value('balance') ?? 0;

        return (float) $journalBalance;
    }

    /**
     * Get customer balance before a specific date
     */
    public function getCustomerBalanceBeforeDate(int $customerId, string $date): float
    {
        $journalBalance = JournalEntry::where('party_type', Customer::class)
            ->where('party_id', $customerId)
            ->where('entry_date', '<', $date)
            ->selectRaw('COALESCE(SUM(debit) - SUM(credit), 0) as balance')
            ->value('balance') ?? 0;

        return (float) $journalBalance;
    }

    /**
     * Get customer ledger entries for a date range
     */
    public function getCustomerLedger(int $customerId, string $startDate, string $endDate): array
    {
        $customer = Customer::find($customerId);
        if (! $customer) {
            return [
                'customer' => null,
                'opening_balance' => 0,
                'transactions' => [],
            ];
        }

        // Get opening balance (balance before start date)
        $openingBalance = $this->getCustomerBalanceBeforeDate($customerId, $startDate);

        // Get journal entries in range
        $entries = JournalEntry::where('party_type', Customer::class)
            ->where('party_id', $customerId)
            ->whereBetween('entry_date', [$startDate, $endDate])
            ->orderBy('id', 'asc')
            ->get();

        // Calculate running balance
        $runningBalance = $openingBalance;
        $transactions = $entries->map(function ($entry) use (&$runningBalance) {
            $runningBalance += ($entry->debit - $entry->credit);

            return [
                'id' => $entry->id,
                'date' => $entry->entry_date,
                'description' => $entry->description,
                'debit' => $entry->debit,
                'credit' => $entry->credit,
                'balance' => $runningBalance,
                'source_type' => $entry->source_type,
                'source_id' => $entry->source_id,
            ];
        });

        return [
            'customer' => $customer,
            'opening_balance' => $openingBalance,
            'closing_balance' => $runningBalance,
            'transactions' => $transactions,
        ];
    }

    /**
     * Get vendor balance directly from purchases & payments
     * Positive = We owe vendor (Payable)
     * Logic: Opening + Purchases - Payments - Purchase Returns
     */
    public function getVendorBalance(int $vendorId): float
    {
        $apId = $this->getAccountsPayableId();
        
        $balance = JournalEntry::where('party_type', \App\Models\Vendor::class)
            ->where('party_id', $vendorId)
            ->where('account_id', $apId)
            ->selectRaw('COALESCE(SUM(credit) - SUM(debit), 0) as balance')
            ->value('balance') ?? 0;

        return (float) $balance;
    }

    /**
     * Get vendor balance before a specific date
     */
    public function getVendorBalanceBeforeDate(int $vendorId, string $date): float
    {
        $apId = $this->getAccountsPayableId();

        $balance = JournalEntry::where('party_type', \App\Models\Vendor::class)
            ->where('party_id', $vendorId)
            ->where('account_id', $apId)
            ->where('entry_date', '<', $date)
            ->selectRaw('COALESCE(SUM(credit) - SUM(debit), 0) as balance')
            ->value('balance') ?? 0;

        return (float) $balance;
    }

    /**
     * Get Financial Summary for Dashboard
     */
    public function getFinancialSummary(string $startDate, string $endDate): array
    {
        // 1. Sales Revenue (Credit entries in Income/Sales Account Head)
        $salesHeadId = \App\Models\AccountHead::where('name', 'like', '%Income%')
            ->orWhere('name', 'like', '%Revenue%')
            ->orWhere('name', 'like', '%Sale%')
            ->value('id') ?? 4;
        $sales = JournalEntry::whereHas('account', function ($q) use ($salesHeadId) {
            $q->where('head_id', $salesHeadId);
        })
            ->whereBetween('entry_date', [$startDate, $endDate])
            ->sum('credit');

        // 2. Purchase Expense (Debit entries in Expense Account Head)
        $expenseHeadId = \App\Models\AccountHead::where('name', 'like', '%Expense%')
            ->value('id') ?? 3;
        $purchases = JournalEntry::whereHas('account', function ($q) use ($expenseHeadId) {
            $q->where('head_id', $expenseHeadId);
        })
            ->whereBetween('entry_date', [$startDate, $endDate])
            ->sum('debit');

        // 3. Total Receivables (Money people owe us)
        $receivables = \App\Models\CustomerLedger::sum('closing_balance'); // Use legacy for now or calculate from journals

        // 4. Total Payables (Money we owe vendors)
        // Calculate from Journal Entries filtered by Accounts Payable account (matches getVendorBalance)
        $apId = $this->getAccountsPayableId();
        $payables = JournalEntry::where('party_type', \App\Models\Vendor::class)
            ->where('account_id', $apId)
            ->selectRaw('COALESCE(SUM(credit) - SUM(debit), 0) as balance')
            ->value('balance') ?? 0;

        return [
            'sales' => $sales,
            'purchases' => $purchases,
            'receivables' => $receivables,
            'payables' => $payables,
            'net_cash_flow' => $sales - $purchases, // Rough estimate
        ];
    }

    /**
     * Get vendor ledger entries for a date range
     * Builds from purchases + payment journal entries directly
     */
    public function getVendorLedger(int $vendorId, string $startDate, string $endDate): array
    {
        $vendor = \App\Models\Vendor::find($vendorId);
        if (! $vendor) {
            return ['vendor' => null, 'opening_balance' => 0, 'transactions' => []];
        }

        $openingBalance = $this->getVendorBalanceBeforeDate($vendorId, $startDate);

        $activeBranchId = \App\Helpers\BranchHelper::getActiveBranchId();

        // Purchases in range (Increase payable - they go in Debit column = money we owe)
        $purchasesQuery = DB::table('purchases')
            ->where('vendor_id', $vendorId)
            ->whereIn('status_purchase', ['approved', 'Returned'])
            ->whereBetween('purchase_date', [$startDate, $endDate]);
        if ($activeBranchId !== null) {
            $purchasesQuery->where('branch_id', $activeBranchId);
        }
        $purchases = $purchasesQuery
            ->select('id', 'invoice_no', 'net_amount', 'purchase_date')
            ->get()
            ->map(fn($p) => [
                'source_type' => 'Purchase',
                'source_id'   => $p->id,
                'date'        => $p->purchase_date,
                'description' => 'Purchase Invoice #' . $p->invoice_no,
                'debit'       => 0,
                'credit'      => (float) $p->net_amount, // Cr = we owe vendor more
                'sort_date'   => $p->purchase_date,
            ]);

        // Purchase Returns in range (Reduce payable)
        $returnsQuery = DB::table('purchase_returns')
            ->where('vendor_id', $vendorId)
            ->whereBetween('return_date', [$startDate, $endDate]);
        if ($activeBranchId !== null) {
            $returnsQuery->where('branch_id', $activeBranchId);
        }
        $returns = $returnsQuery
            ->select('id', 'return_invoice', 'net_amount', 'return_date')
            ->get()
            ->map(fn($r) => [
                'source_type' => 'PurchaseReturn',
                'source_id'   => $r->id,
                'date'        => $r->return_date,
                'description' => 'Purchase Return #' . $r->return_invoice,
                'debit'       => (float) $r->net_amount, // Dr = reduces what we owe
                'credit'      => 0,
                'sort_date'   => $r->return_date,
            ]);

        // Payments in range: AP debit journal entries against this vendor (excluding duplicate purchase/return voucher entries)
        $apId = $this->getAccountsPayableId();
        $payments = JournalEntry::where('party_type', \App\Models\Vendor::class)
            ->where('party_id', $vendorId)
            ->where('account_id', $apId)
            ->whereNot('description', 'like', 'Payable to Vendor%')
            ->whereNot('description', 'like', 'Debit Note for Return%')
            ->whereBetween('entry_date', [$startDate, $endDate])
            ->orderBy('entry_date')
            ->orderBy('id')
            ->get()
            ->map(fn($e) => [
                'source_type' => $e->source_type,
                'source_id'   => $e->source_id,
                'date'        => $e->entry_date,
                'description' => $e->description,
                'debit'       => (float) $e->debit,   // Dr = reduces what we owe
                'credit'      => (float) $e->credit,  // Cr = increases what we owe (e.g. refunds/adjustments)
                'sort_date'   => $e->entry_date,
            ]);

        // Merge & sort
        $all = collect([])
            ->merge($purchases)
            ->merge($returns)
            ->merge($payments)
            ->sortBy('sort_date')
            ->values();

        $runningBalance = $openingBalance;
        $transactions = $all->map(function ($row) use (&$runningBalance) {
            // Credit = payable increases | Debit = payable decreases
            $runningBalance += $row['credit'] - $row['debit'];
            return array_merge($row, ['balance' => $runningBalance]);
        });

        return [
            'vendor'          => $vendor,
            'opening_balance' => $openingBalance,
            'closing_balance' => $runningBalance,
            'transactions'    => $transactions,
        ];
    }

    /**
     * Create a Receipt Voucher using VoucherMaster + JournalEntry
     */
    public function createReceiptVoucher(
        Customer $customer,
        float $amount,
        int $cashAccountId,
        string $date,
        ?string $description = null,
        $source = null
    ): VoucherMaster {
        return DB::transaction(function () use ($customer, $amount, $cashAccountId, $date, $description) {

            // 1. Generate voucher number
            $voucherNo = $this->generateVoucherNo('receipt');

            // 2. Create VoucherMaster
            $voucher = VoucherMaster::create([
                'voucher_type' => VoucherMaster::TYPE_RECEIPT,
                'voucher_no' => $voucherNo,
                'date' => $date,
                'party_type' => Customer::class,
                'party_id' => $customer->id,
                'total_amount' => $amount,
                'remarks' => $description ?? "Receipt from {$customer->customer_name}",
                'status' => VoucherMaster::STATUS_POSTED,
                'created_by' => auth()->id(),
                'posted_at' => now(),
            ]);

            // 3. Create VoucherDetails (Dr Cash, Cr Receivable)
            $receivableAccountId = $this->getAccountsReceivableId();

            // Debit Cash/Bank
            VoucherDetail::create([
                'voucher_master_id' => $voucher->id,
                'account_id' => $cashAccountId,
                'debit' => $amount,
                'credit' => 0,
                'narration' => 'Cash/Bank received',
            ]);

            // Credit Accounts Receivable
            VoucherDetail::create([
                'voucher_master_id' => $voucher->id,
                'account_id' => $receivableAccountId,
                'debit' => 0,
                'credit' => $amount,
                'narration' => 'Customer payment received',
            ]);

            // 4. Create Journal Entries
            $journalService = app(JournalEntryService::class);

            // Dr Cash
            $journalService->recordEntry(
                $voucher,
                $cashAccountId,
                $amount,
                0,
                $description ?? "Receipt #{$voucherNo}",
                $date
            );

            // Cr Receivable (with Customer party)
            $journalService->recordEntry(
                $voucher,
                $receivableAccountId,
                0,
                $amount,
                $description ?? "Receipt #{$voucherNo}",
                $date,
                $customer
            );

            return $voucher;
        });
    }

    /**
     * Create a Sale Invoice Voucher
     */
    public function createSaleVoucher(
        Customer $customer,
        float $amount,
        string $invoiceNo,
        string $date
    ): VoucherMaster {
        return DB::transaction(function () use ($customer, $amount, $invoiceNo, $date) {

            $voucherNo = $this->generateVoucherNo('journal');

            $voucher = VoucherMaster::create([
                'voucher_type' => VoucherMaster::TYPE_JOURNAL,
                'voucher_no' => $voucherNo,
                'date' => $date,
                'party_type' => Customer::class,
                'party_id' => $customer->id,
                'total_amount' => $amount,
                'remarks' => "Sale Invoice #{$invoiceNo}",
                'status' => VoucherMaster::STATUS_POSTED,
                'created_by' => auth()->id(),
                'posted_at' => now(),
            ]);

            $receivableAccountId = $this->getAccountsReceivableId();
            $salesAccountId = $this->getSalesRevenueId();

            // Dr Receivable
            VoucherDetail::create([
                'voucher_master_id' => $voucher->id,
                'account_id' => $receivableAccountId,
                'debit' => $amount,
                'credit' => 0,
                'narration' => "Sale Invoice #{$invoiceNo}",
            ]);

            // Cr Sales Revenue
            VoucherDetail::create([
                'voucher_master_id' => $voucher->id,
                'account_id' => $salesAccountId,
                'debit' => 0,
                'credit' => $amount,
                'narration' => "Sale Invoice #{$invoiceNo}",
            ]);

            // Journal Entries
            $journalService = app(JournalEntryService::class);

            // Dr Receivable with customer party
            $journalService->recordEntry(
                $voucher,
                $receivableAccountId,
                $amount,
                0,
                "Sale Invoice #{$invoiceNo}",
                $date,
                $customer
            );

            // Cr Sales
            $journalService->recordEntry(
                $voucher,
                $salesAccountId,
                0,
                $amount,
                "Sale Invoice #{$invoiceNo}",
                $date
            );

            return $voucher;
        });
    }

    /**
     * Generate unique voucher number
     */
    private function generateVoucherNo(string $type): string
    {
        $prefix = match ($type) {
            'receipt' => 'RV',
            'payment' => 'PV',
            'expense' => 'EV',
            'journal' => 'JV',
            default => 'V',
        };

        $year = date('Y');
        $lastVoucher = VoucherMaster::withoutGlobalScopes()
            ->where('voucher_no', 'like', "{$prefix}-{$year}-%")
            ->orderBy('id', 'desc')
            ->first();

        if ($lastVoucher) {
            $parts = explode('-', $lastVoucher->voucher_no);
            $nextNum = (int) end($parts) + 1;
        } else {
            $nextNum = 1;
        }

        $candidate = "{$prefix}-{$year}-" . str_pad((string) $nextNum, 4, '0', STR_PAD_LEFT);
        while (VoucherMaster::withoutGlobalScopes()->where('voucher_no', $candidate)->exists()) {
            $nextNum++;
            $candidate = "{$prefix}-{$year}-" . str_pad((string) $nextNum, 4, '0', STR_PAD_LEFT);
        }

        return $candidate;
    }

    /**
     * Get Accounts Receivable account ID
     */
    public function getAccountsReceivableId(): int
    {
        $account = Account::where('title', 'like', '%Receivable%')
            ->orWhere('account_code', 'AR')
            ->first();

        if (! $account) {
            $account = Account::create([
                'title' => 'Accounts Receivable',
                'account_code' => 'AR',
                'type' => 'Debit',
                'head_id' => null,
                'opening_balance' => 0,
                'status' => 1,
            ]);
        }

        return $account->id;
    }

    /**
     * Get Sales Revenue account ID
     */
    public function getSalesRevenueId(): int
    {
        $account = Account::where('title', 'like', '%Sales%')
            ->orWhere('account_code', 'SALES')
            ->first();

        if (! $account) {
            $account = Account::create([
                'title' => 'Sales Revenue',
                'account_code' => 'SALES',
                'type' => 'Credit', // Income is Credit nature
                'head_id' => null,
                'opening_balance' => 0,
                'status' => 1,
            ]);
        }

        return $account->id;
    }

    /**
     * Ensure a default "Cash in Hand" account exists under the "Cash" head.
     */
    public function ensureDefaultCashInHandAccount(): Account
    {
        $cashHead = AccountHead::whereRaw("LOWER(TRIM(name)) = 'cash'")->first();
        if (! $cashHead) {
            $cashHead = AccountHead::create([
                'name' => 'Cash',
                'opening_balance' => 0,
            ]);
        }

        $account = Account::where('status', 1)
            ->where(function ($q) use ($cashHead) {
                $q->where('head_id', $cashHead->id)
                    ->orWhere('account_code', 'CASH')
                    ->orWhere('title', 'like', '%cash%');
            })
            ->orderByRaw("CASE WHEN LOWER(title) = 'cash in hand' THEN 0 WHEN account_code = 'CASH' THEN 1 ELSE 2 END")
            ->first();

        if (! $account) {
            $account = Account::create([
                'title' => 'Cash in Hand',
                'account_code' => 'CASH',
                'type' => 'Debit',
                'head_id' => $cashHead->id,
                'opening_balance' => 0,
                'current_balance' => 0,
                'status' => 1,
            ]);
        }

        return $account;
    }

    /**
     * Fetch all active Cash/Bank accounts, guaranteeing a default Cash in Hand account exists.
     */
    public function getCashAndBankAccounts()
    {
        $this->ensureDefaultCashInHandAccount();

        $cashAndBankHeads = AccountHead::where(function ($q) {
            $q->whereIn('name', ['Cash', 'Bank', 'cash', 'bank'])
                ->orWhere('name', 'like', '%cash%')
                ->orWhere('name', 'like', '%bank%');
        })->pluck('id');

        return Account::where('status', 1)
            ->where(function ($q) use ($cashAndBankHeads) {
                if ($cashAndBankHeads->isNotEmpty()) {
                    $q->whereIn('head_id', $cashAndBankHeads);
                }
                $q->orWhere('title', 'like', '%cash%')
                    ->orWhere('title', 'like', '%bank%');
            })
            ->orderBy('title')
            ->get();
    }

    /**
     * Get Cash account ID
     */
    public function getCashAccountId(): int
    {
        return $this->ensureDefaultCashInHandAccount()->id;
    }

    /**
     * Get Accounts Payable account ID (Liability)
     * Auto-creates if missing.
     */
    public function getAccountsPayableId(): int
    {
        $account = Account::where('title', 'like', '%Payable%')
            ->orWhere('account_code', 'AP')
            ->first();

        if (! $account) {
            \Log::info("BalanceService: 'Accounts Payable' missing, creating it.");
            // Ideally should find a Liability Head, but for now create without head or default
            $account = Account::create([
                'title' => 'Accounts Payable',
                'account_code' => 'AP',
                'type' => 'Credit', // Liability is Cr nature
                'head_id' => null, // Or look for Liability head
                'opening_balance' => 0,
                'status' => 1,
                'is_active' => 1,
            ]);
        }

        return $account->id;
    }

    /**
     * Get Purchase Expense account ID (Expense)
     * Auto-creates if missing.
     */
    public function getPurchaseExpenseId(): int
    {
        $account = Account::where('title', 'like', '%Purchase%')
            ->orWhere('title', 'like', '%Cost of Goods%')
            ->orWhere('account_code', 'PURCHASE')
            ->orWhere('account_code', 'COGS')
            ->first();

        if (! $account) {
            \Log::info("BalanceService: 'Purchase Expense' missing, creating it.");
            $account = Account::create([
                'title' => 'Purchase Expense',
                'account_code' => 'PURCHASE',
                'type' => 'Debit', // Expense is Dr nature
                'head_id' => null, // Or look for Expense head
                'opening_balance' => 0,
                'status' => 1,
                'is_active' => 1,
            ]);
        }

        return $account->id;
    }

    /**
     * Format balance with Dr/Cr indicator
     */
    public static function formatBalance(float $balance): string
    {
        $formatted = number_format(abs($balance), 2);
        $suffix = $balance >= 0 ? 'Dr' : 'Cr';

        return "{$formatted} {$suffix}";
    }
}
