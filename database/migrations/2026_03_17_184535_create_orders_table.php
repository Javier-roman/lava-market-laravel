<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
{
    Schema::create('orders', function (Blueprint $table) {
        $table->id();
        // Relación con el usuario que compra
        $table->foreignId('user_id')->constrained()->onDelete('cascade');
        // Relación con el producto comprado (obsoleto — reemplazado por order_items)
        $table->foreignId('product_id')->nullable()->constrained()->onDelete('cascade');

        $table->decimal('price_paid', 10, 2)->nullable();
        $table->string('status')->default('completed');
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('orders');
    }
};
