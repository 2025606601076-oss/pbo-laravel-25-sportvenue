@extends('layouts.app')

@section('title', 'Reservasi')
@section('subtitle', 'Cari dan pantau status reservasi.')

@section('content')
<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div><p class="text-sm font-semibold text-emerald-700">Jadwal bermain</p><h1 class="mt-1 text-3xl font-black tracking-tight">Reservasi</h1></div>
    <a href="{{ route('bookings.create') }}" class="rounded-xl bg-pitch-900 px-4 py-3 text-sm font-bold text-white hover:bg-pitch-800">+ Buat reservasi</a>
</div>
<form method="GET" action="{{ route('bookings.index') }}" class="mb-5 grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:grid-cols-2 xl:grid-cols-5">
    <input type="date" name="date" value="{{ request('date') }}" class="rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
    <select name="payment_status" class="rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
        <option value="">Semua pembayaran</option>
        @foreach (['unpaid' => 'Belum dibayar', 'dp_paid' => 'DP dibayar', 'paid_full' => 'Lunas'] as $value => $label)
            <option value="{{ $value }}" @selected(request('payment_status') === $value)>{{ $label }}</option>
        @endforeach
    </select>
    <select name="type" class="rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
        <option value="">Semua olahraga</option>
        @foreach (['futsal' => 'Futsal', 'badminton' => 'Badminton', 'padel' => 'Padel'] as $value => $label)
            <option value="{{ $value }}" @selected(request('type') === $value)>{{ $label }}</option>
        @endforeach
    </select>
    <input name="q" value="{{ request('q') }}" placeholder="Kode booking" class="rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
    <div class="flex gap-2"><button class="rounded-xl bg-pitch-900 px-4 py-2.5 text-sm font-bold text-white">Filter</button><a href="{{ route('bookings.index') }}" class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm">Reset</a></div>
</form>
<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="overflow-x-auto">
        <table class="w-full min-w-[850px] text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-5 py-4">Kode</th><th class="px-5 py-4">Tanggal / Jam</th><th class="px-5 py-4">Lapangan / Member</th><th class="px-5 py-4">Total</th><th class="px-5 py-4">Pembayaran</th><th class="px-5 py-4">Booking</th><th class="px-5 py-4"></th></tr></thead>
            <tbody class="divide-y divide-slate-100">
            @forelse ($bookings as $booking)
                <tr>
                    <td class="px-5 py-4 font-mono text-xs font-bold">{{ $booking->booking_code }}</td>
                    <td class="px-5 py-4">{{ $booking->booking_date->locale('id')->translatedFormat('d M Y') }}<span class="mt-1 block text-xs text-slate-500">{{ sprintf('%02d:00–%02d:00', $booking->start_hour, $booking->end_hour) }}</span></td>
                    <td class="px-5 py-4"><span class="font-semibold">{{ $booking->court->name }}</span><span class="mt-1 block text-xs text-slate-500">{{ $booking->user->name }}</span></td>
                    <td class="px-5 py-4 font-semibold">Rp {{ number_format((float) $booking->total_price, 0, ',', '.') }}</td>
                    <td class="px-5 py-4"><span class="rounded-full px-2.5 py-1 text-xs {{ $booking->payment_status === 'paid_full' ? 'bg-emerald-50 text-emerald-700' : ($booking->payment_status === 'dp_paid' ? 'bg-sky-50 text-sky-700' : 'bg-amber-50 text-amber-700') }}">{{ ['unpaid' => 'Belum dibayar', 'dp_paid' => 'DP dibayar', 'paid_full' => 'Lunas'][$booking->payment_status] }}</span></td>
                    <td class="px-5 py-4 text-xs capitalize">{{ $booking->booking_status }}</td>
                    <td class="px-5 py-4 text-right"><a href="{{ route('bookings.show', $booking) }}" class="font-bold text-emerald-700 hover:underline">Detail</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-5 py-12 text-center text-slate-500">Belum ada reservasi yang sesuai.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-5">{{ $bookings->links() }}</div>
@endsection
