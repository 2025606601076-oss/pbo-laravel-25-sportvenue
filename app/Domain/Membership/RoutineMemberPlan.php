<?php

declare(strict_types=1);

namespace App\Domain\Membership;

use InvalidArgumentException;
use LogicException;

/**
 * Monthly member benefits and remaining booked-hour quota.
 */
final class RoutineMemberPlan
{
    /**
     * Defaults are business assumptions and can be overridden in the constructor.
     *
     * @var array<string, array{discountRate: float, monthlyQuotaHours: int}>
     */
    private const DEFAULT_BENEFITS = [
        'silver' => ['discountRate' => 0.05, 'monthlyQuotaHours' => 8],
        'gold' => ['discountRate' => 0.10, 'monthlyQuotaHours' => 16],
        'platinum' => ['discountRate' => 0.15, 'monthlyQuotaHours' => 32],
    ];

    private string $tier;

    private float $discountRate;

    private int $monthlyQuotaHours;

    private int $usedHours;

    public function __construct(
        string $tier,
        ?float $discountRate = null,
        ?int $monthlyQuotaHours = null,
        int $usedHours = 0,
    ) {
        $this->setTier($tier);

        if ($discountRate !== null) {
            $this->setDiscountRate($discountRate);
        }

        if ($monthlyQuotaHours !== null) {
            $this->setMonthlyQuotaHours($monthlyQuotaHours);
        }

        $this->setUsedHours($usedHours);
    }

    public function getTier(): string
    {
        return $this->tier;
    }

    public function setTier(string $tier): void
    {
        $normalizedTier = strtolower(trim($tier));

        if (! array_key_exists($normalizedTier, self::DEFAULT_BENEFITS)) {
            throw new InvalidArgumentException('Tier member harus Silver, Gold, atau Platinum.');
        }

        $benefits = self::DEFAULT_BENEFITS[$normalizedTier];

        if (isset($this->usedHours) && $this->usedHours > $benefits['monthlyQuotaHours']) {
            throw new LogicException('Tier baru memiliki kuota lebih kecil dari jam yang sudah digunakan.');
        }

        $this->tier = ucfirst($normalizedTier);
        $this->discountRate = $benefits['discountRate'];
        $this->monthlyQuotaHours = $benefits['monthlyQuotaHours'];
        $this->usedHours ??= 0;
    }

    public function getDiscountRate(): float
    {
        return $this->discountRate;
    }

    public function setDiscountRate(float $discountRate): void
    {
        if (! is_finite($discountRate) || $discountRate < 0 || $discountRate > 1) {
            throw new InvalidArgumentException('Persentase diskon harus berada di antara 0 dan 1.');
        }

        $this->discountRate = $discountRate;
    }

    public function getMonthlyQuotaHours(): int
    {
        return $this->monthlyQuotaHours;
    }

    public function setMonthlyQuotaHours(int $monthlyQuotaHours): void
    {
        if ($monthlyQuotaHours < 1 || (isset($this->usedHours) && $monthlyQuotaHours < $this->usedHours)) {
            throw new InvalidArgumentException('Kuota bulanan harus positif dan tidak boleh di bawah jam terpakai.');
        }

        $this->monthlyQuotaHours = $monthlyQuotaHours;
    }

    public function getUsedHours(): int
    {
        return $this->usedHours;
    }

    public function setUsedHours(int $usedHours): void
    {
        if ($usedHours < 0 || $usedHours > $this->monthlyQuotaHours) {
            throw new InvalidArgumentException('Jam terpakai harus berada di antara 0 dan kuota bulanan.');
        }

        $this->usedHours = $usedHours;
    }

    public function calculateMemberDiscount(float $subtotal): float
    {
        if (! is_finite($subtotal) || $subtotal < 0) {
            throw new InvalidArgumentException('Subtotal diskon tidak boleh negatif atau tidak terhingga.');
        }

        return round($subtotal * $this->discountRate, 2);
    }

    public function hasRemainingQuota(int $hours): bool
    {
        if ($hours < 1) {
            throw new InvalidArgumentException('Jam yang diperiksa harus lebih besar dari nol.');
        }

        return $this->usedHours + $hours <= $this->monthlyQuotaHours;
    }

    public function recordUsage(int $hours): void
    {
        if (! $this->hasRemainingQuota($hours)) {
            throw new LogicException('Kuota member tidak mencukupi untuk penggunaan ini.');
        }

        $this->usedHours += $hours;
    }
}
