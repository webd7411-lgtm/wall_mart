<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('shop_stocks')) {
            Schema::create('shop_stocks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->decimal('quantity', 14, 3)->default(0);
                $table->timestamps();

                $table->unique(['branch_id', 'product_id'], 'shop_stocks_branch_product_unique');
            });
        }

        // One-time backfill: give every restaurant-branch product its own shop stock row.
        // Existing warehouse stock is copied only when it is positive; the old warehouse
        // values are left untouched until the mart modules are removed later.
        $restaurantBranchId = (int) config('restaurant.branch_id', 2);
        $productIds = DB::table('products')
            ->where('branch_id', $restaurantBranchId)
            ->whereNull('deleted_at')
            ->pluck('id');

        foreach ($productIds as $productId) {
            $existing = DB::table('shop_stocks')
                ->where('branch_id', $restaurantBranchId)
                ->where('product_id', $productId)
                ->first();

            if ($existing) {
                continue;
            }

            $warehouseStock = (float) DB::table('warehouse_stocks')
                ->where('product_id', $productId)
                ->sum('total_pieces');
            $openingStock = max(0, round($warehouseStock, 3));

            DB::table('shop_stocks')->insert([
                'branch_id' => $restaurantBranchId,
                'product_id' => $productId,
                'quantity' => $openingStock,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($openingStock > 0) {
                DB::table('stock_movements')->insert([
                    'product_id' => $productId,
                    'branch_id' => $restaurantBranchId,
                    'location_type' => 'shop',
                    'type' => 'in',
                    'qty' => $openingStock,
                    'ref_type' => 'SHOP_OPENING',
                    'ref_id' => null,
                    'note' => 'Opening shop stock migrated from legacy warehouse stock',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_stocks');
    }
};
