<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            if (! Schema::hasColumn('sales', 'waiter_id')) {
                $table->unsignedBigInteger('waiter_id')->nullable()->after('rider_id');
            }
            if (! Schema::hasColumn('sales', 'waiter_name')) {
                $table->string('waiter_name', 120)->nullable()->after('waiter_id');
            }
            if (! Schema::hasColumn('sales', 'waiter_commission')) {
                $table->decimal('waiter_commission', 12, 2)->default(0)->after('waiter_name');
            }
            if (! Schema::hasColumn('sales', 'service_charge')) {
                $table->decimal('service_charge', 12, 2)->default(0)->after('waiter_commission');
            }
            if (! Schema::hasColumn('sales', 'is_complementary')) {
                $table->tinyInteger('is_complementary')->default(0)->after('service_charge');
            }
            if (! Schema::hasColumn('sales', 'order_deal_id')) {
                $table->unsignedBigInteger('order_deal_id')->nullable()->after('is_complementary');
            }
            if (! Schema::hasColumn('sales', 'deal_discount')) {
                $table->decimal('deal_discount', 12, 2)->default(0)->after('order_deal_id');
            }
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            if (! Schema::hasColumn('stock_movements', 'bill_no')) {
                $table->string('bill_no', 100)->nullable()->after('supplier_id');
            }
        });

        if (! Schema::hasTable('waiters')) {
            Schema::create('waiters', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('branch_id')->nullable()->index();
                $table->string('name', 120);
                $table->string('phone', 30)->nullable();
                $table->decimal('commission_rate', 6, 2)->default(0);
                $table->tinyInteger('is_active')->default(1);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('order_deals')) {
            Schema::create('order_deals', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('branch_id')->nullable()->index();
                $table->string('name', 150);
                $table->text('description')->nullable();
                $table->string('discount_type', 20)->default('percent');
                $table->decimal('discount_value', 12, 2)->default(0);
                $table->decimal('min_order_amount', 12, 2)->default(0);
                $table->tinyInteger('is_active')->default(1);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('shop_transfers')) {
            Schema::create('shop_transfers', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('branch_id')->index();
                $table->unsignedBigInteger('to_branch_id')->nullable()->index();
                $table->unsignedBigInteger('product_id')->index();
                $table->unsignedBigInteger('to_product_id')->nullable();
                $table->decimal('quantity', 12, 3)->default(0);
                $table->string('remarks', 255)->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('restaurant_shifts')) {
            Schema::create('restaurant_shifts', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('branch_id')->nullable()->index();
                $table->string('name', 120);
                $table->time('start_time')->nullable();
                $table->time('end_time')->nullable();
                $table->tinyInteger('is_active')->default(1);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('restaurant_clockings')) {
            Schema::create('restaurant_clockings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('branch_id')->nullable()->index();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('employee_name', 150);
                $table->unsignedBigInteger('shift_id')->nullable();
                $table->date('date');
                $table->dateTime('clock_in')->nullable();
                $table->dateTime('clock_out')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurant_clockings');
        Schema::dropIfExists('restaurant_shifts');
        Schema::dropIfExists('shop_transfers');
        Schema::dropIfExists('order_deals');
        Schema::dropIfExists('waiters');

        Schema::table('stock_movements', function (Blueprint $table) {
            if (Schema::hasColumn('stock_movements', 'bill_no')) {
                $table->dropColumn('bill_no');
            }
        });

        Schema::table('sales', function (Blueprint $table) {
            foreach (['deal_discount', 'order_deal_id', 'is_complementary', 'service_charge', 'waiter_commission', 'waiter_name', 'waiter_id'] as $col) {
                if (Schema::hasColumn('sales', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
