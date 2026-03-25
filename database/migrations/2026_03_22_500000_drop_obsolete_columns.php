<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        // ── USERS ─────────────────────────────────────────────────────────
        // Usar raw SQL con IF EXISTS — completamente idempotente
        DB::statement('ALTER TABLE `users`
            DROP FOREIGN KEY IF EXISTS `users_referred_by_id_foreign`');

        $userCols = ['is_admin', 'referred_by_id', 'lava_trace', 'entropy_updated_at'];
        $existingUserCols = array_filter($userCols,
            fn($c) => Schema::hasColumn('users', $c));

        if (!empty($existingUserCols)) {
            $drops = implode(', ', array_map(fn($c) => "DROP COLUMN `{$c}`", $existingUserCols));
            DB::statement("ALTER TABLE `users` {$drops}");
        }

        // ── ORDERS ────────────────────────────────────────────────────────
        // Soltar todas las FKs e índices que puedan bloquear los drops
        DB::statement('ALTER TABLE `orders`
            DROP FOREIGN KEY IF EXISTS `orders_product_id_foreign`,
            DROP FOREIGN KEY IF EXISTS `orders_user_id_foreign`');

        DB::statement('ALTER TABLE `orders`
            DROP INDEX IF EXISTS `idx_orders_user_status`');

        DB::statement('ALTER TABLE `orders`
            DROP INDEX IF EXISTS `idx_orders_stripe_intent`');

        DB::statement('ALTER TABLE `orders`
            DROP INDEX IF EXISTS `orders_stripe_payment_intent_id_unique`');

        DB::statement('ALTER TABLE `orders`
            DROP INDEX IF EXISTS `orders_license_key_unique`');

        $orderCols = ['product_id', 'stripe_payment_intent_id', 'license_key',
                      'license_activated_at', 'price_paid'];
        $existingOrderCols = array_filter($orderCols,
            fn($c) => Schema::hasColumn('orders', $c));

        if (!empty($existingOrderCols)) {
            $drops = implode(', ', array_map(fn($c) => "DROP COLUMN `{$c}`", $existingOrderCols));
            DB::statement("ALTER TABLE `orders` {$drops}");
        }

        // Restaurar FK de user_id si no existe ya
        $hasFk = DB::select("
            SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'orders'
              AND COLUMN_NAME = 'user_id'
              AND REFERENCED_TABLE_NAME = 'users'
        ");
        if (empty($hasFk)) {
            DB::statement('ALTER TABLE `orders`
                ADD CONSTRAINT `orders_user_id_foreign`
                FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE');
        }

        // ── TICKETS ───────────────────────────────────────────────────────
        $ticketCols = ['admin_response', 'ticket_id', 'message'];
        $existingTicketCols = array_filter($ticketCols,
            fn($c) => Schema::hasColumn('tickets', $c));

        if (!empty($existingTicketCols)) {
            $drops = implode(', ', array_map(fn($c) => "DROP COLUMN `{$c}`", $existingTicketCols));
            DB::statement("ALTER TABLE `tickets` {$drops}");
        }

        // ── PRODUCTS ──────────────────────────────────────────────────────
        $productCols = ['category', 'description'];
        $existingProductCols = array_filter($productCols,
            fn($c) => Schema::hasColumn('products', $c));

        if (!empty($existingProductCols)) {
            $drops = implode(', ', array_map(fn($c) => "DROP COLUMN `{$c}`", $existingProductCols));
            DB::statement("ALTER TABLE `products` {$drops}");
        }
    }

    public function down(): void
    {
        // No reversible
    }
};
