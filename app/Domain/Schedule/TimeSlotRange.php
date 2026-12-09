<?php

declare(strict_types=1);

namespace App\Domain\Schedule;

use App\Domain\Support\VenuePricingRules;
use App\Exceptions\Domain\CourtScheduleConflictException;
use App\Exceptions\Domain\InvalidOperatingHourException;
use App\Traits\FormatsCurrencyAndTimeTrait;
use DateTimeImmutable;

/**
 * A same-day booking range in whole-hour increments.
 */
final class TimeSlotRange
{
    use FormatsCurrencyAndTimeTrait;

    private DateTimeImmutable $bookingDate;

    public function __construct(
        private int $startHour,
        private int $endHour,
        DateTimeImmutable|string $bookingDate,
    ) {
        $this->bookingDate = $bookingDate instanceof DateTimeImmutable
            ? $bookingDate
            : VenuePricingRules::validateDate($bookingDate);

        $this->validateOperatingHours();
    }

    public function getStartHour(): int
    {
        return $this->startHour;
    }

    public function getEndHour(): int
    {
        return $this->endHour;
    }

    public function getBookingDate(): DateTimeImmutable
    {
        return $this->bookingDate;
    }

    public function getDurationHours(): int
    {
        return $this->endHour - $this->startHour;
    }

    public function getFormattedTimeRange(): string
    {
        return $this->formatTimeRange($this->startHour, $this->endHour);
    }

    /**
     * Ensures the range is inside the venue's 06:00–23:00 operating hours.
     */
    public function validateOperatingHours(): void
    {
        if (! VenuePricingRules::validateOperationalHours($this->startHour, $this->endHour)) {
            throw new InvalidOperatingHourException(
                'Jadwal harus berada pada rentang operasional 06:00–23:00 dengan durasi positif.',
                [
                    'startHour' => $this->startHour,
                    'endHour' => $this->endHour,
                ],
            );
        }
    }

    public function overlapsWith(TimeSlotRange $other): bool
    {
        if ($this->bookingDate->format('Y-m-d') !== $other->bookingDate->format('Y-m-d')) {
            return false;
        }

        return $this->startHour < $other->endHour
            && $other->startHour < $this->endHour;
    }

    public function assertNoOverlapWith(TimeSlotRange $other): void
    {
        if (! $this->overlapsWith($other)) {
            return;
        }

        throw new CourtScheduleConflictException([
            'bookingDate' => $this->bookingDate->format('Y-m-d'),
            'requestedRange' => [$this->startHour, $this->endHour],
            'existingRange' => [$other->startHour, $other->endHour],
        ]);
    }
}
