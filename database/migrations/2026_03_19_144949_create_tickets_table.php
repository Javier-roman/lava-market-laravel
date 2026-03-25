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
    Schema::create('tickets', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->constrained()->onDelete('cascade');
        $table->string('subject');
        $table->text('message')->nullable();   // Obsoleto — reemplazado por ticket_messages
        $table->enum('priority', ['low', 'medium', 'high', 'critical'])->default('low');
        $table->enum('status', ['open', 'in_progress', 'resolved', 'closed'])->default('open');
        $table->string('ticket_id')->nullable()->unique(); // Obsoleto — reemplazado por ticket_ref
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
        Schema::dropIfExists('tickets');
    }
};
