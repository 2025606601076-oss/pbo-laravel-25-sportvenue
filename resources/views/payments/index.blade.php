@extends('layouts.app')

@section('title', 'Pembayaran')
@section('subtitle', 'Riwayat transaksi dan verifikasi pembayaran.')

@section('content')
<div class="mb-6"><p class="text-sm font-semibold text-emerald-700">DP dan pelunasan</p><h1 class="mt-1 text-3xl font-black tracking-tight">Pembayaran</h1></div>
<form method="GET" action="{{ route('payments.index') }}" class="mb-5 flex flex-wrap gap-3 rounded-2xl border border-slate-200 bg-white p-4">
    <select name="status" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm"><option value="">Semua status</option>@foreach (['pending' => 'Menunggu', 'verified' => 'Terverifikasi', 'rejected' => 'Ditolak'] as $value => $label)<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>@endforeach</select>
    <select name="type" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm"><option value="">Semua jenis</option>@foreach (['dp' => 'DP', 'settlement' => 'Pelunasan', 'full' => 'Lunas langsung'] as $value => $label)<option value="{{ $value }}" @selected(request('type') === $value)>{{ $label }}</option>@endforeach</select>
    <button class="rounded-xl bg-pitch-900 px-4 py-2.5 text-sm font-bold text-white">Filter</button>
    <a href="{{ route('payments.index') }}" class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm">Reset</a>
</form>
<div class="space-y-4">
    @forelse ($payments as $payment)
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="font-mono text-xs font-bold text-slate-500">{{ $payment->payment_code }}</p>
                    <h2 class="mt-1 font-bold">{{ ucfirst($payment->payment_type) }} · {{ $payment->booking->court->name }}</h2>
                    <p class="mt-1 text-sm text-slate-500">{{ $payment->booking->booking_code }} · {{ $payment->booking->user->name }}</p>
                    <p class="mt-1 text-xs text-slate-400">{{ $payment->paid_at?->locale('id')->translatedFormat('d M Y, H:i') ?? 'Tanggal tidak tercatat' }} · {{ str_replace('_', ' ', $payment->payment_method) }}</p>
                </div>
                <div class="text-right"><p class="text-xl font-black">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</p><span class="mt-2 inline-flex rounded-full px-3 py-1 text-xs font-semibold capitalize {{ $payment->status === 'verified' ? 'bg-emerald-50 text-emerald-700' : ($payment->status === 'pending' ? 'bg-amber-50 text-amber-800' : 'bg-rose-50 text-rose-700') }}">{{ $payment->status === 'pending' ? 'Menunggu verifikasi' : ($payment->status === 'verified' ? 'Terverifikasi' : 'Ditolak') }}</span></div>
            </div>
            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
                <div class="flex gap-3">
                    <a href="{{ route('bookings.show', $payment->booking) }}" class="text-sm font-semibold text-emerald-700 hover:underline">Detail booking</a>
                    <a href="{{ route('payments.invoice', $payment->booking) }}" class="text-sm font-semibold text-emerald-700 hover:underline">Invoice</a>
                    @if ($payment->proof_path)
                        <a href="{{ asset('storage/'.$payment->proof_path) }}" target="_blank" rel="noopener" class="text-sm font-semibold text-slate-600 hover:underline">Lihat bukti</a>
                    @endif
                </div>
                @if (in_array(auth()->user()->role, ['admin', 'staff'], true) && $payment->status === 'pending')
                    <form method="POST" action="{{ route('payments.verify', $payment) }}" class="flex flex-wrap items-center gap-2">
                        @csrf @method('PATCH')
                        <input name="notes" maxlength="5000" placeholder="Catatan (opsional)" class="w-44 rounded-lg border border-slate-200 px-3 py-2 text-xs">
                        <button name="decision" value="approve" class="rounded-lg bg-emerald-600 px-3 py-2 text-xs font-bold text-white hover:bg-emerald-700">Setujui</button>
                        <button name="decision" value="reject" class="rounded-lg bg-rose-600 px-3 py-2 text-xs font-bold text-white hover:bg-rose-700" onclick="return confirm('Tolak pembayaran ini?')">Tolak</button>
                    </form>
                @elseif ($payment->user)
                    <span class="text-xs text-slate-400">Diverifikasi oleh {{ $payment->user->name }}</span>
                @endif
            </div>
        </article>
    @empty
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-slate-500">Belum ada pembayaran untuk filter ini.</div>
    @endforelse
</div>
<div class="mt-5">{{ $payments->links() }}</div>
@endsection
