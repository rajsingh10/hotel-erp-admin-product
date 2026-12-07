<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('transactions')) {
            Schema::create('transactions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('plan_id')->nullable();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('razorpay_order_id')->nullable();
                $table->string('razorpay_payment_id')->nullable();
                $table->decimal('amount', 12, 2)->default(0);
                $table->decimal('base_amount', 12, 2)->default(0);
                $table->decimal('tax_amount', 12, 2)->default(0);
                $table->decimal('unit_amount', 12, 2)->default(0);
                $table->decimal('discount_amount', 12, 2)->default(0);
                $table->unsignedInteger('cycles_charged')->default(1);
                $table->string('anchor_mode')->default('keep_anchor_charge_all');
                $table->string('currency', 10)->default('INR');
                $table->string('status', 50)->default('paid');
                $table->string('payment_method', 50)->nullable();
                $table->string('payment_type', 50)->default('renewal');
                $table->date('period_start')->nullable();
                $table->date('period_end')->nullable();
                $table->date('payment_date')->nullable();
                $table->text('description')->nullable();
                $table->timestamps();
            });
            return;
        }

        Schema::table('transactions', function (Blueprint $table) {
            if (!Schema::hasColumn('transactions', 'cycles_charged')) {
                $table->unsignedInteger('cycles_charged')->default(1)->after('amount');
            }
            if (!Schema::hasColumn('transactions', 'unit_amount')) {
                $table->decimal('unit_amount', 12, 2)->default(0)->after('cycles_charged');
            }
            if (!Schema::hasColumn('transactions', 'discount_amount')) {
                $table->decimal('discount_amount', 12, 2)->default(0)->after('unit_amount');
            }
            if (!Schema::hasColumn('transactions', 'anchor_mode')) {
                $table->string('anchor_mode')->default('keep_anchor_charge_all')->after('discount_amount');
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('transactions')) {
            Schema::table('transactions', function (Blueprint $table) {
                $cols = array_filter(
                    ['cycles_charged', 'unit_amount', 'discount_amount', 'anchor_mode'],
                    fn ($col) => Schema::hasColumn('transactions', $col)
                );
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
