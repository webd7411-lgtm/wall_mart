<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Customer;
use App\Models\OrderDeal;
use App\Models\Product;
use App\Models\ProductDeal;
use App\Models\ProductDealItem;
use App\Models\ProductDepartment;
use App\Models\ProductVariant;
use App\Models\RestaurantTable;
use App\Models\Rider;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleReturn;
use App\Models\SaleReturnItem;
use App\Models\ShopStock;
use App\Models\VoucherDetail;
use App\Models\VoucherMaster;
use App\Models\Unit;
use App\Models\User;
use App\Models\Waiter;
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
     * Preserve source timestamps so incremental syncs do not loop backwards/forwards.
     */
    private function preserveTimestamps(string $table, int $id, ?string $createdAt, ?string $updatedAt, bool $isNew): void
    {
        $updates = [];
        if ($isNew && !empty($createdAt)) {
            try {
                $updates['created_at'] = Carbon::parse($createdAt);
            } catch (\Throwable $e) {
            }
        }
        if (!empty($updatedAt)) {
            try {
                $updates['updated_at'] = Carbon::parse($updatedAt);
            } catch (\Throwable $e) {
            }
        }
        if (!empty($updates)) {
            DB::table($table)->where('id', $id)->update($updates);
        }
    }

    private function resolveProductByRef(?string $code, ?string $name): ?Product
    {
        $query = Product::withoutGlobalScopes()->withTrashed();
        $code = trim((string) $code);
        $name = trim((string) $name);

        if ($code !== '') {
            $found = (clone $query)->where('item_code', $code)->first();
            if ($found) {
                return $found;
            }
        }
        if ($name !== '') {
            return $query->where('item_name', $name)->first();
        }

        return null;
    }

    private function resolveVariantByName(?int $productId, ?string $name): ?ProductVariant
    {
        $name = trim((string) $name);
        if (!$productId || $name === '' || !Schema::hasTable('product_variants')) {
            return null;
        }

        return ProductVariant::where('product_id', $productId)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->first();
    }

    /**
     * Collect full/incremental catalog + restaurant operations payload.
     * Used for both Local -> Live push and Live -> Local pull.
     */
    private function collectCatalogPayload(?Carbon $since = null): array
    {
        $after = function ($query) use ($since) {
            if ($since) {
                $query->where('updated_at', '>', $since);
            }
            return $query;
        };

        $categories = $after(Category::withoutGlobalScopes())->get()->map(function ($c) {
            $arr = $c->toArray();
            $arr['updated_at'] = optional($c->updated_at)->toDateTimeString();
            return $arr;
        })->values()->all();

        $units = $after(Unit::query())->get()->map(function ($u) {
            $arr = $u->toArray();
            $arr['updated_at'] = optional($u->updated_at)->toDateTimeString();
            return $arr;
        })->values()->all();

        $departments = [];
        if (Schema::hasTable('product_departments')) {
            $departments = $after(ProductDepartment::withoutGlobalScopes())->get()->map(function ($d) {
                $arr = $d->toArray();
                $arr['updated_at'] = optional($d->updated_at)->toDateTimeString();
                return $arr;
            })->values()->all();
        }

        $productLookup = Product::withoutGlobalScopes()
            ->withTrashed()
            ->get(['id', 'item_code', 'item_name'])
            ->keyBy('id');

        $catMap = Category::withoutGlobalScopes()->pluck('name', 'id');
        $unitMap = Unit::pluck('name', 'id');
        $deptMap = Schema::hasTable('product_departments')
            ? ProductDepartment::withoutGlobalScopes()->pluck('name', 'id')
            : collect();

        $productFlavours = collect();
        if (Schema::hasTable('product_flavours')) {
            $productFlavours = DB::table('product_flavours')->get()->groupBy('product_id');
        }

        $products = $after(Product::withoutGlobalScopes()->withTrashed())->get()->map(function ($p) use ($catMap, $unitMap, $deptMap, $productFlavours) {
            $arr = $p->toArray();
            $arr['category_name'] = $p->category_id ? ($catMap[$p->category_id] ?? null) : null;
            $arr['unit_name'] = $p->unit_id ? ($unitMap[$p->unit_id] ?? null) : null;
            $arr['department_name'] = $p->department_id ? ($deptMap[$p->department_id] ?? null) : null;
            $arr['flavours'] = $productFlavours->get($p->id, collect())->map(function ($f) {
                $fArr = (array) $f;
                $fArr['created_at'] = !empty($f->created_at) ? Carbon::parse($f->created_at)->toDateTimeString() : null;
                $fArr['updated_at'] = !empty($f->updated_at) ? Carbon::parse($f->updated_at)->toDateTimeString() : null;
                return $fArr;
            })->values()->all();
            $arr['updated_at'] = optional($p->updated_at)->toDateTimeString();
            return $arr;
        })->values()->all();

        $variants = [];
        if (Schema::hasTable('product_variants')) {
            $variantQuery = ProductVariant::query();
            if ($since) {
                $updatedProductIds = Product::withoutGlobalScopes()->withTrashed()
                    ->where('updated_at', '>', $since)
                    ->pluck('id')
                    ->all();
                $variantQuery->where(function ($q) use ($since, $updatedProductIds) {
                    $q->where('updated_at', '>', $since);
                    if (!empty($updatedProductIds)) {
                        $q->orWhereIn('product_id', $updatedProductIds);
                    }
                });
            }
            $variants = $variantQuery->get()->map(function ($v) use ($productLookup) {
                $arr = $v->toArray();
                $p = $productLookup->get($v->product_id);
                $arr['product_code'] = $p?->item_code;
                $arr['product_name'] = $p?->item_name;
                $arr['updated_at'] = optional($v->updated_at)->toDateTimeString();
                return $arr;
            })->values()->all();
        }

        $flavours = [];
        if (Schema::hasTable('product_flavours')) {
            $fq = DB::table('product_flavours');
            if ($since) {
                $fq->where('updated_at', '>', $since);
            }
            $flavours = $fq->get()->map(function ($f) use ($productLookup) {
                $arr = (array) $f;
                $p = $productLookup->get($f->product_id);
                $arr['product_code'] = $p?->item_code;
                $arr['product_name'] = $p?->item_name;
                $arr['updated_at'] = $f->updated_at ? Carbon::parse($f->updated_at)->toDateTimeString() : null;
                return $arr;
            })->values()->all();
        }

        $deals = [];
        if (Schema::hasTable('product_deals')) {
            $dq = ProductDeal::withoutGlobalScopes();
            if ($since) {
                $dq->where(function ($q) use ($since) {
                    $q->where('updated_at', '>', $since);
                    if (Schema::hasTable('product_deal_items')) {
                        $q->orWhereHas('items', function ($iq) use ($since) {
                            $iq->where('updated_at', '>', $since);
                        });
                    }
                });
            }
            $deals = $dq->get()->map(function ($d) use ($productLookup) {
                $arr = $d->toArray();
                $arr['updated_at'] = optional($d->updated_at)->toDateTimeString();
                $items = [];
                if (Schema::hasTable('product_deal_items')) {
                    $items = ProductDealItem::where('product_deal_id', $d->id)->get()->map(function ($it) use ($productLookup) {
                        $iArr = $it->toArray();
                        $p = $productLookup->get($it->product_id);
                        $iArr['product_code'] = $p?->item_code;
                        $iArr['product_name'] = $p?->item_name;
                        $variant = $it->variant_id ? ProductVariant::find($it->variant_id) : null;
                        $iArr['variant_name'] = $variant?->name;
                        $iArr['updated_at'] = optional($it->updated_at)->toDateTimeString();
                        return $iArr;
                    })->values()->all();
                }
                $arr['items'] = $items;
                return $arr;
            })->values()->all();
        }

        $shopStocks = [];
        if (Schema::hasTable('shop_stocks')) {
            $sq = DB::table('shop_stocks');
            if ($since) {
                $sq->where('updated_at', '>', $since);
            }
            $variantNames = Schema::hasTable('product_variants')
                ? ProductVariant::pluck('name', 'id')
                : collect();
            $shopStocks = $sq->get()->map(function ($row) use ($productLookup, $variantNames) {
                $arr = (array) $row;
                $p = $productLookup->get($row->product_id);
                $arr['product_code'] = $p?->item_code;
                $arr['product_name'] = $p?->item_name;
                $arr['variant_name'] = (!empty($row->variant_id) && isset($variantNames[$row->variant_id]))
                    ? $variantNames[$row->variant_id]
                    : null;
                $arr['updated_at'] = $row->updated_at ? Carbon::parse($row->updated_at)->toDateTimeString() : null;
                return $arr;
            })->values()->all();
        }

        $waiters = [];
        if (Schema::hasTable('waiters')) {
            $waiters = $after(Waiter::query())->get()->map(function ($w) {
                $arr = $w->toArray();
                $arr['updated_at'] = optional($w->updated_at)->toDateTimeString();
                return $arr;
            })->values()->all();
        }

        $riders = [];
        if (Schema::hasTable('riders')) {
            $userEmails = User::pluck('email', 'id');
            $riders = $after(Rider::withoutGlobalScopes())->get()->map(function ($r) use ($userEmails) {
                $arr = $r->toArray();
                $arr['user_email'] = $r->user_id ? ($userEmails[$r->user_id] ?? null) : null;
                $arr['updated_at'] = optional($r->updated_at)->toDateTimeString();
                return $arr;
            })->values()->all();
        }

        $tables = [];
        if (Schema::hasTable('restaurant_tables')) {
            $tables = $after(RestaurantTable::withoutGlobalScopes())->get()->map(function ($t) {
                $arr = $t->toArray();
                $arr['updated_at'] = optional($t->updated_at)->toDateTimeString();
                return $arr;
            })->values()->all();
        }

        $orderDeals = [];
        if (Schema::hasTable('order_deals')) {
            $orderDeals = $after(OrderDeal::query())->get()->map(function ($d) {
                $arr = $d->toArray();
                $arr['updated_at'] = optional($d->updated_at)->toDateTimeString();
                return $arr;
            })->values()->all();
        }

        return [
            'categories' => $categories,
            'units' => $units,
            'departments' => $departments,
            'products' => $products,
            'variants' => $variants,
            'flavours' => $flavours,
            'deals' => $deals,
            'shop_stocks' => $shopStocks,
            'waiters' => $waiters,
            'riders' => $riders,
            'restaurant_tables' => $tables,
            'order_deals' => $orderDeals,
        ];
    }

    /**
     * Apply incoming catalog + restaurant operations payload to this database.
     */
    private function applyCatalogPayload(array $data): array
    {
        $counts = [
            'categories' => 0,
            'units' => 0,
            'departments' => 0,
            'products' => 0,
            'variants' => 0,
            'flavours' => 0,
            'deals' => 0,
            'shop_stocks' => 0,
            'waiters' => 0,
            'riders' => 0,
            'restaurant_tables' => 0,
            'order_deals' => 0,
        ];

        // Categories (match by name)
        foreach ($data['categories'] ?? [] as $cData) {
            $name = trim((string) ($cData['name'] ?? ''));
            if ($name === '') continue;
            $safe = $this->filterColumns('categories', $cData, ['id', 'created_at', 'updated_at']);
            $incoming = $cData['updated_at'] ?? null;
            $cat = Category::withoutGlobalScopes()->where('name', $name)->first();
            if (!$cat) {
                $cat = new Category();
                $cat->fill($safe);
                if (empty($cat->branch_id)) $cat->branch_id = (int) config('restaurant.branch_id', 2);
                $cat->save();
                $this->preserveTimestamps('categories', $cat->id, $cData['created_at'] ?? null, $incoming, true);
                $counts['categories']++;
            } elseif ($this->isIncomingNewer($incoming, $cat->updated_at, false)) {
                $cat->fill($safe);
                $cat->save();
                $this->preserveTimestamps('categories', $cat->id, null, $incoming, false);
                $counts['categories']++;
            }
        }

        // Units (match by name)
        foreach ($data['units'] ?? [] as $uData) {
            $name = trim((string) ($uData['name'] ?? ''));
            if ($name === '') continue;
            $safe = $this->filterColumns('units', $uData, ['id', 'base_unit_id', 'created_at', 'updated_at']);
            $incoming = $uData['updated_at'] ?? null;
            $unit = Unit::where('name', $name)->first();
            if (!$unit) {
                $unit = new Unit();
                $unit->fill($safe);
                $unit->save();
                $this->preserveTimestamps('units', $unit->id, $uData['created_at'] ?? null, $incoming, true);
                $counts['units']++;
            } elseif ($this->isIncomingNewer($incoming, $unit->updated_at, false)) {
                $unit->fill($safe);
                $unit->save();
                $this->preserveTimestamps('units', $unit->id, null, $incoming, false);
                $counts['units']++;
            }
        }

        // Product departments (match by name)
        if (Schema::hasTable('product_departments')) {
            foreach ($data['departments'] ?? [] as $dData) {
                $name = trim((string) ($dData['name'] ?? ''));
                if ($name === '') continue;
                $safe = $this->filterColumns('product_departments', $dData, ['id', 'created_at', 'updated_at']);
                $incoming = $dData['updated_at'] ?? null;
                $dept = ProductDepartment::withoutGlobalScopes()->where('name', $name)->first();
                if (!$dept) {
                    $dept = new ProductDepartment();
                    $dept->fill($safe);
                    if (empty($dept->branch_id)) $dept->branch_id = (int) config('restaurant.branch_id', 2);
                    $dept->save();
                    $this->preserveTimestamps('product_departments', $dept->id, $dData['created_at'] ?? null, $incoming, true);
                    $counts['departments']++;
                } elseif ($this->isIncomingNewer($incoming, $dept->updated_at, false)) {
                    $dept->fill($safe);
                    $dept->save();
                    $this->preserveTimestamps('product_departments', $dept->id, null, $incoming, false);
                    $counts['departments']++;
                }
            }
        }

        $localCatMap = Category::withoutGlobalScopes()->pluck('id', 'name');
        $localUnitMap = Unit::pluck('id', 'name');
        $localDeptMap = Schema::hasTable('product_departments')
            ? ProductDepartment::withoutGlobalScopes()->pluck('id', 'name')
            : collect();

        // Products (match by item_code first, fallback item_name)
        foreach ($data['products'] ?? [] as $pData) {
            $itemCode = trim((string) ($pData['item_code'] ?? ''));
            $itemName = trim((string) ($pData['item_name'] ?? ''));
            if ($itemCode === '' && $itemName === '') continue;
            $incoming = $pData['updated_at'] ?? null;

            if (array_key_exists('category_name', $pData)) {
                $categoryName = trim((string) ($pData['category_name'] ?? ''));
                $pData['category_id'] = $categoryName !== '' ? ($localCatMap[$categoryName] ?? null) : null;
            }
            if (array_key_exists('unit_name', $pData)) {
                $unitName = trim((string) ($pData['unit_name'] ?? ''));
                $pData['unit_id'] = $unitName !== '' ? ($localUnitMap[$unitName] ?? null) : null;
            }
            if (array_key_exists('department_name', $pData)) {
                $deptName = trim((string) ($pData['department_name'] ?? ''));
                $pData['department_id'] = $deptName !== '' ? ($localDeptMap[$deptName] ?? null) : null;
            }

            $incomingDeletedAt = $pData['deleted_at'] ?? null;
            $safe = $this->filterColumns('products', $pData, ['id', 'created_at', 'updated_at', 'deleted_at']);
            $product = null;
            if ($itemCode !== '') {
                $product = Product::withoutGlobalScopes()->withTrashed()->where('item_code', $itemCode)->first();
            }
            if (!$product && $itemName !== '') {
                $product = Product::withoutGlobalScopes()->withTrashed()->where('item_name', $itemName)->first();
            }

            $productApplied = false;
            if (!$product) {
                $product = new Product();
                $product->fill($safe);
                if (empty($product->branch_id)) $product->branch_id = (int) config('restaurant.branch_id', 2);
                if (!empty($incomingDeletedAt)) {
                    $product->deleted_at = Carbon::parse($incomingDeletedAt);
                }
                $product->save();
                $this->preserveTimestamps('products', $product->id, $pData['created_at'] ?? null, $incoming, true);
                $counts['products']++;
                $productApplied = true;
            } elseif ($this->isIncomingNewer($incoming, $product->updated_at, false)) {
                $product->fill($safe);
                $product->deleted_at = !empty($incomingDeletedAt) ? Carbon::parse($incomingDeletedAt) : null;
                $product->save();
                $this->preserveTimestamps('products', $product->id, null, $incoming, false);
                $counts['products']++;
                $productApplied = true;
            }

            // Replace flavours only when the parent product itself was applied (handles deleted flavours)
            if ($productApplied && array_key_exists('flavours', $pData) && is_array($pData['flavours']) && Schema::hasTable('product_flavours')) {
                DB::table('product_flavours')->where('product_id', $product->id)->delete();
                foreach ($pData['flavours'] as $fRow) {
                    if (!is_array($fRow)) continue;
                    $fName = trim((string) ($fRow['name'] ?? ''));
                    if ($fName === '') continue;
                    $fSafe = $this->filterColumns('product_flavours', $fRow, ['id', 'product_id', 'created_at', 'updated_at']);
                    $fSafe['product_id'] = $product->id;
                    $fSafe['name'] = $fName;
                    $fSafe['created_at'] = !empty($fRow['created_at']) ? Carbon::parse($fRow['created_at']) : now();
                    $fSafe['updated_at'] = !empty($fRow['updated_at']) ? Carbon::parse($fRow['updated_at']) : now();
                    DB::table('product_flavours')->insert($fSafe);
                }
            }
        }

        // Product variants (match by product + variant name)
        if (Schema::hasTable('product_variants')) {
            foreach ($data['variants'] ?? [] as $vData) {
                $product = $this->resolveProductByRef($vData['product_code'] ?? null, $vData['product_name'] ?? null);
                if (!$product) continue;
                $name = trim((string) ($vData['name'] ?? ''));
                if ($name === '') continue;
                $incoming = $vData['updated_at'] ?? null;
                $safe = $this->filterColumns('product_variants', $vData, ['id', 'product_id', 'created_at', 'updated_at']);
                $safe['name'] = mb_substr($name, 0, 120);

                $variant = ProductVariant::where('product_id', $product->id)
                    ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
                    ->first();

                if (!$variant) {
                    $variant = new ProductVariant();
                    $variant->fill($safe);
                    $variant->product_id = $product->id;
                    $variant->save();
                    $this->preserveTimestamps('product_variants', $variant->id, $vData['created_at'] ?? null, $incoming, true);
                    $counts['variants']++;
                } elseif ($this->isIncomingNewer($incoming, $variant->updated_at, true)) {
                    $variant->fill($safe);
                    if ($variant->isDirty()) {
                        $variant->save();
                        $this->preserveTimestamps('product_variants', $variant->id, null, $incoming, false);
                        $counts['variants']++;
                    }
                }
            }
        }

        // Product flavours
        if (Schema::hasTable('product_flavours')) {
            foreach ($data['flavours'] ?? [] as $fData) {
                $product = $this->resolveProductByRef($fData['product_code'] ?? null, $fData['product_name'] ?? null);
                if (!$product) continue;
                $name = trim((string) ($fData['name'] ?? ''));
                if ($name === '') continue;
                $incoming = $fData['updated_at'] ?? null;
                $safe = $this->filterColumns('product_flavours', $fData, ['id', 'product_id', 'created_at', 'updated_at']);
                $existing = DB::table('product_flavours')
                    ->where('product_id', $product->id)
                    ->where('name', $name)
                    ->first();
                if (!$existing) {
                    $insert = array_merge($safe, [
                        'product_id' => $product->id,
                        'name' => $name,
                        'created_at' => !empty($fData['created_at']) ? Carbon::parse($fData['created_at']) : now(),
                        'updated_at' => !empty($incoming) ? Carbon::parse($incoming) : now(),
                    ]);
                    DB::table('product_flavours')->insert($insert);
                    $counts['flavours']++;
                } elseif ($this->isIncomingNewer($incoming, $existing->updated_at, false)) {
                    $safe['updated_at'] = !empty($incoming) ? Carbon::parse($incoming) : now();
                    DB::table('product_flavours')->where('id', $existing->id)->update($safe);
                    $counts['flavours']++;
                }
            }
        }

        // Product deals + items
        if (Schema::hasTable('product_deals')) {
            foreach ($data['deals'] ?? [] as $dealData) {
                $name = trim((string) ($dealData['name'] ?? ''));
                if ($name === '') continue;
                $incoming = $dealData['updated_at'] ?? null;
                $safe = $this->filterColumns('product_deals', $dealData, ['id', 'created_at', 'updated_at']);
                $deal = ProductDeal::where('name', $name)->first();
                $dealChanged = false;

                if (!$deal) {
                    $deal = new ProductDeal();
                    $deal->fill($safe);
                    if (empty($deal->branch_id)) $deal->branch_id = (int) config('restaurant.branch_id', 2);
                    $deal->save();
                    $this->preserveTimestamps('product_deals', $deal->id, $dealData['created_at'] ?? null, $incoming, true);
                    $dealChanged = true;
                    $counts['deals']++;
                } elseif ($this->isIncomingNewer($incoming, $deal->updated_at, false)) {
                    $deal->fill($safe);
                    $deal->save();
                    $this->preserveTimestamps('product_deals', $deal->id, null, $incoming, false);
                    $dealChanged = true;
                    $counts['deals']++;
                }

                if ($deal && isset($dealData['items']) && is_array($dealData['items']) && Schema::hasTable('product_deal_items')) {
                    $keptIds = [];
                    foreach ($dealData['items'] as $itemData) {
                        $product = $this->resolveProductByRef($itemData['product_code'] ?? null, $itemData['product_name'] ?? null);
                        if (!$product) continue;
                        $variant = $this->resolveVariantByName($product->id, $itemData['variant_name'] ?? null);
                        $variantId = $variant?->id;
                        $qty = (float) ($itemData['quantity'] ?? 1);
                        $itemIncoming = $itemData['updated_at'] ?? null;

                        $iq = ProductDealItem::where('product_deal_id', $deal->id)
                            ->where('product_id', $product->id);
                        if ($variantId) {
                            $iq->where('variant_id', $variantId);
                        } else {
                            $iq->whereNull('variant_id');
                        }
                        $existingItem = $iq->first();

                        if (!$existingItem) {
                            $existingItem = new ProductDealItem();
                            $existingItem->product_deal_id = $deal->id;
                            $existingItem->product_id = $product->id;
                            $existingItem->variant_id = $variantId;
                            $existingItem->quantity = $qty;
                            $existingItem->save();
                            $this->preserveTimestamps('product_deal_items', $existingItem->id, $itemData['created_at'] ?? null, $itemIncoming ?: $incoming, true);
                        } elseif ($dealChanged || $this->isIncomingNewer($itemIncoming ?: $incoming, $existingItem->updated_at, false)) {
                            $existingItem->quantity = $qty;
                            $existingItem->save();
                            $this->preserveTimestamps('product_deal_items', $existingItem->id, null, $itemIncoming ?: $incoming, false);
                        }
                        $keptIds[] = $existingItem->id;
                    }

                    if ($dealChanged) {
                        $deleteQuery = ProductDealItem::where('product_deal_id', $deal->id);
                        if (!empty($keptIds)) {
                            $deleteQuery->whereNotIn('id', $keptIds);
                        }
                        $deleteQuery->delete();
                    }
                }
            }
        }

        // Shop stock (absolute latest timestamp wins, no ledger side-effects)
        if (Schema::hasTable('shop_stocks')) {
            foreach ($data['shop_stocks'] ?? [] as $sData) {
                $product = $this->resolveProductByRef($sData['product_code'] ?? null, $sData['product_name'] ?? null);
                if (!$product) continue;

                $variantId = null;
                $variantName = trim((string) ($sData['variant_name'] ?? ''));
                if ($variantName !== '') {
                    $variant = $this->resolveVariantByName($product->id, $variantName);
                    if (!$variant) continue;
                    $variantId = $variant->id;
                }

                $branchId = (int) ($sData['branch_id'] ?? config('restaurant.branch_id', 2));
                $incoming = $sData['updated_at'] ?? null;
                $safe = $this->filterColumns('shop_stocks', $sData, ['id', 'product_id', 'variant_id', 'branch_id', 'created_at', 'updated_at']);

                $existingQuery = DB::table('shop_stocks')
                    ->where('branch_id', $branchId)
                    ->where('product_id', $product->id);
                if ($variantId) {
                    $existingQuery->where('variant_id', $variantId);
                } else {
                    $existingQuery->whereNull('variant_id');
                }
                $existing = $existingQuery->first();

                if (!$existing) {
                    $insert = array_merge($safe, [
                        'branch_id' => $branchId,
                        'product_id' => $product->id,
                        'variant_id' => $variantId,
                        'created_at' => !empty($sData['created_at']) ? Carbon::parse($sData['created_at']) : now(),
                        'updated_at' => !empty($incoming) ? Carbon::parse($incoming) : now(),
                    ]);
                    DB::table('shop_stocks')->insert($insert);
                    $counts['shop_stocks']++;
                } elseif ($this->isIncomingNewer($incoming, $existing->updated_at, false)) {
                    $safe['updated_at'] = !empty($incoming) ? Carbon::parse($incoming) : now();
                    DB::table('shop_stocks')->where('id', $existing->id)->update($safe);
                    $counts['shop_stocks']++;
                }
            }
        }

        // Waiters (match by name)
        if (Schema::hasTable('waiters')) {
            foreach ($data['waiters'] ?? [] as $wData) {
                $name = trim((string) ($wData['name'] ?? ''));
                if ($name === '') continue;
                $incoming = $wData['updated_at'] ?? null;
                $safe = $this->filterColumns('waiters', $wData, ['id', 'created_at', 'updated_at']);
                $safe['name'] = $name;
                $waiter = Waiter::where('name', $name)->first();
                if (!$waiter) {
                    $waiter = new Waiter();
                    $waiter->fill($safe);
                    if (empty($waiter->branch_id)) $waiter->branch_id = (int) config('restaurant.branch_id', 2);
                    $waiter->save();
                    $this->preserveTimestamps('waiters', $waiter->id, $wData['created_at'] ?? null, $incoming, true);
                    $counts['waiters']++;
                } elseif ($this->isIncomingNewer($incoming, $waiter->updated_at, false)) {
                    $waiter->fill($safe);
                    $waiter->save();
                    $this->preserveTimestamps('waiters', $waiter->id, null, $incoming, false);
                    $counts['waiters']++;
                }
            }
        }

        // Riders (match by phone, fallback by name)
        if (Schema::hasTable('riders')) {
            foreach ($data['riders'] ?? [] as $rData) {
                $name = trim((string) ($rData['name'] ?? ''));
                $phone = trim((string) ($rData['phone'] ?? ''));
                if ($name === '' && $phone === '') continue;
                $incoming = $rData['updated_at'] ?? null;
                $safe = $this->filterColumns('riders', $rData, ['id', 'user_id', 'created_at', 'updated_at']);

                $userEmail = strtolower(trim((string) ($rData['user_email'] ?? '')));
                $mappedUser = null;
                if ($userEmail !== '') {
                    $mappedUser = User::whereRaw('LOWER(email) = ?', [$userEmail])->first();
                }

                $rider = null;
                if ($phone !== '') {
                    $rider = Rider::withoutGlobalScopes()->where('phone', $phone)->first();
                }
                if (!$rider && $name !== '') {
                    $rider = Rider::withoutGlobalScopes()->where('name', $name)->first();
                }

                if (!$rider) {
                    $rider = new Rider();
                    $rider->fill($safe);
                    if (empty($rider->branch_id)) $rider->branch_id = (int) config('restaurant.branch_id', 2);
                    if ($mappedUser) $rider->user_id = $mappedUser->id;
                    $rider->save();
                    $this->preserveTimestamps('riders', $rider->id, $rData['created_at'] ?? null, $incoming, true);
                    $counts['riders']++;
                } elseif ($this->isIncomingNewer($incoming, $rider->updated_at, false)) {
                    $rider->fill($safe);
                    if ($mappedUser) $rider->user_id = $mappedUser->id;
                    $rider->save();
                    $this->preserveTimestamps('riders', $rider->id, null, $incoming, false);
                    $counts['riders']++;
                }
            }
        }

        // Restaurant tables (match by branch + table_no)
        if (Schema::hasTable('restaurant_tables')) {
            foreach ($data['restaurant_tables'] ?? [] as $tData) {
                $tableNo = trim((string) ($tData['table_no'] ?? ''));
                if ($tableNo === '') continue;
                $branchId = (int) ($tData['branch_id'] ?? config('restaurant.branch_id', 2));
                $incoming = $tData['updated_at'] ?? null;
                $safe = $this->filterColumns('restaurant_tables', $tData, ['id', 'created_at', 'updated_at']);
                $safe['table_no'] = $tableNo;

                $table = RestaurantTable::withoutGlobalScopes()
                    ->where('branch_id', $branchId)
                    ->where('table_no', $tableNo)
                    ->first();

                if (!$table) {
                    $table = new RestaurantTable();
                    $table->fill($safe);
                    $table->branch_id = $branchId;
                    $table->save();
                    $this->preserveTimestamps('restaurant_tables', $table->id, $tData['created_at'] ?? null, $incoming, true);
                    $counts['restaurant_tables']++;
                } elseif ($this->isIncomingNewer($incoming, $table->updated_at, false)) {
                    $table->fill($safe);
                    $table->save();
                    $this->preserveTimestamps('restaurant_tables', $table->id, null, $incoming, false);
                    $counts['restaurant_tables']++;
                }
            }
        }

        // Restaurant POS order deals (match by name)
        if (Schema::hasTable('order_deals')) {
            foreach ($data['order_deals'] ?? [] as $odData) {
                $name = trim((string) ($odData['name'] ?? ''));
                if ($name === '') continue;
                $incoming = $odData['updated_at'] ?? null;
                $safe = $this->filterColumns('order_deals', $odData, ['id', 'created_at', 'updated_at']);
                $safe['name'] = $name;

                $orderDeal = OrderDeal::withoutGlobalScopes()->where('name', $name)->first();
                if (!$orderDeal) {
                    $orderDeal = new OrderDeal();
                    $orderDeal->fill($safe);
                    if (empty($orderDeal->branch_id)) $orderDeal->branch_id = (int) config('restaurant.branch_id', 2);
                    $orderDeal->save();
                    $this->preserveTimestamps('order_deals', $orderDeal->id, $odData['created_at'] ?? null, $incoming, true);
                    $counts['order_deals']++;
                } elseif ($this->isIncomingNewer($incoming, $orderDeal->updated_at, false)) {
                    $orderDeal->fill($safe);
                    $orderDeal->save();
                    $this->preserveTimestamps('order_deals', $orderDeal->id, null, $incoming, false);
                    $counts['order_deals']++;
                }
            }
        }

        return $counts;
    }

    /**
     * Runs on the LOCAL server instance to PUSH sales and sale returns to the LIVE server.
     * Catalog, customers, RBAC and stock are owned by Live, so they are never pushed from Local.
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

        $saleIds = Sale::withoutGlobalScopes()
            ->where(function ($q) {
                $q->where('is_synced', 0)
                    ->orWhereNull('is_synced')
                    ->orWhereNull('uuid')
                    ->orWhere('uuid', '');
            })
            ->orderBy('id')
            ->pluck('id')
            ->all();

        $returnIds = [];
        if (Schema::hasTable('sale_returns')) {
            $returnQuery = SaleReturn::withoutGlobalScopes();
            if (Schema::hasColumn('sale_returns', 'is_synced')) {
                $returnQuery->where(function ($q) {
                    $q->where('is_synced', 0)
                        ->orWhereNull('is_synced')
                        ->orWhereNull('uuid')
                        ->orWhere('uuid', '');
                });
            } else {
                $lastReturnsPush = $this->getSyncSetting('sync_last_returns_push_at') ?: '1970-01-01 00:00:00';
                $returnQuery->where('updated_at', '>', $lastReturnsPush);
            }
            $returnIds = $returnQuery->orderBy('id')->pluck('id')->all();
        }

        $totals = [
            'sales_applied' => 0,
            'sales_skipped' => 0,
            'sales_failed' => 0,
            'returns_applied' => 0,
            'returns_skipped' => 0,
            'returns_failed' => 0,
        ];
        $errors = [];

        // 1. Push sales in bounded batches, acknowledging each UUID individually.
        foreach (array_chunk($saleIds, 100) as $chunk) {
            $this->pushSalesBatch($chunk, $cloudSyncUrl, $syncToken, $totals, $errors);
        }

        // 2. Push sale returns in bounded batches after sales exist on Live.
        foreach (array_chunk($returnIds, 50) as $chunk) {
            $this->pushReturnsBatch($chunk, $cloudSyncUrl, $syncToken, $totals, $errors);
        }

        $this->setSyncSetting('sync_last_push_at', $pushStartedAt);
        if ($totals['sales_failed'] === 0) {
            $this->setSyncSetting('sync_last_sales_push_at', $pushStartedAt);
        }
        if ($totals['returns_failed'] === 0) {
            $this->setSyncSetting('sync_last_returns_push_at', $pushStartedAt);
        }
        $this->setSyncSetting('sync_last_push_summary', json_encode([
            'at' => $pushStartedAt,
            'totals' => $totals,
            'errors' => array_slice($errors, 0, 10),
        ]));

        $totalRecords = count($saleIds) + count($returnIds);
        if ($totalRecords === 0) {
            return response()->json([
                'status' => 'success',
                'message' => 'Your local database is already fully synchronized with Live!',
                'counts' => $totals,
                'failures' => [],
            ]);
        }

        $summaryParts = [];
        $salesAcked = $totals['sales_applied'] + $totals['sales_skipped'];
        $returnsAcked = $totals['returns_applied'] + $totals['returns_skipped'];
        if ($salesAcked > 0) {
            $summaryParts[] = $salesAcked . ' sales';
        }
        if ($returnsAcked > 0) {
            $summaryParts[] = $returnsAcked . ' returns';
        }
        if ($totals['sales_failed'] + $totals['returns_failed'] > 0) {
            $summaryParts[] = ($totals['sales_failed'] + $totals['returns_failed']) . ' failed (will retry)';
        }
        if (empty($summaryParts)) {
            $summaryParts[] = 'no new records';
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Push to Live completed. Synced: ' . implode(', ', $summaryParts) . '.',
            'counts' => $totals,
            'failures' => array_slice($errors, 0, 10),
        ]);
    }

    /**
     * Push one batch of local sales to Live and mark acknowledged UUIDs as synced.
     * Reused by syncToCloud and the one-time backfill command.
     */
    public function pushSalesBatch(array $chunk, string $cloudSyncUrl, string $syncToken, array &$totals, array &$errors): void
    {
        $sales = Sale::withoutGlobalScopes()
            ->whereIn('id', $chunk)
            ->get()
            ->map(fn (Sale $sale) => $this->formatSaleForSync($sale))
            ->values()
            ->all();

        if (empty($sales)) {
            return;
        }

        $payload = [
            'sales' => $sales,
            'customers' => $this->collectReferenceCustomersForSales($sales),
            'stock_synced' => false,
            'reference_only' => true,
        ];

        $result = $this->sendSyncPayload($cloudSyncUrl, $syncToken, $payload);
        if (!$result['ok']) {
            $totals['sales_failed'] += count($sales);
            $errors[] = $result['message'];
            return;
        }

        $resData = $result['data'];
        $ackMap = $this->extractAckMap($resData, 'sales');
        $acked = [];

        foreach ($sales as $saleData) {
            $uuid = trim((string) ($saleData['uuid'] ?? ''));
            if ($ackMap === null) {
                // Older Live server: a successful batch means every record in it was accepted.
                if ($uuid !== '') {
                    $acked[] = $uuid;
                    $totals['sales_applied']++;
                }
                continue;
            }

            $ack = $ackMap[$uuid] ?? null;
            $status = is_array($ack) ? ($ack['status'] ?? 'failed') : $ack;
            if (in_array($status, ['applied', 'skipped'], true)) {
                $acked[] = $uuid;
                $totals[$status === 'applied' ? 'sales_applied' : 'sales_skipped']++;
                if (is_array($ack) && !empty($ack['invoice_no'])) {
                    $this->reconcileLocalSaleInvoice($uuid, (string) $ack['invoice_no']);
                }
            } else {
                $totals['sales_failed']++;
                $msg = is_array($ack) ? ($ack['message'] ?? 'Rejected by Live') : 'Rejected by Live';
                $errors[] = 'Sale ' . ($saleData['invoice_no'] ?? $uuid) . ': ' . $msg;
            }
        }

        if (!empty($acked)) {
            DB::table('sales')->whereIn('uuid', $acked)->update(['is_synced' => 1]);
        }
    }

    /**
     * Push one batch of local sale returns to Live and mark acknowledged UUIDs as synced.
     * Reused by syncToCloud and the one-time backfill command.
     */
    public function pushReturnsBatch(array $chunk, string $cloudSyncUrl, string $syncToken, array &$totals, array &$errors): void
    {
        $returns = SaleReturn::withoutGlobalScopes()
            ->whereIn('id', $chunk)
            ->get()
            ->map(fn (SaleReturn $return) => $this->formatReturnForSync($return))
            ->values()
            ->all();

        if (empty($returns)) {
            return;
        }

        $payload = [
            'returns' => $returns,
            'customers' => $this->collectReferenceCustomersForReturns($returns),
            'stock_synced' => false,
            'reference_only' => true,
        ];

        $result = $this->sendSyncPayload($cloudSyncUrl, $syncToken, $payload);
        if (!$result['ok']) {
            $totals['returns_failed'] += count($returns);
            $errors[] = $result['message'];
            return;
        }

        $resData = $result['data'];
        $ackMap = $this->extractAckMap($resData, 'returns');
        $hasReturnSupport = $ackMap !== null
            || (isset($resData['counts']) && is_array($resData['counts']) && array_key_exists('returns', $resData['counts']));
        $acked = [];

        foreach ($returns as $returnData) {
            $uuid = trim((string) ($returnData['uuid'] ?? ''));
            if ($ackMap === null) {
                if ($hasReturnSupport) {
                    if ($uuid !== '') {
                        $acked[] = $uuid;
                        $totals['returns_applied']++;
                    }
                } else {
                    $totals['returns_failed']++;
                    $errors[] = 'Return ' . ($returnData['return_invoice'] ?? $uuid) . ': Live server does not support return sync yet.';
                }
                continue;
            }

            $ack = $ackMap[$uuid] ?? null;
            $status = is_array($ack) ? ($ack['status'] ?? 'failed') : $ack;
            if (in_array($status, ['applied', 'skipped'], true)) {
                $acked[] = $uuid;
                $totals[$status === 'applied' ? 'returns_applied' : 'returns_skipped']++;
                if (is_array($ack) && !empty($ack['return_invoice'])) {
                    $this->reconcileLocalReturnInvoice($uuid, (string) $ack['return_invoice']);
                }
            } else {
                $totals['returns_failed']++;
                $msg = is_array($ack) ? ($ack['message'] ?? 'Rejected by Live') : 'Rejected by Live';
                $errors[] = 'Return ' . ($returnData['return_invoice'] ?? $uuid) . ': ' . $msg;
            }
        }

        if (!empty($acked)) {
            DB::table('sale_returns')->whereIn('uuid', $acked)->update(['is_synced' => 1]);
        }
    }

    private function sendSyncPayload(string $cloudSyncUrl, string $syncToken, array $payload): array
    {
        try {
            $response = Http::timeout(120)
                ->connectTimeout(15)
                ->withoutVerifying()
                ->withHeaders(['X-Sync-Token' => $syncToken])
                ->post($cloudSyncUrl . '/api/receive-sync', $payload);

            if (!$response->successful()) {
                return [
                    'ok' => false,
                    'message' => 'Live returned HTTP ' . $response->status() . ': ' . Str::limit($response->body(), 300),
                ];
            }

            $data = $response->json();
            if (!is_array($data) || ($data['status'] ?? '') !== 'success') {
                return [
                    'ok' => false,
                    'message' => is_array($data)
                        ? ($data['message'] ?? 'Sync rejected by Live.')
                        : 'Invalid response from Live.',
                ];
            }

            return ['ok' => true, 'data' => $data];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => 'Connection to Live failed: ' . $e->getMessage()];
        }
    }

    private function extractAckMap(array $resData, string $type): ?array
    {
        if (!isset($resData['results'][$type]) || !is_array($resData['results'][$type])) {
            return null;
        }

        $raw = $resData['results'][$type];
        $map = [];

        if (array_is_list($raw)) {
            foreach ($raw as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $uuid = trim((string) ($row['uuid'] ?? ''));
                if ($uuid === '') {
                    continue;
                }
                $map[$uuid] = [
                    'status' => (string) ($row['status'] ?? 'failed'),
                    'message' => (string) ($row['message'] ?? ''),
                    'invoice_no' => $row['invoice_no'] ?? null,
                    'return_invoice' => $row['return_invoice'] ?? null,
                ];
            }
        } else {
            foreach ($raw as $uuid => $row) {
                if (is_array($row)) {
                    $map[(string) $uuid] = [
                        'status' => (string) ($row['status'] ?? 'failed'),
                        'message' => (string) ($row['message'] ?? ''),
                        'invoice_no' => $row['invoice_no'] ?? null,
                        'return_invoice' => $row['return_invoice'] ?? null,
                    ];
                } else {
                    $map[(string) $uuid] = [
                        'status' => (string) $row,
                        'message' => '',
                        'invoice_no' => null,
                        'return_invoice' => null,
                    ];
                }
            }
        }

        return $map;
    }

    private function ensureModelUuid($model, string $table): string
    {
        if (!empty($model->uuid)) {
            return (string) $model->uuid;
        }
        $uuid = (string) Str::uuid();
        $model->uuid = $uuid;
        if (Schema::hasColumn($table, 'uuid')) {
            DB::table($table)->where('id', $model->id)->update(['uuid' => $uuid]);
        }

        return $uuid;
    }

    private function parseSyncDate($value): ?Carbon
    {
        if (empty($value)) {
            return null;
        }
        try {
            return Carbon::parse($value);
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function reconcileLocalSaleInvoice(string $uuid, string $newInvoice): void
    {
        $newInvoice = trim($newInvoice);
        if ($uuid === '' || $newInvoice === '') {
            return;
        }

        $sale = Sale::withoutGlobalScopes()->where('uuid', $uuid)->first();
        if (!$sale || (string) $sale->invoice_no === $newInvoice) {
            return;
        }
        if (Sale::withoutGlobalScopes()
            ->where('invoice_no', $newInvoice)
            ->where('id', '!=', $sale->id)
            ->exists()) {
            Log::warning("Could not reconcile sale invoice for {$uuid}: {$newInvoice} already exists locally.");
            return;
        }

        $oldInvoice = (string) $sale->invoice_no;
        try {
            DB::table('sales')->where('id', $sale->id)->update(['invoice_no' => $newInvoice]);
            if ($oldInvoice !== '') {
                $this->replaceStoredInvoiceReferences($oldInvoice, $newInvoice);
            }
        } catch (\Throwable $e) {
            Log::warning("Could not reconcile sale invoice for {$uuid}: " . $e->getMessage());
        }
    }

    private function reconcileLocalReturnInvoice(string $uuid, string $newInvoice): void
    {
        $newInvoice = trim($newInvoice);
        if ($uuid === '' || $newInvoice === '') {
            return;
        }

        $return = SaleReturn::withoutGlobalScopes()->where('uuid', $uuid)->first();
        if (!$return || (string) $return->return_invoice === $newInvoice) {
            return;
        }
        if (SaleReturn::withoutGlobalScopes()
            ->where('return_invoice', $newInvoice)
            ->where('id', '!=', $return->id)
            ->exists()) {
            Log::warning("Could not reconcile return invoice for {$uuid}: {$newInvoice} already exists locally.");
            return;
        }

        $oldInvoice = (string) $return->return_invoice;
        try {
            DB::table('sale_returns')->where('id', $return->id)->update(['return_invoice' => $newInvoice]);
            if ($oldInvoice !== '') {
                $this->replaceStoredInvoiceReferences($oldInvoice, $newInvoice);
            }
        } catch (\Throwable $e) {
            Log::warning("Could not reconcile return invoice for {$uuid}: " . $e->getMessage());
        }
    }

    private function replaceStoredInvoiceReferences(string $oldInvoice, string $newInvoice): void
    {
        $oldToken = '#' . $oldInvoice;
        $newToken = '#' . $newInvoice;
        $pdo = DB::connection()->getPdo();
        $search = $pdo->quote($oldToken);
        $replace = $pdo->quote($newToken);

        $targets = [
            ['customer_ledgers', 'description'],
            ['voucher_masters', 'remarks'],
            ['voucher_details', 'narration'],
        ];

        foreach ($targets as [$table, $column]) {
            if (!Schema::hasTable($table) || !Schema::hasColumn($table, $column)) {
                continue;
            }
            try {
                DB::table($table)
                    ->where($column, 'like', '%' . $oldToken . '%')
                    ->update([$column => DB::raw("REPLACE({$column}, {$search}, {$replace})")]);
            } catch (\Throwable $e) {
                Log::warning("Invoice reference update failed on {$table}.{$column}: " . $e->getMessage());
            }
        }
    }

    /**
     * Build a portable sale payload with product codes, variant names, deal names,
     * waiter/rider names and customer UUID references so IDs map safely on Live.
     */
    private function formatSaleForSync(Sale $s): array
    {
        $uuid = $this->ensureModelUuid($s, 'sales');

        $sData = $s->toArray();
        $sData['uuid'] = $uuid;
        unset($sData['id'], $sData['is_synced'], $sData['sync_hash']);
        $sData['created_at'] = optional($s->created_at)->toDateTimeString();
        $sData['updated_at'] = optional($s->updated_at)->toDateTimeString();

        $cust = $s->customer_id ? Customer::withoutGlobalScopes()->find($s->customer_id) : null;
        if ($cust) {
            $custUuid = $this->ensureModelUuid($cust, 'customers');
            $sData['customer_uuid'] = $custUuid;
            $sData['customer_code'] = $cust->customer_id;
        } else {
            $sData['customer_uuid'] = null;
            $sData['customer_code'] = null;
        }

        if (!empty($s->user_id)) {
            $sData['user_email'] = User::where('id', $s->user_id)->value('email');
        } else {
            $sData['user_email'] = null;
        }

        $sData['items'] = SaleItem::where('sale_id', $s->id)->orderBy('id')->get()->map(function ($item) {
            $iData = $item->toArray();
            unset($iData['id'], $iData['sale_id']);
            $prod = $item->product_id
                ? Product::withoutGlobalScopes()->withTrashed()->find($item->product_id)
                : null;
            $iData['product_code'] = $prod ? $prod->item_code : null;
            $iData['product_name_ref'] = $prod ? $prod->item_name : ($item->product_name ?? null);
            $variantName = null;
            if (!empty($item->variant_id)) {
                $variant = ProductVariant::find($item->variant_id);
                $variantName = $variant?->name;
            }
            $iData['variant_name'] = $variantName;
            $iData['deal_name'] = null;
            if (!empty($item->deal_id) && Schema::hasTable('product_deals')) {
                $iData['deal_name'] = ProductDeal::withoutGlobalScopes()->where('id', $item->deal_id)->value('name');
            }
            $iData['deal_items'] = $this->enrichDealComponents($iData['deal_items'] ?? null);

            return $iData;
        })->values()->toArray();

        if (!empty($s->waiter_id)) {
            $waiterName = $s->waiter_name ?: Waiter::where('id', $s->waiter_id)->value('name');
            if ($waiterName) {
                $sData['waiter_name'] = $waiterName;
            }
        }
        if (!empty($s->rider_id)) {
            $riderName = $s->rider_name ?: Rider::withoutGlobalScopes()->where('id', $s->rider_id)->value('name');
            if ($riderName) {
                $sData['rider_name'] = $riderName;
            }
        }
        $sData['order_deal_name'] = null;
        if (!empty($s->order_deal_id) && Schema::hasTable('order_deals')) {
            $sData['order_deal_name'] = OrderDeal::withoutGlobalScopes()->where('id', $s->order_deal_id)->value('name');
        }

        return $sData;
    }

    private function formatReturnForSync(SaleReturn $r): array
    {
        $uuid = $this->ensureModelUuid($r, 'sale_returns');

        $rData = $r->toArray();
        $rData['uuid'] = $uuid;
        unset($rData['id'], $rData['is_synced'], $rData['sync_hash']);
        $rData['created_at'] = optional($r->created_at)->toDateTimeString();
        $rData['updated_at'] = optional($r->updated_at)->toDateTimeString();
        $rData['return_date'] = optional($r->return_date)->toDateString();

        $sale = $r->sale_id ? Sale::withoutGlobalScopes()->find($r->sale_id) : null;
        $rData['sale_uuid'] = $sale ? $this->ensureModelUuid($sale, 'sales') : null;

        $cust = $r->customer_id ? Customer::withoutGlobalScopes()->find($r->customer_id) : null;
        if ($cust) {
            $rData['customer_uuid'] = $this->ensureModelUuid($cust, 'customers');
            $rData['customer_code'] = $cust->customer_id;
        } else {
            $rData['customer_uuid'] = null;
            $rData['customer_code'] = null;
        }

        $warehouse = $r->warehouse_id ? \App\Models\Warehouse::withoutGlobalScopes()->find($r->warehouse_id) : null;
        $rData['warehouse_name'] = $warehouse?->warehouse_name ?? $warehouse?->name ?? null;

        $rData['items'] = SaleReturnItem::where('sale_return_id', $r->id)->orderBy('id')->get()->map(function ($item) {
            $iData = $item->toArray();
            unset($iData['id'], $iData['sale_return_id']);
            $prod = $item->product_id
                ? Product::withoutGlobalScopes()->withTrashed()->find($item->product_id)
                : null;
            $iData['product_code'] = $prod ? $prod->item_code : null;
            $iData['product_name_ref'] = $prod ? $prod->item_name : ($item->product_name ?? null);
            $variantName = null;
            if (!empty($item->variant_id)) {
                $variant = ProductVariant::find($item->variant_id);
                $variantName = $variant?->name;
            }
            $iData['variant_name'] = $variantName;
            $iData['deal_name'] = null;
            if (!empty($item->deal_id) && Schema::hasTable('product_deals')) {
                $iData['deal_name'] = ProductDeal::withoutGlobalScopes()->where('id', $item->deal_id)->value('name');
            }
            $iData['deal_items'] = $this->enrichDealComponents($iData['deal_items'] ?? null);

            return $iData;
        })->values()->toArray();

        return $rData;
    }

    private function enrichDealComponents($raw): array
    {
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }
        if (!is_array($raw)) {
            return [];
        }

        $out = [];
        foreach ($raw as $component) {
            if (!is_array($component)) {
                continue;
            }
            $productId = (int) ($component['product_id'] ?? 0);
            $product = $productId ? Product::withoutGlobalScopes()->withTrashed()->find($productId) : null;
            $component['product_code'] = $product?->item_code;
            $component['product_name_ref'] = $product?->item_name;
            $variantId = (int) ($component['variant_id'] ?? 0);
            $variant = $variantId ? ProductVariant::find($variantId) : null;
            $component['variant_name'] = $variant?->name;
            $out[] = $component;
        }

        return $out;
    }

    private function collectReferenceCustomersForSales(array $sales): array
    {
        $ids = [];
        foreach ($sales as $sale) {
            if (!empty($sale['customer_id'])) {
                $ids[] = (int) $sale['customer_id'];
            }
        }

        return $this->buildReferenceCustomers($ids);
    }

    private function collectReferenceCustomersForReturns(array $returns): array
    {
        $ids = [];
        foreach ($returns as $ret) {
            if (!empty($ret['customer_id'])) {
                $ids[] = (int) $ret['customer_id'];
            }
        }

        return $this->buildReferenceCustomers($ids);
    }

    private function buildReferenceCustomers(array $ids): array
    {
        $ids = array_values(array_unique(array_filter($ids)));
        if (empty($ids)) {
            return [];
        }

        return Customer::withoutGlobalScopes()->whereIn('id', $ids)->get()->map(function (Customer $c) {
            $uuid = $this->ensureModelUuid($c, 'customers');

            return [
                'uuid' => $uuid,
                'customer_id' => $c->customer_id,
                'customer_name' => $c->customer_name,
                'mobile' => $c->mobile,
                'email_address' => $c->email_address,
                'address' => $c->address,
                'customer_type' => $c->customer_type,
                'status' => $c->status,
                'branch_id' => $c->branch_id,
                'created_at' => optional($c->created_at)->toDateTimeString(),
                // Reference rows must never overwrite existing Live master customers.
                'updated_at' => '1970-01-01 00:00:00',
                'reference_only' => true,
            ];
        })->values()->toArray();
    }

    private function payloadHash(array $data): string
    {
        unset($data['sync_hash'], $data['is_synced']);
        $normalize = function ($value) use (&$normalize) {
            if (!is_array($value)) {
                return $value;
            }
            if (array_is_list($value)) {
                return array_map($normalize, $value);
            }
            ksort($value);
            foreach ($value as $k => $v) {
                $value[$k] = $normalize($v);
            }
            return $value;
        };

        return hash('sha256', json_encode($normalize($data), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    /**
     * Move any existing Live sale that holds $invoiceNo (other than the same UUID)
     * to a fresh unique number and update stored ledger/voucher references.
     */
    private function renumberCollidingLiveSale(string $invoiceNo, string $excludeUuid): void
    {
        $invoiceNo = trim($invoiceNo);
        if ($invoiceNo === '') {
            return;
        }

        for ($i = 0; $i < 10; $i++) {
            $colliding = Sale::withoutGlobalScopes()
                ->where('invoice_no', $invoiceNo)
                ->where(function ($q) use ($excludeUuid) {
                    $q->whereNull('uuid')->orWhere('uuid', '!=', $excludeUuid);
                })
                ->orderBy('id')
                ->first();
            if (!$colliding) {
                return;
            }

            $newInvoice = '';
            for ($j = 0; $j < 10; $j++) {
                $candidate = $this->uniqueSaleInvoice('', $colliding->uuid ?: null);
                if ($candidate !== '' && $candidate !== $invoiceNo) {
                    $newInvoice = $candidate;
                    break;
                }
            }
            if ($newInvoice === '') {
                $newInvoice = 'LOC-' . strtoupper(Str::random(10));
            }

            DB::table('sales')->where('id', $colliding->id)->update(['invoice_no' => $newInvoice]);
            $this->replaceStoredInvoiceReferences($invoiceNo, $newInvoice);
        }
    }

    /**
     * Move any existing Live return that holds $invoiceNo (other than the same UUID)
     * to a fresh unique number and update stored ledger/voucher references.
     */
    private function renumberCollidingLiveReturn(string $invoiceNo, string $excludeUuid): void
    {
        $invoiceNo = trim($invoiceNo);
        if ($invoiceNo === '') {
            return;
        }

        for ($i = 0; $i < 10; $i++) {
            $colliding = SaleReturn::withoutGlobalScopes()
                ->where('return_invoice', $invoiceNo)
                ->where(function ($q) use ($excludeUuid) {
                    $q->whereNull('uuid')->orWhere('uuid', '!=', $excludeUuid);
                })
                ->orderBy('id')
                ->first();
            if (!$colliding) {
                return;
            }

            $newInvoice = '';
            for ($j = 0; $j < 10; $j++) {
                $candidate = $this->uniqueReturnInvoice('', $colliding->uuid ?: null);
                if ($candidate !== '' && $candidate !== $invoiceNo) {
                    $newInvoice = $candidate;
                    break;
                }
            }
            if ($newInvoice === '') {
                $newInvoice = 'SRX-' . strtoupper(Str::random(10));
            }

            DB::table('sale_returns')->where('id', $colliding->id)->update(['return_invoice' => $newInvoice]);
            $this->replaceStoredInvoiceReferences($invoiceNo, $newInvoice);
        }
    }

    private function uniqueSaleInvoice(string $desired, ?string $uuid = null): string
    {
        $query = Sale::withoutGlobalScopes();
        if ($uuid) {
            $query->where(function ($q) use ($uuid) {
                $q->whereNull('uuid')->orWhere('uuid', '!=', $uuid);
            });
        }
        if ($desired !== '' && !(clone $query)->where('invoice_no', $desired)->exists()) {
            return $desired;
        }

        try {
            $generated = Sale::generateInvoiceNo();
        } catch (\Throwable $e) {
            $generated = null;
        }
        if (!empty($generated) && !(clone $query)->where('invoice_no', $generated)->exists()) {
            return $generated;
        }

        $base = $desired !== '' ? Str::limit($desired, 40, '') : 'SALE';
        for ($i = 0; $i < 20; $i++) {
            $candidate = 'LOC-' . $base . '-' . strtoupper(Str::random(4));
            if (!(clone $query)->where('invoice_no', $candidate)->exists()) {
                return $candidate;
            }
        }

        return 'LOC-' . Str::upper(Str::random(16));
    }

    private function uniqueReturnInvoice(string $desired, ?string $uuid = null): string
    {
        $query = SaleReturn::withoutGlobalScopes();
        if ($uuid) {
            $query->where(function ($q) use ($uuid) {
                $q->whereNull('uuid')->orWhere('uuid', '!=', $uuid);
            });
        }
        if ($desired !== '' && !(clone $query)->where('return_invoice', $desired)->exists()) {
            return $desired;
        }

        $base = $desired !== '' ? Str::limit($desired, 40, '') : 'SR';
        for ($i = 0; $i < 20; $i++) {
            $candidate = 'SRX-' . $base . '-' . strtoupper(Str::random(4));
            if (!(clone $query)->where('return_invoice', $candidate)->exists()) {
                return $candidate;
            }
        }

        return 'SRX-' . Str::upper(Str::random(16));
    }

    private function resolveProductForSync(?string $code, ?string $name): ?Product
    {
        $code = trim((string) $code);
        $name = trim((string) $name);
        if ($code !== '') {
            $found = Product::withoutGlobalScopes()->withTrashed()->where('item_code', $code)->first();
            if ($found) {
                return $found;
            }
        }
        if ($name !== '') {
            return Product::withoutGlobalScopes()->withTrashed()->where('item_name', $name)->first();
        }

        return null;
    }

    private function resolveDealForSync(?string $dealName, $foreignDealId = null): ?int
    {
        if (!Schema::hasTable('product_deals')) {
            return null;
        }
        $dealName = trim((string) $dealName);
        if ($dealName !== '') {
            $id = ProductDeal::withoutGlobalScopes()->where('name', $dealName)->value('id');
            return $id ? (int) $id : null;
        }
        if (!empty($foreignDealId)) {
            $deal = ProductDeal::withoutGlobalScopes()->find((int) $foreignDealId);
            if ($deal) {
                return (int) $deal->id;
            }
        }

        return null;
    }

    private function remapDealComponents($raw): array
    {
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }
        if (!is_array($raw)) {
            return [];
        }

        $out = [];
        foreach ($raw as $component) {
            if (!is_array($component)) {
                continue;
            }
            $product = $this->resolveProductForSync(
                $component['product_code'] ?? null,
                $component['product_name_ref'] ?? ($component['name'] ?? null)
            );
            $component['product_id'] = $product ? (int) $product->id : null;
            $variantName = trim((string) ($component['variant_name'] ?? ''));
            $component['variant_id'] = ($product && $variantName !== '')
                ? ($this->resolveVariantByName($product->id, $variantName)?->id)
                : null;
            unset($component['product_code'], $component['product_name_ref'], $component['variant_name']);
            $out[] = $component;
        }

        return $out;
    }

    private function replaceSaleItems(Sale $sale, array $items): void
    {
        SaleItem::where('sale_id', $sale->id)->delete();

        foreach ($items as $itemData) {
            if (!is_array($itemData)) {
                continue;
            }
            $iData = $itemData;
            unset($iData['id'], $iData['sale_id'], $iData['created_at'], $iData['updated_at']);

            $product = $this->resolveProductForSync(
                $iData['product_code'] ?? null,
                $iData['product_name_ref'] ?? null
            );
            if ($product) {
                $iData['product_id'] = $product->id;
                $variantName = trim((string) ($iData['variant_name'] ?? ''));
                $iData['variant_id'] = $variantName !== ''
                    ? $this->resolveVariantByName($product->id, $variantName)?->id
                    : null;
                if (empty($iData['product_name_ref'])) {
                    $iData['product_name_ref'] = $product->item_name;
                }
            } else {
                $iData['product_id'] = null;
                $iData['variant_id'] = null;
            }

            if (!empty($iData['product_name_ref']) && empty($iData['product_name'])) {
                $iData['product_name'] = $iData['product_name_ref'];
            }

            $iData['deal_id'] = $this->resolveDealForSync($iData['deal_name'] ?? null, $iData['deal_id'] ?? null);
            if (array_key_exists('deal_items', $iData)) {
                $iData['deal_items'] = $this->remapDealComponents($iData['deal_items']);
            }

            if (!empty($iData['is_manual'])) {
                $iData['product_id'] = null;
                $iData['variant_id'] = null;
            }

            unset($iData['product_code'], $iData['variant_name'], $iData['deal_name'], $iData['product_name_ref']);

            $safe = $this->filterColumns('sale_items', $iData, ['id', 'sale_id', 'created_at', 'updated_at']);
            $saleItem = new SaleItem();
            $saleItem->fill($safe);
            $saleItem->sale_id = $sale->id;
            if (empty($saleItem->warehouse_id)) {
                $saleItem->warehouse_id = $sale->warehouse_id ?? null;
            }
            $saleItem->save();
        }
    }

    private function replaceReturnItems(SaleReturn $return, array $items): void
    {
        SaleReturnItem::where('sale_return_id', $return->id)->delete();

        foreach ($items as $itemData) {
            if (!is_array($itemData)) {
                continue;
            }
            $iData = $itemData;
            unset($iData['id'], $iData['sale_return_id'], $iData['created_at'], $iData['updated_at']);

            $product = $this->resolveProductForSync(
                $iData['product_code'] ?? null,
                $iData['product_name_ref'] ?? null
            );
            if ($product) {
                $iData['product_id'] = $product->id;
                $variantName = trim((string) ($iData['variant_name'] ?? ''));
                $iData['variant_id'] = $variantName !== ''
                    ? $this->resolveVariantByName($product->id, $variantName)?->id
                    : null;
                if (empty($iData['product_name_ref'])) {
                    $iData['product_name_ref'] = $product->item_name;
                }
            } else {
                $iData['product_id'] = null;
                $iData['variant_id'] = null;
            }

            if (!empty($iData['product_name_ref']) && empty($iData['product_name'])) {
                $iData['product_name'] = $iData['product_name_ref'];
            }

            $iData['deal_id'] = $this->resolveDealForSync($iData['deal_name'] ?? null, $iData['deal_id'] ?? null);
            if (array_key_exists('deal_items', $iData)) {
                $iData['deal_items'] = $this->remapDealComponents($iData['deal_items']);
            }

            if (!empty($iData['is_manual'])) {
                $iData['product_id'] = null;
                $iData['variant_id'] = null;
            }

            unset($iData['product_code'], $iData['variant_name'], $iData['deal_name'], $iData['product_name_ref']);

            if (empty($iData['warehouse_id'])) {
                $iData['warehouse_id'] = $return->warehouse_id;
            }

            $safe = $this->filterColumns('sale_return_items', $iData, ['id', 'sale_return_id', 'created_at', 'updated_at']);
            $item = new SaleReturnItem();
            $item->fill($safe);
            $item->sale_return_id = $return->id;
            $item->save();
        }
    }

    private function mapIncomingCustomer(array $data, ?Customer $existing = null): ?int
    {
        $uuid = trim((string) ($data['customer_uuid'] ?? ''));
        $code = trim((string) ($data['customer_code'] ?? ''));

        if ($uuid !== '') {
            $customer = Customer::withoutGlobalScopes()->where('uuid', $uuid)->first();
            if ($customer) {
                return (int) $customer->id;
            }
        }
        if ($code !== '') {
            $customer = Customer::withoutGlobalScopes()->where('customer_id', $code)->first();
            if ($customer) {
                return (int) $customer->id;
            }
        }
        if ($existing && !empty($existing->customer_id)) {
            $customer = Customer::withoutGlobalScopes()->find($existing->customer_id);
            if ($customer) {
                return (int) $customer->id;
            }
        }

        return null;
    }

    private function fallbackWalkingCustomerId(): ?int
    {
        $customer = Customer::withoutGlobalScopes()
            ->where('customer_type', 'Walking Customer')
            ->first();
        if ($customer) {
            return (int) $customer->id;
        }
        try {
            $customer = Customer::withoutGlobalScopes()->where('customer_id', 'CUST-WALK')->first();
            if ($customer) {
                return (int) $customer->id;
            }
            $customer = new Customer();
            $customer->fill($this->filterColumns('customers', [
                'customer_id' => 'CUST-WALK',
                'customer_name' => 'Walking Customer',
                'customer_type' => 'Walking Customer',
                'mobile' => '-',
                'status' => 'active',
                'branch_id' => (int) config('restaurant.branch_id', 2),
            ], ['id']));
            $customer->preserveSyncState = true;
            $customer->uuid = (string) Str::uuid();
            $customer->is_synced = 1;
            $customer->save();

            return (int) $customer->id;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Apply a single incoming sale inside the caller's transaction.
     * Returns ['status' => applied|skipped, 'message' => string, 'invoice_no' => string].
     */
    private function applySingleSaleRecord(array $sData, bool $stockSynced): array
    {
        $incomingHash = $this->payloadHash($sData);
        $uuid = trim((string) ($sData['uuid'] ?? ''));
        if ($uuid === '') {
            throw new \RuntimeException('Sale UUID is required for sync.');
        }

        $items = is_array($sData['items'] ?? null) ? $sData['items'] : [];
        $hasItems = array_key_exists('items', $sData);
        $incomingCreatedAt = $sData['created_at'] ?? null;
        $incomingUpdatedAt = $sData['updated_at'] ?? null;
        $invoiceNo = trim((string) ($sData['invoice_no'] ?? ''));
        $customerUuid = trim((string) ($sData['customer_uuid'] ?? ''));
        $customerCode = trim((string) ($sData['customer_code'] ?? ''));
        $userEmail = strtolower(trim((string) ($sData['user_email'] ?? '')));
        $orderDealName = trim((string) ($sData['order_deal_name'] ?? ''));
        $waiterName = trim((string) ($sData['waiter_name'] ?? ''));
        $riderName = trim((string) ($sData['rider_name'] ?? ''));
        $riderPhone = trim((string) ($sData['rider_phone'] ?? ''));

        $existing = Sale::withoutGlobalScopes()->where('uuid', $uuid)->first();

        if ($existing && !empty($existing->sync_hash) && hash_equals((string) $existing->sync_hash, $incomingHash)) {
            return [
                'status' => 'skipped',
                'message' => 'Already up to date.',
                'invoice_no' => (string) $existing->invoice_no,
            ];
        }
        if ($existing && !empty($incomingUpdatedAt) && $existing->updated_at) {
            $incomingCarbon = $this->parseSyncDate($incomingUpdatedAt);
            if ($incomingCarbon && $incomingCarbon->lt($existing->updated_at)) {
                return [
                    'status' => 'skipped',
                    'message' => 'Incoming sale is older than stored sale.',
                    'invoice_no' => (string) $existing->invoice_no,
                ];
            }
        }

        unset(
            $sData['id'], $sData['items'], $sData['created_at'], $sData['updated_at'],
            $sData['uuid'], $sData['is_synced'], $sData['sync_hash'],
            $sData['customer_uuid'], $sData['customer_code'], $sData['user_email'],
            $sData['order_deal_name'], $sData['ecommerce_order_id']
        );

        $customerId = $this->mapIncomingCustomer([
            'customer_uuid' => $customerUuid,
            'customer_code' => $customerCode,
        ], $existing);
        $sData['customer_id'] = $customerId;

        if ($userEmail !== '') {
            $sData['user_id'] = User::whereRaw('LOWER(email) = ?', [$userEmail])->value('id');
        } else {
            $sData['user_id'] = null;
        }

        if ($waiterName !== '') {
            $sData['waiter_id'] = Waiter::where('name', $waiterName)->value('id');
        } else {
            $sData['waiter_id'] = null;
        }

        $mappedRider = null;
        if ($riderPhone !== '' || $riderName !== '') {
            if ($riderPhone !== '') {
                $mappedRider = Rider::withoutGlobalScopes()->where('phone', $riderPhone)->first();
            }
            if (!$mappedRider && $riderName !== '') {
                $mappedRider = Rider::withoutGlobalScopes()->where('name', $riderName)->first();
            }
        }
        $sData['rider_id'] = $mappedRider ? $mappedRider->id : null;

        if (Schema::hasTable('order_deals')) {
            $sData['order_deal_id'] = $orderDealName !== ''
                ? OrderDeal::withoutGlobalScopes()->where('name', $orderDealName)->value('id')
                : null;
        } else {
            $sData['order_deal_id'] = null;
        }

        if (!$existing) {
            $desiredInvoice = $invoiceNo;
            if ($desiredInvoice !== '') {
                // Local is the sales master: keep the local invoice number and move any
                // colliding Live sale (different UUID) to a fresh number first.
                $this->renumberCollidingLiveSale($desiredInvoice, $uuid);
                $finalInvoice = $desiredInvoice;
            } else {
                $finalInvoice = $this->uniqueSaleInvoice('', $uuid);
            }
            $sData['invoice_no'] = $finalInvoice;

            $safeSaleData = $this->filterColumns('sales', $sData, [
                'id', 'created_at', 'updated_at', 'uuid', 'is_synced', 'sync_hash',
            ]);
            $sale = new Sale();
            $sale->preserveSyncState = true;
            $sale->fill($safeSaleData);
            $sale->uuid = $uuid;
            $sale->is_synced = 1;
            $sale->sync_hash = $incomingHash;

            $created = $this->parseSyncDate($incomingCreatedAt) ?: now();
            $updated = $this->parseSyncDate($incomingUpdatedAt) ?: $created;
            $sale->timestamps = false;
            $sale->created_at = $created;
            $sale->updated_at = $updated;
            $sale->save();
            $sale->timestamps = true;

            if ($hasItems) {
                $this->replaceSaleItems($sale, $items);
            }
            DB::table('sales')->where('id', $sale->id)->update([
                'is_synced' => 1,
                'sync_hash' => $incomingHash,
            ]);

            $freshSale = $sale->fresh();
            if ((string) $freshSale->sale_status === 'posted') {
                $this->postSyncedSaleSideEffects($freshSale, $stockSynced);
            }

            $message = 'Created.';

            return [
                'status' => 'applied',
                'message' => $message,
                'invoice_no' => $finalInvoice,
            ];
        }

        $previousStatus = (string) $existing->sale_status;
        if ($previousStatus === 'posted') {
            $existing->load('items');
            app(\App\Http\Controllers\SaleController::class)->rollbackPostedSale($existing, !$stockSynced);
        }

        unset($sData['invoice_no']);
        $safeSaleData = $this->filterColumns('sales', $sData, [
            'id', 'invoice_no', 'created_at', 'updated_at', 'uuid', 'is_synced', 'sync_hash',
        ]);
        $existing->preserveSyncState = true;
        $existing->fill($safeSaleData);
        $existing->is_synced = 1;
        $existing->sync_hash = $incomingHash;
        $existing->timestamps = false;
        if (!empty($incomingUpdatedAt)) {
            $parsedUpdated = $this->parseSyncDate($incomingUpdatedAt);
            if ($parsedUpdated) {
                $existing->updated_at = $parsedUpdated;
            }
        }
        $existing->save();
        $existing->timestamps = true;

        if ($hasItems) {
            $this->replaceSaleItems($existing, $items);
        }
        DB::table('sales')->where('id', $existing->id)->update([
            'is_synced' => 1,
            'sync_hash' => $incomingHash,
        ]);

        $freshSale = $existing->fresh();
        if ((string) $freshSale->sale_status === 'posted') {
            $this->postSyncedSaleSideEffects($freshSale, $stockSynced);
        }

        return [
            'status' => 'applied',
            'message' => 'Updated.',
            'invoice_no' => (string) $freshSale->invoice_no,
        ];
    }

    /**
     * Post accounting/stock side effects for a posted sale created/updated here.
     */
    private function postSyncedSaleSideEffects(Sale $sale, bool $stockSynced): void
    {
        $saleController = app(\App\Http\Controllers\SaleController::class);
        $balanceService = app(\App\Services\BalanceService::class);
        $transactionService = app(\App\Services\TransactionService::class);

        if (!$stockSynced) {
            $saleController->handleStockImpact($sale, 'out');
        }
        $saleController->updateLedger($sale);

        $custForVoucher = $sale->customer_relation ?? Customer::withoutGlobalScopes()->find($sale->customer_id);
        if ($custForVoucher) {
            $date = $sale->created_at ? $sale->created_at->format('Y-m-d') : now()->format('Y-m-d');
            $balanceService->createSaleVoucher(
                $custForVoucher,
                (float) ($sale->total_net ?? 0),
                (string) $sale->invoice_no,
                $date
            );
        }
        $transactionService->createReceiptFromSale($sale);
    }

    private function isReturnActiveStatus($status): bool
    {
        $status = strtolower(trim((string) $status));
        if ($status === '') {
            $status = 'posted';
        }

        return in_array($status, ['posted', 'approved', 'completed'], true);
    }

    private function voucherExistsForReference(string $reference): bool
    {
        $reference = trim($reference);
        if ($reference === '') {
            return false;
        }
        $token = '#' . $reference;

        return VoucherMaster::where('remarks', 'like', '%' . $token . '%')
            ->orWhereIn(
                'id',
                VoucherDetail::where('narration', 'like', '%' . $token . '%')->select('voucher_master_id')
            )
            ->exists();
    }

    private function deleteVouchersForReference(string $reference): void
    {
        $reference = trim($reference);
        if ($reference === '') {
            return;
        }
        $token = '#' . $reference;

        $vouchers = VoucherMaster::where('remarks', 'like', '%' . $token . '%')
            ->orWhereIn(
                'id',
                VoucherDetail::where('narration', 'like', '%' . $token . '%')->select('voucher_master_id')
            )
            ->get();

        $journalService = app(\App\Services\JournalEntryService::class);
        foreach ($vouchers as $voucher) {
            $journalService->reverseEntriesForSource($voucher);
            VoucherDetail::where('voucher_master_id', $voucher->id)->delete();
            $voucher->delete();
        }
    }

    private function recomputeSaleReturnStatus(?int $saleId): void
    {
        if (!$saleId) {
            return;
        }
        $sale = Sale::withoutGlobalScopes()->with('items')->find($saleId);
        if (!$sale) {
            return;
        }
        $totalSold = $sale->items->sum(function ($it) {
            return (float) ($it->total_pieces > 0 ? $it->total_pieces : $it->qty);
        });
        $totalReturned = SaleReturnItem::join('sale_returns', 'sale_returns.id', '=', 'sale_return_items.sale_return_id')
            ->where('sale_returns.sale_id', $sale->id)
            ->whereRaw("LOWER(COALESCE(sale_returns.status, 'posted')) IN ('posted', 'approved', 'completed')")
            ->sum('sale_return_items.qty');

        if ($totalSold > 0 && $totalReturned >= ($totalSold - 0.0001)) {
            DB::table('sales')->where('id', $sale->id)->update(['sale_status' => 'returned']);
        } elseif (strtolower((string) $sale->sale_status) === 'returned') {
            DB::table('sales')->where('id', $sale->id)->update(['sale_status' => 'posted']);
        }
    }

    private function rollbackSyncedReturnSideEffects(SaleReturn $return, bool $includeStock): void
    {
        if ($includeStock) {
            app(\App\Services\RestaurantStockService::class)->rollbackForReturn($return);
        }
        $this->deleteVouchersForReference((string) $return->return_invoice);
        $this->recomputeSaleReturnStatus($return->sale_id ? (int) $return->sale_id : null);
    }

    private function postSyncedReturnSideEffects(SaleReturn $return, bool $stockSynced): void
    {
        if (!$stockSynced) {
            app(\App\Services\RestaurantStockService::class)->restoreForReturn($return);
        }

        if (!$this->voucherExistsForReference((string) $return->return_invoice)) {
            $transactionService = app(\App\Services\TransactionService::class);
            if (method_exists($transactionService, 'createSaleReturnVoucher')) {
                $transactionService->createSaleReturnVoucher($return);
            }
        }

        $this->recomputeSaleReturnStatus($return->sale_id ? (int) $return->sale_id : null);
    }

    private function applySingleReturnRecord(array $rData, bool $stockSynced): array
    {
        $incomingHash = $this->payloadHash($rData);
        $uuid = trim((string) ($rData['uuid'] ?? ''));
        if ($uuid === '') {
            throw new \RuntimeException('Return UUID is required for sync.');
        }

        $items = is_array($rData['items'] ?? null) ? $rData['items'] : [];
        $hasItems = array_key_exists('items', $rData);
        $incomingCreatedAt = $rData['created_at'] ?? null;
        $incomingUpdatedAt = $rData['updated_at'] ?? null;
        $invoiceNo = trim((string) ($rData['return_invoice'] ?? ''));
        $saleUuid = trim((string) ($rData['sale_uuid'] ?? ''));
        $customerUuid = trim((string) ($rData['customer_uuid'] ?? ''));
        $customerCode = trim((string) ($rData['customer_code'] ?? ''));
        $warehouseName = trim((string) ($rData['warehouse_name'] ?? ''));
        $rawWarehouseId = $rData['warehouse_id'] ?? null;

        $existing = SaleReturn::withoutGlobalScopes()->where('uuid', $uuid)->first();

        if ($existing && !empty($existing->sync_hash) && hash_equals((string) $existing->sync_hash, $incomingHash)) {
            return [
                'status' => 'skipped',
                'message' => 'Already up to date.',
                'return_invoice' => (string) $existing->return_invoice,
            ];
        }
        if ($existing && !empty($incomingUpdatedAt) && $existing->updated_at) {
            $incomingCarbon = $this->parseSyncDate($incomingUpdatedAt);
            if ($incomingCarbon && $incomingCarbon->lt($existing->updated_at)) {
                return [
                    'status' => 'skipped',
                    'message' => 'Incoming return is older than stored return.',
                    'return_invoice' => (string) $existing->return_invoice,
                ];
            }
        }

        $incomingStatus = strtolower(trim((string) ($rData['status'] ?? '')));
        unset(
            $rData['id'], $rData['items'], $rData['created_at'], $rData['updated_at'],
            $rData['uuid'], $rData['is_synced'], $rData['sync_hash'],
            $rData['sale_uuid'], $rData['sale_id'],
            $rData['customer_uuid'], $rData['customer_code'], $rData['customer_id'],
            $rData['warehouse_name'], $rData['warehouse_id']
        );

        $sale = null;
        if ($saleUuid !== '') {
            $sale = Sale::withoutGlobalScopes()->where('uuid', $saleUuid)->first();
            if (!$sale && !$existing) {
                throw new \RuntimeException('Referenced sale not found on Live for return ' . $invoiceNo . '.');
            }
        }
        if ($sale) {
            $rData['sale_id'] = $sale->id;
        } elseif ($existing) {
            $rData['sale_id'] = $existing->sale_id;
        } else {
            $rData['sale_id'] = null;
        }

        $customerId = $this->mapIncomingCustomer([
            'customer_uuid' => $customerUuid,
            'customer_code' => $customerCode,
        ], $existing);
        if ($customerId !== null) {
            $rData['customer_id'] = $customerId;
        } elseif (!$existing) {
            $fallbackCustomerId = $this->fallbackWalkingCustomerId();
            if ($fallbackCustomerId === null) {
                throw new \RuntimeException('Customer not found on Live for return ' . $invoiceNo . '.');
            }
            $rData['customer_id'] = $fallbackCustomerId;
        }

        $warehouseQuery = \App\Models\Warehouse::withoutGlobalScopes();
        $warehouse = null;
        if ($warehouseName !== '') {
            $warehouse = (clone $warehouseQuery)->where('warehouse_name', $warehouseName)->first()
                ?? (clone $warehouseQuery)->where('name', $warehouseName)->first();
        }
        if (!$warehouse && !empty($rawWarehouseId)) {
            $warehouse = (clone $warehouseQuery)->find((int) $rawWarehouseId);
        }
        if (!$warehouse) {
            $warehouse = (clone $warehouseQuery)->first();
        }
        if ($warehouse) {
            $rData['warehouse_id'] = $warehouse->id;
        } elseif ($existing) {
            $rData['warehouse_id'] = $existing->warehouse_id;
        } else {
            throw new \RuntimeException('Warehouse not found on Live for return ' . $invoiceNo . '.');
        }

        if (empty($rData['branch_id'])) {
            if ($sale) {
                $rData['branch_id'] = $sale->branch_id;
            } elseif ($existing) {
                $rData['branch_id'] = $existing->branch_id;
            } else {
                $rData['branch_id'] = (int) config('restaurant.branch_id', 2);
            }
        }

        if (!$existing) {
            $rData['status'] = $incomingStatus !== '' ? $incomingStatus : 'posted';
            $desiredInvoice = $invoiceNo;
            if ($desiredInvoice !== '') {
                // Local is the returns master too: keep local return invoice and
                // renumber any colliding Live return first.
                $this->renumberCollidingLiveReturn($desiredInvoice, $uuid);
                $finalInvoice = $desiredInvoice;
            } else {
                $finalInvoice = $this->uniqueReturnInvoice('', $uuid);
            }
            $rData['return_invoice'] = $finalInvoice;

            $safe = $this->filterColumns('sale_returns', $rData, [
                'id', 'created_at', 'updated_at', 'uuid', 'is_synced', 'sync_hash',
            ]);
            $return = new SaleReturn();
            $return->preserveSyncState = true;
            $return->fill($safe);
            $return->uuid = $uuid;
            $return->is_synced = 1;
            $return->sync_hash = $incomingHash;

            $created = $this->parseSyncDate($incomingCreatedAt) ?: now();
            $updated = $this->parseSyncDate($incomingUpdatedAt) ?: $created;
            $return->timestamps = false;
            $return->created_at = $created;
            $return->updated_at = $updated;
            $return->save();
            $return->timestamps = true;

            if ($hasItems) {
                $this->replaceReturnItems($return, $items);
            }
            DB::table('sale_returns')->where('id', $return->id)->update([
                'is_synced' => 1,
                'sync_hash' => $incomingHash,
            ]);

            $freshReturn = $return->fresh();
            if ($this->isReturnActiveStatus($freshReturn->status)) {
                $this->postSyncedReturnSideEffects($freshReturn, $stockSynced);
            }

            $message = 'Created.';

            return [
                'status' => 'applied',
                'message' => $message,
                'return_invoice' => $finalInvoice,
            ];
        }

        $previousStatus = strtolower((string) $existing->status);
        if ($this->isReturnActiveStatus($previousStatus)) {
            $existing->loadMissing('items');
            $this->rollbackSyncedReturnSideEffects($existing, !$stockSynced);
        }

        $rData['status'] = $incomingStatus !== ''
            ? $incomingStatus
            : ($previousStatus !== '' ? $previousStatus : 'posted');
        unset($rData['return_invoice']);
        $safe = $this->filterColumns('sale_returns', $rData, [
            'id', 'return_invoice', 'created_at', 'updated_at', 'uuid', 'is_synced', 'sync_hash',
        ]);
        $existing->preserveSyncState = true;
        $existing->fill($safe);
        $existing->is_synced = 1;
        $existing->sync_hash = $incomingHash;
        $existing->timestamps = false;
        if (!empty($incomingUpdatedAt)) {
            $parsedUpdated = $this->parseSyncDate($incomingUpdatedAt);
            if ($parsedUpdated) {
                $existing->updated_at = $parsedUpdated;
            }
        }
        $existing->save();
        $existing->timestamps = true;

        if ($hasItems) {
            $this->replaceReturnItems($existing, $items);
        }
        DB::table('sale_returns')->where('id', $existing->id)->update([
            'is_synced' => 1,
            'sync_hash' => $incomingHash,
        ]);

        $freshReturn = $existing->fresh();
        if ($this->isReturnActiveStatus($freshReturn->status)) {
            $this->postSyncedReturnSideEffects($freshReturn, $stockSynced);
        } else {
            $this->recomputeSaleReturnStatus($freshReturn->sale_id ? (int) $freshReturn->sale_id : null);
        }

        return [
            'status' => 'applied',
            'message' => 'Updated.',
            'return_invoice' => (string) $freshReturn->return_invoice,
        ];
    }

    /**
     * Runs on the CLOUD/LIVE server instance to RECEIVE pushed sales/returns from LOCAL.
     * Live is the master for catalog, customers and RBAC, so those are never overwritten here.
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
        $customers = is_array($payload['customers'] ?? null) ? $payload['customers'] : [];
        $sales = is_array($payload['sales'] ?? null) ? $payload['sales'] : [];
        $returns = is_array($payload['returns'] ?? null) ? $payload['returns'] : [];
        $stockSynced = array_key_exists('stock_synced', $payload)
            ? filter_var($payload['stock_synced'], FILTER_VALIDATE_BOOLEAN)
            : (!empty($payload['shop_stocks']) && is_array($payload['shop_stocks']));

        $results = [
            'customers' => [],
            'sales' => [],
            'returns' => [],
        ];
        $counts = [
            'customers' => 0,
            'sales' => 0,
            'returns' => 0,
        ];

        // 1. Reference customers: create missing records only; never overwrite Live master customers.
        foreach ($customers as $cData) {
            if (!is_array($cData)) {
                continue;
            }
            $uuid = trim((string) ($cData['uuid'] ?? ''));
            $customerCode = trim((string) ($cData['customer_id'] ?? ''));
            $key = $uuid !== '' ? $uuid : $customerCode;
            if ($key === '') {
                continue;
            }

            try {
                $result = DB::transaction(function () use ($cData, $uuid, $customerCode) {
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
                    if ($customer) {
                        if ($uuid !== '' && empty($customer->uuid)) {
                            DB::table('customers')->where('id', $customer->id)->update(['uuid' => $uuid]);
                        }
                        return ['status' => 'skipped', 'message' => 'Live customer master preserved.'];
                    }

                    $safe = $this->filterColumns('customers', $cData, [
                        'id', 'created_at', 'updated_at', 'is_synced', 'reference_only',
                        'opening_balance', 'previous_balance',
                    ]);
                    $customer = new Customer();
                    $customer->preserveSyncState = true;
                    $customer->fill($safe);
                    $customer->uuid = $uuid !== '' ? $uuid : (string) Str::uuid();
                    $customer->is_synced = 1;
                    $customer->timestamps = false;
                    $created = $this->parseSyncDate($cData['created_at'] ?? null) ?: now();
                    $customer->created_at = $created;
                    $customer->updated_at = now();
                    $customer->save();
                    $customer->timestamps = true;

                    return ['status' => 'applied', 'message' => 'Reference customer created.'];
                });
                $results['customers'][$key] = $result;
                if ($result['status'] === 'applied') {
                    $counts['customers']++;
                }
            } catch (\Throwable $e) {
                $results['customers'][$key] = ['status' => 'failed', 'message' => $e->getMessage()];
                Log::warning('Sync customer reference failed: ' . $e->getMessage());
            }
        }

        // 2. Sales: each record is applied in its own transaction and acknowledged by UUID.
        foreach ($sales as $sData) {
            if (!is_array($sData)) {
                continue;
            }
            $uuid = trim((string) ($sData['uuid'] ?? ''));
            $key = $uuid !== '' ? $uuid : ('row-' . md5(json_encode($sData)));
            try {
                $result = DB::transaction(fn () => $this->applySingleSaleRecord($sData, $stockSynced));
                $result['uuid'] = $key;
                $results['sales'][$key] = $result;
                if ($result['status'] === 'applied') {
                    $counts['sales']++;
                }
            } catch (\Throwable $e) {
                $results['sales'][$key] = ['uuid' => $key, 'status' => 'failed', 'message' => $e->getMessage()];
                Log::warning('Sync sale failed: ' . $e->getMessage());
            }
        }

        // 3. Sale returns: applied after sales so sale_uuid references resolve.
        foreach ($returns as $rData) {
            if (!is_array($rData)) {
                continue;
            }
            $uuid = trim((string) ($rData['uuid'] ?? ''));
            $key = $uuid !== '' ? $uuid : ('row-' . md5(json_encode($rData)));
            try {
                $result = DB::transaction(fn () => $this->applySingleReturnRecord($rData, $stockSynced));
                $result['uuid'] = $key;
                $results['returns'][$key] = $result;
                if ($result['status'] === 'applied') {
                    $counts['returns']++;
                }
            } catch (\Throwable $e) {
                $results['returns'][$key] = ['uuid' => $key, 'status' => 'failed', 'message' => $e->getMessage()];
                Log::warning('Sync return failed: ' . $e->getMessage());
            }
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Sync payload processed.',
            'counts' => $counts,
            'results' => $results,
        ]);
    }

    /**
     * Runs on the LIVE server instance to EXPORT RBAC/catalog/customer data for Local pulls.
     * Sales and returns are never sent to Local because Local is the sales source of truth.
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
        $sinceCarbon = null;
        if ($since !== '') {
            $parsedSince = $this->parseSyncDate($since);
            if (!$parsedSince) {
                return response()->json(['status' => 'error', 'message' => 'Invalid since timestamp.'], 422);
            }
            $sinceCarbon = $parsedSince;
        }
        $section = trim((string) $request->input('section', ''));
        $page = max(1, (int) $request->input('page', 1));
        $perPage = (int) $request->input('per_page', 0);
        if ($perPage > 0) {
            $perPage = max(1, min(1000, $perPage));
        }
        $serverTime = now()->toDateTimeString();

        try {
            if ($section !== '') {
                $chunk = $this->collectPullSection($section, $sinceCarbon, $page, $perPage);

                return response()->json(array_merge($chunk['data'], [
                    'status' => 'success',
                    'server_time' => $serverTime,
                    'section' => $section,
                    'page' => $page,
                    'has_more' => (bool) $chunk['has_more'],
                ]));
            }

            // Backward-compatible full payload for older Local clients (never includes sales/returns).
            $rbac = $this->collectRbacPayload($since !== '' ? $since : null);
            $catalog = $this->collectCatalogPayload($sinceCarbon);
            $customers = $this->collectCustomersPayload($sinceCarbon);

            return response()->json(array_merge([
                'status' => 'success',
                'server_time' => $serverTime,
                'permissions' => $rbac['permissions'],
                'roles' => $rbac['roles'],
                'users' => $rbac['users'],
                'customers' => $customers,
            ], $catalog));
        } catch (\Throwable $ex) {
            Log::error('Pull export error on cloud: ' . $ex->getMessage());
            return response()->json(['status' => 'error', 'message' => $ex->getMessage()], 500);
        }
    }

    private function collectCustomersPayload(?Carbon $since): array
    {
        $query = Customer::withoutGlobalScopes();
        if ($since) {
            $query->where('updated_at', '>', $since);
        }

        return $query->orderBy('id')->get()->map(function (Customer $c) {
            return $this->mapCustomerForPull($c);
        })->values()->all();
    }

    private function mapCustomerForPull(Customer $c): array
    {
        $uuid = $this->ensureModelUuid($c, 'customers');
        $arr = $c->toArray();
        $arr['uuid'] = $uuid;
        $arr['updated_at'] = optional($c->updated_at)->toDateTimeString();
        $arr['created_at'] = optional($c->created_at)->toDateTimeString();

        return $arr;
    }

    private function collectPullSection(string $section, ?Carbon $since, int $page, int $perPage): array
    {
        $offset = $perPage > 0 ? ($page - 1) * $perPage : 0;

        if ($section === 'rbac') {
            $rbac = $this->collectRbacPayload($since?->toDateTimeString());
            return ['data' => $rbac, 'has_more' => false];
        }

        if ($section === 'customers') {
            $query = Customer::withoutGlobalScopes();
            if ($since) {
                $query->where('updated_at', '>', $since);
            }
            $query->orderBy('id');
            if ($perPage > 0) {
                $query->skip($offset)->take($perPage + 1);
            }
            $rows = $query->get();
            $hasMore = $perPage > 0 && $rows->count() > $perPage;
            if ($hasMore) {
                $rows = $rows->slice(0, $perPage)->values();
            }

            return [
                'data' => ['customers' => $rows->map(fn (Customer $c) => $this->mapCustomerForPull($c))->values()->all()],
                'has_more' => $hasMore,
            ];
        }

        if ($section === 'metadata') {
            return ['data' => $this->collectPullMetadata($since), 'has_more' => false];
        }

        if ($section === 'products') {
            $query = Product::withoutGlobalScopes()->withTrashed();
            if ($since) {
                $query->where('updated_at', '>', $since);
            }
            $query->orderBy('id');
            if ($perPage > 0) {
                $query->skip($offset)->take($perPage + 1);
            }
            $rows = $query->get();
            $hasMore = $perPage > 0 && $rows->count() > $perPage;
            if ($hasMore) {
                $rows = $rows->slice(0, $perPage)->values();
            }

            $catMap = Category::withoutGlobalScopes()->pluck('name', 'id');
            $unitMap = Unit::pluck('name', 'id');
            $deptMap = Schema::hasTable('product_departments')
                ? ProductDepartment::withoutGlobalScopes()->pluck('name', 'id')
                : collect();
            $productIds = $rows->pluck('id')->all();
            $flavoursByProduct = collect();
            if (!empty($productIds) && Schema::hasTable('product_flavours')) {
                $flavoursByProduct = DB::table('product_flavours')
                    ->whereIn('product_id', $productIds)
                    ->get()
                    ->groupBy('product_id');
            }

            $products = $rows->map(function ($p) use ($catMap, $unitMap, $deptMap, $flavoursByProduct) {
                $arr = $p->toArray();
                $arr['category_name'] = $p->category_id ? ($catMap[$p->category_id] ?? null) : null;
                $arr['unit_name'] = $p->unit_id ? ($unitMap[$p->unit_id] ?? null) : null;
                $arr['department_name'] = $p->department_id ? ($deptMap[$p->department_id] ?? null) : null;
                $arr['flavours'] = $flavoursByProduct->get($p->id, collect())->map(function ($f) {
                    $fArr = (array) $f;
                    $fArr['created_at'] = !empty($f->created_at) ? Carbon::parse($f->created_at)->toDateTimeString() : null;
                    $fArr['updated_at'] = !empty($f->updated_at) ? Carbon::parse($f->updated_at)->toDateTimeString() : null;
                    return $fArr;
                })->values()->all();
                $arr['updated_at'] = optional($p->updated_at)->toDateTimeString();
                return $arr;
            })->values()->all();

            return ['data' => ['products' => $products], 'has_more' => $hasMore];
        }

        if ($section === 'variants') {
            if (!Schema::hasTable('product_variants')) {
                return ['data' => ['variants' => []], 'has_more' => false];
            }
            $query = ProductVariant::query();
            if ($since) {
                $updatedProductIds = Product::withoutGlobalScopes()->withTrashed()
                    ->where('updated_at', '>', $since)
                    ->pluck('id')
                    ->all();
                $query->where(function ($q) use ($since, $updatedProductIds) {
                    $q->where('updated_at', '>', $since);
                    if (!empty($updatedProductIds)) {
                        $q->orWhereIn('product_id', $updatedProductIds);
                    }
                });
            }
            $query->orderBy('id');
            if ($perPage > 0) {
                $query->skip($offset)->take($perPage + 1);
            }
            $rows = $query->get();
            $hasMore = $perPage > 0 && $rows->count() > $perPage;
            if ($hasMore) {
                $rows = $rows->slice(0, $perPage)->values();
            }

            $productIds = $rows->pluck('product_id')->filter()->unique()->values()->all();
            $productLookup = empty($productIds)
                ? collect()
                : Product::withoutGlobalScopes()->withTrashed()->whereIn('id', $productIds)
                    ->get(['id', 'item_code', 'item_name'])->keyBy('id');

            $variants = $rows->map(function ($v) use ($productLookup) {
                $arr = $v->toArray();
                $p = $productLookup->get($v->product_id);
                $arr['product_code'] = $p?->item_code;
                $arr['product_name'] = $p?->item_name;
                $arr['updated_at'] = optional($v->updated_at)->toDateTimeString();
                return $arr;
            })->values()->all();

            return ['data' => ['variants' => $variants], 'has_more' => $hasMore];
        }

        if ($section === 'deals') {
            if (!Schema::hasTable('product_deals')) {
                return ['data' => ['deals' => []], 'has_more' => false];
            }
            $query = ProductDeal::withoutGlobalScopes();
            if ($since) {
                $query->where(function ($q) use ($since) {
                    $q->where('updated_at', '>', $since);
                    if (Schema::hasTable('product_deal_items')) {
                        $q->orWhereHas('items', function ($iq) use ($since) {
                            $iq->where('updated_at', '>', $since);
                        });
                    }
                });
            }
            $query->orderBy('id');
            if ($perPage > 0) {
                $query->skip($offset)->take($perPage + 1);
            }
            $rows = $query->get();
            $hasMore = $perPage > 0 && $rows->count() > $perPage;
            if ($hasMore) {
                $rows = $rows->slice(0, $perPage)->values();
            }

            $dealIds = $rows->pluck('id')->all();
            $allItems = collect();
            $productLookup = collect();
            $variantLookup = collect();
            if (!empty($dealIds) && Schema::hasTable('product_deal_items')) {
                $allItems = ProductDealItem::whereIn('product_deal_id', $dealIds)->get()->groupBy('product_deal_id');
                $productIds = $allItems->flatten(1)->pluck('product_id')->filter()->unique()->values()->all();
                $variantIds = $allItems->flatten(1)->pluck('variant_id')->filter()->unique()->values()->all();
                if (!empty($productIds)) {
                    $productLookup = Product::withoutGlobalScopes()->withTrashed()->whereIn('id', $productIds)
                        ->get(['id', 'item_code', 'item_name'])->keyBy('id');
                }
                if (!empty($variantIds) && Schema::hasTable('product_variants')) {
                    $variantLookup = ProductVariant::whereIn('id', $variantIds)->get(['id', 'name'])->keyBy('id');
                }
            }

            $deals = $rows->map(function ($d) use ($allItems, $productLookup, $variantLookup) {
                $arr = $d->toArray();
                $arr['updated_at'] = optional($d->updated_at)->toDateTimeString();
                $items = [];
                if (Schema::hasTable('product_deal_items')) {
                    $items = $allItems->get($d->id, collect())->map(function ($it) use ($productLookup, $variantLookup) {
                        $iArr = $it->toArray();
                        $p = $productLookup->get($it->product_id);
                        $iArr['product_code'] = $p?->item_code;
                        $iArr['product_name'] = $p?->item_name;
                        $variant = $variantLookup->get($it->variant_id);
                        $iArr['variant_name'] = $variant?->name;
                        $iArr['updated_at'] = optional($it->updated_at)->toDateTimeString();
                        return $iArr;
                    })->values()->all();
                }
                $arr['items'] = $items;
                return $arr;
            })->values()->all();

            return ['data' => ['deals' => $deals], 'has_more' => $hasMore];
        }

        if ($section === 'shop_stocks') {
            if (!Schema::hasTable('shop_stocks')) {
                return ['data' => ['shop_stocks' => []], 'has_more' => false];
            }
            $query = DB::table('shop_stocks');
            if ($since) {
                $query->where('updated_at', '>', $since);
            }
            $query->orderBy('id');
            if ($perPage > 0) {
                $query->skip($offset)->take($perPage + 1);
            }
            $rows = $query->get();
            $hasMore = $perPage > 0 && $rows->count() > $perPage;
            if ($hasMore) {
                $rows = $rows->slice(0, $perPage)->values();
            }

            $productIds = $rows->pluck('product_id')->filter()->unique()->values()->all();
            $productLookup = empty($productIds)
                ? collect()
                : Product::withoutGlobalScopes()->withTrashed()->whereIn('id', $productIds)
                    ->get(['id', 'item_code', 'item_name'])->keyBy('id');
            $variantNames = Schema::hasTable('product_variants')
                ? ProductVariant::pluck('name', 'id')
                : collect();

            $shopStocks = $rows->map(function ($row) use ($productLookup, $variantNames) {
                $arr = (array) $row;
                $p = $productLookup->get($row->product_id);
                $arr['product_code'] = $p?->item_code;
                $arr['product_name'] = $p?->item_name;
                $arr['variant_name'] = (!empty($row->variant_id) && isset($variantNames[$row->variant_id]))
                    ? $variantNames[$row->variant_id]
                    : null;
                $arr['updated_at'] = !empty($row->updated_at) ? Carbon::parse($row->updated_at)->toDateTimeString() : null;
                return $arr;
            })->values()->all();

            return ['data' => ['shop_stocks' => $shopStocks], 'has_more' => $hasMore];
        }

        throw new \InvalidArgumentException('Unknown pull section: ' . $section);
    }

    private function collectPullMetadata(?Carbon $since): array
    {
        $after = function ($query) use ($since) {
            if ($since) {
                $query->where('updated_at', '>', $since);
            }
            return $query;
        };

        $categories = $after(Category::withoutGlobalScopes())->orderBy('id')->get()->map(function ($c) {
            $arr = $c->toArray();
            $arr['updated_at'] = optional($c->updated_at)->toDateTimeString();
            return $arr;
        })->values()->all();

        $units = $after(Unit::query())->orderBy('id')->get()->map(function ($u) {
            $arr = $u->toArray();
            $arr['updated_at'] = optional($u->updated_at)->toDateTimeString();
            return $arr;
        })->values()->all();

        $departments = [];
        if (Schema::hasTable('product_departments')) {
            $departments = $after(ProductDepartment::withoutGlobalScopes())->orderBy('id')->get()->map(function ($d) {
                $arr = $d->toArray();
                $arr['updated_at'] = optional($d->updated_at)->toDateTimeString();
                return $arr;
            })->values()->all();
        }

        $flavours = [];
        if (Schema::hasTable('product_flavours')) {
            $fq = DB::table('product_flavours');
            if ($since) {
                $fq->where('updated_at', '>', $since);
            }
            $flavourRows = $fq->orderBy('id')->get();
            $productIds = $flavourRows->pluck('product_id')->filter()->unique()->values()->all();
            $productLookup = empty($productIds)
                ? collect()
                : Product::withoutGlobalScopes()->withTrashed()->whereIn('id', $productIds)
                    ->get(['id', 'item_code', 'item_name'])->keyBy('id');
            $flavours = $flavourRows->map(function ($f) use ($productLookup) {
                $arr = (array) $f;
                $p = $productLookup->get($f->product_id);
                $arr['product_code'] = $p?->item_code;
                $arr['product_name'] = $p?->item_name;
                $arr['updated_at'] = $f->updated_at ? Carbon::parse($f->updated_at)->toDateTimeString() : null;
                return $arr;
            })->values()->all();
        }

        $waiters = [];
        if (Schema::hasTable('waiters')) {
            $waiters = $after(Waiter::query())->orderBy('id')->get()->map(function ($w) {
                $arr = $w->toArray();
                $arr['updated_at'] = optional($w->updated_at)->toDateTimeString();
                return $arr;
            })->values()->all();
        }

        $riders = [];
        if (Schema::hasTable('riders')) {
            $userEmails = User::pluck('email', 'id');
            $riders = $after(Rider::withoutGlobalScopes())->orderBy('id')->get()->map(function ($r) use ($userEmails) {
                $arr = $r->toArray();
                $arr['user_email'] = $r->user_id ? ($userEmails[$r->user_id] ?? null) : null;
                $arr['updated_at'] = optional($r->updated_at)->toDateTimeString();
                return $arr;
            })->values()->all();
        }

        $tables = [];
        if (Schema::hasTable('restaurant_tables')) {
            $tables = $after(RestaurantTable::withoutGlobalScopes())->orderBy('id')->get()->map(function ($t) {
                $arr = $t->toArray();
                $arr['updated_at'] = optional($t->updated_at)->toDateTimeString();
                return $arr;
            })->values()->all();
        }

        $orderDeals = [];
        if (Schema::hasTable('order_deals')) {
            $orderDeals = $after(OrderDeal::query())->orderBy('id')->get()->map(function ($d) {
                $arr = $d->toArray();
                $arr['updated_at'] = optional($d->updated_at)->toDateTimeString();
                return $arr;
            })->values()->all();
        }

        return [
            'categories' => $categories,
            'units' => $units,
            'departments' => $departments,
            'flavours' => $flavours,
            'waiters' => $waiters,
            'riders' => $riders,
            'restaurant_tables' => $tables,
            'order_deals' => $orderDeals,
        ];
    }

    private function sectionPerPage(string $section): int
    {
        return match ($section) {
            'products' => 250,
            'variants' => 500,
            'deals' => 100,
            'shop_stocks' => 500,
            'customers' => 500,
            default => 0,
        };
    }

    private function applyPullChunk(array $data, array &$counts): int
    {
        $changed = 0;

        $rbacIncoming = array_key_exists('permissions', $data)
            || array_key_exists('roles', $data)
            || array_key_exists('users', $data);
        if ($rbacIncoming) {
            $rbacCounts = $this->applyRbacPayload(
                $data['permissions'] ?? [],
                $data['roles'] ?? [],
                $data['users'] ?? [],
                false
            );
            foreach (['permissions', 'roles', 'users'] as $key) {
                $counts[$key] = ($counts[$key] ?? 0) + (int) ($rbacCounts[$key] ?? 0);
                $changed += (int) ($rbacCounts[$key] ?? 0);
            }
        }

        $catalogKeys = [
            'categories', 'units', 'departments', 'products', 'variants', 'flavours',
            'deals', 'shop_stocks', 'waiters', 'riders', 'restaurant_tables', 'order_deals',
        ];
        $catalogData = [];
        foreach ($catalogKeys as $key) {
            if (array_key_exists($key, $data)) {
                $catalogData[$key] = $data[$key];
            }
        }
        if (!empty($catalogData)) {
            $catalogCounts = $this->applyCatalogPayload($catalogData);
            foreach ($catalogCounts as $key => $value) {
                $counts[$key] = ($counts[$key] ?? 0) + (int) $value;
                $changed += (int) $value;
            }
        }

        foreach ($data['customers'] ?? [] as $cData) {
            if (!is_array($cData)) {
                continue;
            }
            $uuid = trim((string) ($cData['uuid'] ?? ''));
            $customerCode = trim((string) ($cData['customer_id'] ?? ''));
            if ($uuid === '' && $customerCode === '') {
                continue;
            }

            $incomingUpdatedAt = $cData['updated_at'] ?? null;
            $safe = $this->filterColumns('customers', $cData, ['id', 'created_at', 'updated_at', 'is_synced']);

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
                $customer->preserveSyncState = true;
                $customer->fill($safe);
                $customer->uuid = $uuid !== '' ? $uuid : (string) Str::uuid();
                $customer->is_synced = 1;
                $createdAt = $this->parseSyncDate($cData['created_at'] ?? null);
                if ($createdAt) {
                    $customer->created_at = $createdAt;
                }
                $customer->save();
                if (!empty($incomingUpdatedAt)) {
                    $this->preserveTimestamps('customers', $customer->id, null, $incomingUpdatedAt, false);
                }
                $counts['customers'] = ($counts['customers'] ?? 0) + 1;
                $changed++;
            } elseif ($this->isIncomingNewer($incomingUpdatedAt, $customer->updated_at, false)) {
                $customer->preserveSyncState = true;
                $customer->fill($safe);
                if ($uuid !== '' && empty($customer->uuid)) {
                    $customer->uuid = $uuid;
                }
                $customer->is_synced = 1;
                $customer->save();
                if (!empty($incomingUpdatedAt)) {
                    $this->preserveTimestamps('customers', $customer->id, null, $incomingUpdatedAt, false);
                }
                $counts['customers'] = ($counts['customers'] ?? 0) + 1;
                $changed++;
            }
        }

        return $changed;
    }

    private function emptyPullCounts(): array
    {
        return [
            'permissions' => 0,
            'roles' => 0,
            'users' => 0,
            'categories' => 0,
            'units' => 0,
            'departments' => 0,
            'products' => 0,
            'variants' => 0,
            'flavours' => 0,
            'deals' => 0,
            'shop_stocks' => 0,
            'waiters' => 0,
            'riders' => 0,
            'restaurant_tables' => 0,
            'order_deals' => 0,
            'customers' => 0,
            'images' => 0,
        ];
    }

    /**
     * Collect product/deal/department image file names from a pulled chunk.
     */
    private function collectPullImageRefs(array $data): array
    {
        $refs = [];
        $add = function ($value, string $folder) use (&$refs) {
            $file = $this->normalizePullImageName($value);
            if ($file !== '') {
                $refs[$folder][$file] = true;
            }
        };

        foreach ($data['products'] ?? [] as $row) {
            if (!is_array($row)) {
                continue;
            }
            $add($row['image'] ?? null, 'products');
            $add($row['web_main_image'] ?? null, 'products');
        }
        foreach ($data['deals'] ?? [] as $row) {
            if (is_array($row)) {
                $add($row['image'] ?? null, 'deals');
            }
        }
        foreach ($data['departments'] ?? [] as $row) {
            if (is_array($row)) {
                $add($row['image'] ?? null, 'departments');
            }
        }

        return $refs;
    }

    private function normalizePullImageName($value): string
    {
        $value = trim((string) $value);
        if ($value === '' || preg_match('#^https?://#i', $value) || str_contains($value, '..')) {
            return '';
        }
        $file = basename(str_replace('\\', '/', $value));
        if ($file === '' || $file === '.' || $file === '..') {
            return '';
        }
        if (!preg_match('/^[A-Za-z0-9._-]+$/', $file)) {
            return '';
        }
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg', 'bmp'], true)) {
            return '';
        }

        return $file;
    }

    /**
     * Download missing catalog image files from Live into local public/uploads folders.
     * Returns the number of files downloaded.
     */
    private function downloadMissingPullImages(array $refs, string $cloudSyncUrl): int
    {
        $baseUrl = rtrim($cloudSyncUrl, '/');
        $downloaded = 0;

        foreach ($refs as $folder => $files) {
            if (!in_array($folder, ['products', 'deals', 'departments'], true)) {
                continue;
            }
            $dir = public_path('uploads' . DIRECTORY_SEPARATOR . $folder);
            if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
                continue;
            }

            foreach (array_keys($files) as $file) {
                $target = $dir . DIRECTORY_SEPARATOR . $file;
                if (is_file($target) && filesize($target) > 0) {
                    continue;
                }

                try {
                    $response = Http::timeout(30)
                        ->connectTimeout(10)
                        ->withoutVerifying()
                        ->get($baseUrl . '/uploads/' . $folder . '/' . rawurlencode($file));

                    if (!$response->successful()) {
                        Log::warning("Pull image download failed for {$folder}/{$file}: HTTP " . $response->status());
                        continue;
                    }

                    $body = $response->body();
                    if ($body === '' || strlen($body) > 10 * 1024 * 1024) {
                        continue;
                    }

                    $tmp = $target . '.tmp';
                    if (@file_put_contents($tmp, $body) === false) {
                        continue;
                    }
                    if (!@rename($tmp, $target)) {
                        @unlink($tmp);
                        continue;
                    }
                    $downloaded++;
                } catch (\Throwable $e) {
                    Log::warning("Pull image download failed for {$folder}/{$file}: " . $e->getMessage());
                }
            }
        }

        return $downloaded;
    }

    /**
     * Collect image references from local catalog rows so images missing on this
     * machine are fetched even when the rows were not re-sent by an incremental pull.
     */
    private function collectLocalCatalogImageRefs(): array
    {
        $refs = [];
        $add = function ($value, string $folder) use (&$refs) {
            $file = $this->normalizePullImageName($value);
            if ($file !== '') {
                $refs[$folder][$file] = true;
            }
        };

        if (Schema::hasTable('products')) {
            $columns = ['image'];
            if (Schema::hasColumn('products', 'web_main_image')) {
                $columns[] = 'web_main_image';
            }
            Product::withoutGlobalScopes()->withTrashed()
                ->where(function ($q) use ($columns) {
                    foreach ($columns as $column) {
                        $q->orWhereNotNull($column);
                    }
                })
                ->get($columns)
                ->each(function ($product) use ($add) {
                    foreach (['image', 'web_main_image'] as $column) {
                        if (isset($product->{$column})) {
                            $add($product->{$column}, 'products');
                        }
                    }
                });
        }

        if (Schema::hasTable('product_deals') && Schema::hasColumn('product_deals', 'image')) {
            ProductDeal::withoutGlobalScopes()->whereNotNull('image')->get(['image'])
                ->each(function ($deal) use ($add) {
                    $add($deal->image, 'deals');
                });
        }

        if (Schema::hasTable('product_departments') && Schema::hasColumn('product_departments', 'image')) {
            ProductDepartment::withoutGlobalScopes()->whereNotNull('image')->get(['image'])
                ->each(function ($dept) use ($add) {
                    $add($dept->image, 'departments');
                });
        }

        return $refs;
    }

    /**
     * Runs on the LOCAL server instance to PULL Live master data (RBAC/catalog/customers).
     */
    public function pullFromCloud(Request $request)
    {
        return $this->performPull(false);
    }

    /**
     * Authenticated, throttled endpoint used by automatic page-load/reconnect pull.
     */
    public function autoPull(Request $request)
    {
        return $this->performPull(true);
    }

    private function performPull(bool $auto)
    {
        $cloudSyncUrl = trim((string) config('services.cloud_sync.url', ''));
        $syncToken = trim((string) config('services.cloud_sync.token', ''));

        if ($cloudSyncUrl === '' || $syncToken === '') {
            return response()->json([
                'status' => 'error',
                'message' => 'Cloud sync is not configured. Please set CLOUD_SYNC_URL and SYNC_TOKEN in .env and run php artisan config:clear.'
            ], 422);
        }

        $cacheKey = 'gupshup_sync_auto_pull_throttle';
        if ($auto) {
            try {
                if (!\Illuminate\Support\Facades\Cache::add($cacheKey, time(), 60)) {
                    return response()->json([
                        'status' => 'success',
                        'skipped' => true,
                        'changed' => false,
                        'message' => 'Auto pull skipped (already checked recently).',
                        'counts' => $this->emptyPullCounts(),
                    ]);
                }
            } catch (\Throwable $e) {
                // Cache unavailable: continue with the pull.
            }
        }

        $cloudSyncUrl = rtrim($cloudSyncUrl, '/');
        $lastPullAt = $this->getSyncSetting('sync_last_pull_at');
        $counts = $this->emptyPullCounts();
        $serverTime = null;
        $totalChanged = 0;
        $legacyDone = false;

        $sections = ['rbac', 'metadata', 'products', 'variants', 'deals', 'shop_stocks', 'customers'];

        try {
            foreach ($sections as $section) {
                $page = 1;
                while (true) {
                    $perPage = $this->sectionPerPage($section);
                    $response = Http::timeout(60)
                        ->connectTimeout(10)
                        ->withoutVerifying()
                        ->withHeaders(['X-Sync-Token' => $syncToken])
                        ->post($cloudSyncUrl . '/api/pull-sync', [
                            'since' => $lastPullAt,
                            'section' => $section,
                            'page' => $page,
                            'per_page' => $perPage,
                        ]);

                    if (!$response->successful()) {
                        if ($auto) {
                            try {
                                \Illuminate\Support\Facades\Cache::forget($cacheKey);
                            } catch (\Throwable $e) {
                            }
                        }
                        return response()->json([
                            'status' => 'error',
                            'changed' => false,
                            'message' => 'HTTP pull request failed: ' . Str::limit($response->body(), 300),
                            'counts' => $counts,
                        ], $auto ? 200 : $response->status());
                    }

                    $data = $response->json();
                    if (!is_array($data) || ($data['status'] ?? '') !== 'success') {
                        if ($auto) {
                            try {
                                \Illuminate\Support\Facades\Cache::forget($cacheKey);
                            } catch (\Throwable $e) {
                            }
                        }
                        return response()->json([
                            'status' => 'error',
                            'changed' => false,
                            'message' => is_array($data)
                                ? ($data['message'] ?? 'Pull sync failed on Live.')
                                : 'Invalid pull response.',
                            'counts' => $counts,
                        ], $auto ? 200 : 500);
                    }

                    $serverTime = $serverTime ?: ($data['server_time'] ?? now()->toDateTimeString());

                    // Backward compatibility with older Live servers that ignore `section`.
                    if (!array_key_exists('section', $data)) {
                        $chunkChanged = 0;
                        DB::transaction(function () use ($data, &$counts, &$chunkChanged) {
                            $chunkChanged = $this->applyPullChunk($data, $counts);
                        });
                        $totalChanged += $chunkChanged;
                        $imageRefs = $this->collectPullImageRefs($data);
                        if (!empty($imageRefs)) {
                            $downloadedImages = $this->downloadMissingPullImages($imageRefs, $cloudSyncUrl);
                            $counts['images'] += $downloadedImages;
                            $totalChanged += $downloadedImages;
                        }
                        $legacyDone = true;
                        break;
                    }

                    $chunkChanged = 0;
                    DB::transaction(function () use ($data, &$counts, &$chunkChanged) {
                        $chunkChanged = $this->applyPullChunk($data, $counts);
                    });
                    $totalChanged += $chunkChanged;
                    $imageRefs = $this->collectPullImageRefs($data);
                    if (!empty($imageRefs)) {
                        $downloadedImages = $this->downloadMissingPullImages($imageRefs, $cloudSyncUrl);
                        $counts['images'] += $downloadedImages;
                        $totalChanged += $downloadedImages;
                    }

                    if (empty($data['has_more']) || $perPage <= 0) {
                        break;
                    }
                    $page++;
                    if ($page > 500) {
                        throw new \RuntimeException('Pull pagination safety limit reached for section ' . $section);
                    }
                }

                if ($legacyDone) {
                    break;
                }
            }

            // Fetch any catalog images that are still missing locally (e.g. rows not re-sent by the incremental pull).
            $localImageRefs = $this->collectLocalCatalogImageRefs();
            if (!empty($localImageRefs)) {
                $extraImages = $this->downloadMissingPullImages($localImageRefs, $cloudSyncUrl);
                $counts['images'] += $extraImages;
                $totalChanged += $extraImages;
            }

            try {
                $watermark = $serverTime ?: now()->toDateTimeString();
                $this->setSyncSetting('sync_last_pull_at', $watermark);
                $this->setSyncSetting('sync_last_rbac_push_at', now()->toDateTimeString());
                $this->setSyncSetting('sync_last_pull_summary', json_encode([
                    'at' => now()->toDateTimeString(),
                    'counts' => $counts,
                ]));
            } catch (\Throwable $e) {
                Log::warning('Could not persist pull watermark: ' . $e->getMessage());
            }

            $parts = [];
            $labels = [
                'products' => 'products',
                'variants' => 'variants',
                'categories' => 'categories',
                'units' => 'units',
                'departments' => 'departments',
                'flavours' => 'flavours',
                'deals' => 'deals',
                'shop_stocks' => 'stock rows',
                'waiters' => 'waiters',
                'riders' => 'riders',
                'restaurant_tables' => 'tables',
                'order_deals' => 'order deals',
                'customers' => 'customers',
                'images' => 'images',
            ];
            foreach ($labels as $key => $label) {
                if (!empty($counts[$key])) {
                    $parts[] = $counts[$key] . ' ' . $label;
                }
            }
            $rbacTotal = $counts['permissions'] + $counts['roles'] + $counts['users'];
            if ($rbacTotal) {
                $parts[] = $rbacTotal . ' roles/permissions/users';
            }

            $changed = $totalChanged > 0;
            $message = empty($parts)
                ? 'Local database is already up to date with Live!'
                : ($auto ? 'Live data updated: ' : 'Pull from Live completed! Updated/Added: ') . implode(', ', $parts) . '.';

            return response()->json([
                'status' => 'success',
                'skipped' => false,
                'message' => $message,
                'changed' => $changed,
                'counts' => $counts,
            ]);
        } catch (\Throwable $e) {
            if ($auto) {
                try {
                    \Illuminate\Support\Facades\Cache::forget($cacheKey);
                } catch (\Throwable $cacheError) {
                }
            }
            return response()->json([
                'status' => 'error',
                'changed' => false,
                'message' => 'Connection to Live failed: ' . $e->getMessage(),
                'counts' => $counts,
            ], $auto ? 200 : 500);
        }
    }
}
