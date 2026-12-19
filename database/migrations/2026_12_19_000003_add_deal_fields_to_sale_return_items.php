<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sale_return_items', function (Blueprint $table) {
            if (! Schema::hasColumn('sale_return_items', 'deal_id')) {
                $table->unsignedBigInteger('deal_id')->nullable()->after('product_id');
            }
            if (! Schema::hasColumn('sale_return_items', 'deal_items')) {
                $table->json('deal_items')->nullable()->after('deal_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('sale_return_items', function (Blueprint $table) {
            if (Schema::hasColumn('sale_return_items', 'deal_items')) {
                $table->dropColumn('deal_items');
            }
            if (Schema::hasColumn('sale_return_items', 'deal_id')) {
                $table->dropColumn('deal_id');
            }
        });
    }
};
