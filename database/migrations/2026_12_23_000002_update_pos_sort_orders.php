<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('product_departments') && Schema::hasColumn('product_departments', 'sort_order')) {
            Schema::table('product_departments', function (Blueprint $table) {
                $table->integer('sort_order')->nullable()->default(null)->change();
            });

            DB::table('product_departments')->where('sort_order', 0)->update(['sort_order' => null]);
        }

        if (Schema::hasTable('categories') && ! Schema::hasColumn('categories', 'sort_order')) {
            Schema::table('categories', function (Blueprint $table) {
                $table->integer('sort_order')->nullable()->default(null)->after('name');
            });
        }

        if (Schema::hasTable('products') && ! Schema::hasColumn('products', 'sort_order')) {
            Schema::table('products', function (Blueprint $table) {
                $table->integer('sort_order')->nullable()->default(null)->after('department_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('product_departments') && Schema::hasColumn('product_departments', 'sort_order')) {
            DB::table('product_departments')->whereNull('sort_order')->update(['sort_order' => 0]);

            Schema::table('product_departments', function (Blueprint $table) {
                $table->integer('sort_order')->default(0)->change();
            });
        }

        if (Schema::hasTable('categories') && Schema::hasColumn('categories', 'sort_order')) {
            Schema::table('categories', function (Blueprint $table) {
                $table->dropColumn('sort_order');
            });
        }

        if (Schema::hasTable('products') && Schema::hasColumn('products', 'sort_order')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('sort_order');
            });
        }
    }
};
