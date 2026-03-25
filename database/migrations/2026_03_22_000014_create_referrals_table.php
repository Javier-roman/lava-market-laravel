<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('referrals', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('referrer_id');
            $table->unsignedBigInteger('referred_id')->unique();
            $table->unsignedBigInteger('entropy_pool_id')->nullable();
            $table->string('referral_code_used', 12)->nullable();
            $table->timestamp('registered_at')->nullable();
            $table->timestamps();

            $table->foreign('referrer_id')
                ->references('id')->on('users')
                ->onDelete('cascade');

            $table->foreign('referred_id')
                ->references('id')->on('users')
                ->onDelete('cascade');

            $table->foreign('entropy_pool_id')
                ->references('id')->on('entropy_pools')
                ->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referrals');
    }
};
