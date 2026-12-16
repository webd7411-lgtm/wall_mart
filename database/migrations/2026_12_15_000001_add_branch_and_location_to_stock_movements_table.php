<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Shop stock movements need to be separated from legacy warehouse movements.
     * branch_id identifies the shop/branch and location_type distinguishes
     * 'shop' stock from old warehouse flows.
     */
    public function up(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            if (!Schema::hasColumn('stock_movements', 'branch_id')) {
                $table->unsignedBigInteger('branch_id')->nullable()->after('product_id')->index();
            }
            if (!Schema::hasColumn('stock_movements', 'location_type')) {
                $table->string('location_type', 20)->nullable()->after('branch_id')->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            if (Schema::hasColumn('stock_movements', 'location_type')) {
                $table->dropColumn('location_type');
            }
            if (Schema::hasColumn('stock_movements', 'branch_id')) {
                $table->dropColumn('branch_id');
            }
        });
    }
};
