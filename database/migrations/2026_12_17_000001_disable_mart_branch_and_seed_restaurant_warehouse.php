<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $restaurantBranchId = (int) config('restaurant.branch_id', 2);

        if (Schema::hasTable('branches')) {
            $martIds = DB::table('branches')
                ->whereRaw("LOWER(TRIM(COALESCE(type, ''))) = 'mart'")
                ->pluck('id')
                ->all();

            if (! empty($martIds)) {
                DB::table('branches')
                    ->whereIn('id', $martIds)
                    ->update(['status' => 0, 'updated_at' => now()]);

                if (Schema::hasTable('users') && Schema::hasColumn('users', 'branch_id')) {
                    DB::table('users')
                        ->whereIn('branch_id', $martIds)
                        ->update(['branch_id' => $restaurantBranchId, 'updated_at' => now()]);
                }
            }
        }

        if (Schema::hasTable('warehouses')) {
            $exists = DB::table('warehouses')
                ->where('branch_id', $restaurantBranchId)
                ->whereNull('deleted_at')
                ->exists();

            if (! $exists) {
                DB::table('warehouses')->insert([
                    'branch_id'      => $restaurantBranchId,
                    'warehouse_name' => 'Main Shop Store',
                    'creater_id'     => 1,
                    'location'       => 'Restaurant Shop',
                    'remarks'        => 'Default restaurant shop store for purchases',
                    'created_at'     => now(),
                    'updated_at'     => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('branches')) {
            DB::table('branches')
                ->whereRaw("LOWER(TRIM(COALESCE(type, ''))) = 'mart'")
                ->update(['status' => 1, 'updated_at' => now()]);
        }
    }
};
