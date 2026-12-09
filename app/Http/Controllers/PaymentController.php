<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Exceptions\Domain\SportVenueException;
use App\Http\Requests\StorePaymentRequest;
use App\Models\Booking;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class PaymentController extends Controller
{
    public function __construct(
        private PaymentService $payments,
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', 'in:pending,verified,rejected'],
            'type' => ['nullable', 'in:dp,settlement,full'],
        ]);

        $payments = Payment::query()
            ->with(['booking.user', 'booking.court', 'user'])
            ->when($request->user()->role === 'member', static function ($query) use ($request): void {
                $query->whereHas(
                    'booking',
                    static fn ($bookingQuery) => $bookingQuery->where('user_id', $request->user()->getKey()),
                );
            })
            ->when($filters['status'] ?? null, static function ($query, string $status): void {
                $query->where('status', $status);
            })
            ->when($filters['type'] ?? null, static function ($query, string $type): void {
                $query->where('payment_type', $type);
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('payments.index', compact('payments'));
    }

    public function create(Request $request, Booking $booking): View|RedirectResponse
    {
        $this->authorizeBooking($request, $booking);
        $booking->load(['court', 'membership', 'payments']);

        if ($booking->booking_status === 'cancelled' || $booking->payment_status === 'paid_full') {
            return redirect()->route('bookings.show', $booking)
                ->withErrors(['payment' => 'Booking ini tidak dapat menerima pembayaran baru.']);
        }

        return view('payments.create', compact('booking'));
    }

    public function store(StorePaymentRequest $request, Booking $booking): RedirectResponse
    {
        try {
            $payment = $this->payments->submitPayment($booking, $request->validated());
        } catch (SportVenueException $exception) {
            return back()
                ->withInput()
                ->withErrors(['payment' => $exception->getMessage()]);
        }

        return redirect()->route('payments.index')
            ->with('success', 'Pembayaran berhasil dikirim dan menunggu verifikasi.');
    }

    public function verify(Request $request, Payment $payment): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ], [
            'decision.required' => 'Pilih setujui atau tolak.',
            'decision.in' => 'Keputusan verifikasi tidak valid.',
            'notes.max' => 'Catatan maksimal 5000 karakter.',
        ]);

        try {
            $this->payments->verifyPayment(
                $payment,
                $request->user(),
                $validated['decision'] === 'approve',
                $validated['notes'] ?? null,
            );
        } catch (SportVenueException $exception) {
            return back()->withErrors(['payment' => $exception->getMessage()]);
        }

        $message = $validated['decision'] === 'approve'
            ? 'Pembayaran disetujui dan status booking diperbarui.'
            : 'Pembayaran ditolak.';

        return back()->with('success', $message);
    }

    public function invoice(Request $request, Booking $booking): View
    {
        $this->authorizeBooking($request, $booking);
        $booking->load(['user', 'court', 'membership', 'payments.user']);

        $dpPaid = (float) $booking->payments
            ->where('status', 'verified')
            ->where('payment_type', 'dp')
            ->sum('amount');

        return view('payments.invoice', [
            'booking' => $booking,
            'dpPaid' => $dpPaid,
            'remainingBalance' => max(0.0, (float) $booking->total_price - (float) $booking->paid_amount),
        ]);
    }

    private function authorizeBooking(Request $request, Booking $booking): void
    {
        abort_unless(
            in_array($request->user()->role, ['admin', 'staff'], true)
                || (int) $booking->user_id === (int) $request->user()->getKey(),
            403,
        );
    }
}
