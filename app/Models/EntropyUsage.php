<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EntropyUsage extends Model
{
    use HasFactory;

    protected $table = 'entropy_usage';

    protected $fillable = [
        'pool_id',
        'target_table',
        'target_id',
        'algorithm',
        'fallback_used',
        'used_at',
    ];

    protected $casts = [
        'fallback_used' => 'boolean',
        'used_at'       => 'datetime',
    ];

    public function entropyPool(): BelongsTo
    {
        return $this->belongsTo(EntropyPool::class, 'pool_id');
    }
}
