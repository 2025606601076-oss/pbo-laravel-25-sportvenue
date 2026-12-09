<?php

declare(strict_types=1);

namespace App\Domain\Support;

use App\Exceptions\Domain\InvalidOperatingHourException;
use App\Exceptions\Domain\SportVenueException;
use DateTimeImmutable;

/**
 * Shared operating-hour and calendar rules for the venue domain.
 */
final class VenuePricingRules
{
    public const OPENING_HOUR = 6;

    public const CLOSING_HOUR = 23;

    public const NIGHT_START_HOUR = 17;

    public const PEAK_HOUR_START = 18;

    public const PEAK_HOUR_END = 22;

    public static function isWeekendDate(string $date): bool
    {
        return (int) self::validateDate($date)->format('N') >= 6;
    }

    public static function validateDate(string $date): DateTimeImmutable
    {
        $bookingDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $dateErrors = DateTimeImmutable::getLastErrors();

        if (
            $bookingDate === false
            || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
            || $bookingDate->format('Y-m-d') !== $date
        ) {
            throw new SportVenueException(
                'Tanggal harus menggunakan format kalender YYYY-MM-DD yang valid.',
                'INVALID_BOOKING_DATE',
                ['date' => $date],
            );
        }

        return $bookingDate;
    }

    public static function validateOperationalHours(int $start, int $end): bool
    {
        return $start >= self::OPENING_HOUR
            && $end <= self::CLOSING_HOUR
            && $end > $start;
    }

    public static function isPeakHour(int $hour): bool
    {
        if ($hour < 0 || $hour > 23) {
            throw new InvalidOperatingHourException(
                'Jam harus berada di antara 0 dan 23.',
                ['hour' => $hour],
            );
        }

        return $hour >= self::PEAK_HOUR_START && $hour < self::PEAK_HOUR_END;
    }
}
