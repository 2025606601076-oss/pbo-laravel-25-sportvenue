<?php

declare(strict_types=1);

namespace App\Exceptions\Domain;

/**
 * Raised when a time range is outside venue hours or has invalid duration.
 */
final class InvalidOperatingHourException extends SportVenueException
{
    /**
     * @param  array<string, mixed>  $context
     */
    public function __construct(
        string $message = 'Jadwal harus berada pada rentang operasional 06:00–23:00.',
        array $context = [],
    ) {
        parent::__construct($message, 'INVALID_OPERATING_HOUR', $context);
    }
}
