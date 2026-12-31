<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductDeal;
use App\Models\ProductDepartment;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Unit;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class SyncController extends Controller
{
    /**
     * Helper: Read a sync timestamp/value from the settings table safely.
     */
    private function getSyncSetting(string $key): ?string
    {
        if (!Schema::hasTable('settings')) {
            return null;
        }
        $val = DB::table('settings')->where('key', $key)->value('value');
        return $val ? (string) $val : null;
    }

    /**
     * Helper: Persist a sync timestamp/value into the settings table safely.
     */
    private function setSyncSetting(string $key, string $value): void
    {
        if (!Schema::hasTable('settings')) {
            return;
        }
        $exists = DB::table('settings')->where('key', $key)->exists();
        if ($exists) {
            DB::table('settings')->where('key', $key)->update([
                'value' => $value,
                'updated_at' => now(),
            ]);
        } else {
            $row = [
                'key' => $key,
                'value' => $value,
                'created_at' => now(),
                'updated_at' => now(),
            ];
            if (Schema::hasColumn('settings', 'type')) {
                $row['type'] = 'string';
            }
            if (Schema::hasColumn('settings', 'group')) {
                $row['group'] = 'sync';
            }
            if (Schema::hasColumn('settings', 'label')) {
                $row['label'] = Str::headline($key);
            }
            DB::table('settings')->insert($row);
        }
    }

    /**
     * Helper: Check if incoming timestamp is strictly newer (or equal when $allowEqual is true) than existing.
     */
    private function isIncomingNewer(?string $incomingTs, $existingTs, bool $allowEqual = false): bool
    {
        if (empty($incomingTs) || empty($existingTs)) {
            return true;
        }
        try {
            $in = Carbon::parse($incomingTs);
            $ex = Carbon::parse($existingTs);
            return $allowEqual ? $in->greaterThanOrEqualTo($ex) : $in->greaterThan($ex);
        } catch (\Throwable $e) {
            return true;
        }
    }

    /**
     * Helper: Filter an associative array to only existing columns of a table.
     */
    private function filterColumns(string $table, array $data, array $exclude = ['id']): array
    {
        static $columnsCache = [];
        if (!isset($columnsCache[$table])) {
            $columnsCache[$table] = Schema::hasTable($table) ? Schema::getColumnListing($table) : [];
        }
        $allowed = array_diff($columnsCache[$table], $exclude);
        return array_intersect_key($data, array_flip($allowed));
    }

    /**
     * Helper: Collect incremental RBAC data (Permissions, Roles, Users) updated since $since.
     */
    private function collectRbacPayload(?string $since): array
    {
        $permQuery = Permission::query();
        $roleQuery = Role::with('permissions');
        $userQuery = User::with('roles');

        if (!empty($since)) {
            $sinceCarbon = Carbon::parse($since);
            $permQuery->where('updated_at', '>', $sinceCarbon);
            $roleQuery->where('updated_at', '>', $sinceCarbon);
            $userQuery->where('updated_at', '>', $sinceCarbon);
        }

        $permissions = $permQuery->get()->map(function ($p) {
            return [
                'name' => $p->name,
                'guard_name' => $p->guard_name ?? 'web',
                'updated_at' => optional($p->updated_at)->toDateTimeString(),
            ];
        })->values()->toArray();

        $roles = $roleQuery->get()->map(function ($r) {
            return [
                'name' => $r->name,
                'guard_name' => $r->guard_name ?? 'web',
                'branch_id' => $r->branch_id ?? null,
                'permissions' => $r->permissions->pluck('name')->values()->toArray(),
                'updated_at' => optional($r->updated_at)->toDateTimeString(),
            ];
        })->values()->toArray();

        $users = $userQuery->get()->map(function ($u) {
            return [
                'name' => $u->name,
                'email' => $u->email,
                'usertype' => $u->usertype ?? null,
                'branch_id' => $u->branch_id ?? null,
                'password' => $u->getAuthPassword(),
                'can_approve_returns' => $u->can_approve_returns ?? 0,
                'can_approve_past_deadline_returns' => $u->can_approve_past_deadline_returns ?? 0,
                'roles' => $u->roles->pluck('name')->values()->toArray(),
                'updated_at' => optional($u->updated_at)->toDateTimeString(),
            ];
        })->values()->toArray();

        return [
            'permissions' => $permissions,
            'roles' => $roles,
            'users' => $users,
        ];
    }

    /**
     * Helper: Apply incoming RBAC payload (Permissions, Roles, Users) idempotently with zero duplicates.
     */
    private function applyRbacPayload(array $permissions, array $roles, array $users, bool $allowEqual = false): array
    {
        $counts = ['permissions' => 0, 'roles' => 0, 'users' => 0];

        foreach ($permissions as $pData) {
            $name = trim((string) ($pData['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $guard = $pData['guard_name'] ?? 'web';
            $perm = Permission::firstOrCreate(['name' => $name, 'guard_name' => $guard]);
            if ($perm->wasRecentlyCreated) {
                $counts['permissions']++;
            }
        }

        foreach ($roles as $rData) {
            $name = trim((string) ($rData['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $guard = $rData['guard_name'] ?? 'web';
            $incomingUpdatedAt = $rData['updated_at'] ?? null;
            $permNames = $rData['permissions'] ?? [];

            $role = Role::where('name', $name)->where('guard_name', $guard)->first();
            $isNew = false;
            if (!$role) {
                $role = Role::create([
                    'name' => $name,
                    'guard_name' => $guard,
                ]);
                $isNew = true;
            }

            if ($isNew || $this->isIncomingNewer($incomingUpdatedAt, $role->updated_at, $allowEqual)) {
                if (!empty($permNames)) {
                    foreach ($permNames as $pn) {
                        Permission::firstOrCreate(['name' => $pn, 'guard_name' => $guard]);
                    }
                    // Never accidentally strip Super Admin permissions
                    if (strtolower($role->name) === 'super admin') {
                        $role->givePermissionTo($permNames);
                    } else {
                        $role->syncPermissions($permNames);
                    }
                }
                if (!empty($incomingUpdatedAt)) {
                    DB::table('roles')->where('id', $role->id)->update(['updated_at' => Carbon::parse($incomingUpdatedAt)]);
                }
                $counts['roles']++;
            }
        }

        foreach ($users as $uData) {
            $email = trim((string) ($uData['email'] ?? ''));
            if ($email === '') {
                continue;
            }
            $incomingUpdatedAt = $uData['updated_at'] ?? null;
            $roleNames = $uData['roles'] ?? [];
            $passwordHash = $uData['password'] ?? null;

            $user = User::where('email', $email)->first();
            $isNew = false;

            if (!$user) {
                $attrs = $this->filterColumns('users', [
                    'name' => $uData['name'] ?? $email,
                    'email' => $email,
                    'usertype' => $uData['usertype'] ?? 'user',
                    'branch_id' => $uData['branch_id'] ?? null,
                    'password' => $passwordHash ?: bcrypt(Str::random(16)),
                    'can_approve_returns' => $uData['can_approve_returns'] ?? 0,
                    'can_approve_past_deadline_returns' => $uData['can_approve_past_deadline_returns'] ?? 0,
                ]);
                $user = User::create($attrs);
                $isNew = true;
            }

            if ($isNew || $this->isIncomingNewer($incomingUpdatedAt, $user->updated_at, $allowEqual)) {
                if (!$isNew) {
                    $updateAttrs = $this->filterColumns('users', [
                        'name' => $uData['name'] ?? $user->name,
                        'usertype' => $uData['usertype'] ?? $user->usertype,
                        'can_approve_returns' => $uData['can_approve_returns'] ?? $user->can_approve_returns,
                        'can_approve_past_deadline_returns' => $uData['can_approve_past_deadline_returns'] ?? $user->can_approve_past_deadline_returns,
                    ]);
                    if (!empty($passwordHash) && (str_starts_with($passwordHash, '$2y$') || str_starts_with($passwordHash, '$2a$') || str_starts_with($passwordHash, '$argon'))) {
                        $updateAttrs['password'] = $passwordHash;
                    }
                    $user->fill($updateAttrs);
                    $user->save();
                }

                if (!empty($roleNames)) {
                    $existingRoles = Role::whereIn('name', $roleNames)->pluck('name')->toArray();
                    if (!empty($existingRoles)) {
                        $user->syncRoles($existingRoles);
                    }
                }

                if (!empty($incomingUpdatedAt)) {
                    DB::table('users')->where('id', $user->id)->update(['updated_at' => Carbon::parse($incomingUpdatedAt)]);
                }
                $counts['users']++;
            }
        }

        if ($counts['permissions'] > 0 || $counts['roles'] > 0 || $counts['users'] > 0) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }

        return $counts;
    }

    /**
     * Runs on the LOCAL server instance to PUSH unsynced/updated data to the CLOUD.
     */
    public function syncToCloud(Request $request)
    {
        $cloudSyncUrl = trim((string) config('services.cloud_sync.url', ''));
        $syncToken = trim((string) config('services.cloud_sync.token', ''));

        if ($cloudSyncUrl === '' || $syncToken === '') {
            return response()->json([
                'status' => 'error',
                'message' => 'Cloud sync is not configured. Please set CLOUD_SYNC_URL and SYNC_TOKEN in .env and run php artisan config:clear.'
            ], 422);
        }

        $cloudSyncUrl = rtrim($cloudSyncUrl, '/');
        $pushStartedAt = now()->toDateTimeString();

        // 1. Fetch unsynced customers (ensure every customer has a UUID first)
        $unsyncedCustomers = Customer::withoutGlobalScopes()->where('is_synced', 0)->get();
        $customers = $unsyncedCustomers->map(function ($c) {
            if (empty($c->uuid)) {
                $c->uuid = (string) Str::uuid();
                DB::table('customers')->where('id', $c->id)->update(['uuid' => $c->uuid]);
            }
            $arr = $c->toArray();
            $arr['uuid'] = $c->uuid;
            $arr['created_at'] = optional($c->created_at)->toDateTimeString();
            $arr['updated_at'] = optional($c->updated_at)->toDateTimeString();
            return $arr;
        })->values()->toArray();

        // 2. Fetch unsynced sales with items (ensure every sale has a UUID first)
        $unsyncedSales = Sale::withoutGlobalScopes()->where('is_synced', 0)->get();
        $sales = $unsyncedSales->map(function ($s) {
            if (empty($s->uuid)) {
                $s->uuid = (string) Str::uuid();
                DB::table('sales')->where('id', $s->id)->update(['uuid' => $s->uuid]);
            }
            $sData = $s->toArray();
            $sData['uuid'] = $s->uuid;
            $sData['created_at'] = optional($s->created_at)->toDateTimeString();
            $sData['updated_at'] = optional($s->updated_at)->toDateTimeString();

            // Map customer local ID to UUID and customer code
            $cust = Customer::withoutGlobalScopes()->find($s->customer_id);
            if ($cust && empty($cust->uuid)) {
                $cust->uuid = (string) Str::uuid();
                DB::table('customers')->where('id', $cust->id)->update(['uuid' => $cust->uuid]);
            }
            $sData['customer_uuid'] = $cust ? $cust->uuid : null;
            $sData['customer_code'] = $cust ? $cust->customer_id : null;

            // Load items and map product local ID to SKU
            $sData['items'] = SaleItem::where('sale_id', $s->id)->get()->map(function ($item) {
                $iData = $item->toArray();
                $prod = Product::withoutGlobalScopes()->withTrashed()->find($item->product_id);
                $iData['product_code'] = $prod ? $prod->item_code : null;
                $iData['product_name_ref'] = $prod ? $prod->item_name : ($item->product_name ?? null);
                return $iData;
            })->values()->toArray();

            return $sData;
        })->values()->toArray();

        // 3. Collect incremental Roles, Permissions & Users updated since last push
        $lastRbacPush = $this->getSyncSetting('sync_last_rbac_push_at');
        $rbac = $this->collectRbacPayload($lastRbacPush);

        if (
            empty($customers) &&
            empty($sales) &&
            empty($rbac['permissions']) &&
            empty($rbac['roles']) &&
            empty($rbac['users'])
        ) {
            return response()->json([
                'status' => 'success',
                'message' => 'Your local database is already fully synchronized with the cloud!'
            ]);
        }

        try {
            $response = Http::timeout(60)
                ->withoutVerifying()
                ->withHeaders(['X-Sync-Token' => $syncToken])
                ->post($cloudSyncUrl . '/api/receive-sync', [
                    'customers' => $customers,
                    'sales' => $sales,
                    'permissions' => $rbac['permissions'],
                    'roles' => $rbac['roles'],
                    'users' => $rbac['users'],
                ]);

            if ($response->successful()) {
                $resData = $response->json();
                if (isset($resData['status']) && $resData['status'] === 'success') {
                    // Mark pushed records as synced without touching updated_at
                    if (!empty($customers)) {
                        DB::table('customers')
                            ->whereIn('uuid', collect($customers)->pluck('uuid')->filter()->all())
                            ->update(['is_synced' => 1]);
                    }
                    if (!empty($sales)) {
                        DB::table('sales')
                            ->whereIn('uuid', collect($sales)->pluck('uuid')->filter()->all())
                            ->update(['is_synced' => 1]);
                    }
                    $this->setSyncSetting('sync_last_rbac_push_at', $pushStartedAt);

                    $summaryParts = [];
                    if (count($sales)) $summaryParts[] = count($sales) . ' sales';
                    if (count($customers)) $summaryParts[] = count($customers) . ' customers';
                    $rbacTotal = count($rbac['permissions']) + count($rbac['roles']) + count($rbac['users']);
                    if ($rbacTotal) $summaryParts[] = $rbacTotal . ' role/permission/user updates';

                    return response()->json([
                        'status' => 'success',
                        'message' => 'Push to Live completed successfully! Synced: ' . implode(', ', $summaryParts) . '.'
                    ]);
                }

                return response()->json([
                    'status' => 'error',
                    'message' => $resData['message'] ?? 'Sync failed on cloud server.'
                ], 500);
            }

            return response()->json([
                'status' => 'error',
                'message' => 'HTTP request failed: ' . $response->body()
            ], $response->status());
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Connection to cloud failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Runs on the CLOUD server instance to RECEIVE pushed data from LOCAL.
     */
    public function receiveSync(Request $request)
    {
        $configuredToken = trim((string) config('services.cloud_sync.token', ''));
        if ($configuredToken === '') {
            return response()->json([
                'status' => 'error',
                'message' => 'Sync token is not configured on the server.'
            ], 500);
        }

        $token = trim((string) ($request->header('X-Sync-Token') ?? $request->input('sync_token')));
        if ($token === '' || !hash_equals($configuredToken, $token)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized sync request.'], 401);
        }

        $payload = $request->all();
        $customers = $payload['customers'] ?? [];
        $sales = $payload['sales'] ?? [];
        $permissions = $payload['permissions'] ?? [];
        $roles = $payload['roles'] ?? [];
        $users = $payload['users'] ?? [];

        DB::beginTransaction();
        try {
            // 1. Sync Permissions, Roles & Users (zero duplicates, only newer updates)
            if (!empty($permissions) || !empty($roles) || !empty($users)) {
                $this->applyRbacPayload($permissions, $roles, $users, false);
            }

            // 2. Process customers (UUID-first, zero duplicates)
            foreach ($customers as $cData) {
                $uuid = $cData['uuid'] ?? null;
                $customerId = $cData['customer_id'] ?? null;
                $incomingUpdatedAt = $cData['updated_at'] ?? null;
                $incomingCreatedAt = $cData['created_at'] ?? null;
                unset($cData['id'], $cData['created_at'], $cData['updated_at']);

                // Match by UUID first; fallback to customer_id ONLY if existing record has no UUID yet
                $customer = null;
                if (!empty($uuid)) {
                    $customer = Customer::withoutGlobalScopes()->where('uuid', $uuid)->first();
                }
                if (!$customer && !empty($customerId)) {
                    $customer = Customer::withoutGlobalScopes()
                        ->where('customer_id', $customerId)
                        ->where(function ($q) {
                            $q->whereNull('uuid')->orWhere('uuid', '');
                        })
                        ->first();
                }

                $safeCustomerData = $this->filterColumns('customers', $cData, ['id', 'created_at', 'updated_at']);

                if (!$customer) {
                    $customer = new Customer();
                    $customer->fill($safeCustomerData);
                    $customer->uuid = !empty($uuid) ? $uuid : (string) Str::uuid();
                    $customer->is_synced = 1;
                    if (!empty($incomingCreatedAt)) {
                        $customer->created_at = Carbon::parse($incomingCreatedAt);
                    }
                    if (!empty($incomingUpdatedAt)) {
                        $customer->updated_at = Carbon::parse($incomingUpdatedAt);
                    }
                    $customer->save();
                } elseif ($this->isIncomingNewer($incomingUpdatedAt, $customer->updated_at, false)) {
                    $customer->fill($safeCustomerData);
                    if (!empty($uuid) && empty($customer->uuid)) {
                        $customer->uuid = $uuid;
                    }
                    $customer->is_synced = 1;
                    $customer->save();
                }
            }

            // 3. Process sales (STRICTLY UUID matching — NEVER overwrite a different bill by invoice_no!)
            $saleController = app(\App\Http\Controllers\SaleController::class);
            $balanceService = app(\App\Services\BalanceService::class);
            $transactionService = app(\App\Services\TransactionService::class);

            foreach ($sales as $sData) {
                $uuid = trim((string) ($sData['uuid'] ?? ''));
                $invoiceNo = $sData['invoice_no'] ?? null;
                $items = $sData['items'] ?? [];
                $incomingCreatedAt = $sData['created_at'] ?? null;
                $incomingUpdatedAt = $sData['updated_at'] ?? null;

                unset($sData['id'], $sData['items'], $sData['created_at'], $sData['updated_at']);

                $customerUuid = $sData['customer_uuid'] ?? null;
                $customerCode = $sData['customer_code'] ?? null;
                $cloudCustomer = null;
                if (!empty($customerUuid)) {
                    $cloudCustomer = Customer::withoutGlobalScopes()->where('uuid', $customerUuid)->first();
                }
                if (!$cloudCustomer && !empty($customerCode)) {
                    $cloudCustomer = Customer::withoutGlobalScopes()->where('customer_id', $customerCode)->first();
                }
                if ($cloudCustomer) {
                    $sData['customer_id'] = $cloudCustomer->id;
                }
                unset($sData['customer_uuid'], $sData['customer_code']);

                // STRICT UUID MATCHING ONLY (fixes overwriting live bills that had same INV-0001)
                $sale = null;
                if ($uuid !== '') {
                    $sale = Sale::withoutGlobalScopes()->where('uuid', $uuid)->first();
                }

                if (!$sale) {
                    // Check if invoice_no already exists on Live for a DIFFERENT sale
                    if (!empty($invoiceNo) && Sale::withoutGlobalScopes()->where('invoice_no', $invoiceNo)->exists()) {
                        $newInvoiceNo = Sale::generateInvoiceNo();
                        if (empty($newInvoiceNo) || Sale::withoutGlobalScopes()->where('invoice_no', $newInvoiceNo)->exists()) {
                            $newInvoiceNo = 'LOC-' . $invoiceNo . '-' . strtoupper(Str::random(4));
                        }
                        $sData['invoice_no'] = $newInvoiceNo;
                    }

                    $safeSaleData = $this->filterColumns('sales', $sData, ['id', 'created_at', 'updated_at']);
                    $sale = new Sale();
                    $sale->fill($safeSaleData);
                    $sale->uuid = $uuid !== '' ? $uuid : (string) Str::uuid();
                    $sale->is_synced = 1;

                    // Preserve exact local sale date & time
                    if (!empty($incomingCreatedAt)) {
                        $sale->timestamps = false;
                        $sale->created_at = Carbon::parse($incomingCreatedAt);
                        $sale->updated_at = !empty($incomingUpdatedAt) ? Carbon::parse($incomingUpdatedAt) : Carbon::parse($incomingCreatedAt);
                    }
                    $sale->save();
                    $sale->timestamps = true;

                    // Create sale items
                    foreach ($items as $iData) {
                        unset($iData['id'], $iData['sale_id']);

                        $productCode = $iData['product_code'] ?? null;
                        $productNameRef = $iData['product_name_ref'] ?? null;
                        $cloudProduct = null;
                        if (!empty($productCode)) {
                            $cloudProduct = Product::withoutGlobalScopes()->withTrashed()->where('item_code', $productCode)->first();
                        }
                        if (!$cloudProduct && !empty($productNameRef)) {
                            $cloudProduct = Product::withoutGlobalScopes()->withTrashed()->where('item_name', $productNameRef)->first();
                        }
                        if ($cloudProduct) {
                            $iData['product_id'] = $cloudProduct->id;
                        }
                        unset($iData['product_code'], $iData['product_name_ref']);

                        $safeItemData = $this->filterColumns('sale_items', $iData, ['id', 'sale_id']);
                        $saleItem = new SaleItem($safeItemData);
                        $saleItem->sale_id = $sale->id;
                        $saleItem->save();
                    }

                    // Process postings on the cloud ONLY for newly created posted sales
                    if ($sale->sale_status === 'posted') {
                        // 1. Deduct stock from warehouse
                        $saleController->handleStockImpact($sale, 'out');

                        // 2. Legacy Ledger posting
                        $saleController->updateLedger($sale);

                        // 3. Professional Ledger posting (Debit AR, Credit Sales)
                        $custForVoucher = $sale->customer_relation ?? Customer::withoutGlobalScopes()->find($sale->customer_id);
                        if ($custForVoucher) {
                            $date = $sale->created_at ? $sale->created_at->format('Y-m-d') : now()->format('Y-m-d');
                            $balanceService->createSaleVoucher(
                                $custForVoucher,
                                $sale->total_net,
                                $sale->invoice_no,
                                $date
                            );
                        }

                        // 4. Auto Receipt (cash payment posting)
                        $transactionService->createReceiptFromSale($sale);
                    }
                } elseif ($this->isIncomingNewer($incomingUpdatedAt, $sale->updated_at, false)) {
                    // Existing sale matched by same UUID — do NOT touch invoice_no or created_at, do NOT double-post stock/ledger
                    unset($sData['invoice_no']);
                    $safeSaleData = $this->filterColumns('sales', $sData, ['id', 'invoice_no', 'created_at', 'updated_at']);
                    $sale->fill($safeSaleData);
                    $sale->is_synced = 1;
                    $sale->save();
                }
            }

            DB::commit();
            return response()->json(['status' => 'success', 'message' => 'Sync payload processed successfully.']);
        } catch (\Exception $ex) {
            DB::rollBack();
            Log::error('Sync error on cloud: ' . $ex->getMessage());
            return response()->json(['status' => 'error', 'message' => $ex->getMessage()], 500);
        }
    }

    /**
     * Runs on the CLOUD server instance to EXPORT incremental changes (Live -> Local Pull).
     */
    public function exportPullSync(Request $request)
    {
        $configuredToken = trim((string) config('services.cloud_sync.token', ''));
        if ($configuredToken === '') {
            return response()->json([
                'status' => 'error',
                'message' => 'Sync token is not configured on the server.'
            ], 500);
        }

        $token = trim((string) ($request->header('X-Sync-Token') ?? $request->input('sync_token')));
        if ($token === '' || !hash_equals($configuredToken, $token)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized sync request.'], 401);
        }

        $since = trim((string) $request->input('since', ''));
        $sinceCarbon = $since !== '' ? Carbon::parse($since) : null;
        $serverTime = now()->toDateTimeString();

        try {
            // 1. RBAC (Permissions, Roles, Users)
            $rbac = $this->collectRbacPayload($since !== '' ? $since : null);

            // 2. Categories
            $catQuery = Category::withoutGlobalScopes();
            if ($sinceCarbon) $catQuery->where('updated_at', '>', $sinceCarbon);
            $categories = $catQuery->get()->map(function ($c) {
                $arr = $c->toArray();
                $arr['updated_at'] = optional($c->updated_at)->toDateTimeString();
                return $arr;
            })->values()->toArray();

            // 3. Units
            $unitQuery = Unit::query();
            if ($sinceCarbon) $unitQuery->where('updated_at', '>', $sinceCarbon);
            $units = $unitQuery->get()->map(function ($u) {
                $arr = $u->toArray();
                $arr['updated_at'] = optional($u->updated_at)->toDateTimeString();
                return $arr;
            })->values()->toArray();

            // 4. Product Departments
            $departments = [];
            if (Schema::hasTable('product_departments')) {
                $deptQuery = ProductDepartment::withoutGlobalScopes();
                if ($sinceCarbon) $deptQuery->where('updated_at', '>', $sinceCarbon);
                $departments = $deptQuery->get()->map(function ($d) {
                    $arr = $d->toArray();
                    $arr['updated_at'] = optional($d->updated_at)->toDateTimeString();
                    return $arr;
                })->values()->toArray();
            }

            // 5. Products (with category/unit/department names for safe ID mapping on local)
            $prodQuery = Product::withoutGlobalScopes();
            if ($sinceCarbon) $prodQuery->where('updated_at', '>', $sinceCarbon);
            $catMap = Category::withoutGlobalScopes()->pluck('name', 'id');
            $unitMap = Unit::pluck('name', 'id');
            $deptMap = Schema::hasTable('product_departments')
                ? ProductDepartment::withoutGlobalScopes()->pluck('name', 'id')
                : collect();

            $products = $prodQuery->get()->map(function ($p) use ($catMap, $unitMap, $deptMap) {
                $arr = $p->toArray();
                $arr['category_name'] = $p->category_id ? ($catMap[$p->category_id] ?? null) : null;
                $arr['unit_name'] = $p->unit_id ? ($unitMap[$p->unit_id] ?? null) : null;
                $arr['department_name'] = $p->department_id ? ($deptMap[$p->department_id] ?? null) : null;
                $arr['updated_at'] = optional($p->updated_at)->toDateTimeString();
                return $arr;
            })->values()->toArray();

            // 6. Product Deals
            $deals = [];
            if (Schema::hasTable('product_deals')) {
                $dealQuery = ProductDeal::withoutGlobalScopes();
                if ($sinceCarbon) $dealQuery->where('updated_at', '>', $sinceCarbon);
                $deals = $dealQuery->get()->map(function ($d) {
                    $arr = $d->toArray();
                    $arr['updated_at'] = optional($d->updated_at)->toDateTimeString();
                    return $arr;
                })->values()->toArray();
            }

            // 7. Customers (ensure UUID exists on Live before sending)
            $custQuery = Customer::withoutGlobalScopes();
            if ($sinceCarbon) $custQuery->where('updated_at', '>', $sinceCarbon);
            $customers = $custQuery->get()->map(function ($c) {
                if (empty($c->uuid)) {
                    $c->uuid = (string) Str::uuid();
                    DB::table('customers')->where('id', $c->id)->update(['uuid' => $c->uuid]);
                }
                $arr = $c->toArray();
                $arr['uuid'] = $c->uuid;
                $arr['updated_at'] = optional($c->updated_at)->toDateTimeString();
                return $arr;
            })->values()->toArray();

            return response()->json([
                'status' => 'success',
                'server_time' => $serverTime,
                'permissions' => $rbac['permissions'],
                'roles' => $rbac['roles'],
                'users' => $rbac['users'],
                'categories' => $categories,
                'units' => $units,
                'departments' => $departments,
                'products' => $products,
                'deals' => $deals,
                'customers' => $customers,
            ]);
        } catch (\Exception $ex) {
            Log::error('Pull export error on cloud: ' . $ex->getMessage());
            return response()->json(['status' => 'error', 'message' => $ex->getMessage()], 500);
        }
    }

    /**
     * Runs on the LOCAL server instance to PULL incremental updates from CLOUD (Live -> Local).
     */
    public function pullFromCloud(Request $request)
    {
        $cloudSyncUrl = trim((string) config('services.cloud_sync.url', ''));
        $syncToken = trim((string) config('services.cloud_sync.token', ''));

        if ($cloudSyncUrl === '' || $syncToken === '') {
            return response()->json([
                'status' => 'error',
                'message' => 'Cloud sync is not configured. Please set CLOUD_SYNC_URL and SYNC_TOKEN in .env and run php artisan config:clear.'
            ], 422);
        }

        $cloudSyncUrl = rtrim($cloudSyncUrl, '/');
        $lastPullAt = $this->getSyncSetting('sync_last_pull_at');

        try {
            $response = Http::timeout(60)
                ->withoutVerifying()
                ->withHeaders(['X-Sync-Token' => $syncToken])
                ->post($cloudSyncUrl . '/api/pull-sync', [
                    'since' => $lastPullAt,
                ]);

            if (!$response->successful()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'HTTP pull request failed: ' . $response->body()
                ], $response->status());
            }

            $data = $response->json();
            if (($data['status'] ?? '') !== 'success') {
                return response()->json([
                    'status' => 'error',
                    'message' => $data['message'] ?? 'Pull sync failed on cloud server.'
                ], 500);
            }

            $counts = [
                'permissions' => 0,
                'roles' => 0,
                'users' => 0,
                'categories' => 0,
                'units' => 0,
                'departments' => 0,
                'products' => 0,
                'deals' => 0,
                'customers' => 0,
            ];

            DB::beginTransaction();
            try {
                // 1. RBAC (Permissions, Roles, Users)
                $rbacCounts = $this->applyRbacPayload(
                    $data['permissions'] ?? [],
                    $data['roles'] ?? [],
                    $data['users'] ?? [],
                    false
                );
                $counts['permissions'] = $rbacCounts['permissions'];
                $counts['roles'] = $rbacCounts['roles'];
                $counts['users'] = $rbacCounts['users'];

                // 2. Categories (match by name)
                foreach ($data['categories'] ?? [] as $cData) {
                    $name = trim((string) ($cData['name'] ?? ''));
                    if ($name === '') continue;
                    $incomingUpdatedAt = $cData['updated_at'] ?? null;
                    $safe = $this->filterColumns('categories', $cData, ['id', 'created_at', 'updated_at']);

                    $cat = Category::withoutGlobalScopes()->where('name', $name)->first();
                    if (!$cat) {
                        $cat = Category::create($safe);
                        $counts['categories']++;
                    } elseif ($this->isIncomingNewer($incomingUpdatedAt, $cat->updated_at, false)) {
                        $cat->fill($safe);
                        $cat->save();
                        $counts['categories']++;
                    }
                }

                // 3. Units (match by name)
                foreach ($data['units'] ?? [] as $uData) {
                    $name = trim((string) ($uData['name'] ?? ''));
                    if ($name === '') continue;
                    $incomingUpdatedAt = $uData['updated_at'] ?? null;
                    $safe = $this->filterColumns('units', $uData, ['id', 'base_unit_id', 'created_at', 'updated_at']);

                    $unit = Unit::where('name', $name)->first();
                    if (!$unit) {
                        $unit = Unit::create($safe);
                        $counts['units']++;
                    } elseif ($this->isIncomingNewer($incomingUpdatedAt, $unit->updated_at, false)) {
                        $unit->fill($safe);
                        $unit->save();
                        $counts['units']++;
                    }
                }

                // 4. Product Departments (match by name)
                if (Schema::hasTable('product_departments')) {
                    foreach ($data['departments'] ?? [] as $dData) {
                        $name = trim((string) ($dData['name'] ?? ''));
                        if ($name === '') continue;
                        $incomingUpdatedAt = $dData['updated_at'] ?? null;
                        $safe = $this->filterColumns('product_departments', $dData, ['id', 'created_at', 'updated_at']);

                        $dept = ProductDepartment::withoutGlobalScopes()->where('name', $name)->first();
                        if (!$dept) {
                            $dept = ProductDepartment::create($safe);
                            $counts['departments']++;
                        } elseif ($this->isIncomingNewer($incomingUpdatedAt, $dept->updated_at, false)) {
                            $dept->fill($safe);
                            $dept->save();
                            $counts['departments']++;
                        }
                    }
                }

                // 5. Products (match by item_code first, fallback item_name — zero duplicates)
                $localCatMap = Category::withoutGlobalScopes()->pluck('id', 'name');
                $localUnitMap = Unit::pluck('id', 'name');
                $localDeptMap = Schema::hasTable('product_departments')
                    ? ProductDepartment::withoutGlobalScopes()->pluck('id', 'name')
                    : collect();

                foreach ($data['products'] ?? [] as $pData) {
                    $itemCode = trim((string) ($pData['item_code'] ?? ''));
                    $itemName = trim((string) ($pData['item_name'] ?? ''));
                    if ($itemCode === '' && $itemName === '') continue;

                    $incomingUpdatedAt = $pData['updated_at'] ?? null;

                    if (!empty($pData['category_name']) && isset($localCatMap[$pData['category_name']])) {
                        $pData['category_id'] = $localCatMap[$pData['category_name']];
                    }
                    if (!empty($pData['unit_name']) && isset($localUnitMap[$pData['unit_name']])) {
                        $pData['unit_id'] = $localUnitMap[$pData['unit_name']];
                    }
                    if (!empty($pData['department_name']) && isset($localDeptMap[$pData['department_name']])) {
                        $pData['department_id'] = $localDeptMap[$pData['department_name']];
                    }

                    $safe = $this->filterColumns('products', $pData, ['id', 'created_at', 'updated_at', 'deleted_at']);

                    $product = null;
                    if ($itemCode !== '') {
                        $product = Product::withoutGlobalScopes()->withTrashed()->where('item_code', $itemCode)->first();
                    }
                    if (!$product && $itemName !== '') {
                        $product = Product::withoutGlobalScopes()->withTrashed()->where('item_name', $itemName)->first();
                    }

                    if (!$product) {
                        Product::create($safe);
                        $counts['products']++;
                    } elseif ($this->isIncomingNewer($incomingUpdatedAt, $product->updated_at, false)) {
                        if ($product->trashed()) {
                            $product->restore();
                        }
                        $product->fill($safe);
                        $product->save();
                        $counts['products']++;
                    }
                }

                // 6. Product Deals (match by name)
                if (Schema::hasTable('product_deals')) {
                    foreach ($data['deals'] ?? [] as $dealData) {
                        $name = trim((string) ($dealData['name'] ?? ''));
                        if ($name === '') continue;
                        $incomingUpdatedAt = $dealData['updated_at'] ?? null;
                        $safe = $this->filterColumns('product_deals', $dealData, ['id', 'created_at', 'updated_at']);

                        $deal = ProductDeal::withoutGlobalScopes()->where('name', $name)->first();
                        if (!$deal) {
                            ProductDeal::create($safe);
                            $counts['deals']++;
                        } elseif ($this->isIncomingNewer($incomingUpdatedAt, $deal->updated_at, false)) {
                            $deal->fill($safe);
                            $deal->save();
                            $counts['deals']++;
                        }
                    }
                }

                // 7. Customers (match by UUID first, fallback customer_id when local has no UUID — mark is_synced = 1!)
                foreach ($data['customers'] ?? [] as $cData) {
                    $uuid = trim((string) ($cData['uuid'] ?? ''));
                    $customerCode = trim((string) ($cData['customer_id'] ?? ''));
                    if ($uuid === '' && $customerCode === '') continue;

                    $incomingUpdatedAt = $cData['updated_at'] ?? null;
                    $safe = $this->filterColumns('customers', $cData, ['id', 'created_at', 'updated_at']);
                    $safe['is_synced'] = 1; // Prevent push-back loop!

                    $customer = null;
                    if ($uuid !== '') {
                        $customer = Customer::withoutGlobalScopes()->where('uuid', $uuid)->first();
                    }
                    if (!$customer && $customerCode !== '') {
                        $customer = Customer::withoutGlobalScopes()
                            ->where('customer_id', $customerCode)
                            ->where(function ($q) {
                                $q->whereNull('uuid')->orWhere('uuid', '');
                            })
                            ->first();
                    }

                    if (!$customer) {
                        $customer = new Customer();
                        $customer->fill($safe);
                        $customer->uuid = $uuid !== '' ? $uuid : (string) Str::uuid();
                        $customer->is_synced = 1;
                        $customer->save();
                        $counts['customers']++;
                    } elseif ($this->isIncomingNewer($incomingUpdatedAt, $customer->updated_at, false)) {
                        $customer->fill($safe);
                        if ($uuid !== '' && empty($customer->uuid)) {
                            $customer->uuid = $uuid;
                        }
                        $customer->is_synced = 1;
                        $customer->save();
                        $counts['customers']++;
                    }
                }

                DB::commit();

                // Save cloud server time as watermark for next incremental pull
                $newWatermark = $data['server_time'] ?? now()->toDateTimeString();
                $this->setSyncSetting('sync_last_pull_at', $newWatermark);
                // Also advance RBAC push watermark so pulled RBAC doesn't immediately re-push
                $this->setSyncSetting('sync_last_rbac_push_at', now()->toDateTimeString());

                $parts = [];
                if ($counts['products']) $parts[] = "{$counts['products']} products";
                if ($counts['categories']) $parts[] = "{$counts['categories']} categories";
                if ($counts['deals']) $parts[] = "{$counts['deals']} deals";
                if ($counts['customers']) $parts[] = "{$counts['customers']} customers";
                $rbacTotal = $counts['permissions'] + $counts['roles'] + $counts['users'];
                if ($rbacTotal) $parts[] = "{$rbacTotal} roles/permissions/users";

                $msg = empty($parts)
                    ? 'Local database is already up to date with Live!'
                    : 'Pull from Live completed! Updated/Added: ' . implode(', ', $parts) . '.';

                return response()->json([
                    'status' => 'success',
                    'message' => $msg,
                    'counts' => $counts,
                ]);
            } catch (\Exception $ex) {
                DB::rollBack();
                Log::error('Local pull apply error: ' . $ex->getMessage());
                return response()->json(['status' => 'error', 'message' => $ex->getMessage()], 500);
            }
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Connection to cloud failed: ' . $e->getMessage()
            ], 500);
        }
    }
}
