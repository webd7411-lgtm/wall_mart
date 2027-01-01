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
use App\Models\ShopStock;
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

        // 1. Fetch new/updated customers (ensure every customer has a UUID first)
        $lastCustomersPush = $this->getSyncSetting('sync_last_customers_push_at') ?: '1970-01-01 00:00:00';
        $unsyncedCustomers = Customer::withoutGlobalScopes()
            ->where(function ($q) use ($lastCustomersPush) {
                $q->where('is_synced', 0)
                  ->orWhere('updated_at', '>', $lastCustomersPush);
            })
            ->get();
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

        // 2. Fetch new/updated sales with items (ensure every sale has a UUID first)
        $lastSalesPush = $this->getSyncSetting('sync_last_sales_push_at') ?: '1970-01-01 00:00:00';
        $unsyncedSales = Sale::withoutGlobalScopes()
            ->where(function ($q) use ($lastSalesPush) {
                $q->where('is_synced', 0)
                  ->orWhere('updated_at', '>', $lastSalesPush);
            })
            ->get();
        $sales = $unsyncedSales->map(function ($s) {
            return $this->formatSaleForSync($s);
        })->values()->toArray();

        // 3. Collect incremental Roles, Permissions & Users updated since last push
        $lastRbacPush = $this->getSyncSetting('sync_last_rbac_push_at');
        $rbac = $this->collectRbacPayload($lastRbacPush);

        // 4. Collect full catalog + restaurant operations (latest timestamp wins on Live)
        $catalog = $this->collectCatalogPayload(null);
        $catalogHasData = false;
        foreach ($catalog as $rows) {
            if (!empty($rows)) {
                $catalogHasData = true;
                break;
            }
        }

        if (
            empty($customers) &&
            empty($sales) &&
            empty($rbac['permissions']) &&
            empty($rbac['roles']) &&
            empty($rbac['users']) &&
            !$catalogHasData
        ) {
            return response()->json([
                'status' => 'success',
                'message' => 'Your local database is already fully synchronized with the cloud!'
            ]);
        }

        try {
            $payload = array_merge([
                'customers' => $customers,
                'sales' => $sales,
                'permissions' => $rbac['permissions'],
                'roles' => $rbac['roles'],
                'users' => $rbac['users'],
            ], $catalog);

            $response = Http::timeout(120)
                ->withoutVerifying()
                ->withHeaders(['X-Sync-Token' => $syncToken])
                ->post($cloudSyncUrl . '/api/receive-sync', $payload);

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
                    $this->setSyncSetting('sync_last_customers_push_at', $pushStartedAt);
                    $this->setSyncSetting('sync_last_sales_push_at', $pushStartedAt);

                    $summaryParts = [];
                    if (count($sales)) $summaryParts[] = count($sales) . ' sales';
                    if (count($customers)) $summaryParts[] = count($customers) . ' customers';
                    $rbacTotal = count($rbac['permissions']) + count($rbac['roles']) + count($rbac['users']);
                    if ($rbacTotal) $summaryParts[] = $rbacTotal . ' role/permission/user updates';
                    $resCounts = $resData['counts'] ?? [];
                    $catalogLabels = [
                        'categories' => 'categories',
                        'units' => 'units',
                        'departments' => 'departments',
                        'products' => 'products',
                        'variants' => 'variants',
                        'flavours' => 'flavours',
                        'deals' => 'deals',
                        'shop_stocks' => 'stock rows',
                        'waiters' => 'waiters',
                        'riders' => 'riders',
                        'restaurant_tables' => 'tables',
                        'order_deals' => 'order deals',
                    ];
                    foreach ($catalogLabels as $key => $label) {
                        if (!empty($resCounts[$key])) {
                            $summaryParts[] = (int) $resCounts[$key] . ' ' . $label;
                        }
                    }
                    if (empty($summaryParts)) {
                        $summaryParts[] = 'all local data is already up to date';
                    }

                    return response()->json([
                        'status' => 'success',
                        'message' => 'Push to Live completed successfully! Synced: ' . implode(', ', $summaryParts) . '.',
                        'counts' => $resCounts,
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
     * Build a portable sale payload with product codes, variant names, waiter/rider names
     * and customer UUID references so both directions map IDs safely.
     */
    private function formatSaleForSync(Sale $s): array
    {
        if (empty($s->uuid)) {
            $s->uuid = (string) Str::uuid();
            DB::table('sales')->where('id', $s->id)->update(['uuid' => $s->uuid]);
        }

        $sData = $s->toArray();
        $sData['uuid'] = $s->uuid;
        $sData['created_at'] = optional($s->created_at)->toDateTimeString();
        $sData['updated_at'] = optional($s->updated_at)->toDateTimeString();

        $cust = $s->customer_id ? Customer::withoutGlobalScopes()->find($s->customer_id) : null;
        if ($cust && empty($cust->uuid)) {
            $cust->uuid = (string) Str::uuid();
            DB::table('customers')->where('id', $cust->id)->update(['uuid' => $cust->uuid]);
        }
        $sData['customer_uuid'] = $cust ? $cust->uuid : null;
        $sData['customer_code'] = $cust ? $cust->customer_id : null;

        $sData['items'] = SaleItem::where('sale_id', $s->id)->get()->map(function ($item) {
            $iData = $item->toArray();
            $prod = Product::withoutGlobalScopes()->withTrashed()->find($item->product_id);
            $iData['product_code'] = $prod ? $prod->item_code : null;
            $iData['product_name_ref'] = $prod ? $prod->item_name : ($item->product_name ?? null);
            $variant = $item->variant_id ? ProductVariant::find($item->variant_id) : null;
            $iData['variant_name'] = $variant?->name;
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

    /**
     * Apply incoming sales payload (used for both Local -> Live push and Live -> Local pull).
     */
    private function applySalesPayload(array $sales, bool $stockSynced = false): int
    {
        // STRICTLY UUID matching — NEVER overwrite a different bill by invoice_no!
        $changed = 0;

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
            } elseif (!empty($customerUuid) || !empty($customerCode)) {
                $sData['customer_id'] = null;
            }
            unset($sData['customer_uuid'], $sData['customer_code']);

            // Map waiter / rider by name to this server's IDs (never keep a foreign ID)
            $waiterName = trim((string) ($sData['waiter_name'] ?? ''));
            if ($waiterName !== '') {
                $mappedWaiter = Waiter::where('name', $waiterName)->first();
                $sData['waiter_id'] = $mappedWaiter ? $mappedWaiter->id : null;
            }

            $riderName = trim((string) ($sData['rider_name'] ?? ''));
            $riderPhone = trim((string) ($sData['rider_phone'] ?? ''));
            if ($riderPhone !== '' || $riderName !== '') {
                $mappedRider = null;
                if ($riderPhone !== '') {
                    $mappedRider = Rider::withoutGlobalScopes()->where('phone', $riderPhone)->first();
                }
                if (!$mappedRider && $riderName !== '') {
                    $mappedRider = Rider::withoutGlobalScopes()->where('name', $riderName)->first();
                }
                $sData['rider_id'] = $mappedRider ? $mappedRider->id : null;
            }

            // Map restaurant order deal by name (never keep a foreign ID)
            if (array_key_exists('order_deal_name', $sData)) {
                $orderDealName = trim((string) ($sData['order_deal_name'] ?? ''));
                unset($sData['order_deal_name']);
                if (Schema::hasTable('order_deals')) {
                    if ($orderDealName !== '') {
                        $mappedDeal = OrderDeal::withoutGlobalScopes()->where('name', $orderDealName)->first();
                        $sData['order_deal_id'] = $mappedDeal ? $mappedDeal->id : null;
                    } else {
                        $sData['order_deal_id'] = null;
                    }
                }
            }

            $sale = null;
            if ($uuid !== '') {
                $sale = Sale::withoutGlobalScopes()->where('uuid', $uuid)->first();
            }

            if (!$sale) {
                // If invoice_no already exists for a DIFFERENT sale, rename incoming invoice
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

                // Preserve exact source sale date & time
                if (!empty($incomingCreatedAt)) {
                    $sale->timestamps = false;
                    $sale->created_at = Carbon::parse($incomingCreatedAt);
                    $sale->updated_at = !empty($incomingUpdatedAt) ? Carbon::parse($incomingUpdatedAt) : Carbon::parse($incomingCreatedAt);
                }
                $sale->save();
                $sale->timestamps = true;

                // Create sale items with remapped product/variant IDs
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
                        $variantName = trim((string) ($iData['variant_name'] ?? ''));
                        if ($variantName !== '') {
                            $variant = $this->resolveVariantByName($cloudProduct->id, $variantName);
                            $iData['variant_id'] = $variant ? $variant->id : null;
                        } elseif (!empty($iData['variant_id'])) {
                            $iData['variant_id'] = null;
                        }
                    } else {
                        $iData['product_id'] = null;
                        $iData['variant_id'] = null;
                    }
                    unset($iData['product_code'], $iData['product_name_ref'], $iData['variant_name']);

                    $safeItemData = $this->filterColumns('sale_items', $iData, ['id', 'sale_id']);
                    $saleItem = new SaleItem($safeItemData);
                    $saleItem->sale_id = $sale->id;
                    $saleItem->save();
                }

                // Post ledger/voucher only for newly created posted sales.
                if ($sale->sale_status === 'posted') {
                    $this->postSyncedSaleSideEffects($sale, $stockSynced);
                }
                $changed++;
            } elseif ($this->isIncomingNewer($incomingUpdatedAt, $sale->updated_at, false)) {
                // Same UUID — never touch invoice_no/created_at, never double-post stock/ledger
                $previousStatus = (string) $sale->sale_status;
                unset($sData['invoice_no']);
                $safeSaleData = $this->filterColumns('sales', $sData, ['id', 'invoice_no', 'created_at', 'updated_at']);
                $sale->fill($safeSaleData);
                $sale->is_synced = 1;
                $sale->save();
                // First time a synced sale becomes posted on this side: post ledger/voucher once
                if (
                    $sale->sale_status === 'posted' &&
                    $previousStatus !== 'posted' &&
                    $previousStatus !== 'returned' &&
                    $previousStatus !== 'cancelled'
                ) {
                    $this->postSyncedSaleSideEffects($sale, $stockSynced);
                }
                $changed++;
            }
        }

        return $changed;
    }

    /**
     * Post accounting side effects for a posted sale that has just been created/transitioned here.
     * Stock impact is skipped when shop_stocks travelled in the same sync payload, because
     * those absolute stock rows already reflect the sale and re-deducting would double-count.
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
                $sale->total_net,
                $sale->invoice_no,
                $date
            );
        }
        $transactionService->createReceiptFromSale($sale);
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

            // 2. Apply catalog + restaurant operations BEFORE sales so products/variants/waiters/riders exist for mapping
            $catalogCounts = $this->applyCatalogPayload($payload);

            // 3. Process customers (UUID-first, zero duplicates)
            $customersCount = 0;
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
                    $customersCount++;
                } elseif ($this->isIncomingNewer($incomingUpdatedAt, $customer->updated_at, false)) {
                    $customer->fill($safeCustomerData);
                    if (!empty($uuid) && empty($customer->uuid)) {
                        $customer->uuid = $uuid;
                    }
                    $customer->is_synced = 1;
                    $customer->save();
                    $customersCount++;
                }
            }

            // 4. Process sales (STRICTLY UUID matching — NEVER overwrite a different bill by invoice_no!)
            $stockSynced = array_key_exists('shop_stocks', $payload);
            $salesCount = $this->applySalesPayload($sales, $stockSynced);

            DB::commit();
            $counts = $catalogCounts;
            $counts['customers'] = $customersCount;
            $counts['sales'] = $salesCount;
            return response()->json([
                'status' => 'success',
                'message' => 'Sync payload processed successfully.',
                'counts' => $counts,
            ]);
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

            // 2. Catalog + restaurant operations (incremental by updated_at)
            $catalog = $this->collectCatalogPayload($sinceCarbon);

            // 3. Customers (ensure UUID exists on Live before sending)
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

            // 4. Sales with items (incremental by updated_at)
            $saleQuery = Sale::withoutGlobalScopes();
            if ($sinceCarbon) $saleQuery->where('updated_at', '>', $sinceCarbon);
            $sales = $saleQuery->get()->map(function ($s) {
                return $this->formatSaleForSync($s);
            })->values()->toArray();

            return response()->json(array_merge([
                'status' => 'success',
                'server_time' => $serverTime,
                'permissions' => $rbac['permissions'],
                'roles' => $rbac['roles'],
                'users' => $rbac['users'],
                'customers' => $customers,
                'sales' => $sales,
            ], $catalog));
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
            $response = Http::timeout(180)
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
                'variants' => 0,
                'flavours' => 0,
                'deals' => 0,
                'shop_stocks' => 0,
                'waiters' => 0,
                'riders' => 0,
                'restaurant_tables' => 0,
                'order_deals' => 0,
                'customers' => 0,
                'sales' => 0,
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

                // 2. Catalog + restaurant operations (categories, units, departments,
                //    products, variants, flavours, deals, stock, waiters, riders, tables)
                $catalogCounts = $this->applyCatalogPayload($data);
                foreach ($catalogCounts as $key => $value) {
                    if (array_key_exists($key, $counts)) {
                        $counts[$key] = $value;
                    }
                }

                // 3. Customers (match by UUID first, fallback customer_id when local has no UUID — mark is_synced = 1!)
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

                // 4. Sales from Live (UUID-matched; new Live-origin sales are created locally)
                if (!empty($data['sales'])) {
                    $counts['sales'] = $this->applySalesPayload($data['sales'], array_key_exists('shop_stocks', $data));
                }

                DB::commit();

                // Save cloud server time as watermark for next incremental pull
                $newWatermark = $data['server_time'] ?? now()->toDateTimeString();
                $this->setSyncSetting('sync_last_pull_at', $newWatermark);
                // Also advance RBAC push watermark so pulled RBAC doesn't immediately re-push
                // (customers/sales keep their push watermark so local pre-pull edits are never skipped)
                $this->setSyncSetting('sync_last_rbac_push_at', now()->toDateTimeString());

                $parts = [];
                $catalogLabels = [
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
                    'sales' => 'sales',
                ];
                foreach ($catalogLabels as $key => $label) {
                    if (!empty($counts[$key])) $parts[] = "{$counts[$key]} {$label}";
                }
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
