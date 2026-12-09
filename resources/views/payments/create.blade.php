@extends('layouts.app')

@section('title', 'Kirim Pembayaran')
@section('subtitle', $booking->booking_code)

@section('content')
@php
    $remaining = max(0, (float) $booking->total_price - (float) $booking->paid_amount);
    $minimumDp = (float) $booking->min_dp_amount;
@endphp
<div class="mx-auto max-w-3xl">
    <div class="mb-6"><a href="{{ route('bookings.show', $booking) }}" class="text-sm font-semibold text-emerald-700 hover:underline">← Kembali ke booking</a><h1 class="mt-3 text-3xl font-black tracking-tight">Kirim Pembayaran</h1></div>
    <div class="grid gap-6 md:grid-cols-[1fr_1.2fr]">
        <section class="h-fit rounded-2xl bg-pitch-950 p-5 text-white">
            <p class="text-sm font-semibold text-pitch-500">Ringkasan tagihan</p>
            <h2 class="mt-2 text-lg font-bold">{{ $booking->court->name }}</h2>
            <p class="mt-1 text-sm text-white/60">{{ $booking->booking_date->locale('id')->translatedFormat('d F Y') }} · {{ sprintf('%02d:00–%02d:00', $booking->start_hour, $booking->end_hour) }}</p>
            <div class="mt-5 space-y-3 border-t border-white/10 pt-4 text-sm">
                <div class="flex justify-between"><span>Total tagihan</span><strong>Rp {{ number_format((float) $booking->total_price, 0, ',', '.') }}</strong></div>
                <div class="flex justify-between"><span>Minimal DP</span><strong>Rp {{ number_format($minimumDp, 0, ',', '.') }}</strong></div>
                <div class="flex justify-between text-pitch-500"><span>Sisa tagihan</span><strong>Rp {{ number_format($remaining, 0, ',', '.') }}</strong></div>
            </div>
        </section>
        <form method="POST" action="{{ route('payments.store', $booking) }}" enctype="multipart/form-data" class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            @csrf
            <label class="block text-sm font-semibold">Jenis pembayaran
                <select id="payment_type" name="payment_type" required class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal">
                    @if ($booking->payment_status === 'unpaid')
                        <option value="dp" @selected(old('payment_type', 'dp') === 'dp')>DP minimal</option>
                        <option value="full" @selected(old('payment_type') === 'full')>Bayar penuh</option>
                    @else
                        <option value="settlement" @selected(old('payment_type', 'settlement') === 'settlement')>Pelunasan</option>
                    @endif
                </select>
            </label>
            <label class="block text-sm font-semibold">Nominal (Rp)
                <input id="amount" type="number" name="amount" min="1" max="{{ (float) $booking->total_price }}" step="0.01" value="{{ old('amount', $booking->payment_status === 'unpaid' ? $minimumDp : $remaining) }}" required class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal">
                <span id="amount-help" class="mt-1 block text-xs font-normal text-slate-500"></span>
            </label>
            <label class="block text-sm font-semibold">Metode pembayaran
                <select name="payment_method" required class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal">
                    <option value="transfer_bank">Transfer bank</option><option value="qris">QRIS</option><option value="cash">Tunai</option>
                </select>
            </label>
            <label class="block text-sm font-semibold">Bukti pembayaran <span class="font-normal text-slate-400">(opsional, JPG/PNG/PDF maks. 5 MB)</span>
                <input type="file" name="proof" accept=".jpg,.jpeg,.png,.pdf" class="mt-2 block w-full rounded-xl border border-slate-300 px-4 py-3 text-sm font-normal">
            </label>
            <label class="block text-sm font-semibold">Catatan <span class="font-normal text-slate-400">(opsional)</span>
                <textarea name="notes" rows="3" maxlength="5000" class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal">{{ old('notes') }}</textarea>
            </label>
            <button class="w-full rounded-xl bg-pitch-900 px-4 py-3 font-bold text-white hover:bg-pitch-800">Kirim untuk verifikasi</button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const typeSelect = document.getElementById('payment_type');
    const amountInput = document.getElementById('amount');
    const helpText = document.getElementById('amount-help');
    const minimumDp = {{ $minimumDp }};
    const remaining = {{ $remaining }};
    const total = {{ (float) $booking->total_price }};
    function setPaymentAmount() {
        const type = typeSelect.value;
        if (type === 'dp') {
            amountInput.min = minimumDp;
            amountInput.max = total;
            amountInput.value = minimumDp;
            helpText.textContent = `Minimal DP Rp ${new Intl.NumberFormat('id-ID').format(minimumDp)}.`;
        } else if (type === 'full') {
            amountInput.min = total;
            amountInput.max = total;
            amountInput.value = total;
            helpText.textContent = 'Pembayaran penuh harus sama dengan total tagihan.';
        } else {
            amountInput.min = remaining;
            amountInput.max = remaining;
            amountInput.value = remaining;
            helpText.textContent = 'Pelunasan harus sama dengan seluruh sisa tagihan.';
        }
    }
    typeSelect.addEventListener('change', setPaymentAmount);
    setPaymentAmount();
</script>
@endpush
