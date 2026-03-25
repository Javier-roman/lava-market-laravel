<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('entropy_pools', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('source_id')->nullable();
            $table->string('sha256_checksum', 64)->unique();
            $table->unsignedInteger('frame_count')->default(0);
            $table->unsignedInteger('byte_count')->default(0);
            $table->float('shannon_entropy')->nullable();
            $table->float('variance_score')->nullable();
            $table->json('quality_gates')->nullable();
            $table->boolean('is_consumed')->default(false);
            $table->timestamp('collected_at')->nullable();
            $table->timestamp('ingested_at')->nullable();
            $table->timestamp('consumed_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->foreign('source_id')
                ->references('id')->on('entropy_sources')
                ->onDelete('set null');

            $table->index(['is_consumed', 'expires_at']);
            $table->index('source_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('entropy_pools');
    }
};
