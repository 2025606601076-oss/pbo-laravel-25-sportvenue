<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Exceptions\Domain\CourtScheduleConflictException;
use App\Exceptions\Domain\InsufficientDownPaymentException;
use App\Models\Court;
use App\Models\Membership;
use App\Models\Payment;
use App\Models\User;
use App\Services\BookingService;
use App\Services\PaymentService;
use App\Services\ReportService;
use Database\Seeders\SportVenueDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ServiceLayerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SportVenueDemoSeeder::class);
    }

    public function test_booking_service_detects_conflicts_and_creates_bookings(): void
    {
        $service = $this->app->make(BookingService::class);
        $court = Court::where('code', 'FUT-01')->firstOrFail();
        $member = User::where('email', 'member1@sportvenue.test')->firstOrFail();

        self::assertFalse($service->checkAvailability($court, '2026-12-12', 9, 1));
        $this->expectException(CourtScheduleConflictException::class);
        $service->createBooking($member, [
            'court_id' => $court->id,
            'booking_date' => '2026-12-12',
            'start_hour' => 9,
            'duration_hours' => 1,
        ]);
    }

    public function test_booking_service_consumes_membership_quota_atomically(): void
    {
        $service = $this->app->make(BookingService::class);
        $court = Court::where('code', 'FUT-01')->firstOrFail();
        $member = User::where('email', 'member1@sportvenue.test')->firstOrFail();
        $membership = Membership::where('user_id', $member->id)->firstOrFail();
        $initialUsedHours = (int) $membership->used_hours;

        $booking = $service->createBooking($member, [
            'court_id' => $court->id,
            'membership_id' => $membership->id,
            'booking_date' => '2026-12-15',
            'start_hour' => 10,
            'duration_hours' => 2,
        ]);

        self::assertSame('pending', $booking->booking_status);
        self::assertSame($initialUsedHours + 2, (int) $membership->fresh()->used_hours);
        self::assertSame($membership->id, $booking->membership_id);

        $cancelled = $service->changeStatus($booking, 'cancelled');
        self::assertSame('cancelled', $cancelled->booking_status);
        self::assertSame($initialUsedHours, (int) $membership->fresh()->used_hours);
    }

    public function test_payment_service_validates_dp_and_verifies_dp_then_settlement(): void
    {
        $bookingService = $this->app->make(BookingService::class);
        $paymentService = $this->app->make(PaymentService::class);
        $court = Court::where('code', 'FUT-02')->firstOrFail();
        $member = User::where('email', 'member2@sportvenue.test')->firstOrFail();
        $staff = User::where('email', 'staff@sportvenue.test')->firstOrFail();
        $booking = $bookingService->createBooking($member, [
            'court_id' => $court->id,
            'booking_date' => '2026-12-16',
            'start_hour' => 10,
            'duration_hours' => 1,
        ]);
        $minimumDp = (float) $booking->min_dp_amount;

        try {
            $paymentService->submitPayment($booking, [
                'payment_type' => 'dp',
                'payment_method' => 'transfer_bank',
                'amount' => $minimumDp - 1,
            ]);
            self::fail('Nominal DP di bawah minimum harus ditolak.');
        } catch (InsufficientDownPaymentException) {
            self::assertSame(0, Payment::where('booking_id', $booking->id)->count());
        }

        $dpPayment = $paymentService->submitPayment($booking, [
            'payment_type' => 'dp',
            'payment_method' => 'transfer_bank',
            'amount' => $minimumDp,
        ]);
        self::assertSame('pending', $dpPayment->status);

        $verifiedDp = $paymentService->verifyPayment($dpPayment, $staff, true);
        self::assertSame('verified', $verifiedDp->status);
        self::assertSame('dp_paid', $verifiedDp->booking->payment_status);
        self::assertSame('confirmed', $verifiedDp->booking->booking_status);

        $remaining = (float) $booking->fresh()->total_price - $minimumDp;
        $settlement = $paymentService->submitPayment($booking->fresh(), [
            'payment_type' => 'settlement',
            'payment_method' => 'qris',
            'amount' => $remaining,
        ]);
        $verifiedSettlement = $paymentService->verifyPayment($settlement, $staff, true);

        self::assertSame('verified', $verifiedSettlement->status);
        self::assertSame('paid_full', $verifiedSettlement->booking->payment_status);
        self::assertEquals((float) $booking->total_price, (float) $verifiedSettlement->booking->paid_amount);
    }

    public function test_report_service_aggregates_verified_revenue_and_occupancy(): void
    {
        $metrics = $this->app->make(ReportService::class)->getDashboardMetrics(
            '2026-12-01',
            '2026-12-31',
        );

        self::assertSame(1021900.0, $metrics['verified_revenue']);
        self::assertSame(657670.0, $metrics['revenue_by_payment_type']['dp']);
        self::assertSame(139230.0, $metrics['revenue_by_payment_type']['settlement']);
        self::assertSame(225000.0, $metrics['revenue_by_payment_type']['full']);
        self::assertSame(598000.0, $metrics['revenue_by_court_type']['futsal']);
        self::assertGreaterThan(0, $metrics['occupancy']['day']['booked_hours']);
        self::assertGreaterThan(0, $metrics['occupancy']['night']['booked_hours']);
        self::assertSame(3, $metrics['active_memberships']);

        $singleDayMetrics = $this->app->make(ReportService::class)->getDashboardMetrics(
            '2026-12-12',
            '2026-12-12',
        );
        self::assertGreaterThan(0, $singleDayMetrics['occupancy']['day']['booked_hours']);
    }
}
