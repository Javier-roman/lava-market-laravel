<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int    $id
 * @property int    $user_id
 * @property string $ticket_ref
 * @property string $subject
 * @property string $priority   low | medium | high | critical
 * @property string $status     open | in_progress | resolved | closed
 */
class Ticket extends Model
{
    use \Illuminate\Database\Eloquent\Factories\HasFactory;

    protected $fillable = [
        'user_id',
        'subject',
        'priority',
        'status',
        'ticket_ref',
        'order_id',
        'entropy_pool_id',
        'resolved_at',
    ];

    protected $casts = [
        'resolved_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function ticketMessages(): HasMany
    {
        return $this->hasMany(TicketMessage::class);
    }

    public function entropyPool(): BelongsTo
    {
        return $this->belongsTo(EntropyPool::class);
    }
}
