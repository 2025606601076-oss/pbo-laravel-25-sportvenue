<?php

declare(strict_types=1);

namespace App\Services;

use App\Domain\Billing\BookingBill;
use App\Domain\Schedule\TimeSlotRange;
use App\Exceptions\Domain\CourtUnavailableException;
use App\Exceptions\Domain\InsufficientDownPaymentException;
use App\Exceptions\Domain\SportVenueException;
use App\Models\Booking;
use App\Models\Court;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Contracts\Filesystem\Factory as FilesystemFactory;
use Illuminate\Database\DatabaseManager;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Coordinates payment submissions, proof storage, and staff verification.
 */
final class PaymentService
{
    public function __construct(
        private DatabaseManager $database,
        private FilesystemFactory $filesystem,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws CourtUnavailableException
     * @throws InsufficientDownPaymentException
     */
    public function submitPayment(Booking $booking, array $data): Payment
    {
        $validated = Validator::make($data, [
            'payment_type' => ['required', 'in:dp,settlement,full'],
            'payment_method' => ['required', 'in:transfer_bank,qris,cash'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'proof' => ['nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png,pdf'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ])->validate();

        if ($booking->getKey() === null) {
            throw new SportVenueException(
                'Pembayaran hanya dapat dikirim untuk booking yang tersimpan.',
                'UNPERSISTED_BOOKING',
            );
        }

        return $this->database->connection()->transaction(function () use ($booking, $validated): Payment {
            $lockedBooking = Booking::query()
                ->with(['court', 'membership'])
                ->lockForUpdate()
                ->findOrFail($booking->getKey());

            if ($lockedBooking->booking_status === 'cancelled') {
                throw new SportVenueException(
                    'Pembayaran tidak dapat dikirim untuk booking yang dibatalkan.',
                    'CANCELLED_BOOKING_PAYMENT',
                    ['bookingId' => $lockedBooking->getKey()],
                );
            }

            if ($lockedBooking->payments()->where('status', 'pending')->exists()) {
                throw new SportVenueException(
                    'Booking sudah memiliki pembayaran yang menunggu verifikasi.',
                    'PENDING_PAYMENT_EXISTS',
                    ['bookingId' => $lockedBooking->getKey()],
                );
            }

            $bill = $this->createBookingBill($lockedBooking);
            $totalAmount = (float) $lockedBooking->total_price;
            $requiredDownPayment = max(
                (float) $lockedBooking->min_dp_amount,
                $bill->calculateRequiredDownPayment($totalAmount),
            );
            $amount = (float) $validated['amount'];

            $this->validatePaymentAmount(
                $lockedBooking,
                $bill,
                $validated['payment_type'],
                $amount,
                $requiredDownPayment,
                $totalAmount,
            );

            $proofPath = $this->storeProof($validated['proof'] ?? null);
            $payment = $lockedBooking->payments()->create([
                'payment_code' => $this->generatePaymentCode(),
                'payment_type' => $validated['payment_type'],
                'payment_method' => $validated['payment_method'],
                'amount' => $amount,
                'proof_path' => $proofPath,
                'status' => 'pending',
                'paid_at' => now(config('app.timezone', 'Asia/Jakarta')),
                'notes' => $validated['notes'] ?? null,
            ]);

            return $payment->load('booking');
        });
    }

    public function verifyPayment(
        Payment $payment,
        User $verifier,
        bool $approve,
        ?string $notes = null,
    ): Payment {
        if (! $verifier->is_active || ! in_array($verifier->role, ['admin', 'staff'], true)) {
            throw new SportVenueException(
                'Hanya admin atau staff aktif yang dapat memverifikasi pembayaran.',
                'PAYMENT_VERIFIER_UNAUTHORIZED',
                ['verifierId' => $verifier->getKey()],
            );
        }

        if ($payment->getKey() === null) {
            throw new SportVenueException(
                'Pembayaran harus tersimpan sebelum diverifikasi.',
                'UNPERSISTED_PAYMENT',
            );
        }

        if ($notes !== null && mb_strlen($notes) > 5000) {
            throw new SportVenueException(
                'Catatan verifikasi tidak boleh lebih dari 5000 karakter.',
                'INVALID_PAYMENT_NOTES',
            );
        }

        return $this->database->connection()->transaction(function () use (
            $payment,
            $verifier,
            $approve,
            $notes,
        ): Payment {
            $lockedPayment = Payment::query()
                ->lockForUpdate()
                ->findOrFail($payment->getKey());
            $booking = Booking::query()
                ->lockForUpdate()
                ->findOrFail($lockedPayment->booking_id);

            if ($lockedPayment->status !== 'pending') {
                throw new SportVenueException(
                    'Pembayaran hanya dapat diverifikasi satu kali saat statusnya pending.',
                    'PAYMENT_ALREADY_PROCESSED',
                    ['paymentId' => $lockedPayment->getKey(), 'status' => $lockedPayment->status],
                );
            }

            $lockedPayment->verified_by = $verifier->getKey();
            $lockedPayment->notes = $notes ?? $lockedPayment->notes;

            if (! $approve) {
                $lockedPayment->status = 'rejected';
                $lockedPayment->save();

                return $lockedPayment->load('booking');
            }

            if ($booking->booking_status === 'cancelled') {
                throw new SportVenueException(
                    'Pembayaran tidak dapat diverifikasi untuk booking yang dibatalkan.',
                    'CANCELLED_BOOKING_PAYMENT',
                    ['bookingId' => $booking->getKey()],
                );
            }

            $newPaidAmount = round((float) $booking->paid_amount + (float) $lockedPayment->amount, 2);
            $totalAmount = (float) $booking->total_price;

            if ($newPaidAmount > $totalAmount) {
                throw new SportVenueException(
                    'Pembayaran yang diverifikasi melebihi total tagihan booking.',
                    'PAYMENT_EXCEEDS_BOOKING_TOTAL',
                    [
                        'bookingId' => $booking->getKey(),
                        'totalAmount' => $totalAmount,
                        'paidAmount' => $newPaidAmount,
                    ],
                );
            }

            if (
                $lockedPayment->payment_type === 'dp'
                && $newPaidAmount < (float) $booking->min_dp_amount
            ) {
                throw new InsufficientDownPaymentException(
                    (float) $booking->min_dp_amount,
                    $newPaidAmount,
                );
            }

            $lockedPayment->status = 'verified';
            $lockedPayment->save();

            $booking->paid_amount = $newPaidAmount;
            $booking->payment_status = $newPaidAmount >= $totalAmount
                ? 'paid_full'
                : ($newPaidAmount >= (float) $booking->min_dp_amount ? 'dp_paid' : 'unpaid');

            if ($booking->booking_status === 'pending') {
                $booking->booking_status = 'confirmed';
            }

            $booking->save();

            return $lockedPayment->load('booking');
        });
    }

    private function validatePaymentAmount(
        Booking $booking,
        BookingBill $bill,
        string $paymentType,
        float $amount,
        float $requiredDownPayment,
        float $totalAmount,
    ): void {
        $paidAmount = (float) $booking->paid_amount;

        if ($paymentType === 'dp') {
            if ($booking->payment_status !== 'unpaid' || $paidAmount > 0) {
                throw new SportVenueException(
                    'DP hanya dapat diajukan sebelum pembayaran booking dimulai.',
                    'DOWN_PAYMENT_ALREADY_SUBMITTED',
                    ['bookingId' => $booking->getKey()],
                );
            }

            if ($amount < $requiredDownPayment) {
                throw new InsufficientDownPaymentException($requiredDownPayment, $amount);
            }

            if ($amount > $totalAmount) {
                throw new SportVenueException(
                    'Nominal DP tidak boleh melebihi total tagihan.',
                    'PAYMENT_EXCEEDS_BOOKING_TOTAL',
                    ['totalAmount' => $totalAmount, 'amount' => $amount],
                );
            }

            $bill->calculateRemainingBalance($totalAmount, $amount);

            return;
        }

        if ($paymentType === 'full') {
            if ($booking->payment_status !== 'unpaid' || $paidAmount > 0) {
                throw new SportVenueException(
                    'Pembayaran penuh hanya dapat diajukan sebelum pembayaran lain.',
                    'FULL_PAYMENT_ALREADY_STARTED',
                    ['bookingId' => $booking->getKey()],
                );
            }

            if ($amount < $totalAmount) {
                throw new InsufficientDownPaymentException($totalAmount, $amount);
            }

            if ($amount > $totalAmount) {
                throw new SportVenueException(
                    'Pembayaran penuh tidak boleh melebihi total tagihan.',
                    'PAYMENT_EXCEEDS_BOOKING_TOTAL',
                    ['totalAmount' => $totalAmount, 'amount' => $amount],
                );
            }

            $bill->calculateRemainingBalance($totalAmount, $amount);

            return;
        }

        if (
            $booking->payment_status !== 'dp_paid'
            || $paidAmount < $requiredDownPayment
        ) {
            throw new InsufficientDownPaymentException($requiredDownPayment, $paidAmount);
        }

        $remainingBalance = $bill->calculateRemainingBalance($totalAmount, $paidAmount);

        if ($amount > $remainingBalance) {
            throw new SportVenueException(
                'Nominal pelunasan melebihi sisa tagihan.',
                'PAYMENT_EXCEEDS_REMAINING_BALANCE',
                ['remainingBalance' => $remainingBalance, 'amount' => $amount],
            );
        }

        if (round($amount, 2) < round($remainingBalance, 2)) {
            throw new SportVenueException(
                'Nominal pelunasan harus sama dengan seluruh sisa tagihan.',
                'INSUFFICIENT_SETTLEMENT_AMOUNT',
                ['remainingBalance' => $remainingBalance, 'amount' => $amount],
            );
        }
    }

    private function createBookingBill(Booking $booking): BookingBill
    {
        $court = $booking->court;

        if (! $court instanceof Court) {
            throw new SportVenueException(
                'Lapangan untuk booking tidak ditemukan.',
                'BOOKING_COURT_NOT_FOUND',
                ['bookingId' => $booking->getKey()],
            );
        }

        $timeSlot = new TimeSlotRange(
            (int) $booking->start_hour,
            (int) $booking->end_hour,
            $booking->booking_date->format('Y-m-d'),
        );

        return new BookingBill($court->toDomainObject(), $timeSlot);
    }

    private function storeProof(mixed $proof): ?string
    {
        if ($proof === null) {
            return null;
        }

        if (! $proof instanceof UploadedFile) {
            throw new SportVenueException(
                'Bukti pembayaran harus berupa file yang diunggah.',
                'INVALID_PAYMENT_PROOF',
            );
        }

        $path = $this->filesystem
            ->disk('public')
            ->putFile('payment-proofs', $proof);

        if (! is_string($path) || $path === '') {
            throw new SportVenueException(
                'Bukti pembayaran gagal disimpan.',
                'PAYMENT_PROOF_STORAGE_FAILED',
            );
        }

        return $path;
    }

    private function generatePaymentCode(): string
    {
        do {
            $paymentCode = sprintf(
                'PAY-%s-%s',
                now(config('app.timezone', 'Asia/Jakarta'))->format('Ymd'),
                Str::upper(Str::random(8)),
            );
        } while (Payment::query()->where('payment_code', $paymentCode)->exists());

        return $paymentCode;
    }
}
