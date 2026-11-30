<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // EMI policy, owner-only.
        Schema::create('emi_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedTinyInteger('months');
            $table->decimal('interest_rate', 5, 2)->default(0); // flat % on the financed amount
            $table->decimal('min_down_payment_percent', 5, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->foreignId('emi_plan_id')->nullable()->after('payment_type')->constrained();
            $table->decimal('interest', 12, 2)->default(0)->after('discount');
            $table->decimal('upfront_amount', 12, 2)->default(0)->after('total'); // cash paid at sale time / EMI down payment
        });

        Schema::create('emi_installments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('number');
            $table->date('due_date');
            $table->decimal('amount', 12, 2);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->string('status')->default('unpaid'); // unpaid / partial / paid
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        // Every taka received: sale payments, EMI down payments, instalments, due collections.
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shop_id')->constrained();
            $table->foreignId('user_id')->constrained(); // collected by
            $table->decimal('amount', 12, 2);
            $table->string('type'); // sale / down_payment / installment / due
            $table->string('method')->default('cash'); // cash / bkash / nagad / card / bank
            $table->string('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('emi_installments');
        Schema::table('sales', function (Blueprint $table) {
            $table->dropConstrainedForeignId('emi_plan_id');
            $table->dropColumn(['interest', 'upfront_amount']);
        });
        Schema::dropIfExists('emi_plans');
    }
};
