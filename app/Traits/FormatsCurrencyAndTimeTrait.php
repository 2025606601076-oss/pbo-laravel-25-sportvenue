<?php

declare(strict_types=1);

namespace App\Traits;

use App\Domain\Support\VenuePricingRules;
use App\Exceptions\Domain\InvalidOperatingHourException;

/**
 * Reusable Indonesian currency and venue time-range formatting.
 */
trait FormatsCurrencyAndTimeTrait
{
    public function formatRupiah(float $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }

    public function formatTimeRange(int $startHour, int $endHour): string
    {
        if (! VenuePricingRules::validateOperationalHours($startHour, $endHour)) {
            throw new InvalidOperatingHourException(
                'Rentang waktu harus berada pada jam operasional venue.',
                ['startHour' => $startHour, 'endHour' => $endHour],
            );
        }

        return sprintf('%02d:00-%02d:00', $startHour, $endHour);
    }
}
