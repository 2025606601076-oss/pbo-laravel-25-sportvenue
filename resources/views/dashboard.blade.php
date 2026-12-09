@extends('layouts.app')

@section('title', 'Dashboard')
@section('subtitle', $todayLabel)

@section('content')
<div class="mb-7 flex flex-wrap items-end justify-between gap-4">
    <div><p class="text-sm font-semibold text-emerald-700">Ringkasan aktivitas</p><h1 class="mt-1 text-3xl font-black tracking-tight">Dashboard</h1></div>
    <a href="{{ route('bookings.create') }}" class="rounded-xl bg-pitch-900 px-5 py-3 text-sm font-bold text-white hover:bg-pitch-800">+ Buat reservasi</a>
</div>

<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    @php
        $cards = [
            ['label' => 'Booking hari ini', 'value' => $bookingsTodayCount, 'hint' => 'Reservasi terjadwal'],
            ['label' => $isManager ? 'Pendapatan bulan ini' : 'Pembayaran terverifikasi', 'value' => 'Rp '.number_format($monthlyRevenue, 0, ',', '.'), 'hint' => $isManager ? 'Periode bulan berjalan' : 'Pembayaran akun Anda'],
            ['label' => 'Lapangan aktif', 'value' => $activeCourts, 'hint' => 'Siap menerima reservasi'],
            ['label' => 'Menunggu verifikasi', 'value' => $pendingPaymentCount, 'hint' => 'Pembayaran tertunda'],
        ];
    @endphp
    @foreach ($cards as $card)
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-semibold text-slate-500">{{ $card['label'] }}</p>
            <p class="mt-3 text-3xl font-black tracking-tight">{{ $card['value'] }}</p>
            <p class="mt-2 text-xs text-slate-400">{{ $card['hint'] }}</p>
        </article>
    @endforeach
</div>

<div class="mt-6 grid gap-6 xl:grid-cols-[1.4fr_0.8fr]">
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="flex items-center justify-between gap-3">
            <div><h2 class="text-lg font-bold">Jadwal main hari ini</h2><p class="mt-1 text-sm text-slate-500">{{ $todayLabel }}</p></div>
            <a href="{{ route('schedule') }}" class="text-sm font-bold text-emerald-700 hover:underline">Lihat jadwal</a>
        </div>
        @if ($bookingsToday->isEmpty())
            <p class="mt-6 rounded-xl bg-slate-50 p-5 text-sm text-slate-500">Belum ada reservasi untuk hari ini.</p>
        @else
            <div class="mt-5 overflow-x-auto">
                <table class="w-full min-w-[560px] text-left text-sm">
                    <thead class="text-xs uppercase tracking-wide text-slate-400"><tr><th class="pb-3">Waktu</th><th class="pb-3">Lapangan</th><th class="pb-3">Member</th><th class="pb-3">Status</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                    @foreach ($bookingsToday as $booking)
                        <tr>
                            <td class="py-3 font-semibold">{{ sprintf('%02d:00–%02d:00', $booking->start_hour, $booking->end_hour) }}</td>
                            <td class="py-3">{{ $booking->court->name }}</td>
                            <td class="py-3">{{ $isManager ? $booking->user->name : 'Reservasi Anda' }}</td>
                            <td class="py-3"><span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs capitalize">{{ $booking->booking_status }}</span></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    @if ($isManager && $metrics)
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-lg font-bold">Pendapatan per cabang</h2>
            <p class="mt-1 text-sm text-slate-500">Bulan berjalan · pembayaran terverifikasi</p>
            <div class="mt-6 space-y-5">
                @foreach (['futsal' => 'Futsal', 'badminton' => 'Badminton', 'padel' => 'Padel'] as $type => $label)
                    @php
                        $value = $metrics['revenue_by_court_type'][$type];
                        $maximum = max($metrics['revenue_by_court_type']);
                        $barWidth = $maximum > 0 ? ($value / $maximum) * 100 : 0;
                    @endphp
                    <div>
                        <div class="mb-2 flex justify-between text-sm"><span class="font-semibold">{{ $label }}</span><span class="text-slate-500">Rp {{ number_format($value, 0, ',', '.') }}</span></div>
                        <div class="h-2.5 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-emerald-500" style="width: {{ $barWidth }}%"></div></div>
                    </div>
                @endforeach
            </div>
            <a href="{{ route('reports.index') }}" class="mt-6 inline-flex text-sm font-bold text-emerald-700 hover:underline">Buka laporan lengkap →</a>
        </section>
    @else
        <section class="rounded-2xl bg-pitch-950 p-6 text-white shadow-sm">
            <p class="text-sm font-semibold text-pitch-400">Mulai bermain</p>
            <h2 class="mt-2 text-2xl font-black">Temukan waktu yang pas.</h2>
            <p class="mt-3 text-sm leading-6 text-white/65">Periksa slot lapangan dan lihat estimasi tarif sebelum membuat reservasi.</p>
            <a href="{{ route('schedule') }}" class="mt-5 inline-flex rounded-xl bg-pitch-500 px-4 py-2.5 text-sm font-bold text-pitch-950">Cek jadwal</a>
        </section>
    @endif
</div>
@endsection
