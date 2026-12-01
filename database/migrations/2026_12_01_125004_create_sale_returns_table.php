<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sale_returns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained();
            $table->foreignId('shop_id')->constrained();
            $table->foreignId('user_id')->constrained(); // requested by
            $table->string('type'); // return / exchange
            $table->string('status')->default('pending'); // pending / approved / rejected
            $table->decimal('returned_value', 12, 2)->default(0);
            $table->decimal('new_items_value', 12, 2)->default(0);
            $table->decimal('balance', 12, 2)->default(0); // > 0 customer pays, < 0 shop refunds
            $table->text('reason');
            $table->foreignId('decided_by')->nullable()->constrained('users');
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
        });

        Schema::create('sale_return_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_return_id')->constrained()->cascadeOnDelete();
            $table->string('direction'); // in = returned by customer, out = given in exchange
            $table->foreignId('sale_item_id')->nullable()->constrained(); // set for "in" rows
            $table->foreignId('product_id')->constrained();
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 12, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_return_items');
        Schema::dropIfExists('sale_returns');
    }
};
