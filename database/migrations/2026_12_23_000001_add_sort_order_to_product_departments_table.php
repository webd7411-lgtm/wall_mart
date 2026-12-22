<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('product_departments') && ! Schema::hasColumn('product_departments', 'sort_order')) {
            Schema::table('product_departments', function (Blueprint $table) {
                $table->integer('sort_order')->default(0)->after('image');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('product_departments') && Schema::hasColumn('product_departments', 'sort_order')) {
            Schema::table('product_departments', function (Blueprint $table) {
                $table->dropColumn('sort_order');
            });
        }
    }
};
