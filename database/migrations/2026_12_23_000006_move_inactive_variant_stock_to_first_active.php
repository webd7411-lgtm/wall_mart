<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('product_variants') || ! Schema::hasTable('shop_stocks')) {
            return;
        }

        // Move any stock stuck on inactive variants into the first active variant (or base stock if no active variants).
        $inactiveStockRows = DB::table('shop_stocks')
            ->join('product_variants', 'product_variants.id', '=', 'shop_stocks.variant_id')
            ->where('product_variants.is_active', false)
            ->where('shop_stocks.quantity', '!=', 0)
            ->select('shop_stocks.id', 'shop_stocks.branch_id', 'shop_stocks.product_id', 'shop_stocks.quantity', 'shop_stocks.expiry_date')
            ->get();

        foreach ($inactiveStockRows as $row) {
            $qty = (float) $row->quantity;
            if (abs($qty) < 0.0001) {
                continue;
            }

            $firstActiveVariantId = DB::table('product_variants')
                ->where('product_id', $row->product_id)
                ->where('is_active', true)
                ->orderByRaw('sort_order IS NULL ASC')
                ->orderBy('sort_order', 'asc')
                ->orderBy('id', 'asc')
                ->value('id');

            $targetQuery = DB::table('shop_stocks')
                ->where('branch_id', $row->branch_id)
                ->where('product_id', $row->product_id);

            if ($firstActiveVariantId) {
                $targetQuery->where('variant_id', $firstActiveVariantId);
            } else {
                $targetQuery->whereNull('variant_id');
            }

            $target = $targetQuery->first();

            if ($target) {
                DB::table('shop_stocks')
                    ->where('id', $target->id)
                    ->update([
                        'quantity' => round(((float) $target->quantity) + $qty, 3),
                        'updated_at' => now(),
                    ]);
            } else {
                DB::table('shop_stocks')->insert([
                    'branch_id' => $row->branch_id,
                    'product_id' => $row->product_id,
                    'variant_id' => $firstActiveVariantId ?: null,
                    'quantity' => round($qty, 3),
                    'expiry_date' => $row->expiry_date ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('shop_stocks')
                ->where('id', $row->id)
                ->update(['quantity' => 0, 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        // Data migration - no rollback.
    }
};
