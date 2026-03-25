<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * LAVA_INFRA_v2 — Migración de infraestructura para producción.
 *
 * Cambios:
 *  1. orders → campo stripe_payment_intent_id + índices + SoftDeletes
 *  2. users  → SoftDeletes
 *  3. tickets → índices de rendimiento
 */
return new class extends Migration
{
    public function up(): void
    {
        // ── TABLA ORDERS ─────────────────────────────────────────────────────
        Schema::table('orders', function (Blueprint $table) {
            // Vincula cada orden a su PaymentIntent de Stripe.
            // Único + nullable para no romper órdenes históricas.
            $table->string('stripe_payment_intent_id')
                ->nullable()
                ->unique()
                ->after('status')
                ->comment('ID del PaymentIntent de Stripe. Requerido en nuevas órdenes.');

            // SoftDeletes — los registros financieros NUNCA se borran físicamente.
            $table->softDeletes();

            // Índice compuesto para la consulta más frecuente del perfil:
            // ORDER::where('user_id', x)->where('status', 'completed')
            $table->index(['user_id', 'status'], 'idx_orders_user_status');

            // Índice para búsquedas del webhook de Stripe
            $table->index('stripe_payment_intent_id', 'idx_orders_stripe_intent');
        });

        // ── TABLA USERS ──────────────────────────────────────────────────────
        Schema::table('users', function (Blueprint $table) {
            // SoftDeletes — al hacer TERMINATE_NODE, el usuario no se borra
            // físicamente para conservar el historial de órdenes y tickets.
            $table->softDeletes();
        });

        // ── TABLA TICKETS ────────────────────────────────────────────────────
        Schema::table('tickets', function (Blueprint $table) {
            // Para filtrar todos los tickets abiertos (GOD_MODE dashboard)
            $table->index('status', 'idx_tickets_status');

            // Para cargar los tickets de un usuario en su perfil
            $table->index(['user_id', 'status'], 'idx_tickets_user_status');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('idx_orders_user_status');
            $table->dropIndex('idx_orders_stripe_intent');
            $table->dropColumn('stripe_payment_intent_id');
            $table->dropSoftDeletes();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });

        Schema::table('tickets', function (Blueprint $table) {
            $table->dropIndex('idx_tickets_status');
            $table->dropIndex('idx_tickets_user_status');
        });
    }
};
