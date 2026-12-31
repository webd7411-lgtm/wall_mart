<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('product_departments')) {
            return;
        }

        Schema::table('product_departments', function (Blueprint $table) {
            if (! Schema::hasColumn('product_departments', 'printer_name')) {
                $table->string('printer_name', 150)->nullable()->after('description');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('product_departments')) {
            return;
        }

        Schema::table('product_departments', function (Blueprint $table) {
            if (Schema::hasColumn('product_departments', 'printer_name')) {
                $table->dropColumn('printer_name');
            }
        });
    }
};
