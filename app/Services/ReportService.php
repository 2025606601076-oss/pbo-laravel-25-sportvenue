<?php

declare(strict_types=1);

namespace App\Services;

use App\Domain\Support\VenuePricingRules;
use App\Exceptions\Domain\SportVenueException;
use App\Models\Booking;
use App\Models\Court;
use App\Models\Membership;
use App\Models\Payment;
use DateTimeImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Produces dashboard and occupancy metrics from persisted booking activity.
 */
final class ReportService
{
    /**
     * @return array{
     *     period: array{start_date: string, end_date: string},
     *     court_type: ?string,
     *     verified_revenue: float,
     *     revenue_by_payment_type: array{dp: float, settlement: float, full: float},
     *     revenue_by_court_type: array{futsal: float, badminton: float, padel: float},
     *     occupancy: array{
     *         day: array{booked_hours: int, capacity_hours: int, percent: float},
     *         night: array{booked_hours: int, capacity_hours: int, percent: float}
     *     },
     *     active_memberships: int,
     *     bookings_today: list<Booking>
     * }
     */
    public function getDashboardMetrics(
        string $startDate,
        string $endDate,
        ?string $courtType = null,
    ): array {
        $start = VenuePricingRules::validateDate($startDate);
        $end = VenuePricingRules::validateDate($endDate);

        if ($end < $start) {
            throw new SportVenueException(
                'Tanggal akhir laporan tidak boleh sebelum tanggal awal.',
                'INVALID_REPORT_DATE_RANGE',
                ['startDate' => $startDate, 'endDate' => $endDate],
            );
        }

        $courtType = $this->validateCourtType($courtType);
        $payments = $this->verifiedTransactions($startDate, $endDate, $courtType)->get();
        $revenueByPaymentType = ['dp' => 0.0, 'settlement' => 0.0, 'full' => 0.0];
        $revenueByCourtType = ['futsal' => 0.0, 'badminton' => 0.0, 'padel' => 0.0];

        foreach ($payments as $payment) {
            $amount = (float) $payment->amount;
            $paymentType = (string) $payment->payment_type;
            $type = (string) $payment->booking->court->type;

            if (array_key_exists($paymentType, $revenueByPaymentType)) {
                $revenueByPaymentType[$paymentType] += $amount;
            }

            if (array_key_exists($type, $revenueByCourtType)) {
                $revenueByCourtType[$type] += $amount;
            }
        }

        $revenueByPaymentType = $this->roundValues($revenueByPaymentType);
        $revenueByCourtType = $this->roundValues($revenueByCourtType);
        $occupancy = $this->calculateOccupancy($start, $end, $courtType);
        $today = now(config('app.timezone', 'Asia/Jakarta'))->toDateString();

        return [
            'period' => ['start_date' => $startDate, 'end_date' => $endDate],
            'court_type' => $courtType,
            'verified_revenue' => round(array_sum($revenueByPaymentType), 2),
            'revenue_by_payment_type' => $revenueByPaymentType,
            'revenue_by_court_type' => $revenueByCourtType,
            'occupancy' => $occupancy,
            'active_memberships' => $this->activeMembershipCount($endDate),
            'bookings_today' => $this->bookingsForDate($today, $courtType)->all(),
        ];
    }

    /**
     * Returns bookings for the requested date, including their court and member.
     *
     * @return Collection<int, Booking>
     */
    public function bookingsForDate(string $date, ?string $courtType = null): Collection
    {
        VenuePricingRules::validateDate($date);
        $courtType = $this->validateCourtType($courtType);

        return Booking::query()
            ->with(['user', 'court', 'membership', 'payments'])
            ->whereDate('booking_date', $date)
            ->when(
                $courtType !== null,
                static fn (Builder $query) => $query->whereHas(
                    'court',
                    static fn (Builder $courtQuery) => $courtQuery->where('type', $courtType),
                ),
            )
            ->orderBy('start_hour')
            ->orderBy('court_id')
            ->get();
    }

    /**
     * @return Builder<Payment>
     */
    public function verifiedTransactions(
        string $startDate,
        string $endDate,
        ?string $courtType = null,
    ): Builder {
        $start = VenuePricingRules::validateDate($startDate);
        $end = VenuePricingRules::validateDate($endDate);

        if ($end < $start) {
            throw new SportVenueException(
                'Tanggal akhir laporan tidak boleh sebelum tanggal awal.',
                'INVALID_REPORT_DATE_RANGE',
                ['startDate' => $startDate, 'endDate' => $endDate],
            );
        }

        $courtType = $this->validateCourtType($courtType);

        return Payment::query()
            ->with(['booking.user', 'booking.court'])
            ->where('status', 'verified')
            ->whereNotNull('paid_at')
            ->whereBetween('paid_at', [$startDate.' 00:00:00', $endDate.' 23:59:59'])
            ->whereHas('booking.court', static function (Builder $query) use ($courtType): void {
                if ($courtType !== null) {
                    $query->where('type', $courtType);
                }
            });
    }

    /**
     * @return array{
     *     day: array{booked_hours: int, capacity_hours: int, percent: float},
     *     night: array{booked_hours: int, capacity_hours: int, percent: float}
     * }
     */
    private function calculateOccupancy(
        DateTimeImmutable $startDate,
        DateTimeImmutable $endDate,
        ?string $courtType,
    ): array {
        $courtQuery = Court::query()->where('status', 'active');
        if ($courtType !== null) {
            $courtQuery->where('type', $courtType);
        }

        $courtCount = $courtQuery->count();
        $dayCount = (int) $startDate->diff($endDate)->days + 1;
        $dayCapacity = $courtCount * $dayCount * (
            VenuePricingRules::NIGHT_START_HOUR - VenuePricingRules::OPENING_HOUR
        );
        $nightCapacity = $courtCount * $dayCount * (
            VenuePricingRules::CLOSING_HOUR - VenuePricingRules::NIGHT_START_HOUR
        );

        $bookings = Booking::query()
            ->with('court:id,type')
            ->whereDate('booking_date', '>=', $startDate->format('Y-m-d'))
            ->whereDate('booking_date', '<=', $endDate->format('Y-m-d'))
            ->whereIn('booking_status', ['pending', 'confirmed', 'completed'])
            ->whereHas('court', static function (Builder $query) use ($courtType): void {
                $query->where('status', 'active');

                if ($courtType !== null) {
                    $query->where('type', $courtType);
                }
            })
            ->get(['id', 'court_id', 'start_hour', 'end_hour']);

        $dayBooked = 0;
        $nightBooked = 0;

        foreach ($bookings as $booking) {
            $startHour = (int) $booking->start_hour;
            $endHour = (int) $booking->end_hour;
            $dayBooked += max(
                0,
                min($endHour, VenuePricingRules::NIGHT_START_HOUR)
                    - max($startHour, VenuePricingRules::OPENING_HOUR),
            );
            $nightBooked += max(
                0,
                min($endHour, VenuePricingRules::CLOSING_HOUR)
                    - max($startHour, VenuePricingRules::NIGHT_START_HOUR),
            );
        }

        return [
            'day' => $this->occupancyPeriod($dayBooked, $dayCapacity),
            'night' => $this->occupancyPeriod($nightBooked, $nightCapacity),
        ];
    }

    /**
     * @return array{booked_hours: int, capacity_hours: int, percent: float}
     */
    private function occupancyPeriod(int $bookedHours, int $capacityHours): array
    {
        return [
            'booked_hours' => $bookedHours,
            'capacity_hours' => $capacityHours,
            'percent' => $capacityHours === 0
                ? 0.0
                : round(($bookedHours / $capacityHours) * 100, 2),
        ];
    }

    private function activeMembershipCount(string $asOfDate): int
    {
        return Membership::query()
            ->where('status', 'active')
            ->whereDate('start_date', '<=', $asOfDate)
            ->where(static function (Builder $query) use ($asOfDate): void {
                $query->whereNull('end_date')
                    ->orWhereDate('end_date', '>=', $asOfDate);
            })
            ->count();
    }

    /**
     * @param  array<string, float>  $values
     * @return array<string, float>
     */
    private function roundValues(array $values): array
    {
        foreach ($values as $key => $value) {
            $values[$key] = round($value, 2);
        }

        return $values;
    }

    private function validateCourtType(?string $courtType): ?string
    {
        if ($courtType === null) {
            return null;
        }

        $courtType = strtolower(trim($courtType));

        if (! in_array($courtType, ['futsal', 'badminton', 'padel'], true)) {
            throw new SportVenueException(
                'Jenis lapangan laporan tidak dikenal.',
                'INVALID_COURT_TYPE',
                ['courtType' => $courtType],
            );
        }

        return $courtType;
    }
}
