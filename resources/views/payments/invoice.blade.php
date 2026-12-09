@extends('layouts.app')

@section('title', 'Invoice')
@section('subtitle', 'Struk digital reservasi.')

@section('content')
<div class="no-print mb-5 flex flex-wrap justify-between gap-3">
    <a href="{{ route('bookings.show', $booking) }}" class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold">← Kembali</a>
    <button onclick="window.print()" class="rounded-xl bg-pitch-900 px-5 py-3 text-sm font-bold text-white hover:bg-pitch-800">Cetak invoice</button>
</div>
<article class="mx-auto max-w-3xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-10 print:max-w-none print:border-0 print:p-0 print:shadow-none">
    <div class="flex flex-wrap items-start justify-between gap-4 border-b border-dashed border-slate-300 pb-6">
        <div><p class="text-xs font-bold uppercase tracking-[0.2em] text-emerald-700">SportVenue Booking</p><h1 class="mt-2 text-3xl font-black">Invoice</h1><p class="mt-2 font-mono text-sm text-slate-500">{{ $booking->booking_code }}</p></div>
        <div class="text-right"><p class="text-sm font-semibold">{{ $booking->created_at->locale('id')->translatedFormat('d F Y') }}</p><span class="mt-2 inline-flex rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold capitalize">{{ $booking->booking_status }}</span></div>
    </div>
    <div class="grid gap-5 border-b border-dashed border-slate-300 py-6 sm:grid-cols-2">
        <div><p class="text-xs uppercase tracking-wide text-slate-400">Pelanggan</p><p class="mt-1 font-bold">{{ $booking->user->name }}</p><p class="text-sm text-slate-500">{{ $booking->user->email }}</p></div>
        <div><p class="text-xs uppercase tracking-wide text-slate-400">Lapangan</p><p class="mt-1 font-bold">{{ $booking->court->name }} · {{ ucfirst($booking->court->type) }}</p><p class="text-sm text-slate-500">{{ $booking->booking_date->locale('id')->translatedFormat('l, d F Y') }} · {{ sprintf('%02d:00–%02d:00', $booking->start_hour, $booking->end_hour) }}</p></div>
    </div>
    <div class="py-6">
        <h2 class="font-bold">Rincian harga</h2>
        <div class="mt-4 space-y-3 text-sm">
            <div class="flex justify-between"><span>Tarif siang · {{ $booking->day_hours }} jam</span><span>Rp {{ number_format((float) $booking->court->base_day_rate * $booking->day_hours, 0, ',', '.') }}</span></div>
            <div class="flex justify-between"><span>Tarif malam · {{ $booking->night_hours }} jam</span><span>Rp {{ number_format((float) $booking->court->base_night_rate * $booking->night_hours, 0, ',', '.') }}</span></div>
            <div class="flex justify-between"><span>Subtotal (setelah aturan tarif)</span><span>Rp {{ number_format((float) $booking->subtotal, 0, ',', '.') }}</span></div>
            <div class="flex justify-between"><span>Diskon member {{ $booking->membership ? '· '.$booking->membership->plan_name : '' }}</span><span class="text-emerald-700">− Rp {{ number_format((float) $booking->member_discount, 0, ',', '.') }}</span></div>
            <div class="flex justify-between border-t border-slate-200 pt-4 text-lg font-black"><span>Total tagihan</span><span>Rp {{ number_format((float) $booking->total_price, 0, ',', '.') }}</span></div>
        </div>
    </div>
    <div class="rounded-2xl bg-slate-50 p-5">
        <h2 class="font-bold">Status pembayaran</h2>
        <div class="mt-4 grid gap-3 text-sm sm:grid-cols-3">
            <div><p class="text-xs text-slate-500">Minimal DP</p><p class="mt-1 font-bold">Rp {{ number_format((float) $booking->min_dp_amount, 0, ',', '.') }}</p></div>
            <div><p class="text-xs text-slate-500">DP terverifikasi</p><p class="mt-1 font-bold">Rp {{ number_format($dpPaid, 0, ',', '.') }}</p></div>
            <div><p class="text-xs text-slate-500">Total terbayar</p><p class="mt-1 font-bold">Rp {{ number_format((float) $booking->paid_amount, 0, ',', '.') }}</p></div>
        </div>
        <div class="mt-4 flex justify-between border-t border-slate-200 pt-4 font-black text-amber-900"><span>Sisa tagihan</span><span>Rp {{ number_format($remainingBalance, 0, ',', '.') }}</span></div>
    </div>
    <div class="mt-8 border-t border-dashed border-slate-300 pt-5 text-center text-xs text-slate-400">Terima kasih telah memilih SportVenue. Simpan invoice ini sebagai bukti reservasi.</div>
</article>
@endsection

@push('head')
<style>
    @media print {
        body { background: white !important; }
        aside, header, .no-print { display: none !important; }
        main, main > div { padding: 0 !important; margin: 0 !important; max-width: none !important; }
        article { box-shadow: none !important; }
    }
</style>
@endpush
