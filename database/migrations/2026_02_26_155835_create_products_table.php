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
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');             // Nombre: "Barber_App_v1"
            $table->string('slug')->unique();    // URL: barber-app-v1
            $table->text('description')->nullable();   // Obsoleto — reemplazado por body/canvas_title
            $table->string('category')->nullable();    // Obsoleto — reemplazado por category_id
            $table->decimal('price', 8, 2);     // Precio del Asset
            $table->string('docker_image');     // Imagen: "lava/barber:latest"
            $table->string('image_path')->nullable(); // Imagen visual/Logo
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
        Schema::dropIfExists('products');
    }
};
