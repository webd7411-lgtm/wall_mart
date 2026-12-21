<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('product_departments') && ! Schema::hasColumn('product_departments', 'image')) {
            Schema::table('product_departments', function (Blueprint $table) {
                $table->string('image')->nullable()->after('description');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('product_departments') && Schema::hasColumn('product_departments', 'image')) {
            Schema::table('product_departments', function (Blueprint $table) {
                $table->dropColumn('image');
            });
        }
    }
};
