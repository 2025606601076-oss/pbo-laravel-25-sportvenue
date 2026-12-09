<?php

declare(strict_types=1);

namespace App\Services;

use App\Domain\Billing\BookingBill;
use App\Domain\Membership\RoutineMemberPlan;
use App\Domain\Schedule\TimeSlotRange;
use App\Domain\Support\VenuePricingRules;
use App\Exceptions\Domain\CourtScheduleConflictException;
use App\Exceptions\Domain\CourtUnavailableException;
use App\Exceptions\Domain\InvalidOperatingHourException;
use App\Exceptions\Domain\SportVenueException;
use App\Interfaces\DynamicPricingInterface;
use App\Models\Booking;
use App\Models\Court;
use App\Models\Membership;
use App\Models\User;
use DateTimeImmutable;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Facades\Validator;

/**
 * Coordinates booking availability and pure-domain price calculations.
 */
final class BookingService
{
    public function __construct(
        private DatabaseManager $database,
    ) {}

    /**
     * Checks pending and confirmed bookings for an overlap.
     *
     * @throws CourtUnavailableException
     * @throws InvalidOperatingHourException
     */
    public function checkAvailability(
        Court $court,
        string $date,
        int $startHour,
        int $durationHours,
        ?int $ignoreBookingId = null,
    ): bool {
        $this->assertCourtAvailable($court);
        $requestedSlot = $this->createTimeSlot($date, $startHour, $durationHours);

        $conflictingBookings = Booking::query()
            ->where('court_id', $court->getKey())
            ->whereDate('booking_date', $date)
            ->whereIn('booking_status', ['pending', 'confirmed'])
            ->where('start_hour', '<', $requestedSlot->getEndHour())
            ->where('end_hour', '>', $requestedSlot->getStartHour())
            ->when(
                $ignoreBookingId !== null,
                static fn ($query) => $query->whereKeyNot($ignoreBookingId),
            )
            ->get(['id', 'booking_date', 'start_hour', 'end_hour']);

        foreach ($conflictingBookings as $booking) {
            $existingSlot = new TimeSlotRange(
                (int) $booking->start_hour,
                (int) $booking->end_hour,
                (new DateTimeImmutable((string) $booking->booking_date))->format('Y-m-d'),
            );

            if ($requestedSlot->overlapsWith($existingSlot)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array{
     *     day_hours: int,
     *     night_hours: int,
     *     day_cost: float,
     *     night_cost: float,
     *     weekend_surcharge: float,
     *     subtotal: float,
     *     member_discount: float,
     *     total_price: float,
     *     min_dp_amount: float
     * }
     *
     * @throws CourtUnavailableException
     * @throws InvalidOperatingHourException
     */
    public function simulatePrice(
        Court $court,
        string $date,
        int $startHour,
        int $durationHours,
        ?Membership $membership = null,
    ): array {
        $this->assertCourtAvailable($court);
        $timeSlot = $this->createTimeSlot($date, $startHour, $durationHours);
        $domainCourt = $court->toDomainObject();
        $memberPlan = $membership === null
            ? null
            : $this->createMemberPlan($membership, $court, $date);
        $bill = new BookingBill($domainCourt, $timeSlot, $memberPlan);

        /** @var DynamicPricingInterface $dynamicPricing */
        $dynamicPricing = $domainCourt;
        $breakdown = $dynamicPricing->getDayNightBreakdown($startHour, $durationHours);
        $isWeekend = VenuePricingRules::isWeekendDate($date);
        $weekdayPrice = $dynamicPricing->calculateSessionPrice($startHour, $durationHours);
        $weekendPrice = $dynamicPricing->calculateSessionPrice($startHour, $durationHours, true);

        return [
            'day_hours' => $breakdown['dayHours'],
            'night_hours' => $breakdown['nightHours'],
            'day_cost' => $breakdown['dayCost'],
            'night_cost' => $breakdown['nightCost'],
            'weekend_surcharge' => $isWeekend ? round(max(0.0, $weekendPrice - $weekdayPrice), 2) : 0.0,
            'subtotal' => $bill->getSubtotal(),
            'member_discount' => $bill->getMemberDiscount(),
            'total_price' => $bill->getGrandTotal(),
            'min_dp_amount' => $bill->getRequiredDownPayment(),
        ];
    }

    /**
     * Creates a booking atomically and consumes routine-member quota.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws CourtScheduleConflictException
     * @throws CourtUnavailableException
     * @throws InvalidOperatingHourException
     */
    public function createBooking(User $user, array $data): Booking
    {
        $validated = Validator::make($data, [
            'court_id' => ['required', 'integer', 'exists:courts,id'],
            'membership_id' => ['nullable', 'integer', 'exists:memberships,id'],
            'booking_date' => ['required', 'string'],
            'start_hour' => ['required', 'integer'],
            'duration_hours' => ['required', 'integer'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ])->validate();

        if (! $user->is_active) {
            throw new SportVenueException(
                'Akun yang tidak aktif tidak dapat membuat reservasi.',
                'USER_UNAVAILABLE',
                ['userId' => $user->getKey()],
            );
        }

        return $this->database->connection()->transaction(function () use ($user, $validated): Booking {
            $court = Court::query()
                ->lockForUpdate()
                ->findOrFail((int) $validated['court_id']);
            $this->assertCourtAvailable($court);

            $bookingDate = (string) $validated['booking_date'];
            $startHour = (int) $validated['start_hour'];
            $durationHours = (int) $validated['duration_hours'];
            $timeSlot = $this->createTimeSlot($bookingDate, $startHour, $durationHours);

            if (! $this->checkAvailability($court, $bookingDate, $startHour, $durationHours)) {
                throw new CourtScheduleConflictException([
                    'courtId' => $court->getKey(),
                    'courtCode' => $court->code,
                    'bookingDate' => $bookingDate,
                    'startHour' => $startHour,
                    'endHour' => $timeSlot->getEndHour(),
                ]);
            }

            $membership = isset($validated['membership_id'])
                ? Membership::query()
                    ->lockForUpdate()
                    ->findOrFail((int) $validated['membership_id'])
                : null;
            $memberPlan = $membership === null
                ? null
                : $this->createMemberPlan($membership, $court, $bookingDate, $user);

            if ($memberPlan !== null && ! $memberPlan->hasRemainingQuota($durationHours)) {
                throw new SportVenueException(
                    'Kuota member tidak mencukupi untuk durasi reservasi.',
                    'MEMBERSHIP_QUOTA_EXCEEDED',
                    [
                        'membershipId' => $membership->getKey(),
                        'requestedHours' => $durationHours,
                        'usedHours' => $memberPlan->getUsedHours(),
                        'monthlyQuotaHours' => $memberPlan->getMonthlyQuotaHours(),
                    ],
                );
            }

            $domainCourt = $court->toDomainObject();
            $bill = new BookingBill($domainCourt, $timeSlot, $memberPlan);

            /** @var DynamicPricingInterface $dynamicPricing */
            $dynamicPricing = $domainCourt;
            $breakdown = $dynamicPricing->getDayNightBreakdown($startHour, $durationHours);
            $billData = $bill->toArray();

            $booking = Booking::query()->create([
                'booking_code' => $bill->getBookingCode(),
                'user_id' => $user->getKey(),
                'court_id' => $court->getKey(),
                'membership_id' => $membership?->getKey(),
                'booking_date' => $bookingDate,
                'start_hour' => $startHour,
                'end_hour' => $timeSlot->getEndHour(),
                'duration_hours' => $durationHours,
                'day_hours' => $breakdown['dayHours'],
                'night_hours' => $breakdown['nightHours'],
                'subtotal' => $billData['subtotal'],
                'member_discount' => $billData['memberDiscount'],
                'total_price' => $billData['grandTotal'],
                'min_dp_amount' => $billData['requiredDownPayment'],
                'paid_amount' => 0,
                'payment_status' => 'unpaid',
                'booking_status' => 'pending',
                'notes' => $validated['notes'] ?? null,
            ]);

            if ($membership !== null && $memberPlan !== null) {
                $memberPlan->recordUsage($durationHours);
                $membership->used_hours = $memberPlan->getUsedHours();
                $membership->save();
            }

            return $booking->load(['court', 'membership']);
        });
    }

    /**
     * Applies allowed booking state transitions and restores member quota on cancellation.
     *
     * @throws SportVenueException
     */
    public function changeStatus(Booking $booking, string $status): Booking
    {
        if (! in_array($status, ['confirmed', 'completed', 'cancelled'], true)) {
            throw new SportVenueException(
                'Status reservasi yang diminta tidak valid.',
                'INVALID_BOOKING_STATUS',
                ['status' => $status],
            );
        }

        return $this->database->connection()->transaction(function () use ($booking, $status): Booking {
            $lockedBooking = Booking::query()
                ->lockForUpdate()
                ->findOrFail($booking->getKey());
            $allowedTransitions = [
                'pending' => ['confirmed', 'cancelled'],
                'confirmed' => ['completed', 'cancelled'],
                'completed' => [],
                'cancelled' => [],
            ];

            if (! in_array($status, $allowedTransitions[$lockedBooking->booking_status] ?? [], true)) {
                throw new SportVenueException(
                    'Perubahan status reservasi tidak diizinkan dari status saat ini.',
                    'INVALID_BOOKING_STATUS_TRANSITION',
                    [
                        'bookingId' => $lockedBooking->getKey(),
                        'from' => $lockedBooking->booking_status,
                        'to' => $status,
                    ],
                );
            }

            if ($status === 'completed' && $lockedBooking->payment_status !== 'paid_full') {
                throw new SportVenueException(
                    'Reservasi hanya dapat diselesaikan setelah tagihan lunas.',
                    'BOOKING_NOT_FULLY_PAID',
                    ['bookingId' => $lockedBooking->getKey()],
                );
            }

            if ($status === 'cancelled' && $lockedBooking->membership_id !== null) {
                $membership = Membership::query()
                    ->lockForUpdate()
                    ->find($lockedBooking->membership_id);

                if ($membership !== null) {
                    $membership->used_hours = max(
                        0,
                        (int) $membership->used_hours - (int) $lockedBooking->duration_hours,
                    );
                    $membership->save();
                }
            }

            $lockedBooking->booking_status = $status;
            $lockedBooking->save();

            return $lockedBooking->load(['court', 'membership']);
        });
    }

    /**
     * Builds hourly availability for every court, including maintenance status.
     *
     * @return array{
     *     date: string,
     *     slots: list<int>,
     *     courts: list<array{
     *         id: int,
     *         code: string,
     *         name: string,
     *         type: string,
     *         status: string,
     *         slots: list<array{start_hour: int, end_hour: int, available: bool}>
     *     }>
     * }
     */
    public function getDailyScheduleGrid(string $date, ?string $courtType = null): array
    {
        VenuePricingRules::validateDate($date);
        $courtType = $courtType === null ? null : strtolower(trim($courtType));

        if ($courtType !== null && ! in_array($courtType, ['futsal', 'badminton', 'padel'], true)) {
            throw new SportVenueException(
                'Jenis lapangan tidak dikenal untuk filter jadwal.',
                'INVALID_COURT_TYPE',
                ['courtType' => $courtType],
            );
        }

        $courts = Court::query()
            ->with(['bookings' => static function ($query) use ($date): void {
                $query->whereDate('booking_date', $date)
                    ->whereIn('booking_status', ['pending', 'confirmed'])
                    ->orderBy('start_hour');
            }])
            ->when($courtType !== null, static fn ($query) => $query->where('type', $courtType))
            ->orderBy('type')
            ->orderBy('code')
            ->get();

        $slots = range(
            VenuePricingRules::OPENING_HOUR,
            VenuePricingRules::CLOSING_HOUR - 1,
        );

        return [
            'date' => $date,
            'slots' => $slots,
            'courts' => $courts->map(static function (Court $court) use ($slots): array {
                $courtSlots = [];

                foreach ($slots as $hour) {
                    $isBooked = $court->bookings->contains(
                        static fn (Booking $booking): bool => $booking->start_hour <= $hour
                            && $booking->end_hour > $hour,
                    );

                    $courtSlots[] = [
                        'start_hour' => $hour,
                        'end_hour' => $hour + 1,
                        'available' => $court->status === 'active' && ! $isBooked,
                    ];
                }

                return [
                    'id' => (int) $court->getKey(),
                    'code' => $court->code,
                    'name' => $court->name,
                    'type' => $court->type,
                    'status' => $court->status,
                    'slots' => $courtSlots,
                ];
            })->all(),
        ];
    }

    private function assertCourtAvailable(Court $court): void
    {
        if ($court->status !== 'active') {
            throw new CourtUnavailableException((string) $court->code, (string) $court->name);
        }
    }

    private function createTimeSlot(
        string $date,
        int $startHour,
        int $durationHours,
    ): TimeSlotRange {
        if (
            $durationHours < 1
            || $startHour < VenuePricingRules::OPENING_HOUR
            || $startHour >= VenuePricingRules::CLOSING_HOUR
            || $durationHours > VenuePricingRules::CLOSING_HOUR - $startHour
        ) {
            throw new InvalidOperatingHourException(
                'Sesi harus berdurasi positif dan berada pada jam operasional 06:00–23:00.',
                ['startHour' => $startHour, 'durationHours' => $durationHours],
            );
        }

        return new TimeSlotRange($startHour, $startHour + $durationHours, $date);
    }

    private function createMemberPlan(
        Membership $membership,
        Court $court,
        string $date,
        ?User $user = null,
    ): RoutineMemberPlan {
        $bookingDate = VenuePricingRules::validateDate($date);
        $validPeriod = $membership->status === 'active'
            && $membership->start_date->format('Y-m-d') <= $bookingDate->format('Y-m-d')
            && (
                $membership->end_date === null
                || $membership->end_date->format('Y-m-d') >= $bookingDate->format('Y-m-d')
            );
        $belongsToUser = $user === null || (int) $membership->user_id === (int) $user->getKey();
        $belongsToCourt = $membership->court_id === null
            || (int) $membership->court_id === (int) $court->getKey();

        if (! $validPeriod || ! $belongsToUser || ! $belongsToCourt) {
            throw new SportVenueException(
                'Membership tidak aktif atau tidak berlaku untuk reservasi ini.',
                'MEMBERSHIP_NOT_APPLICABLE',
                [
                    'membershipId' => $membership->getKey(),
                    'userId' => $user?->getKey(),
                    'courtId' => $court->getKey(),
                    'bookingDate' => $date,
                ],
            );
        }

        $memberPlan = new RoutineMemberPlan(
            $membership->plan_name,
            (float) $membership->discount_percent / 100,
            (int) $membership->monthly_quota_hours,
            (int) $membership->used_hours,
        );

        return $memberPlan;
    }
}
