<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A member's recurring booking plan and monthly quota.
 */
class Membership extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'court_id',
        'plan_name',
        'discount_percent',
        'routine_day',
        'routine_start_hour',
        'routine_duration_hours',
        'monthly_quota_hours',
        'used_hours',
        'start_date',
        'end_date',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'discount_percent' => 'decimal:2',
            'routine_start_hour' => 'integer',
            'routine_duration_hours' => 'integer',
            'monthly_quota_hours' => 'integer',
            'used_hours' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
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
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
