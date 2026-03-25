<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Añadir nuevas columnas (compatibles con SQLite y MySQL)
        Schema::table('affiliate_commissions', function (Blueprint $table) {
            $table->unsignedBigInteger('referral_id')->nullable()->after('id');
            $table->unsignedBigInteger('order_item_id')->nullable()->after('referral_id');
            $table->decimal('order_amount_snapshot', 10, 2)->nullable()->after('order_item_id');

            if (DB::getDriverName() !== 'sqlite') {
                $table->foreign('referral_id')
                    ->references('id')->on('referrals')
                    ->onDelete('set null');
                $table->foreign('order_item_id')
                    ->references('id')->on('order_items')
                    ->onDelete('set null');
            }
        });

        // Eliminar columnas viejas — solo en MySQL
        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('affiliate_commissions', function (Blueprint $table) {
                try { $table->dropForeign(['referrer_id']); } catch (\Throwable) {}
                try { $table->dropForeign(['referred_id']); } catch (\Throwable) {}
                try { $table->dropForeign(['order_id']); } catch (\Throwable) {}
                $table->dropColumn(['referrer_id', 'referred_id', 'order_id', 'order_amount']);
            });
        }
    }

    public function down(): void
    {
        // No reversible
    }
};
