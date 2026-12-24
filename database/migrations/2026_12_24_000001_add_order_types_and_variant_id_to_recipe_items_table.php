<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('recipe_items')) {
            Schema::table('recipe_items', function (Blueprint $table) {
                if (! Schema::hasColumn('recipe_items', 'variant_id')) {
                    $table->unsignedBigInteger('variant_id')->nullable()->after('raw_material_id');
                    $table->index('variant_id', 'recipe_items_variant_id_idx');
                }
                if (! Schema::hasColumn('recipe_items', 'order_types')) {
                    $table->string('order_types', 40)->nullable()->default(null)->after('variant_id');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('recipe_items')) {
            Schema::table('recipe_items', function (Blueprint $table) {
                if (Schema::hasColumn('recipe_items', 'order_types')) {
                    $table->dropColumn('order_types');
                }
                if (Schema::hasColumn('recipe_items', 'variant_id')) {
                    $table->dropIndex('recipe_items_variant_id_idx');
                    $table->dropColumn('variant_id');
                }
            });
        }
    }
};
