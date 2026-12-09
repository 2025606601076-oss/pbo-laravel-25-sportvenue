<?php

declare(strict_types=1);

namespace App\Exceptions\Domain;

/**
 * Raised when a booking is attempted for a disabled court.
 */
final class CourtUnavailableException extends SportVenueException
{
    public function __construct(string $courtIdentifier, string $courtName)
    {
        parent::__construct(
            sprintf('Lapangan %s (%s) sedang tidak tersedia.', $courtName, $courtIdentifier),
            'COURT_UNAVAILABLE',
            [
                'courtIdentifier' => $courtIdentifier,
                'courtName' => $courtName,
            ],
        );
    }
}
