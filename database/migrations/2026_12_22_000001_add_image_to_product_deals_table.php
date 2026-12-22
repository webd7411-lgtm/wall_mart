<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('product_deals') && ! Schema::hasColumn('product_deals', 'image')) {
            Schema::table('product_deals', function (Blueprint $table) {
                $table->string('image')->nullable()->after('name');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('product_deals') && Schema::hasColumn('product_deals', 'image')) {
            Schema::table('product_deals', function (Blueprint $table) {
                $table->dropColumn('image');
            });
        }
    }
};
