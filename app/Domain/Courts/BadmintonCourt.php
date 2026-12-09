<?php

declare(strict_types=1);

namespace App\Domain\Courts;

use App\Domain\Support\VenuePricingRules;
use InvalidArgumentException;

/**
 * Badminton court pricing with a modest night rate and long-session discount.
 */
final class BadmintonCourt extends SportCourt
{
    private const LONG_SESSION_DISCOUNT_RATE = 0.10;

    private string $carpetGrade;

    private bool $includesShuttlecockFee;

    private float $nightRateDiscountRate;

    /**
     * @param  list<string>  $facilities
     */
    public function __construct(
        string $courtCode,
        string $name,
        float $baseDayRate,
        float $baseNightRate,
        string $carpetGrade = 'standard',
        bool $includesShuttlecockFee = true,
        int $nightStartHour = VenuePricingRules::NIGHT_START_HOUR,
        bool $isActive = true,
        array $facilities = [],
        float $nightRateDiscountRate = 0.10,
        bool $debugLifecycle = false,
    ) {
        parent::__construct(
            $courtCode,
            $name,
            $baseDayRate,
            $baseNightRate,
            $nightStartHour,
            $isActive,
            $facilities,
            $debugLifecycle,
        );

        $this->setCarpetGrade($carpetGrade);
        $this->setIncludesShuttlecockFee($includesShuttlecockFee);
        $this->setNightRateDiscountRate($nightRateDiscountRate);
    }

    public function getCourtType(): string
    {
        return 'Badminton';
    }

    public function calculateSessionPrice(
        int $startHour,
        int $durationHours,
        bool $isWeekend = false,
    ): float {
        $breakdown = $this->getDayNightBreakdown($startHour, $durationHours);
        $price = $breakdown['dayCost'] + $breakdown['nightCost'];

        if ($durationHours >= 3) {
            $price *= 1 - self::LONG_SESSION_DISCOUNT_RATE;
        }

        return round($price, 2);
    }

    /**
     * @return array{dayHours: int, nightHours: int, dayCost: float, nightCost: float}
     */
    public function getDayNightBreakdown(int $startHour, int $durationHours): array
    {
        $breakdown = parent::getDayNightBreakdown($startHour, $durationHours);

        return [
            'dayHours' => $breakdown['dayHours'],
            'nightHours' => $breakdown['nightHours'],
            'dayCost' => $breakdown['dayCost'],
            'nightCost' => round(
                $breakdown['nightCost'] * (1 - $this->nightRateDiscountRate),
                2,
            ),
        ];
    }

    public function getMinimumDownPaymentRate(): float
    {
        return 0.30;
    }

    public function getRecommendedCapacity(): int
    {
        return 4;
    }

    public function getCarpetGrade(): string
    {
        return $this->carpetGrade;
    }

    public function setCarpetGrade(string $carpetGrade): void
    {
        $carpetGrade = strtolower(trim($carpetGrade));

        if (! in_array($carpetGrade, ['standard', 'bwf'], true)) {
            throw new InvalidArgumentException('Grade karpet badminton harus standard atau BWF.');
        }

        $this->carpetGrade = $carpetGrade === 'bwf' ? 'BWF' : 'standard';
    }

    public function includesShuttlecockFee(): bool
    {
        return $this->includesShuttlecockFee;
    }

    public function setIncludesShuttlecockFee(bool $includesShuttlecockFee): void
    {
        $this->includesShuttlecockFee = $includesShuttlecockFee;
    }

    public function getNightRateDiscountRate(): float
    {
        return $this->nightRateDiscountRate;
    }

    public function setNightRateDiscountRate(float $discountRate): void
    {
        if (! is_finite($discountRate) || $discountRate < 0 || $discountRate > 1) {
            throw new InvalidArgumentException('Diskon tarif malam harus berada di antara 0 dan 1.');
        }

        $this->nightRateDiscountRate = $discountRate;
    }
}
