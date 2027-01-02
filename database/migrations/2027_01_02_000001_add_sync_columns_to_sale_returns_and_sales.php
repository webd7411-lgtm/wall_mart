<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sale_returns', function (Blueprint $table) {
            if (!Schema::hasColumn('sale_returns', 'uuid')) {
                $table->uuid('uuid')->nullable()->unique()->after('id');
            }
            if (!Schema::hasColumn('sale_returns', 'is_synced')) {
                $table->tinyInteger('is_synced')->default(0)->after('uuid');
            }
            if (!Schema::hasColumn('sale_returns', 'sync_hash')) {
                $table->string('sync_hash', 64)->nullable()->after('is_synced');
            }
        });

        Schema::table('sales', function (Blueprint $table) {
            if (!Schema::hasColumn('sales', 'sync_hash')) {
                $table->string('sync_hash', 64)->nullable()->after('is_synced');
            }
        });
    }

    public function down(): void
    {
        Schema::table('sale_returns', function (Blueprint $table) {
            foreach (['sync_hash', 'is_synced', 'uuid'] as $column) {
                if (Schema::hasColumn('sale_returns', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('sales', function (Blueprint $table) {
            if (Schema::hasColumn('sales', 'sync_hash')) {
                $table->dropColumn('sync_hash');
            }
        });
    }
};
