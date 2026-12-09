<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Billing\BookingBill;
use App\Domain\Courts\BadmintonCourt;
use App\Domain\Courts\FutsalCourt;
use App\Domain\Courts\PadelCourt;
use App\Domain\Courts\SportCourt;
use App\Domain\Courts\SportCourtFactory;
use App\Domain\Membership\RoutineMemberPlan;
use App\Domain\Schedule\TimeSlotRange;
use App\Domain\Support\VenuePricingRules;
use App\Exceptions\Domain\CourtScheduleConflictException;
use App\Exceptions\Domain\CourtUnavailableException;
use App\Exceptions\Domain\InsufficientDownPaymentException;
use App\Exceptions\Domain\InvalidOperatingHourException;
use App\Exceptions\Domain\SportVenueException;
use App\Interfaces\DownPaymentCalculableInterface;
use App\Interfaces\DynamicPricingInterface;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/**
 * Verifies pure domain pricing, schedule, membership, and billing behavior.
 */
final class PboDomainTest extends TestCase
{
    public function test_sport_court_is_an_abstract_class_and_pricing_rules_are_final(): void
    {
        self::assertTrue((new \ReflectionClass(SportCourt::class))->isAbstract());
        self::assertTrue((new \ReflectionClass(VenuePricingRules::class))->isFinal());
        self::assertTrue(
            (new \ReflectionMethod(SportCourt::class, 'getCourtIdentifier'))->isFinal(),
        );
    }

    public function test_court_types_apply_polymorphic_prices_and_deposit_rates(): void
    {
        $courts = [
            new FutsalCourt('F-01', 'Futsal Utama', 100000.0, 150000.0, 'interlock'),
            new BadmintonCourt('B-01', 'Badminton Utama', 100000.0, 150000.0),
            new PadelCourt('P-01', 'Padel Utama', 100000.0, 150000.0, true, true),
        ];

        $prices = array_map(
            static fn (SportCourt $court): float => $court->calculateSessionPrice(18, 2),
            $courts,
        );
        $downPaymentRates = array_map(
            static fn (SportCourt $court): float => $court->getMinimumDownPaymentRate(),
            $courts,
        );

        self::assertSame([350000.0, 270000.0, 435000.0], $prices);
        self::assertSame([0.50, 0.30, 0.50], $downPaymentRates);
        self::assertSame([10, 4, 4], array_map(
            static fn (SportCourt $court): int => $court->getRecommendedCapacity(),
            $courts,
        ));
        self::assertSame(
            'BWF',
            (new BadmintonCourt('B-02', 'Badminton BWF', 80000.0, 90000.0, 'BWF'))->getCarpetGrade(),
        );
    }

    public function test_futsal_applies_floor_multiplier_lighting_and_weekend_surcharge(): void
    {
        $court = new FutsalCourt('F-02', 'Futsal Weekend', 100000.0, 150000.0, 'vinyl');

        $weekdayPrice = $court->calculateSessionPrice(18, 2);
        $weekendPrice = $court->calculateSessionPrice(18, 2, true);

        self::assertSame(395000.0, $weekdayPrice);
        self::assertSame(454250.0, $weekendPrice);
    }

    public function test_booking_bill_applies_member_discount_and_minimum_deposit(): void
    {
        $court = new FutsalCourt('F-03', 'Futsal Member', 100000.0, 150000.0, 'interlock');
        $slot = new TimeSlotRange(18, 20, new DateTimeImmutable('2026-12-12'));
        $memberPlan = new RoutineMemberPlan('Silver');

        $bill = new BookingBill($court, $slot, $memberPlan);

        self::assertSame(402500.0, $bill->getSubtotal());
        self::assertSame(20125.0, $bill->getMemberDiscount());
        self::assertSame(382375.0, $bill->getGrandTotal());
        self::assertSame(191188.0, $bill->getRequiredDownPayment());
        self::assertSame(191187.0, $bill->getRemainingBalance());
        self::assertSame(0, $memberPlan->getUsedHours());
    }

    public function test_time_slot_detects_only_same_day_intersections(): void
    {
        $date = new DateTimeImmutable('2026-12-09');
        $first = new TimeSlotRange(10, 12, $date);
        $overlapping = new TimeSlotRange(11, 13, $date);
        $adjacent = new TimeSlotRange(12, 14, $date);
        $otherDay = new TimeSlotRange(11, 13, new DateTimeImmutable('2026-12-10'));

        self::assertTrue($first->overlapsWith($overlapping));
        self::assertFalse($first->overlapsWith($adjacent));
        self::assertFalse($first->overlapsWith($otherDay));
        self::assertSame(2, $first->getDurationHours());
        self::assertSame('10:00-12:00', $first->getFormattedTimeRange());

        try {
            $first->assertNoOverlapWith($overlapping);
            self::fail('Expected the overlapping range to raise a domain exception.');
        } catch (CourtScheduleConflictException $exception) {
            self::assertSame('COURT_SCHEDULE_CONFLICT', $exception->getErrorCode());
            self::assertSame([10, 12], $exception->getContext()['requestedRange']);
        }
    }

    public function test_schedule_validation_and_factory_reject_invalid_values(): void
    {
        try {
            new TimeSlotRange(5, 7, new DateTimeImmutable('2026-12-09'));
            self::fail('Expected an invalid operating hour exception.');
        } catch (InvalidOperatingHourException $exception) {
            self::assertSame('INVALID_OPERATING_HOUR', $exception->getErrorCode());
            self::assertSame(5, $exception->getContext()['startHour']);
        }

        self::assertFalse(VenuePricingRules::validateOperationalHours(6, 6));
        self::assertTrue(VenuePricingRules::validateOperationalHours(6, 23));
        self::assertFalse(VenuePricingRules::isWeekendDate('2026-12-09'));
        self::assertTrue(VenuePricingRules::isWeekendDate('2026-12-12'));
    }

    public function test_factory_returns_the_requested_child_class(): void
    {
        self::assertInstanceOf(
            BadmintonCourt::class,
            SportCourtFactory::create('BADMINTON', 'B-02', 'Badminton Factory', 80000.0, 90000.0),
        );

        $this->expectException(InvalidArgumentException::class);
        SportCourtFactory::create('tennis', 'T-01', 'Unsupported', 80000.0, 90000.0);
    }

    public function test_member_quota_controls_discount_eligibility(): void
    {
        $plan = new RoutineMemberPlan('Gold', usedHours: 14);

        self::assertTrue($plan->hasRemainingQuota(2));
        self::assertFalse($plan->hasRemainingQuota(3));
        self::assertSame(10000.0, $plan->calculateMemberDiscount(100000.0));

        $plan->recordUsage(2);

        self::assertSame(16, $plan->getUsedHours());
        self::assertFalse($plan->hasRemainingQuota(1));
    }

    public function test_debug_lifecycle_is_recorded_only_when_enabled(): void
    {
        SportCourt::clearLifecycleLog();

        $court = new FutsalCourt(
            'F-04',
            'Futsal Lifecycle',
            100000.0,
            120000.0,
            debugLifecycle: true,
        );
        unset($court);

        $lifecycleLog = SportCourt::getLifecycleLog();

        self::assertCount(1, $lifecycleLog);
        self::assertSame('F-04', $lifecycleLog[0]['courtCode']);
        self::assertSame('Futsal', $lifecycleLog[0]['type']);
        self::assertGreaterThanOrEqual(0.0, $lifecycleLog[0]['durationSeconds']);

        SportCourt::clearLifecycleLog();
    }

    public function test_court_constructor_rejects_negative_rates(): void
    {
        try {
            new FutsalCourt('F-05', 'Invalid Rate', -1.0, 120000.0);
            self::fail('Expected invalid court configuration to raise a domain exception.');
        } catch (SportVenueException $exception) {
            self::assertSame('INVALID_COURT_RATE', $exception->getErrorCode());
            self::assertSame('Tarif siang', $exception->getContext()['label']);
        }
    }

    public function test_unavailable_courts_and_insufficient_down_payments_are_domain_errors(): void
    {
        $inactiveCourt = new FutsalCourt(
            'F-06',
            'Futsal Maintenance',
            100000.0,
            120000.0,
            isActive: false,
        );
        $slot = new TimeSlotRange(10, 11, new DateTimeImmutable('2026-12-09'));

        try {
            new BookingBill($inactiveCourt, $slot);
            self::fail('Expected an unavailable court exception.');
        } catch (CourtUnavailableException $exception) {
            self::assertSame('COURT_UNAVAILABLE', $exception->getErrorCode());
            self::assertSame('F-06', $exception->getContext()['courtIdentifier']);
        }

        $bill = new BookingBill(
            new FutsalCourt('F-07', 'Futsal DP', 100000.0, 120000.0),
            $slot,
        );

        try {
            $bill->calculateRemainingBalance($bill->getGrandTotal(), 1.0);
            self::fail('Expected an insufficient deposit exception.');
        } catch (InsufficientDownPaymentException $exception) {
            self::assertSame('INSUFFICIENT_DOWN_PAYMENT', $exception->getErrorCode());
            self::assertSame(50000.0, $exception->getContext()['requiredAmount']);
            self::assertSame(1.0, $exception->getContext()['paidAmount']);
        }
    }

    public function test_interfaces_traits_static_rules_and_booking_code_are_integrated(): void
    {
        $court = new FutsalCourt('F-08', 'Futsal Format', 100000.0, 120000.0);
        $slot = new TimeSlotRange(10, 12, new DateTimeImmutable('2026-12-09'));
        $bill = new BookingBill($court, $slot);

        self::assertInstanceOf(DynamicPricingInterface::class, $court);
        self::assertInstanceOf(DownPaymentCalculableInterface::class, $bill);
        self::assertSame('F-08', $court->getCourtIdentifier());
        self::assertSame([
            'dayHours' => 2,
            'nightHours' => 0,
            'dayCost' => 200000.0,
            'nightCost' => 0.0,
        ], $court->getDayNightBreakdown(10, 2));
        self::assertTrue($court->isPeakHour(18));
        self::assertFalse($court->isPeakHour(22));
        self::assertSame('Rp 200.000', $bill->formatRupiah(200000.0));
        self::assertSame('10:00-12:00', $bill->getFormattedInvoiceSummary()['timeRange']);
        self::assertMatchesRegularExpression(
            '/^SV-FUT-20261209-[A-F0-9]{4}$/',
            $bill->getBookingCode(),
        );
        self::assertSame(
            $bill->getRequiredDownPayment(),
            $bill->calculateRequiredDownPayment($bill->getGrandTotal()),
        );
        self::assertSame(0.0, $bill->calculateRemainingBalance(
            $bill->getGrandTotal(),
            $bill->getGrandTotal(),
        ));

        $secondBill = new BookingBill($court, $slot);
        self::assertNotSame($bill->getBookingCode(), $secondBill->getBookingCode());

        try {
            $court->calculateSessionPrice(10, 0);
            self::fail('Expected invalid pricing hours to raise a domain exception.');
        } catch (InvalidOperatingHourException $exception) {
            self::assertSame('INVALID_OPERATING_HOUR', $exception->getErrorCode());
        }
    }

    public function test_dynamic_pricing_breakdown_splits_a_session_at_night_start(): void
    {
        $court = new FutsalCourt('F-09', 'Futsal Breakdown', 100000.0, 150000.0);

        self::assertSame([
            'dayHours' => 1,
            'nightHours' => 2,
            'dayCost' => 100000.0,
            'nightCost' => 350000.0,
        ], $court->getDayNightBreakdown(16, 3));
    }
}
