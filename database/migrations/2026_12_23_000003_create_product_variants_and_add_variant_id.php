<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('product_variants')) {
            Schema::create('product_variants', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->string('name', 120);
                $table->decimal('sale_price', 15, 2)->default(0);
                $table->decimal('purchase_price', 15, 2)->default(0);
                $table->decimal('multiplier', 10, 4)->default(1);
                $table->string('sku', 100)->nullable();
                $table->integer('sort_order')->nullable()->default(null);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['product_id', 'is_active']);
            });
        }

        if (Schema::hasTable('shop_stocks') && ! Schema::hasColumn('shop_stocks', 'variant_id')) {
            Schema::table('shop_stocks', function (Blueprint $table) {
                $table->index('branch_id', 'shop_stocks_branch_id_idx');
                $table->index('product_id', 'shop_stocks_product_id_idx');
            });

            try {
                Schema::table('shop_stocks', function (Blueprint $table) {
                    $table->dropUnique('shop_stocks_branch_product_unique');
                });
            } catch (\Throwable $e) {
                // Ignore if already dropped.
            }

            Schema::table('shop_stocks', function (Blueprint $table) {
                $table->unsignedBigInteger('variant_id')->nullable()->after('product_id');
                $table->index(['branch_id', 'product_id', 'variant_id'], 'shop_stocks_branch_prod_var_idx');
            });
        }

        if (Schema::hasTable('stock_movements') && ! Schema::hasColumn('stock_movements', 'variant_id')) {
            Schema::table('stock_movements', function (Blueprint $table) {
                $table->unsignedBigInteger('variant_id')->nullable()->after('product_id');
                $table->index('variant_id', 'stock_movements_variant_id_idx');
            });
        }

        if (Schema::hasTable('sale_items') && ! Schema::hasColumn('sale_items', 'variant_id')) {
            Schema::table('sale_items', function (Blueprint $table) {
                $table->unsignedBigInteger('variant_id')->nullable()->after('product_id');
                $table->index('variant_id', 'sale_items_variant_id_idx');
            });
        }

        if (Schema::hasTable('shop_transfers') && ! Schema::hasColumn('shop_transfers', 'variant_id')) {
            Schema::table('shop_transfers', function (Blueprint $table) {
                $table->unsignedBigInteger('variant_id')->nullable()->after('product_id');
                $table->index('variant_id', 'shop_transfers_variant_id_idx');
            });
        }

        // Backfill existing JSON variants from products.color into product_variants.
        $products = DB::table('products')
            ->whereNotNull('color')
            ->where('color', '!=', '')
            ->get(['id', 'color', 'purchase_price_per_piece']);

        foreach ($products as $p) {
            $parsed = json_decode($p->color, true);
            if (is_string($parsed)) {
                $parsed = json_decode($parsed, true);
            }
            if (! is_array($parsed) || empty($parsed)) {
                continue;
            }
            $existingCount = DB::table('product_variants')->where('product_id', $p->id)->count();
            if ($existingCount > 0) {
                continue;
            }
            $sort = 1;
            foreach ($parsed as $v) {
                if (! is_array($v)) {
                    continue;
                }
                $size = trim((string) ($v['size'] ?? ''));
                $color = trim((string) ($v['color'] ?? ''));
                $name = trim((string) ($v['name'] ?? ''));
                if ($name === '') {
                    $parts = [];
                    if ($size !== '' && $size !== '-') {
                        $parts[] = $size;
                    }
                    if ($color !== '' && $color !== '-') {
                        $parts[] = $color;
                    }
                    $name = implode(' - ', $parts);
                }
                if ($name === '') {
                    continue;
                }

                DB::table('product_variants')->insert([
                    'product_id' => $p->id,
                    'name' => mb_substr($name, 0, 120),
                    'sale_price' => round((float) ($v['sale_price'] ?? 0), 2),
                    'purchase_price' => round((float) ($v['purchase_price'] ?? $p->purchase_price_per_piece ?? 0), 2),
                    'multiplier' => (float) ($v['multiplier'] ?? 1) > 0 ? round((float) ($v['multiplier'] ?? 1), 4) : 1,
                    'sku' => isset($v['sku']) && trim((string) $v['sku']) !== '' ? mb_substr(trim((string) $v['sku']), 0, 100) : null,
                    'sort_order' => $sort++,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('shop_transfers') && Schema::hasColumn('shop_transfers', 'variant_id')) {
            Schema::table('shop_transfers', function (Blueprint $table) {
                $table->dropIndex('shop_transfers_variant_id_idx');
                $table->dropColumn('variant_id');
            });
        }

        if (Schema::hasTable('sale_items') && Schema::hasColumn('sale_items', 'variant_id')) {
            Schema::table('sale_items', function (Blueprint $table) {
                $table->dropIndex('sale_items_variant_id_idx');
                $table->dropColumn('variant_id');
            });
        }

        if (Schema::hasTable('stock_movements') && Schema::hasColumn('stock_movements', 'variant_id')) {
            Schema::table('stock_movements', function (Blueprint $table) {
                $table->dropIndex('stock_movements_variant_id_idx');
                $table->dropColumn('variant_id');
            });
        }

        if (Schema::hasTable('shop_stocks') && Schema::hasColumn('shop_stocks', 'variant_id')) {
            Schema::table('shop_stocks', function (Blueprint $table) {
                $table->dropIndex('shop_stocks_branch_prod_var_idx');
                $table->dropColumn('variant_id');
            });
        }

        Schema::dropIfExists('product_variants');
    }
};
