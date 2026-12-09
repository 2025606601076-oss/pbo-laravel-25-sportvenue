<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Courts\FutsalCourt;
use App\Models\Booking;
use App\Models\Court;
use App\Models\Membership;
use App\Models\Payment;
use App\Models\PricingRule;
use App\Models\User;
use Database\Seeders\SportVenueDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Verifies the demo database graph and Eloquent-to-domain adapter.
 */
final class DatabaseRelationshipsTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_models_expose_the_expected_relationships(): void
    {
        $this->seed(SportVenueDemoSeeder::class);

        self::assertSame(5, User::count());
        self::assertSame(6, Court::count());
        self::assertSame(3, PricingRule::count());
        self::assertSame(3, Membership::count());
        self::assertSame(6, Booking::count());
        self::assertSame(6, Payment::count());
        self::assertSame(1, User::where('role', 'admin')->count());
        self::assertSame(1, User::where('role', 'staff')->count());
        self::assertSame(3, User::where('role', 'member')->count());
        self::assertSame(1, Booking::where('payment_status', 'dp_paid')->count());
        self::assertSame(2, Booking::where('payment_status', 'paid_full')->count());
        self::assertSame(1, Booking::where('booking_status', 'completed')->count());
        self::assertSame(1, Payment::where('status', 'pending')->count());
        self::assertSame(1, Payment::where('status', 'rejected')->count());

        $member = User::where('email', 'member1@sportvenue.test')->firstOrFail();
        self::assertCount(2, $member->bookings);
        self::assertCount(1, $member->memberships);
        self::assertSame($member->id, $member->memberships->first()->user->id);
        self::assertSame('FUT-01', $member->memberships->first()->court->code);

        $staff = User::where('email', 'staff@sportvenue.test')->firstOrFail();
        self::assertCount(5, $staff->payments);

        $court = Court::with('pricingRule')->where('code', 'FUT-01')->firstOrFail();
        self::assertCount(1, $court->bookings);
        self::assertCount(1, $court->memberships);
        self::assertSame('futsal', $court->pricingRule->court_type);
        self::assertSame(
            2,
            PricingRule::where('court_type', 'futsal')->firstOrFail()->courts()->count(),
        );

        $booking = Booking::with(['membership', 'payments.user'])
            ->where('booking_code', 'SV-BAD-20261213-0001')
            ->firstOrFail();
        self::assertNotNull($booking->membership);
        self::assertSame($booking->id, $booking->payments->first()->booking->id);
        self::assertSame('staff@sportvenue.test', $booking->payments->first()->user->email);
    }

    public function test_court_model_converts_persisted_attributes_to_domain_object(): void
    {
        $this->seed(SportVenueDemoSeeder::class);

        $court = Court::with('pricingRule')->where('code', 'FUT-01')->firstOrFail();
        $domainCourt = $court->toDomainObject();

        self::assertInstanceOf(FutsalCourt::class, $domainCourt);
        self::assertSame('FUT-01', $domainCourt->getCourtCode());
        self::assertSame('vinyl', $domainCourt->getFloorType());
        self::assertSame(17, $domainCourt->getNightStartHour());
        self::assertTrue($domainCourt->isActive());
    }
}
