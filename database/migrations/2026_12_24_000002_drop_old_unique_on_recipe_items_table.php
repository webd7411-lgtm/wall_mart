<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('recipe_items')) {
            return;
        }

        // Ensure standalone indexes exist before dropping the unique index used by foreign keys.
        try {
            Schema::table('recipe_items', function (Blueprint $table) {
                $table->index('product_recipe_id', 'recipe_items_recipe_id_idx');
            });
        } catch (\Throwable $e) {
            // Already exists
        }

        try {
            Schema::table('recipe_items', function (Blueprint $table) {
                $table->index('raw_material_id', 'recipe_items_raw_mat_id_idx');
            });
        } catch (\Throwable $e) {
            // Already exists
        }

        try {
            Schema::table('recipe_items', function (Blueprint $table) {
                $table->dropUnique('recipe_items_recipe_raw_unique');
            });
        } catch (\Throwable $e) {
            // Already dropped
        }

        try {
            Schema::table('recipe_items', function (Blueprint $table) {
                $table->index(['product_recipe_id', 'raw_material_id', 'variant_id'], 'recipe_items_recipe_raw_var_idx');
            });
        } catch (\Throwable $e) {
            // Already exists
        }
    }

    public function down(): void
    {
        // Keep flexible index so multi-variant recipes are never broken on rollback.
    }
};
