<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'product_id',
        'product_asset_id',
        'unit_price',
        'quantity',
    ];

    protected $casts = [
        'unit_price' => 'float',
        'quantity'   => 'integer',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function productAsset(): BelongsTo
    {
        return $this->belongsTo(ProductAsset::class);
    }

    public function license(): HasOne
    {
        return $this->hasOne(License::class);
    }
}
