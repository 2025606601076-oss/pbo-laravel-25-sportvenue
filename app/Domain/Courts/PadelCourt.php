<?php

declare(strict_types=1);

namespace App\Domain\Courts;

use App\Domain\Support\VenuePricingRules;
use InvalidArgumentException;

/**
 * Padel court pricing with evening prime-time and indoor air-conditioning fees.
 */
final class PadelCourt extends SportCourt
{
    private const PRIME_TIME_START_HOUR = 18;

    private const PRIME_TIME_END_HOUR = 22;

    private bool $isIndoor;

    private bool $racketRentalIncluded;

    private float $primeTimeNightMultiplier;

    private float $indoorAcSurchargePerHour;

    /**
     * @param  list<string>  $facilities
     */
    public function __construct(
        string $courtCode,
        string $name,
        float $baseDayRate,
        float $baseNightRate,
        bool $isIndoor = false,
        bool $racketRentalIncluded = false,
        int $nightStartHour = VenuePricingRules::NIGHT_START_HOUR,
        bool $isActive = true,
        array $facilities = [],
        float $primeTimeNightMultiplier = 1.25,
        float $indoorAcSurchargePerHour = 30000.0,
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

        $this->setIsIndoor($isIndoor);
        $this->setRacketRentalIncluded($racketRentalIncluded);
        $this->setPrimeTimeNightMultiplier($primeTimeNightMultiplier);
        $this->setIndoorAcSurchargePerHour($indoorAcSurchargePerHour);
    }

    public function getCourtType(): string
    {
        return 'Padel';
    }

    public function calculateSessionPrice(
        int $startHour,
        int $durationHours,
        bool $isWeekend = false,
    ): float {
        $breakdown = $this->getDayNightBreakdown($startHour, $durationHours);

        return round($breakdown['dayCost'] + $breakdown['nightCost'], 2);
    }

    /**
     * @return array{dayHours: int, nightHours: int, dayCost: float, nightCost: float}
     */
    public function getDayNightBreakdown(int $startHour, int $durationHours): array
    {
        $this->assertAvailable();
        $this->validateSession($startHour, $durationHours);

        $dayHours = 0;
        $nightHours = 0;
        $dayCost = 0.0;
        $nightCost = 0.0;

        for ($offset = 0; $offset < $durationHours; $offset++) {
            $hour = $startHour + $offset;
            $isNightHour = $hour >= $this->getNightStartHour();
            $rate = $isNightHour ? $this->getBaseNightRate() : $this->getBaseDayRate();

            if ($isNightHour) {
                $nightHours++;
            } else {
                $dayHours++;
            }

            if ($hour >= self::PRIME_TIME_START_HOUR && $hour < self::PRIME_TIME_END_HOUR) {
                $rate *= $this->primeTimeNightMultiplier;
            }

            if ($this->isIndoor) {
                $rate += $this->indoorAcSurchargePerHour;
            }

            if ($isNightHour) {
                $nightCost += $rate;
            } else {
                $dayCost += $rate;
            }
        }

        return [
            'dayHours' => $dayHours,
            'nightHours' => $nightHours,
            'dayCost' => round($dayCost, 2),
            'nightCost' => round($nightCost, 2),
        ];
    }

    public function getMinimumDownPaymentRate(): float
    {
        return 0.50;
    }

    public function getRecommendedCapacity(): int
    {
        return 4;
    }

    public function isIndoor(): bool
    {
        return $this->isIndoor;
    }

    public function setIsIndoor(bool $isIndoor): void
    {
        $this->isIndoor = $isIndoor;
    }

    public function isRacketRentalIncluded(): bool
    {
        return $this->racketRentalIncluded;
    }

    public function setRacketRentalIncluded(bool $racketRentalIncluded): void
    {
        $this->racketRentalIncluded = $racketRentalIncluded;
    }

    public function getPrimeTimeNightMultiplier(): float
    {
        return $this->primeTimeNightMultiplier;
    }

    public function setPrimeTimeNightMultiplier(float $multiplier): void
    {
        if (! is_finite($multiplier) || $multiplier < 1) {
            throw new InvalidArgumentException('Multiplier prime time minimal bernilai 1.');
        }

        $this->primeTimeNightMultiplier = $multiplier;
    }

    public function getIndoorAcSurchargePerHour(): float
    {
        return $this->indoorAcSurchargePerHour;
    }

    public function setIndoorAcSurchargePerHour(float $surcharge): void
    {
        if (! is_finite($surcharge) || $surcharge < 0) {
            throw new InvalidArgumentException('Biaya AC indoor tidak boleh negatif atau tidak terhingga.');
        }

        $this->indoorAcSurchargePerHour = $surcharge;
    }
}
