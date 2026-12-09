<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Payment;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

final class DashboardController extends Controller
{
    public function __invoke(Request $request, ReportService $reports): View
    {
        $user = $request->user();
        $isManager = in_array($user->role, ['admin', 'staff'], true);
        $today = now(config('app.timezone', 'Asia/Jakarta'))->toDateString();
        $monthStart = now(config('app.timezone', 'Asia/Jakarta'))->startOfMonth()->toDateString();
        $monthEnd = now(config('app.timezone', 'Asia/Jakarta'))->endOfMonth()->toDateString();

        $bookingQuery = Booking::query()->with(['court', 'user', 'payments'])
            ->whereDate('booking_date', $today)
            ->where('booking_status', '!=', 'cancelled');
        if (! $isManager) {
            $bookingQuery->where('user_id', $user->getKey());
        }

        $bookingsTodayCount = (clone $bookingQuery)->count();
        $bookingsToday = $bookingQuery
            ->orderBy('start_hour')
            ->limit(8)
            ->get();

        $monthlyRevenueQuery = Payment::query()
            ->where('status', 'verified')
            ->whereBetween('paid_at', [$monthStart.' 00:00:00', $monthEnd.' 23:59:59']);
        if (! $isManager) {
            $monthlyRevenueQuery->whereHas(
                'booking',
                static fn ($query) => $query->where('user_id', $user->getKey()),
            );
        }

        $metrics = $isManager
            ? $reports->getDashboardMetrics($monthStart, $monthEnd)
            : null;

        $pendingPayments = Payment::query()->where('status', 'pending');
        if (! $isManager) {
            $pendingPayments->whereHas(
                'booking',
                static fn ($query) => $query->where('user_id', $user->getKey()),
            );
        }

        return view('dashboard', [
            'isManager' => $isManager,
            'bookingsToday' => $bookingsToday,
            'bookingsTodayCount' => $bookingsTodayCount,
            'monthlyRevenue' => (float) $monthlyRevenueQuery->sum('amount'),
            'activeCourts' => Court::query()->where('status', 'active')->count(),
            'pendingPaymentCount' => $pendingPayments->count(),
            'metrics' => $metrics,
            'todayLabel' => Carbon::parse($today)->locale('id')->translatedFormat('l, d F Y'),
        ]);
    }
}
