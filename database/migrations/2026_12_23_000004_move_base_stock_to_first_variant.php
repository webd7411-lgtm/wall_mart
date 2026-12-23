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

        // Find all products that have at least one active variant.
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
                if (abs($baseQty) < 0.0001) {
                    continue;
                }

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

                DB::table('shop_stocks')
                    ->where('id', $base->id)
                    ->update([
                        'quantity' => 0,
                        'updated_at' => now(),
                    ]);
            }
        }
    }

    public function down(): void
    {
        // Data migration - no automatic rollback.
    }
};
