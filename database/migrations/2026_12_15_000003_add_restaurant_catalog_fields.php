<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('product_departments')) {
            Schema::create('product_departments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
                $table->string('name', 120);
                $table->string('description', 255)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['branch_id', 'name'], 'product_departments_branch_name_unique');
            });
        }

        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'department_id')) {
                $table->foreignId('department_id')
                    ->nullable()
                    ->after('category_id')
                    ->constrained('product_departments')
                    ->nullOnDelete();
            }

            if (!Schema::hasColumn('products', 'product_type')) {
                $table->string('product_type', 30)
                    ->default('menu_direct')
                    ->after('department_id');
            }

            if (!Schema::hasColumn('products', 'unit_label')) {
                $table->string('unit_label', 50)
                    ->nullable()
                    ->after('unit_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'department_id')) {
                $table->dropConstrainedForeignId('department_id');
            }
            if (Schema::hasColumn('products', 'product_type')) {
                $table->dropColumn('product_type');
            }
            if (Schema::hasColumn('products', 'unit_label')) {
                $table->dropColumn('unit_label');
            }
        });

        Schema::dropIfExists('product_departments');
    }
};
