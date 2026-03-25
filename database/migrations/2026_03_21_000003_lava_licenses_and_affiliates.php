<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * LAVA_LICENSES_AND_AFFILIATES
 *
 * 1. orders → license_key (clave única por compra)
 * 2. users  → referral_code, referred_by_id (sistema de afiliados)
 * 3. affiliate_commissions → tabla de comisiones
 */
return new class extends Migration
{
    public function up(): void
    {
        // ── LICENCIAS EN ORDERS ───────────────────────────────────────────
        Schema::table('orders', function (Blueprint $table) {
            $table->string('license_key')->nullable()->unique()->after('stripe_payment_intent_id')
                  ->comment('LAVA-XXXX-XXXX-XXXX — generada al completar la orden');
            $table->timestamp('license_activated_at')->nullable()->after('license_key');
        });

        // ── AFILIADOS EN USERS ────────────────────────────────────────────
        Schema::table('users', function (Blueprint $table) {
            $table->string('referral_code', 12)->nullable()->unique()->after('lava_stamp')
                  ->comment('Código único del usuario para referir a otros');
            $table->foreignId('referred_by_id')->nullable()->after('referral_code')
                  ->constrained('users')->onDelete('set null')
                  ->comment('ID del usuario que lo refirió');
        });

        // ── TABLA DE COMISIONES ───────────────────────────────────────────
        Schema::create('affiliate_commissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referrer_id')->nullable()->constrained('users')->onDelete('cascade')
                  ->comment('Obsoleto — reemplazado por referral_id');
            $table->foreignId('referred_id')->nullable()->constrained('users')->onDelete('cascade')
                  ->comment('Obsoleto — reemplazado por referral_id');
            $table->foreignId('order_id')->nullable()->constrained('orders')->onDelete('cascade')
                  ->comment('Obsoleto — reemplazado por order_item_id');
            $table->decimal('order_amount', 10, 2)->nullable()->comment('Obsoleto — reemplazado por order_amount_snapshot');
            $table->decimal('commission_rate', 5, 2)->default(10.00)
                  ->comment('Porcentaje de comisión (por defecto 10%)');
            $table->decimal('commission_amount', 10, 2)
                  ->comment('Cantidad en euros a pagar al afiliado');
            $table->enum('status', ['pending', 'paid', 'cancelled'])->default('pending');
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['referrer_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('affiliate_commissions');

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['referred_by_id']);
            $table->dropColumn(['referral_code', 'referred_by_id']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['license_key', 'license_activated_at']);
        });
    }
};
