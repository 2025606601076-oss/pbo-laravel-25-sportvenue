<?php

declare(strict_types=1);

namespace App\Exceptions\Domain;

/**
 * Raised when a received deposit is below the court's minimum requirement.
 */
final class InsufficientDownPaymentException extends SportVenueException
{
    public function __construct(float $requiredAmount, float $paidAmount)
    {
        parent::__construct(
            sprintf(
                'DP belum mencukupi. Minimum: Rp %s, dibayar: Rp %s.',
                number_format($requiredAmount, 0, ',', '.'),
                number_format($paidAmount, 0, ',', '.'),
            ),
            'INSUFFICIENT_DOWN_PAYMENT',
            [
                'requiredAmount' => $requiredAmount,
                'paidAmount' => $paidAmount,
            ],
        );
    }
}
