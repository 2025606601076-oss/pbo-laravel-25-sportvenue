<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Active pricing configuration for a sport type.
 */
class PricingRule extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'court_type',
        'night_start_hour',
        'weekend_surcharge_percent',
        'min_dp_percent',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'night_start_hour' => 'integer',
            'weekend_surcharge_percent' => 'decimal:2',
            'min_dp_percent' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Court, $this>
     */
    public function courts(): HasMany
    {
        return $this->hasMany(Court::class, 'type', 'court_type');
    }
}
