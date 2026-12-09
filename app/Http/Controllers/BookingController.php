<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Exceptions\Domain\SportVenueException;
use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Models\Court;
use App\Models\Membership;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

final class BookingController extends Controller
{
    public function __construct(
        private BookingService $bookings,
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'payment_status' => ['nullable', 'in:unpaid,dp_paid,paid_full'],
            'type' => ['nullable', 'in:futsal,badminton,padel'],
            'q' => ['nullable', 'string', 'max:40'],
        ]);
        $search = trim((string) ($filters['q'] ?? ''));

        $bookings = Booking::query()
            ->with(['user', 'court', 'membership', 'payments'])
            ->when($request->user()->role === 'member', static function ($query) use ($request): void {
                $query->where('user_id', $request->user()->getKey());
            })
            ->when($filters['date'] ?? null, static function ($query, string $date): void {
                $query->whereDate('booking_date', $date);
            })
            ->when($filters['payment_status'] ?? null, static function ($query, string $status): void {
                $query->where('payment_status', $status);
            })
            ->when($filters['type'] ?? null, static function ($query, string $type): void {
                $query->whereHas('court', static fn ($courtQuery) => $courtQuery->where('type', $type));
            })
            ->when($search !== '', static function ($query) use ($search): void {
                $query->where('booking_code', 'like', '%'.$search.'%');
            })
            ->orderByDesc('booking_date')
            ->orderBy('start_hour')
            ->paginate(15)
            ->withQueryString();

        return view('bookings.index', compact('bookings'));
    }

    public function create(): View
    {
        $user = request()->user();
        $memberships = Membership::query()
            ->with('court')
            ->where('user_id', $user->getKey())
            ->where('status', 'active')
            ->whereDate('start_date', '<=', today())
            ->where(static function ($query): void {
                $query->whereNull('end_date')->orWhereDate('end_date', '>=', today());
            })
            ->get();

        return view('bookings.create', [
            'courts' => Court::query()->where('status', 'active')->orderBy('type')->orderBy('name')->get(),
            'memberships' => $memberships,
            'selectedCourt' => request()->integer('court_id'),
            'today' => now(config('app.timezone', 'Asia/Jakarta'))->toDateString(),
        ]);
    }

    public function store(StoreBookingRequest $request): RedirectResponse
    {
        try {
            $booking = $this->bookings->createBooking($request->user(), $request->validated());
        } catch (SportVenueException $exception) {
            return back()
                ->withInput()
                ->withErrors(['booking' => $exception->getMessage()]);
        }

        return redirect()
            ->route('bookings.show', $booking)
            ->with('success', 'Reservasi berhasil dibuat. Silakan lanjutkan pembayaran DP.');
    }

    public function show(Request $request, Booking $booking): View
    {
        $this->authorizeBooking($request, $booking);
        $booking->load(['user', 'court', 'membership', 'payments.user']);

        return view('bookings.show', compact('booking'));
    }

    public function schedule(Request $request): View
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'type' => ['nullable', 'in:futsal,badminton,padel'],
        ]);
        $date = $validated['date'] ?? now(config('app.timezone', 'Asia/Jakarta'))->toDateString();
        $type = $validated['type'] ?? null;

        try {
            $grid = $this->bookings->getDailyScheduleGrid($date, $type);
        } catch (SportVenueException $exception) {
            return back()->withErrors(['schedule' => $exception->getMessage()]);
        }

        return view('bookings.schedule', [
            'grid' => $grid,
            'type' => $type,
            'dateLabel' => Carbon::parse($date)->locale('id')->translatedFormat('l, d F Y'),
        ]);
    }

    public function simulatePrice(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'court_id' => ['required', 'integer', 'exists:courts,id'],
            'booking_date' => ['required', 'date_format:Y-m-d'],
            'start_hour' => ['required', 'integer'],
            'duration_hours' => ['required', 'integer'],
            'membership_id' => ['nullable', 'integer', 'exists:memberships,id'],
        ]);

        $court = Court::query()->findOrFail((int) $validated['court_id']);
        $membership = null;

        if (isset($validated['membership_id'])) {
            $membershipQuery = Membership::query()->where('status', 'active');
            if ($request->user()->role === 'member') {
                $membershipQuery->where('user_id', $request->user()->getKey());
            }
            $membership = $membershipQuery->findOrFail((int) $validated['membership_id']);
        }

        try {
            return response()->json([
                'success' => true,
                'price' => $this->bookings->simulatePrice(
                    $court,
                    $validated['booking_date'],
                    (int) $validated['start_hour'],
                    (int) $validated['duration_hours'],
                    $membership,
                ),
            ]);
        } catch (SportVenueException $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
                'code' => $exception->getErrorCode(),
            ], 422);
        }
    }

    public function updateStatus(Request $request, Booking $booking): RedirectResponse
    {
        $validated = $request->validate([
            'booking_status' => ['required', 'in:confirmed,completed,cancelled'],
        ], [
            'booking_status.required' => 'Pilih status reservasi.',
            'booking_status.in' => 'Status reservasi tidak valid.',
        ]);

        try {
            $this->bookings->changeStatus($booking, $validated['booking_status']);
        } catch (SportVenueException $exception) {
            return back()->withErrors(['booking_status' => $exception->getMessage()]);
        }

        return back()->with('success', 'Status reservasi berhasil diperbarui.');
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
