<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\AffiliateCommission;
use App\Models\OrderItem;
use App\Models\Referral;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * LAVA_AFFILIATE_SERVICE
 *
 * Gestiona el sistema de referidos:
 * - Genera códigos únicos por usuario al registrarse
 * - Registra el referido (Referral) al registrarse con un código
 * - Calcula y registra comisiones cuando el referido compra (por OrderItem)
 * - Comisión por defecto: 10% del valor del ítem
 */
class AffiliateService
{
    private const COMMISSION_RATE = 10.0; // 10%

    /**
     * Genera un código de referido único para un usuario nuevo.
     */
    public function generateReferralCode(User $user): string
    {
        do {
            $prefix = strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $user->name), 0, 3));
            $code   = $prefix . strtoupper(Str::random(5));
        } while (User::where('referral_code', $code)->exists());

        $user->referral_code = $code;
        $user->save();

        return $code;
    }

    /**
     * Registra que un usuario fue referido creando un registro en la tabla referrals.
     */
    public function trackReferral(User $newUser, string $referralCode): void
    {
        if ($newUser->referralReceived()->exists()) {
            return;
        }

        $referrer = User::where('referral_code', $referralCode)->first();

        if (! $referrer || $referrer->id === $newUser->id) {
            return;
        }

        Referral::create([
            'referrer_id'        => $referrer->id,
            'referred_id'        => $newUser->id,
            'referral_code_used' => $referralCode,
            'registered_at'      => now(),
        ]);

        Log::info("AFFILIATE: {$newUser->email} referido por {$referrer->email}");
    }

    /**
     * Calcula y registra la comisión del afiliado cuando su referido compra un ítem.
     */
    public function processCommission(OrderItem $item): void
    {
        $item->loadMissing('order.user');
        $buyer = $item->order->user;

        if (! $buyer) {
            return;
        }

        $referral = $buyer->referralReceived;
        if (! $referral) {
            return;
        }

        if (AffiliateCommission::where('order_item_id', $item->id)->exists()) {
            return;
        }

        // Same-IP fraud detection
        $referrerLastIp = ActivityLog::where('user_id', $referral->referrer_id)
            ->whereNotNull('ip_address')
            ->latest()
            ->value('ip_address');

        $buyerLastIp = ActivityLog::where('user_id', $buyer->id)
            ->whereNotNull('ip_address')
            ->latest()
            ->value('ip_address');

        if ($referrerLastIp && $buyerLastIp && $referrerLastIp === $buyerLastIp) {
            ActivityLogService::log(
                $referral->referrer_id,
                'affiliate_fraud_suspected',
                "Posible fraude: comisión bloqueada, misma IP ({$referrerLastIp}) para referidor #{$referral->referrer_id} y comprador #{$buyer->id}"
            );
            return;
        }

        $commissionAmount = round($item->unit_price * self::COMMISSION_RATE / 100, 2);

        AffiliateCommission::create([
            'referral_id'           => $referral->id,
            'order_item_id'         => $item->id,
            'order_amount_snapshot' => $item->unit_price,
            'commission_rate'       => self::COMMISSION_RATE,
            'commission_amount'     => $commissionAmount,
            'status'                => 'pending',
        ]);

        Log::info("AFFILIATE: Comisión de {$commissionAmount}€ generada para user #{$referral->referrer_id}");
    }

    /**
     * Resumen de ganancias de un afiliado.
     */
    public function getSummary(User $user): array
    {
        $pendingAmount = $user->commissionsEarned()->where('status', 'pending')->sum('commission_amount');
        $totalPaid     = $user->commissionsEarned()->where('status', 'paid')->sum('commission_amount');

        $commissions = $user->commissionsEarned()
            ->with('referral.referred', 'orderItem.product')
            ->latest()
            ->take(50)
            ->get();

        return [
            'total_referrals' => $user->referralsGiven()->count(),
            'total_earned'    => $pendingAmount,
            'total_paid'      => $totalPaid,
            'pending_amount'  => $pendingAmount,
            'commissions'     => $commissions,
            'referral_link'   => $user->referralLink(),
            'referral_code'   => $user->referral_code,
        ];
    }
}
