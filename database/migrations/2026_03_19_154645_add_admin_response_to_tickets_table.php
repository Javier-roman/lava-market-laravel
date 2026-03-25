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
    Schema::table('tickets', function (Blueprint $table) {
        // Añadimos el campo de respuesta justo después del mensaje original
        // Lo ponemos como 'nullable' porque al principio el ticket no tiene respuesta
        $table->text('admin_response')->nullable()->after('message');
    });
}
    /**
     * Reverse the migrations.
     *
     * @return void
     */
   public function down()
{
    Schema::table('tickets', function (Blueprint $table) {
        $table->dropColumn('admin_response');
    });
}
};
