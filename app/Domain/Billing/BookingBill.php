<?php

declare(strict_types=1);

namespace App\Domain\Billing;

use App\Domain\Courts\SportCourt;
use App\Domain\Membership\RoutineMemberPlan;
use App\Domain\Schedule\TimeSlotRange;

/**
 * Calculates booking totals and the minimum down payment without persistence concerns.
 */
final class BookingBill
{
    private float $subtotal;

    private float $memberDiscount;

    private float $grandTotal;

    private float $requiredDownPayment;

    private float $remainingBalance;

    public function __construct(
        private SportCourt $court,
        private TimeSlotRange $timeSlot,
        private ?RoutineMemberPlan $memberPlan = null,
    ) {
        $this->calculateTotals();
    }

    public function getCourt(): SportCourt
    {
        return $this->court;
    }

    public function getTimeSlot(): TimeSlotRange
    {
        return $this->timeSlot;
    }

    public function getMemberPlan(): ?RoutineMemberPlan
    {
        return $this->memberPlan;
    }

    public function getSubtotal(): float
    {
        return $this->subtotal;
    }

    public function getMemberDiscount(): float
    {
        return $this->memberDiscount;
    }

    public function getGrandTotal(): float
    {
        return $this->grandTotal;
    }

    public function getRequiredDownPayment(): float
    {
        return $this->requiredDownPayment;
    }

    public function getRemainingBalance(): float
    {
        return $this->remainingBalance;
    }

    /**
     * @return array{
     *     subtotal: float,
     *     memberDiscount: float,
     *     grandTotal: float,
     *     downPaymentRate: float,
     *     requiredDownPayment: float,
     *     remainingBalance: float
     * }
     */
    public function toArray(): array
    {
        return [
            'subtotal' => $this->subtotal,
            'memberDiscount' => $this->memberDiscount,
            'grandTotal' => $this->grandTotal,
            'downPaymentRate' => $this->court->getMinimumDownPaymentRate(),
            'requiredDownPayment' => $this->requiredDownPayment,
            'remainingBalance' => $this->remainingBalance,
        ];
    }

    private function calculateTotals(): void
    {
        $durationHours = $this->timeSlot->getDurationHours();
        $isWeekend = (int) $this->timeSlot->getBookingDate()->format('N') >= 6;

        $this->subtotal = $this->court->calculateSessionPrice(
            $this->timeSlot->getStartHour(),
            $durationHours,
            $isWeekend,
        );

        $this->memberDiscount = $this->memberPlan !== null
            && $this->memberPlan->hasRemainingQuota($durationHours)
                ? $this->memberPlan->calculateMemberDiscount($this->subtotal)
                : 0.0;

        $this->grandTotal = round($this->subtotal - $this->memberDiscount, 2);
        $this->requiredDownPayment = min(
            $this->grandTotal,
            (float) ceil($this->grandTotal * $this->court->getMinimumDownPaymentRate()),
        );
        $this->remainingBalance = round($this->grandTotal - $this->requiredDownPayment, 2);
    }
}
