<?php

declare(strict_types=1);

namespace App\Domain\Courts;

use InvalidArgumentException;

/**
 * Futsal court pricing with floor and night-light adjustments.
 */
final class FutsalCourt extends SportCourt
{
    private const FLOOR_PRICE_MULTIPLIERS = [
        'vinyl' => 1.15,
        'sintetis' => 1.10,
        'interlock' => 1.00,
    ];

    private string $floorType;

    private float $lampSurchargePerNightHour;

    /**
     * @param  list<string>  $facilities
     */
    public function __construct(
        string $courtCode,
        string $name,
        float $baseDayRate,
        float $baseNightRate,
        string $floorType = 'interlock',
        int $nightStartHour = 17,
        bool $isActive = true,
        array $facilities = [],
        float $lampSurchargePerNightHour = 25000.0,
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

        $this->setFloorType($floorType);
        $this->setLampSurchargePerNightHour($lampSurchargePerNightHour);
    }

    public function getCourtType(): string
    {
        return 'Futsal';
    }

    public function calculateSessionPrice(
        int $startHour,
        int $durationHours,
        bool $isWeekend = false,
    ): float {
        $hours = $this->getSessionHourBreakdown($startHour, $durationHours);
        $basePrice = $this->calculateBasePrice($startHour, $durationHours);
        $price = ($basePrice * self::FLOOR_PRICE_MULTIPLIERS[$this->floorType])
            + ($hours['night'] * $this->lampSurchargePerNightHour);

        if ($isWeekend) {
            $price *= 1.15;
        }

        return round($price, 2);
    }

    public function getMinimumDownPaymentRate(): float
    {
        return 0.50;
    }

    public function getRecommendedCapacity(): int
    {
        return 10;
    }

    public function getFloorType(): string
    {
        return $this->floorType;
    }

    public function setFloorType(string $floorType): void
    {
        $floorType = strtolower(trim($floorType));

        if (! array_key_exists($floorType, self::FLOOR_PRICE_MULTIPLIERS)) {
            throw new InvalidArgumentException('Jenis lantai futsal harus vinyl, sintetis, atau interlock.');
        }

        $this->floorType = $floorType;
    }

    public function getLampSurchargePerNightHour(): float
    {
        return $this->lampSurchargePerNightHour;
    }

    public function setLampSurchargePerNightHour(float $surcharge): void
    {
        if (! is_finite($surcharge) || $surcharge < 0) {
            throw new InvalidArgumentException('Biaya lampu tidak boleh negatif atau tidak terhingga.');
        }

        $this->lampSurchargePerNightHour = $surcharge;
    }
}
