@extends('layouts.app')

@section('title', 'Buat Reservasi')
@section('subtitle', 'Pilih jadwal dan lihat harga secara langsung.')

@section('content')
<div class="mb-6"><a href="{{ route('schedule') }}" class="text-sm font-semibold text-emerald-700 hover:underline">← Lihat jadwal lapangan</a><h1 class="mt-3 text-3xl font-black tracking-tight">Buat Reservasi</h1></div>
<div class="grid gap-6 lg:grid-cols-[1fr_0.85fr]">
    <form method="POST" action="{{ route('bookings.store') }}" class="grid gap-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-2 sm:p-7">
        @csrf
        <label class="text-sm font-semibold sm:col-span-2">Lapangan
            <select id="court_id" name="court_id" required class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal">
                <option value="">Pilih lapangan aktif</option>
                @foreach ($courts as $court)
                    <option value="{{ $court->id }}" @selected(old('court_id', $selectedCourt) == $court->id)>{{ $court->name }} · {{ ucfirst($court->type) }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-sm font-semibold">Tanggal main
            <input id="booking_date" type="date" name="booking_date" min="{{ $today }}" value="{{ old('booking_date', $today) }}" required class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal">
        </label>
        <label class="text-sm font-semibold">Jam mulai
            <select id="start_hour" name="start_hour" required class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal">
                @for ($hour = 6; $hour <= 22; $hour++)
                    <option value="{{ $hour }}" @selected(old('start_hour', 17) == $hour)>{{ sprintf('%02d:00', $hour) }}</option>
                @endfor
            </select>
        </label>
        <label class="text-sm font-semibold">Durasi
            <select id="duration_hours" name="duration_hours" required class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal">
                @for ($duration = 1; $duration <= 6; $duration++)
                    <option value="{{ $duration }}" @selected(old('duration_hours', 2) == $duration)>{{ $duration }} jam</option>
                @endfor
            </select>
        </label>
        <label class="text-sm font-semibold">Paket member <span class="font-normal text-slate-400">(opsional)</span>
            <select id="membership_id" name="membership_id" class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal">
                <option value="">Tanpa diskon member</option>
                @foreach ($memberships as $membership)
                    <option value="{{ $membership->id }}" @selected(old('membership_id') == $membership->id)>{{ $membership->plan_name }} · {{ $membership->discount_percent }}% · sisa {{ max(0, $membership->monthly_quota_hours - $membership->used_hours) }} jam</option>
                @endforeach
            </select>
        </label>
        <label class="text-sm font-semibold sm:col-span-2">Catatan <span class="font-normal text-slate-400">(opsional)</span>
            <textarea name="notes" rows="3" maxlength="5000" class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal">{{ old('notes') }}</textarea>
        </label>
        <button class="rounded-xl bg-pitch-900 px-5 py-3 font-bold text-white hover:bg-pitch-800 sm:col-span-2">Buat reservasi</button>
    </form>

    <aside class="h-fit rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
        <div class="flex items-start justify-between gap-3"><div><p class="text-sm font-semibold text-emerald-700">Kalkulator live</p><h2 class="mt-1 text-xl font-bold">Estimasi harga</h2></div><span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">Dinamis</span></div>
        <p id="price-message" class="mt-4 rounded-xl bg-slate-50 p-4 text-sm text-slate-500">Pilih lapangan, tanggal, jam, dan durasi untuk melihat rincian tarif.</p>
        <dl id="price-breakdown" class="mt-5 hidden space-y-3 text-sm">
            <div class="flex justify-between"><dt>Jam siang</dt><dd id="day-hours" class="font-semibold"></dd></div>
            <div class="flex justify-between"><dt>Biaya siang</dt><dd id="day-cost" class="font-semibold"></dd></div>
            <div class="flex justify-between"><dt>Jam malam</dt><dd id="night-hours" class="font-semibold"></dd></div>
            <div class="flex justify-between"><dt>Biaya malam</dt><dd id="night-cost" class="font-semibold"></dd></div>
            <div class="flex justify-between"><dt>Surcharge akhir pekan</dt><dd id="weekend-surcharge" class="font-semibold"></dd></div>
            <div class="flex justify-between"><dt>Diskon member</dt><dd id="member-discount" class="font-semibold text-emerald-700"></dd></div>
            <div class="flex justify-between border-t border-slate-200 pt-3"><dt class="font-bold">Total</dt><dd id="total-price" class="text-lg font-black"></dd></div>
            <div class="flex justify-between rounded-xl bg-amber-50 p-3"><dt>Minimal DP</dt><dd id="min-dp" class="font-bold text-amber-800"></dd></div>
        </dl>
        <p class="mt-5 text-xs leading-5 text-slate-400">Estimasi final dikunci saat reservasi dibuat. Slot baru terkonfirmasi setelah pembayaran diverifikasi pengelola.</p>
    </aside>
</div>
@endsection

@push('scripts')
<script>
    const priceFields = ['court_id', 'booking_date', 'start_hour', 'duration_hours', 'membership_id'];
    const priceMessage = document.getElementById('price-message');
    const priceBreakdown = document.getElementById('price-breakdown');
    const rupiah = value => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(value);
    async function refreshPrice() {
        const values = Object.fromEntries(priceFields.map(id => [id, document.getElementById(id).value]));
        if (!values.court_id || !values.booking_date) return;
        priceMessage.textContent = 'Menghitung estimasi harga…';
        priceBreakdown.classList.add('hidden');
        const query = new URLSearchParams(values);
        try {
            const response = await fetch(`{{ route('bookings.price-preview') }}?${query}`, {
                headers: { 'Accept': 'application/json' }
            });
            const result = await response.json();
            if (!response.ok || !result.success) throw new Error(result.message || 'Simulasi harga gagal.');
            const price = result.price;
            document.getElementById('day-hours').textContent = `${price.day_hours} jam`;
            document.getElementById('day-cost').textContent = rupiah(price.day_cost);
            document.getElementById('night-hours').textContent = `${price.night_hours} jam`;
            document.getElementById('night-cost').textContent = rupiah(price.night_cost);
            document.getElementById('weekend-surcharge').textContent = rupiah(price.weekend_surcharge);
            document.getElementById('member-discount').textContent = `− ${rupiah(price.member_discount)}`;
            document.getElementById('total-price').textContent = rupiah(price.total_price);
            document.getElementById('min-dp').textContent = rupiah(price.min_dp_amount);
            priceMessage.textContent = 'Rincian harga berdasarkan pilihan Anda.';
            priceBreakdown.classList.remove('hidden');
        } catch (error) {
            priceMessage.textContent = error.message;
        }
    }
    priceFields.forEach(id => document.getElementById(id).addEventListener('change', refreshPrice));
    refreshPrice();
</script>
@endpush
