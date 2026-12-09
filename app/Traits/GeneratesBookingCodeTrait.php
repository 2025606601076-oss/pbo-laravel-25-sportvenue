<?php

declare(strict_types=1);

namespace App\Traits;

use App\Exceptions\Domain\SportVenueException;
use DateTimeImmutable;

/**
 * Generates a compact booking reference from court type and booking date.
 */
trait GeneratesBookingCodeTrait
{
    /**
     * @var array<string, true>
     */
    private static array $generatedBookingCodes = [];

    public function generateBookingCode(string $courtType, DateTimeImmutable $bookingDate): string
    {
        $typePrefix = match (strtolower(trim($courtType))) {
            'futsal' => 'FUT',
            'badminton' => 'BAD',
            'padel' => 'PAD',
            default => throw new SportVenueException(
                'Tipe lapangan tidak didukung untuk pembuatan kode booking.',
                'UNSUPPORTED_COURT_TYPE',
                ['courtType' => $courtType],
            ),
        };

        do {
            $bookingCode = sprintf(
                'SV-%s-%s-%04X',
                $typePrefix,
                $bookingDate->format('Ymd'),
                random_int(0, 0xFFFF),
            );
        } while (isset(self::$generatedBookingCodes[$bookingCode]));

        self::$generatedBookingCodes[$bookingCode] = true;

        return $bookingCode;
    }
}
