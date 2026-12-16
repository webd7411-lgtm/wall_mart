<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'supplier_id')) {
                $table->unsignedBigInteger('supplier_id')->nullable()->after('brand_id');
            }
        });

        Schema::table('shop_stocks', function (Blueprint $table) {
            if (! Schema::hasColumn('shop_stocks', 'expiry_date')) {
                $table->date('expiry_date')->nullable()->after('quantity');
            }
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            if (! Schema::hasColumn('stock_movements', 'supplier_id')) {
                $table->unsignedBigInteger('supplier_id')->nullable()->after('branch_id');
            }
            if (! Schema::hasColumn('stock_movements', 'expiry_date')) {
                $table->date('expiry_date')->nullable()->after('note');
            }
        });
    }

    public function down(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            if (Schema::hasColumn('stock_movements', 'expiry_date')) {
                $table->dropColumn('expiry_date');
            }
            if (Schema::hasColumn('stock_movements', 'supplier_id')) {
                $table->dropColumn('supplier_id');
            }
        });

        Schema::table('shop_stocks', function (Blueprint $table) {
            if (Schema::hasColumn('shop_stocks', 'expiry_date')) {
                $table->dropColumn('expiry_date');
            }
        });

        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'supplier_id')) {
                $table->dropColumn('supplier_id');
            }
        });
    }
};
