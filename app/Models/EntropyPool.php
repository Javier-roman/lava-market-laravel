<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EntropyPool extends Model
{
    use HasFactory;

    protected $fillable = [
        'source_id',
        'sha256_checksum',
        'frame_count',
        'byte_count',
        'shannon_entropy',
        'variance_score',
        'quality_gates',
        'is_consumed',
        'collected_at',
        'ingested_at',
        'consumed_at',
        'expires_at',
    ];

    protected $casts = [
        'quality_gates'   => 'array',
        'is_consumed'     => 'boolean',
        'shannon_entropy' => 'float',
        'variance_score'  => 'float',
        'collected_at'    => 'datetime',
        'ingested_at'     => 'datetime',
        'consumed_at'     => 'datetime',
        'expires_at'      => 'datetime',
    ];

    public function entropySource(): BelongsTo
    {
        return $this->belongsTo(EntropySource::class, 'source_id');
    }

    public function entropyUsages(): HasMany
    {
        return $this->hasMany(EntropyUsage::class, 'pool_id');
    }
}
