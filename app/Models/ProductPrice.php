<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductPrice extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'amount',
        'currency',
        'valid_from',
        'valid_until',
    ];

    protected $casts = [
        'amount'      => 'float',
        'valid_from'  => 'datetime',
        'valid_until' => 'datetime',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function scopeCurrent($query)
    {
        return $query->whereNull('valid_until');
    }
}
