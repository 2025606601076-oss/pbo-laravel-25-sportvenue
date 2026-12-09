@extends('layouts.app')

@section('title', 'Detail Reservasi')
@section('subtitle', $booking->booking_code)

@section('content')
<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div><a href="{{ route('bookings.index') }}" class="text-sm font-semibold text-emerald-700 hover:underline">← Daftar reservasi</a><p class="mt-4 font-mono text-xs font-bold uppercase tracking-wider text-slate-400">{{ $booking->booking_code }}</p><h1 class="mt-1 text-3xl font-black">Detail Reservasi</h1></div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('payments.invoice', $booking) }}" class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-bold hover:bg-slate-50">Lihat invoice</a>
        @if ($booking->payment_status !== 'paid_full' && $booking->booking_status !== 'cancelled')
            <a href="{{ route('payments.create', $booking) }}" class="rounded-xl bg-pitch-900 px-4 py-3 text-sm font-bold text-white hover:bg-pitch-800">Bayar</a>
        @endif
    </div>
</div>
<div class="grid gap-6 lg:grid-cols-[1fr_0.8fr]">
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-lg font-bold">Informasi jadwal</h2>
        <dl class="mt-5 grid gap-5 sm:grid-cols-2">
            <div><dt class="text-xs text-slate-500">Lapangan</dt><dd class="mt-1 font-semibold">{{ $booking->court->name }} · {{ ucfirst($booking->court->type) }}</dd></div>
            <div><dt class="text-xs text-slate-500">Tanggal</dt><dd class="mt-1 font-semibold">{{ $booking->booking_date->locale('id')->translatedFormat('l, d F Y') }}</dd></div>
            <div><dt class="text-xs text-slate-500">Jam main</dt><dd class="mt-1 font-semibold">{{ sprintf('%02d:00–%02d:00 (%d jam)', $booking->start_hour, $booking->end_hour, $booking->duration_hours) }}</dd></div>
            <div><dt class="text-xs text-slate-500">Member</dt><dd class="mt-1 font-semibold">{{ $booking->user->name }}</dd></div>
            <div><dt class="text-xs text-slate-500">Status booking</dt><dd class="mt-1 capitalize font-semibold">{{ $booking->booking_status }}</dd></div>
            <div><dt class="text-xs text-slate-500">Status pembayaran</dt><dd class="mt-1 font-semibold">{{ ['unpaid' => 'Belum dibayar', 'dp_paid' => 'DP dibayar', 'paid_full' => 'Lunas'][$booking->payment_status] }}</dd></div>
        </dl>
        @if (in_array(auth()->user()->role, ['admin', 'staff'], true) && in_array($booking->booking_status, ['pending', 'confirmed'], true))
            <form method="POST" action="{{ route('bookings.status', $booking) }}" class="mt-6 flex flex-wrap items-end gap-3 border-t border-slate-100 pt-5">
                @csrf @method('PATCH')
                <label class="text-sm font-semibold">Perbarui status
                    <select name="booking_status" class="mt-2 rounded-xl border border-slate-300 px-3 py-2.5 font-normal">
                        @if ($booking->booking_status === 'pending')
                            <option value="confirmed">Dikonfirmasi</option>
                        @elseif ($booking->payment_status === 'paid_full')
                            <option value="completed">Selesai</option>
                        @endif
                        <option value="cancelled">Dibatalkan</option>
                    </select>
                </label>
                <button class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold">Simpan status</button>
            </form>
        @endif
    </section>
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-lg font-bold">Ringkasan tagihan</h2>
        <dl class="mt-5 space-y-3 text-sm">
            <div class="flex justify-between"><dt>Subtotal</dt><dd>Rp {{ number_format((float) $booking->subtotal, 0, ',', '.') }}</dd></div>
            <div class="flex justify-between"><dt>Diskon member</dt><dd class="text-emerald-700">− Rp {{ number_format((float) $booking->member_discount, 0, ',', '.') }}</dd></div>
            <div class="flex justify-between border-t border-slate-100 pt-3 text-base font-black"><dt>Total</dt><dd>Rp {{ number_format((float) $booking->total_price, 0, ',', '.') }}</dd></div>
            <div class="flex justify-between"><dt>Minimal DP</dt><dd>Rp {{ number_format((float) $booking->min_dp_amount, 0, ',', '.') }}</dd></div>
            <div class="flex justify-between"><dt>Sudah dibayar</dt><dd>Rp {{ number_format((float) $booking->paid_amount, 0, ',', '.') }}</dd></div>
            <div class="flex justify-between rounded-xl bg-amber-50 p-3 font-bold text-amber-900"><dt>Sisa tagihan</dt><dd>Rp {{ number_format(max(0, (float) $booking->total_price - (float) $booking->paid_amount), 0, ',', '.') }}</dd></div>
        </dl>
    </section>
</div>
<section class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
    <h2 class="text-lg font-bold">Riwayat pembayaran</h2>
    <div class="mt-4 divide-y divide-slate-100">
        @forelse ($booking->payments as $payment)
            <div class="flex flex-wrap items-center justify-between gap-3 py-4">
                <div><p class="font-mono text-xs font-bold">{{ $payment->payment_code }}</p><p class="mt-1 text-sm">{{ ucfirst($payment->payment_type) }} · {{ str_replace('_', ' ', $payment->payment_method) }} · {{ $payment->paid_at?->locale('id')->translatedFormat('d M Y H:i') ?? 'Waktu tidak tercatat' }}</p></div>
                <div class="text-right"><p class="font-bold">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</p><p class="mt-1 text-xs capitalize text-slate-500">{{ $payment->status }}</p></div>
            </div>
        @empty
            <p class="py-4 text-sm text-slate-500">Belum ada pembayaran.</p>
        @endforelse
    </div>
</section>
@endsection
