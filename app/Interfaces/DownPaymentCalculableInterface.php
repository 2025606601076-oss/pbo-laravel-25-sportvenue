<?php

declare(strict_types=1);

namespace App\Interfaces;

/**
 * Contract for calculating a required deposit and outstanding balance.
 */
interface DownPaymentCalculableInterface
{
    public function calculateRequiredDownPayment(float $totalAmount): float;

    public function calculateRemainingBalance(float $totalAmount, float $paidAmount): float;
}
