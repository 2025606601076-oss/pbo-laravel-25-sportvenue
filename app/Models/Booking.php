<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A court reservation and its current payment/booking states.
 */
class Booking extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'booking_code',
        'user_id',
        'court_id',
        'membership_id',
        'booking_date',
        'start_hour',
        'end_hour',
        'duration_hours',
        'day_hours',
        'night_hours',
        'subtotal',
        'member_discount',
        'total_price',
        'min_dp_amount',
        'paid_amount',
        'payment_status',
        'booking_status',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'booking_date' => 'date',
            'start_hour' => 'integer',
            'end_hour' => 'integer',
            'duration_hours' => 'integer',
            'day_hours' => 'integer',
            'night_hours' => 'integer',
            'subtotal' => 'decimal:2',
            'member_discount' => 'decimal:2',
            'total_price' => 'decimal:2',
            'min_dp_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Court, $this>
     */
    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    /**
     * @return BelongsTo<Membership, $this>
     */
    public function membership(): BelongsTo
    {
        return $this->belongsTo(Membership::class);
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
