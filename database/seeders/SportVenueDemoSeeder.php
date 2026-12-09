<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Membership;
use App\Models\Payment;
use App\Models\PricingRule;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Seeds a repeatable demonstration dataset for the SportVenue workflows.
 */
class SportVenueDemoSeeder extends Seeder
{
    public function run(): void
    {
        $users = $this->seedUsers();
        $courts = $this->seedCourts();
        $this->seedPricingRules();
        $memberships = $this->seedMemberships($users, $courts);
        $bookings = $this->seedBookings($users, $courts, $memberships);
        $this->seedPayments($bookings, $users['staff@sportvenue.test']);
    }

    /**
     * @return array<string, User>
     */
    private function seedUsers(): array
    {
        $users = [];
        $accounts = [
            'admin@sportvenue.test' => ['name' => 'SportVenue Admin', 'role' => 'admin'],
            'staff@sportvenue.test' => ['name' => 'SportVenue Staff', 'role' => 'staff'],
            'member1@sportvenue.test' => ['name' => 'Member Satu', 'role' => 'member'],
            'member2@sportvenue.test' => ['name' => 'Member Dua', 'role' => 'member'],
            'member3@sportvenue.test' => ['name' => 'Member Tiga', 'role' => 'member'],
        ];

        foreach ($accounts as $email => $account) {
            $users[$email] = User::updateOrCreate(
                ['email' => $email],
                [
                    ...$account,
                    'phone' => '+62 812-0000-'.str_pad((string) (count($users) + 1), 4, '0', STR_PAD_LEFT),
                    'is_active' => true,
                    'email_verified_at' => now(),
                    'password' => 'password123',
                ],
            );
        }

        return $users;
    }

    /**
     * @return array<string, Court>
     */
    private function seedCourts(): array
    {
        $courtData = [
            [
                'code' => 'FUT-01',
                'name' => 'Futsal Arena 1',
                'type' => 'futsal',
                'spec_attribute' => ['floor_type' => 'vinyl', 'facilities' => ['LED', 'Tribun']],
                'base_day_rate' => 350000,
                'base_night_rate' => 500000,
                'status' => 'active',
                'description' => 'Lapangan futsal vinyl dengan pencahayaan LED.',
                'photo_path' => null,
            ],
            [
                'code' => 'FUT-02',
                'name' => 'Futsal Arena 2',
                'type' => 'futsal',
                'spec_attribute' => ['floor_type' => 'sintetis', 'facilities' => ['LED', 'Ruang ganti']],
                'base_day_rate' => 300000,
                'base_night_rate' => 450000,
                'status' => 'active',
                'description' => 'Lapangan futsal sintetis untuk latihan dan pertandingan.',
                'photo_path' => null,
            ],
            [
                'code' => 'BAD-01',
                'name' => 'Badminton Court 1',
                'type' => 'badminton',
                'spec_attribute' => [
                    'carpet_grade' => 'BWF',
                    'includes_shuttlecock_fee' => true,
                    'facilities' => ['Karpet BWF', 'Tribun'],
                ],
                'base_day_rate' => 125000,
                'base_night_rate' => 160000,
                'status' => 'active',
                'description' => 'Lapangan berkarpet standar pertandingan BWF.',
                'photo_path' => null,
            ],
            [
                'code' => 'BAD-02',
                'name' => 'Badminton Court 2',
                'type' => 'badminton',
                'spec_attribute' => [
                    'carpet_grade' => 'standard',
                    'includes_shuttlecock_fee' => false,
                    'facilities' => ['Karpet standard', 'Parkir'],
                ],
                'base_day_rate' => 100000,
                'base_night_rate' => 130000,
                'status' => 'active',
                'description' => 'Lapangan badminton indoor untuk permainan rutin.',
                'photo_path' => null,
            ],
            [
                'code' => 'PAD-01',
                'name' => 'Padel Court 1',
                'type' => 'padel',
                'spec_attribute' => [
                    'is_indoor' => true,
                    'racket_rental_included' => true,
                    'facilities' => ['Indoor AC', 'Sewa raket'],
                ],
                'base_day_rate' => 350000,
                'base_night_rate' => 450000,
                'status' => 'active',
                'description' => 'Lapangan padel indoor dengan fasilitas sewa raket.',
                'photo_path' => null,
            ],
            [
                'code' => 'PAD-02',
                'name' => 'Padel Court 2',
                'type' => 'padel',
                'spec_attribute' => [
                    'is_indoor' => false,
                    'racket_rental_included' => false,
                    'facilities' => ['Outdoor', 'Parkir'],
                ],
                'base_day_rate' => 300000,
                'base_night_rate' => 400000,
                'status' => 'active',
                'description' => 'Lapangan padel outdoor dengan tarif kompetitif.',
                'photo_path' => null,
            ],
        ];

        $courts = [];

        foreach ($courtData as $attributes) {
            $code = $attributes['code'];
            $courts[$code] = Court::updateOrCreate(['code' => $code], $attributes);
        }

        return $courts;
    }

    private function seedPricingRules(): void
    {
        $rules = [
            'futsal' => ['weekend_surcharge_percent' => 15, 'min_dp_percent' => 50],
            'badminton' => ['weekend_surcharge_percent' => 0, 'min_dp_percent' => 30],
            'padel' => ['weekend_surcharge_percent' => 0, 'min_dp_percent' => 50],
        ];

        foreach ($rules as $courtType => $rule) {
            PricingRule::updateOrCreate(
                ['court_type' => $courtType],
                [
                    'night_start_hour' => 17,
                    ...$rule,
                    'is_active' => true,
                ],
            );
        }
    }

    /**
     * @param  array<string, User>  $users
     * @param  array<string, Court>  $courts
     * @return array<string, Membership>
     */
    private function seedMemberships(array $users, array $courts): array
    {
        $membershipData = [
            'member1@sportvenue.test' => [
                'plan_name' => 'Silver',
                'discount_percent' => 5,
                'routine_day' => 'Senin',
                'routine_start_hour' => 19,
                'routine_duration_hours' => 2,
                'monthly_quota_hours' => 8,
                'used_hours' => 2,
                'court_id' => $courts['FUT-01']->id,
            ],
            'member2@sportvenue.test' => [
                'plan_name' => 'Gold',
                'discount_percent' => 10,
                'routine_day' => 'Rabu',
                'routine_start_hour' => 18,
                'routine_duration_hours' => 2,
                'monthly_quota_hours' => 16,
                'used_hours' => 4,
                'court_id' => $courts['BAD-01']->id,
            ],
            'member3@sportvenue.test' => [
                'plan_name' => 'Platinum',
                'discount_percent' => 15,
                'routine_day' => 'Jumat',
                'routine_start_hour' => 20,
                'routine_duration_hours' => 2,
                'monthly_quota_hours' => 32,
                'used_hours' => 0,
                'court_id' => null,
            ],
        ];

        $memberships = [];

        foreach ($membershipData as $email => $attributes) {
            $user = $users[$email];
            $membership = Membership::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'court_id' => $attributes['court_id'],
                    'plan_name' => $attributes['plan_name'],
                ],
                [
                    ...$attributes,
                    'routine_day' => $attributes['routine_day'],
                    'start_date' => '2026-12-01',
                    'end_date' => '2027-11-30',
                    'status' => 'active',
                ],
            );

            $memberships[$email] = $membership;
        }

        return $memberships;
    }

    /**
     * @param  array<string, User>  $users
     * @param  array<string, Court>  $courts
     * @param  array<string, Membership>  $memberships
     * @return array<string, Booking>
     */
    private function seedBookings(array $users, array $courts, array $memberships): array
    {
        $bookingData = [
            [
                'booking_code' => 'SV-FUT-20261212-0001',
                'user_id' => $users['member1@sportvenue.test']->id,
                'court_id' => $courts['FUT-01']->id,
                'membership_id' => $memberships['member1@sportvenue.test']->id,
                'booking_date' => '2026-12-12',
                'start_hour' => 8,
                'end_hour' => 10,
                'duration_hours' => 2,
                'day_hours' => 2,
                'night_hours' => 0,
                'subtotal' => 925750,
                'member_discount' => 46287.5,
                'total_price' => 879462.5,
                'min_dp_amount' => 439732,
                'paid_amount' => 0,
                'payment_status' => 'unpaid',
                'booking_status' => 'pending',
                'notes' => 'Pemesanan rutin tim Member Satu.',
            ],
            [
                'booking_code' => 'SV-FUT-20261212-0002',
                'user_id' => $users['member1@sportvenue.test']->id,
                'court_id' => $courts['FUT-02']->id,
                'membership_id' => null,
                'booking_date' => '2026-12-12',
                'start_hour' => 18,
                'end_hour' => 20,
                'duration_hours' => 2,
                'day_hours' => 0,
                'night_hours' => 2,
                'subtotal' => 1196000,
                'member_discount' => 0,
                'total_price' => 1196000,
                'min_dp_amount' => 598000,
                'paid_amount' => 598000,
                'payment_status' => 'dp_paid',
                'booking_status' => 'confirmed',
                'notes' => 'DP telah diverifikasi oleh staff.',
            ],
            [
                'booking_code' => 'SV-BAD-20261213-0001',
                'user_id' => $users['member2@sportvenue.test']->id,
                'court_id' => $courts['BAD-01']->id,
                'membership_id' => $memberships['member2@sportvenue.test']->id,
                'booking_date' => '2026-12-13',
                'start_hour' => 10,
                'end_hour' => 12,
                'duration_hours' => 2,
                'day_hours' => 2,
                'night_hours' => 0,
                'subtotal' => 250000,
                'member_discount' => 25000,
                'total_price' => 225000,
                'min_dp_amount' => 67500,
                'paid_amount' => 225000,
                'payment_status' => 'paid_full',
                'booking_status' => 'confirmed',
                'notes' => 'Pembayaran lunas via QRIS.',
            ],
            [
                'booking_code' => 'SV-BAD-20261211-0001',
                'user_id' => $users['member3@sportvenue.test']->id,
                'court_id' => $courts['BAD-02']->id,
                'membership_id' => $memberships['member3@sportvenue.test']->id,
                'booking_date' => '2026-12-11',
                'start_hour' => 18,
                'end_hour' => 20,
                'duration_hours' => 2,
                'day_hours' => 0,
                'night_hours' => 2,
                'subtotal' => 234000,
                'member_discount' => 35100,
                'total_price' => 198900,
                'min_dp_amount' => 59670,
                'paid_amount' => 198900,
                'payment_status' => 'paid_full',
                'booking_status' => 'completed',
                'notes' => 'DP dan pelunasan telah diverifikasi.',
            ],
            [
                'booking_code' => 'SV-PAD-20261212-0001',
                'user_id' => $users['member3@sportvenue.test']->id,
                'court_id' => $courts['PAD-01']->id,
                'membership_id' => $memberships['member3@sportvenue.test']->id,
                'booking_date' => '2026-12-12',
                'start_hour' => 19,
                'end_hour' => 21,
                'duration_hours' => 2,
                'day_hours' => 0,
                'night_hours' => 2,
                'subtotal' => 1185000,
                'member_discount' => 177750,
                'total_price' => 1007250,
                'min_dp_amount' => 503625,
                'paid_amount' => 0,
                'payment_status' => 'unpaid',
                'booking_status' => 'pending',
                'notes' => 'Menunggu verifikasi bukti DP.',
            ],
            [
                'booking_code' => 'SV-PAD-20261214-0001',
                'user_id' => $users['member2@sportvenue.test']->id,
                'court_id' => $courts['PAD-02']->id,
                'membership_id' => null,
                'booking_date' => '2026-12-14',
                'start_hour' => 20,
                'end_hour' => 22,
                'duration_hours' => 2,
                'day_hours' => 0,
                'night_hours' => 2,
                'subtotal' => 1000000,
                'member_discount' => 0,
                'total_price' => 1000000,
                'min_dp_amount' => 500000,
                'paid_amount' => 0,
                'payment_status' => 'unpaid',
                'booking_status' => 'cancelled',
                'notes' => 'Dibatalkan karena perubahan jadwal.',
            ],
        ];

        $bookings = [];

        foreach ($bookingData as $attributes) {
            $bookingCode = $attributes['booking_code'];
            $bookings[$bookingCode] = Booking::updateOrCreate(
                ['booking_code' => $bookingCode],
                $attributes,
            );
        }

        return $bookings;
    }

    /**
     * @param  array<string, Booking>  $bookings
     */
    private function seedPayments(array $bookings, User $verifier): void
    {
        $paymentData = [
            [
                'payment_code' => 'PAY-20261212-0001',
                'booking_code' => 'SV-FUT-20261212-0002',
                'payment_type' => 'dp',
                'payment_method' => 'transfer_bank',
                'amount' => 598000,
                'proof_path' => 'payment-proofs/fut-dp-0002.jpg',
                'status' => 'verified',
                'verified_by' => $verifier->id,
                'paid_at' => '2026-12-09 09:00:00',
                'notes' => 'DP diterima.',
            ],
            [
                'payment_code' => 'PAY-20261213-0001',
                'booking_code' => 'SV-BAD-20261213-0001',
                'payment_type' => 'full',
                'payment_method' => 'qris',
                'amount' => 225000,
                'proof_path' => 'payment-proofs/bad-full-0001.png',
                'status' => 'verified',
                'verified_by' => $verifier->id,
                'paid_at' => '2026-12-09 10:30:00',
                'notes' => 'Pembayaran penuh.',
            ],
            [
                'payment_code' => 'PAY-20261211-0001',
                'booking_code' => 'SV-BAD-20261211-0001',
                'payment_type' => 'dp',
                'payment_method' => 'transfer_bank',
                'amount' => 59670,
                'proof_path' => 'payment-proofs/bad-dp-0001.jpg',
                'status' => 'verified',
                'verified_by' => $verifier->id,
                'paid_at' => '2026-12-08 12:00:00',
                'notes' => 'DP terverifikasi.',
            ],
            [
                'payment_code' => 'PAY-20261211-0002',
                'booking_code' => 'SV-BAD-20261211-0001',
                'payment_type' => 'settlement',
                'payment_method' => 'cash',
                'amount' => 139230,
                'proof_path' => null,
                'status' => 'verified',
                'verified_by' => $verifier->id,
                'paid_at' => '2026-12-09 18:00:00',
                'notes' => 'Pelunasan di kasir.',
            ],
            [
                'payment_code' => 'PAY-20261212-0002',
                'booking_code' => 'SV-PAD-20261212-0001',
                'payment_type' => 'dp',
                'payment_method' => 'transfer_bank',
                'amount' => 503625,
                'proof_path' => 'payment-proofs/pad-dp-0001.jpg',
                'status' => 'pending',
                'verified_by' => null,
                'paid_at' => null,
                'notes' => 'Menunggu pemeriksaan staff.',
            ],
            [
                'payment_code' => 'PAY-20261214-0001',
                'booking_code' => 'SV-PAD-20261214-0001',
                'payment_type' => 'dp',
                'payment_method' => 'qris',
                'amount' => 500000,
                'proof_path' => 'payment-proofs/pad-dp-rejected.png',
                'status' => 'rejected',
                'verified_by' => $verifier->id,
                'paid_at' => '2026-12-09 11:00:00',
                'notes' => 'Bukti pembayaran tidak valid.',
            ],
        ];

        foreach ($paymentData as $attributes) {
            $paymentCode = $attributes['payment_code'];
            $bookingCode = $attributes['booking_code'];
            unset($attributes['payment_code'], $attributes['booking_code']);

            Payment::updateOrCreate(
                ['payment_code' => $paymentCode],
                [
                    ...$attributes,
                    'booking_id' => $bookings[$bookingCode]->id,
                ],
            );
        }
    }
}
