<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('product_deals')) {
            Schema::create('product_deals', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('branch_id')->nullable()->index();
                $table->string('name', 150);
                $table->text('description')->nullable();
                $table->decimal('deal_price', 12, 2)->default(0);
                $table->date('start_date')->nullable();
                $table->date('end_date')->nullable();
                $table->tinyInteger('is_active')->default(1);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('product_deal_items')) {
            Schema::create('product_deal_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_deal_id')->constrained('product_deals')->onDelete('cascade');
                $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
                $table->decimal('quantity', 10, 2)->default(1);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('product_deal_items');
        Schema::dropIfExists('product_deals');
    }
};
