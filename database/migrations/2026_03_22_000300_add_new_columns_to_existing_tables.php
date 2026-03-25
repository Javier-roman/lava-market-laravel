<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ── products ────────────────────────────────────────────────
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedBigInteger('category_id')->nullable()->after('id');
            $table->string('canvas_title', 255)->nullable()->after('description');
            $table->string('canvas_subtitle', 255)->nullable()->after('canvas_title');
            $table->text('body')->nullable()->after('canvas_subtitle');
            $table->boolean('is_active')->default(true)->after('body');

            if (DB::getDriverName() !== 'sqlite') {
                $table->foreign('category_id')
                    ->references('id')->on('categories')
                    ->onDelete('set null');
            }
        });

        // ── orders ──────────────────────────────────────────────────
        Schema::table('orders', function (Blueprint $table) {
            $table->string('currency', 3)->default('EUR')->nullable()->after('price_paid');
            $table->decimal('subtotal', 10, 2)->nullable()->after('currency');
            $table->decimal('total', 10, 2)->nullable()->after('subtotal');
        });

        // ── tickets ─────────────────────────────────────────────────
        Schema::table('tickets', function (Blueprint $table) {
            $table->string('ticket_ref', 20)->nullable()->unique()->after('ticket_id');
            $table->unsignedBigInteger('order_id')->nullable()->after('user_id');
            $table->unsignedBigInteger('entropy_pool_id')->nullable()->after('order_id');
            $table->timestamp('resolved_at')->nullable()->after('status');

            if (DB::getDriverName() !== 'sqlite') {
                $table->foreign('order_id')
                    ->references('id')->on('orders')
                    ->onDelete('set null');

                $table->foreign('entropy_pool_id')
                    ->references('id')->on('entropy_pools')
                    ->onDelete('set null');
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (DB::getDriverName() !== 'sqlite') {
                $table->dropForeign(['category_id']);
            }
            $table->dropColumn(['category_id', 'canvas_title', 'canvas_subtitle', 'body', 'is_active']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['currency', 'subtotal', 'total']);
        });

        Schema::table('tickets', function (Blueprint $table) {
            if (DB::getDriverName() !== 'sqlite') {
                $table->dropForeign(['order_id']);
                $table->dropForeign(['entropy_pool_id']);
            }
            $table->dropColumn(['ticket_ref', 'order_id', 'entropy_pool_id', 'resolved_at']);
        });
    }
};
