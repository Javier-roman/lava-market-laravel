<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int    $id
 * @property int    $referral_id
 * @property int    $order_item_id
 * @property float  $order_amount_snapshot
 * @property float  $commission_rate
 * @property float  $commission_amount
 * @property string $status   pending | paid | cancelled
 */
class AffiliateCommission extends Model
{
    use HasFactory;

    protected $fillable = [
        'referral_id',
        'order_item_id',
        'order_amount_snapshot',
        'commission_rate',
        'commission_amount',
        'status',
        'paid_at',
    ];

    protected $casts = [
        'order_amount_snapshot' => 'float',
        'commission_rate'       => 'float',
        'commission_amount'     => 'float',
        'paid_at'               => 'datetime',
    ];

    public function referral(): BelongsTo
    {
        return $this->belongsTo(Referral::class);
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }
}
