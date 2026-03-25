<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductAsset extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'version_label',
        'docker_image',
        'checksum',
        'is_current',
        'released_at',
    ];

    protected $casts = [
        'is_current'  => 'boolean',
        'released_at' => 'datetime',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function scopeCurrent($query)
    {
        return $query->where('is_current', true);
    }
}
