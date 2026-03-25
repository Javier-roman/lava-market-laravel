<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use App\Notifications\LavaResetPassword;
use App\Notifications\LavaVerifyEmail;

/**
 * @property int    $id
 * @property string $name
 * @property string $email
 * @property string $lava_stamp
 */
class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'password',
        'lava_stamp',
        'referral_code',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    // ──────────────────────────────────────────────
    // RELACIONES
    // ──────────────────────────────────────────────

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles')
            ->withPivot(['granted_by_id', 'granted_at'])
            ->withTimestamps();
    }

    public function userRoles(): HasMany
    {
        return $this->hasMany(UserRole::class);
    }

    public function licenses(): HasMany
    {
        return $this->hasMany(License::class);
    }

    public function referralsGiven(): HasMany
    {
        return $this->hasMany(Referral::class, 'referrer_id');
    }

    public function referralReceived(): HasOne
    {
        return $this->hasOne(Referral::class, 'referred_id');
    }

    public function ticketMessages(): HasMany
    {
        return $this->hasMany(TicketMessage::class, 'author_id');
    }

    public function securityIncidents(): HasMany
    {
        return $this->hasMany(SecurityIncident::class);
    }

    public function commissionsEarned(): HasManyThrough
    {
        return $this->hasManyThrough(
            AffiliateCommission::class,
            Referral::class,
            'referrer_id',  // FK on referrals → users
            'referral_id',  // FK on affiliate_commissions → referrals
            'id',
            'id'
        );
    }

    public function totalCommissions(): float
    {
        return $this->commissionsEarned()->where('status', 'pending')->sum('commission_amount');
    }

    public function referralLink(): string
    {
        return url('/register?ref=' . $this->referral_code);
    }

    // ──────────────────────────────────────────────
    // HELPERS
    // ──────────────────────────────────────────────

    public function hasRole(string $role): bool
    {
        return $this->roles()->where('name', $role)->exists();
    }

    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    public function ownsProduct(int $productId): bool
    {
        return $this->licenses()
            ->where('product_id', $productId)
            ->where('status', 'active')
            ->exists();
    }

    // ──────────────────────────────────────────────
    // NOTIFICACIONES PERSONALIZADAS
    // ──────────────────────────────────────────────

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new LavaResetPassword($token));
    }

    /**
     * Usa el driver 'log' para verificación en local.
     * En producción cambia LavaVerifyEmail::toMail() a ->mailer('smtp').
     */
    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new LavaVerifyEmail);
    }
}
