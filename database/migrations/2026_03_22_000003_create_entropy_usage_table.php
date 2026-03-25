<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('entropy_usage', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('pool_id')->nullable();
            $table->string('target_table', 50);
            $table->unsignedBigInteger('target_id');
            $table->string('algorithm', 30)->default('HMAC-SHA256');
            $table->boolean('fallback_used')->default(false);
            $table->timestamp('used_at')->nullable();
            $table->timestamps();

            $table->foreign('pool_id')
                ->references('id')->on('entropy_pools')
                ->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('entropy_usage');
    }
};
