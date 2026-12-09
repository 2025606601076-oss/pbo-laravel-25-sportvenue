<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Courts\SportCourt as SportCourtDomain;
use App\Domain\Courts\SportCourtFactory;
use App\Exceptions\Domain\SportVenueException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Persisted sports court and its domain-object adapter.
 */
class Court extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'type',
        'spec_attribute',
        'base_day_rate',
        'base_night_rate',
        'status',
        'description',
        'photo_path',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'spec_attribute' => 'array',
            'base_day_rate' => 'decimal:2',
            'base_night_rate' => 'decimal:2',
        ];
    }

    /**
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * @return HasMany<Membership, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    /**
     * @return HasOne<PricingRule, $this>
     */
    public function pricingRule(): HasOne
    {
        return $this->hasOne(PricingRule::class, 'court_type', 'type');
    }

    public function toDomainObject(): SportCourtDomain
    {
        if (! $this->exists) {
            throw new SportVenueException(
                'Lapangan harus disimpan sebelum dikonversi ke objek domain.',
                'UNPERSISTED_COURT',
            );
        }

        $specification = $this->spec_attribute ?? [];
        $pricingRule = $this->relationLoaded('pricingRule')
            ? $this->getRelation('pricingRule')
            : $this->pricingRule()->where('is_active', true)->first();

        if ($pricingRule !== null && $pricingRule->is_active) {
            $specification['night_start_hour'] = (int) $pricingRule->night_start_hour;
        }

        return SportCourtFactory::create(
            $this->type,
            $this->code,
            $this->name,
            (float) $this->base_day_rate,
            (float) $this->base_night_rate,
            $specification,
            $this->status === 'active',
        );
    }
}
