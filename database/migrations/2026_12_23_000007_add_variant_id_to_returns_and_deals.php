<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('sale_return_items') && ! Schema::hasColumn('sale_return_items', 'variant_id')) {
            Schema::table('sale_return_items', function (Blueprint $table) {
                $table->unsignedBigInteger('variant_id')->nullable()->after('product_id');
                $table->index('variant_id', 'sale_return_items_variant_id_idx');
            });
        }

        if (Schema::hasTable('product_deal_items') && ! Schema::hasColumn('product_deal_items', 'variant_id')) {
            Schema::table('product_deal_items', function (Blueprint $table) {
                $table->unsignedBigInteger('variant_id')->nullable()->after('product_id');
                $table->index('variant_id', 'product_deal_items_variant_id_idx');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('sale_return_items') && Schema::hasColumn('sale_return_items', 'variant_id')) {
            Schema::table('sale_return_items', function (Blueprint $table) {
                $table->dropIndex('sale_return_items_variant_id_idx');
                $table->dropColumn('variant_id');
            });
        }

        if (Schema::hasTable('product_deal_items') && Schema::hasColumn('product_deal_items', 'variant_id')) {
            Schema::table('product_deal_items', function (Blueprint $table) {
                $table->dropIndex('product_deal_items_variant_id_idx');
                $table->dropColumn('variant_id');
            });
        }
    }
};
