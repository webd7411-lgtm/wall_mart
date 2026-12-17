<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('branches')) {
            return;
        }

        if (Schema::hasColumn('branches', 'type')) {
            $martIds = DB::table('branches')
                ->whereRaw("LOWER(TRIM(COALESCE(type, ''))) = 'mart'")
                ->pluck('id')
                ->all();

            if (! empty($martIds)) {
                $restaurantBranchId = (int) (DB::table('branches')
                    ->whereNotIn('id', $martIds)
                    ->orderBy('id')
                    ->value('id') ?? config('restaurant.branch_id', 2));

                if (Schema::hasTable('users') && Schema::hasColumn('users', 'branch_id')) {
                    DB::table('users')
                        ->whereIn('branch_id', $martIds)
                        ->update(['branch_id' => $restaurantBranchId, 'updated_at' => now()]);
                }

                foreach (['settings', 'system_settings', 'warehouses'] as $tbl) {
                    if (Schema::hasTable($tbl) && Schema::hasColumn($tbl, 'branch_id')) {
                        DB::table($tbl)->whereIn('branch_id', $martIds)->delete();
                    }
                }

                DB::table('branches')->whereIn('id', $martIds)->delete();
            }

            Schema::table('branches', function (Blueprint $table) {
                $table->dropColumn('type');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('branches') && ! Schema::hasColumn('branches', 'type')) {
            Schema::table('branches', function (Blueprint $table) {
                $table->string('type', 50)->default('restaurant')->after('name');
            });
        }
    }
};
