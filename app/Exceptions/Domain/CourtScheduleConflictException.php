<?php

declare(strict_types=1);

namespace App\Exceptions\Domain;

/**
 * Raised when a requested booking overlaps an existing time slot.
 */
final class CourtScheduleConflictException extends SportVenueException
{
    /**
     * @param  array<string, mixed>  $context
     */
    public function __construct(array $context = [])
    {
        parent::__construct(
            'Jadwal lapangan bertabrakan dengan reservasi yang sudah ada.',
            'COURT_SCHEDULE_CONFLICT',
            $context,
        );
    }
}
