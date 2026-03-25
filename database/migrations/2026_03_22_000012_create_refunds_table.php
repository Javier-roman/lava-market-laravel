<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('refunds', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('payment_id');
            $table->unsignedBigInteger('order_item_id')->nullable();
            $table->string('gateway_refund_id', 255)->unique()->nullable();
            $table->decimal('amount', 10, 2);
            $table->text('reason')->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->timestamps();

            $table->foreign('payment_id')
                ->references('id')->on('payment_transactions')
                ->onDelete('cascade');

            $table->foreign('order_item_id')
                ->references('id')->on('order_items')
                ->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refunds');
    }
};
