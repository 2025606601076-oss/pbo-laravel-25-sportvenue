<?php

declare(strict_types=1);

namespace App\Interfaces;

/**
 * Contract for court-specific dynamic pricing behavior.
 */
interface DynamicPricingInterface
{
    public function calculateSessionPrice(
        int $startHour,
        int $durationHours,
        bool $isWeekend = false,
    ): float;

    /**
     * @return array{dayHours: int, nightHours: int, dayCost: float, nightCost: float}
     */
    public function getDayNightBreakdown(int $startHour, int $durationHours): array;

    public function isPeakHour(int $hour): bool;
}
