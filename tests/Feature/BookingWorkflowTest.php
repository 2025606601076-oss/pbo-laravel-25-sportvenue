<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Membership;
use App\Models\Payment;
use App\Models\User;
use Database\Seeders\SportVenueDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class BookingWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SportVenueDemoSeeder::class);
    }

    public function test_guest_authentication_registration_and_role_protection(): void
    {
        $this->get('/login')->assertOk()->assertSee('Masuk ke SportVenue');
        $this->get('/register')->assertOk()->assertSee('Buat akun member');
        $this->get(route('reports.index'))->assertRedirect(route('login'));
        $this->post(route('login.store'), [
            'email' => 'admin@sportvenue.test',
            'password' => 'password123',
        ])->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))->assertOk();
        $this->post(route('logout'))->assertRedirect(route('home'));

        $this->post('/register', [
            'name' => 'Member Baru',
            'email' => 'new-member@sportvenue.test',
            'password' => 'secret12345',
            'password_confirmation' => 'secret12345',
        ])->assertRedirect(route('dashboard'));

        $member = User::where('email', 'new-member@sportvenue.test')->firstOrFail();
        self::assertSame('member', $member->role);
        self::assertTrue($member->is_active);

        $this->actingAs($member)->get(route('reports.index'))->assertForbidden();
        $this->actingAs($member)->get(route('courts.create'))->assertForbidden();
    }

    public function test_staff_can_manage_courts_and_open_manager_views(): void
    {
        $staff = User::where('email', 'staff@sportvenue.test')->firstOrFail();
        $this->actingAs($staff);

        $this->get(route('dashboard'))->assertOk()->assertSee('Dashboard');
        $this->get(route('reports.index'))->assertOk()->assertSee('Pendapatan terverifikasi');
        $this->get(route('reports.export', [
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-31',
        ]))->assertOk()->assertDownload();
        $this->get(route('courts.index'))->assertOk()->assertSee('Lapangan');
        $this->get(route('courts.create'))->assertOk()->assertSee('Tambah Lapangan');
        $this->get(route('bookings.index'))->assertOk()->assertSee('Reservasi');
        $this->get(route('schedule'))->assertOk()->assertSee('Ketersediaan per jam');
        $this->get(route('memberships.index'))->assertOk()->assertSee('Member Rutin');
        $this->get(route('memberships.create'))->assertOk()->assertSee('Daftarkan Paket Member');
        $membership = Membership::firstOrFail();
        $this->get(route('memberships.edit', $membership))->assertOk()->assertSee('Kelola Paket Member');
        $this->get(route('payments.index'))->assertOk()->assertSee('Pembayaran');
        $this->get(route('courts.edit', Court::firstOrFail()))->assertOk()->assertSee('Edit Lapangan');
        $this->post(route('courts.store'), [
            'code' => 'fut-01',
            'name' => 'Kode Duplikat',
            'type' => 'futsal',
            'spec_attribute' => 'vinyl',
            'base_day_rate' => 100000,
            'base_night_rate' => 150000,
        ])->assertSessionHasErrors('code');

        $this->post(route('courts.store'), [
            'code' => 'BAD-03',
            'name' => 'Badminton Court 3',
            'type' => 'badminton',
            'spec_attribute' => 'BWF',
            'base_day_rate' => 135000,
            'base_night_rate' => 170000,
        ])->assertRedirect(route('courts.index'));

        $court = Court::where('code', 'BAD-03')->firstOrFail();
        self::assertSame('BWF', $court->spec_attribute['carpet_grade']);
        $this->put(route('courts.update', $court), [
            'code' => 'BAD-03',
            'name' => 'Badminton Court 3 Updated',
            'type' => 'badminton',
            'spec_attribute' => 'BWF',
            'base_day_rate' => 135000,
            'base_night_rate' => 170000,
        ])->assertRedirect(route('courts.index'));
        self::assertSame('Badminton Court 3 Updated', $court->fresh()->name);

        $this->delete(route('courts.destroy', $court))->assertRedirect(route('courts.index'));
        self::assertSame('maintenance', $court->fresh()->status);

        $member = User::where('email', 'member3@sportvenue.test')->firstOrFail();
        $this->post(route('memberships.store'), [
            'user_id' => $member->id,
            'plan_name' => 'Silver',
            'discount_percent' => 5,
            'routine_day' => 'Senin',
            'routine_start_hour' => 18,
            'routine_duration_hours' => 2,
            'monthly_quota_hours' => 8,
            'start_date' => '2026-12-10',
        ])->assertRedirect(route('memberships.index'));
        $newMembership = Membership::where('user_id', $member->id)->where('plan_name', 'Silver')->firstOrFail();
        $this->put(route('memberships.update', $newMembership), [
            'status' => 'suspended',
            'discount_percent' => 5,
            'monthly_quota_hours' => 8,
            'used_hours' => 0,
        ])->assertRedirect(route('memberships.index'));
        self::assertSame('suspended', $newMembership->fresh()->status);
    }

    public function test_member_can_book_submit_dp_and_get_an_invoice_after_staff_verification(): void
    {
        $member = User::where('email', 'member2@sportvenue.test')->firstOrFail();
        $staff = User::where('email', 'staff@sportvenue.test')->firstOrFail();
        $court = Court::where('code', 'FUT-02')->firstOrFail();
        $this->actingAs($member);

        $this->get(route('schedule', ['date' => '2026-12-20']))
            ->assertOk()
            ->assertSee('Ketersediaan per jam');
        $this->get(route('bookings.create'))->assertOk()->assertSee('Kalkulator live');
        $previewUrl = route('bookings.price-preview').'?'.http_build_query([
            'court_id' => $court->id,
            'booking_date' => '2026-12-20',
            'start_hour' => 16,
            'duration_hours' => 2,
        ]);
        $this->getJson($previewUrl)->assertOk()->assertJsonPath('success', true);

        $this->post(route('bookings.store'), [
            'court_id' => $court->id,
            'booking_date' => '2026-12-20',
            'start_hour' => 10,
            'duration_hours' => 2,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $booking = Booking::where('user_id', $member->id)
            ->whereDate('booking_date', '2026-12-20')
            ->firstOrFail();
        $this->post(route('bookings.store'), [
            'court_id' => $court->id,
            'booking_date' => '2026-12-20',
            'start_hour' => 10,
            'duration_hours' => 2,
        ])->assertRedirect()->assertSessionHasErrors('booking');
        self::assertSame(
            1,
            Booking::where('user_id', $member->id)
                ->whereDate('booking_date', '2026-12-20')
                ->count(),
        );

        $this->get(route('bookings.show', $booking))->assertOk()->assertSee($booking->booking_code);
        $this->get(route('payments.create', $booking))->assertOk()->assertSee('Minimal DP');

        $this->post(route('payments.store', $booking), [
            'payment_type' => 'dp',
            'payment_method' => 'qris',
            'amount' => (float) $booking->min_dp_amount - 1,
        ])->assertRedirect()->assertSessionHasErrors('payment');
        self::assertSame(0, Payment::where('booking_id', $booking->id)->count());

        $this->post(route('payments.store', $booking), [
            'payment_type' => 'dp',
            'payment_method' => 'qris',
            'amount' => (float) $booking->min_dp_amount,
        ])->assertRedirect(route('payments.index'));

        $payment = Payment::where('booking_id', $booking->id)->firstOrFail();
        $this->actingAs($staff)
            ->patch(route('payments.verify', $payment), ['decision' => 'approve'])
            ->assertRedirect();

        self::assertSame('verified', $payment->fresh()->status);
        self::assertSame('dp_paid', $booking->fresh()->payment_status);

        $this->actingAs($member)
            ->get(route('payments.invoice', $booking))
            ->assertOk()
            ->assertSee('Cetak invoice')
            ->assertSee('DP terverifikasi');
    }

    public function test_members_cannot_open_another_members_booking_or_invoice(): void
    {
        $member = User::where('email', 'member1@sportvenue.test')->firstOrFail();
        $otherBooking = Booking::where('booking_code', 'SV-BAD-20261213-0001')->firstOrFail();
        $this->actingAs($member);

        $this->get(route('bookings.show', $otherBooking))->assertForbidden();
        $this->get(route('payments.invoice', $otherBooking))->assertForbidden();
    }
}
