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

        // For every product that has active variants:
        // 1. Move any base (variant_id IS NULL) stock into the first active variant.
        // 2. Delete all base (variant_id IS NULL) rows from shop_stocks.
        // Products WITHOUT variants are untouched (their variant_id IS NULL stock remains their product stock).
        $variantGroups = DB::table('product_variants')
            ->where('is_active', true)
            ->orderByRaw('sort_order IS NULL ASC')
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'asc')
            ->get(['id', 'product_id'])
            ->groupBy('product_id');

        foreach ($variantGroups as $productId => $variants) {
            $firstVariant = $variants->first();
            if (! $firstVariant) {
                continue;
            }

            $baseRows = DB::table('shop_stocks')
                ->where('product_id', $productId)
                ->whereNull('variant_id')
                ->get();

            foreach ($baseRows as $base) {
                $baseQty = (float) $base->quantity;

                if (abs($baseQty) >= 0.0001) {
                    $target = DB::table('shop_stocks')
                        ->where('branch_id', $base->branch_id)
                        ->where('product_id', $productId)
                        ->where('variant_id', $firstVariant->id)
                        ->first();

                    if ($target) {
                        DB::table('shop_stocks')
                            ->where('id', $target->id)
                            ->update([
                                'quantity' => round(((float) $target->quantity) + $baseQty, 3),
                                'updated_at' => now(),
                            ]);
                    } else {
                        DB::table('shop_stocks')->insert([
                            'branch_id' => $base->branch_id,
                            'product_id' => $productId,
                            'variant_id' => $firstVariant->id,
                            'quantity' => round($baseQty, 3),
                            'expiry_date' => $base->expiry_date ?? null,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }

                // Remove base stock row so multi-variant products never have a base stock row.
                DB::table('shop_stocks')->where('id', $base->id)->delete();
            }
        }
    }

    public function down(): void
    {
        // Data cleanup migration - no rollback.
    }
};
