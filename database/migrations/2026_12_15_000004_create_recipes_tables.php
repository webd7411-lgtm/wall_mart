<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('product_recipes')) {
            Schema::create('product_recipes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->text('notes')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['branch_id', 'product_id'], 'product_recipes_branch_product_unique');
            });
        }

        if (!Schema::hasTable('recipe_items')) {
            Schema::create('recipe_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_recipe_id')->constrained('product_recipes')->cascadeOnDelete();
                $table->foreignId('raw_material_id')->constrained('products')->cascadeOnDelete();
                $table->decimal('quantity', 14, 3);
                $table->timestamps();

                $table->unique(['product_recipe_id', 'raw_material_id'], 'recipe_items_recipe_raw_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('recipe_items');
        Schema::dropIfExists('product_recipes');
    }
};
