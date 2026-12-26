<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pay_ins')) {
            Schema::create('pay_ins', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('branch_id')->nullable()->index();
                $table->string('receipt_no', 50)->index();
                $table->date('receipt_date')->index();
                $table->string('category', 100);
                $table->string('received_from', 150);
                $table->unsignedBigInteger('customer_id')->nullable()->index();
                $table->unsignedBigInteger('account_id')->nullable()->index();
                $table->string('payment_method', 50)->default('Cash');
                $table->decimal('amount', 15, 2);
                $table->text('description')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pay_ins');
    }
};
