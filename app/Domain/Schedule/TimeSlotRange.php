<?php

declare(strict_types=1);

namespace App\Domain\Schedule;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * A same-day booking range in whole-hour increments.
 */
final class TimeSlotRange
{
    private DateTimeImmutable $bookingDate;

    public function __construct(
        private int $startHour,
        private int $endHour,
        DateTimeImmutable|string $bookingDate,
    ) {
        $this->bookingDate = $bookingDate instanceof DateTimeImmutable
            ? $bookingDate
            : new DateTimeImmutable($bookingDate);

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

    /**
     * Ensures the range is inside the venue's 06:00–23:00 operating hours.
     */
    public function validateOperatingHours(): void
    {
        if ($this->startHour < 6 || $this->endHour > 23 || $this->endHour <= $this->startHour) {
            throw new InvalidArgumentException('Jadwal harus berada pada rentang operasional 06:00–23:00.');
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
}
