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
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/**
 * Verifies pure domain pricing, schedule, membership, and billing behavior.
 */
final class CourtDomainTest extends TestCase
{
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
    }

    public function test_schedule_validation_and_factory_reject_invalid_values(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new TimeSlotRange(5, 7, new DateTimeImmutable('2026-12-09'));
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
        $this->expectException(InvalidArgumentException::class);
        new FutsalCourt('F-05', 'Invalid Rate', -1.0, 120000.0);
    }
}
