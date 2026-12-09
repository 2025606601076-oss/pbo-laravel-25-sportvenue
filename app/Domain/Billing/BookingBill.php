<?php

declare(strict_types=1);

namespace App\Domain\Billing;

use App\Domain\Courts\SportCourt;
use App\Domain\Membership\RoutineMemberPlan;
use App\Domain\Schedule\TimeSlotRange;
use App\Domain\Support\VenuePricingRules;
use App\Exceptions\Domain\InsufficientDownPaymentException;
use App\Exceptions\Domain\SportVenueException;
use App\Interfaces\DownPaymentCalculableInterface;
use App\Traits\FormatsCurrencyAndTimeTrait;
use App\Traits\GeneratesBookingCodeTrait;

/**
 * Calculates booking totals and the minimum down payment without persistence concerns.
 */
final class BookingBill implements DownPaymentCalculableInterface
{
    use FormatsCurrencyAndTimeTrait;
    use GeneratesBookingCodeTrait;

    private string $bookingCode;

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
        $this->court->assertAvailable();

        $this->bookingCode = $this->generateBookingCode(
            $this->court->getCourtType(),
            $this->timeSlot->getBookingDate(),
        );
        $this->calculateTotals();
    }

    public function getBookingCode(): string
    {
        return $this->bookingCode;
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

    public function calculateRequiredDownPayment(float $totalAmount): float
    {
        $this->validateNonNegativeAmount($totalAmount, 'Total tagihan');

        return min(
            $totalAmount,
            (float) ceil($totalAmount * $this->court->getMinimumDownPaymentRate()),
        );
    }

    public function calculateRemainingBalance(float $totalAmount, float $paidAmount): float
    {
        $this->validateNonNegativeAmount($totalAmount, 'Total tagihan');
        $this->validateNonNegativeAmount($paidAmount, 'Nominal pembayaran');

        $requiredDownPayment = $this->calculateRequiredDownPayment($totalAmount);

        if ($paidAmount < $requiredDownPayment) {
            throw new InsufficientDownPaymentException($requiredDownPayment, $paidAmount);
        }

        return round(max(0.0, $totalAmount - $paidAmount), 2);
    }

    /**
     * @return array{
     *     bookingCode: string,
     *     courtIdentifier: string,
     *     timeRange: string,
     *     subtotal: string,
     *     memberDiscount: string,
     *     grandTotal: string,
     *     requiredDownPayment: string,
     *     remainingBalance: string
     * }
     */
    public function getFormattedInvoiceSummary(): array
    {
        return [
            'bookingCode' => $this->bookingCode,
            'courtIdentifier' => $this->court->getCourtIdentifier(),
            'timeRange' => $this->timeSlot->getFormattedTimeRange(),
            'subtotal' => $this->formatRupiah($this->subtotal),
            'memberDiscount' => $this->formatRupiah($this->memberDiscount),
            'grandTotal' => $this->formatRupiah($this->grandTotal),
            'requiredDownPayment' => $this->formatRupiah($this->requiredDownPayment),
            'remainingBalance' => $this->formatRupiah($this->remainingBalance),
        ];
    }

    /**
     * @return array{
     *     subtotal: float,
     *     memberDiscount: float,
     *     grandTotal: float,
     *     bookingCode: string,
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
            'bookingCode' => $this->bookingCode,
            'downPaymentRate' => $this->court->getMinimumDownPaymentRate(),
            'requiredDownPayment' => $this->requiredDownPayment,
            'remainingBalance' => $this->remainingBalance,
        ];
    }

    private function calculateTotals(): void
    {
        $durationHours = $this->timeSlot->getDurationHours();
        $isWeekend = VenuePricingRules::isWeekendDate(
            $this->timeSlot->getBookingDate()->format('Y-m-d'),
        );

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
        $this->requiredDownPayment = $this->calculateRequiredDownPayment($this->grandTotal);
        $this->remainingBalance = $this->calculateRemainingBalance(
            $this->grandTotal,
            $this->requiredDownPayment,
        );
    }

    private function validateNonNegativeAmount(float $amount, string $label): void
    {
        if (! is_finite($amount) || $amount < 0) {
            throw new SportVenueException(
                $label.' tidak boleh negatif atau tidak terhingga.',
                'INVALID_BILL_AMOUNT',
                ['amount' => $amount, 'label' => $label],
            );
        }
    }
}
