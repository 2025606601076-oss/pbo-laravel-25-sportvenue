@extends('layouts.app')

@section('title', 'Laporan')
@section('subtitle', 'Analisis pendapatan dan okupansi lapangan.')

@section('content')
<div class="no-print mb-6 flex flex-wrap items-end justify-between gap-4">
    <div><p class="text-sm font-semibold text-emerald-700">Analitik operasional</p><h1 class="mt-1 text-3xl font-black tracking-tight">Laporan</h1><p class="mt-2 text-sm text-slate-500">{{ $periodLabel }}</p></div>
    <div class="flex gap-2"><a href="{{ $exportUrl }}" class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-bold hover:bg-slate-50">Export CSV</a><button onclick="window.print()" class="rounded-xl bg-pitch-900 px-4 py-3 text-sm font-bold text-white hover:bg-pitch-800">Cetak laporan</button></div>
</div>
<form method="GET" action="{{ route('reports.index') }}" class="no-print mb-6 grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:grid-cols-2 xl:grid-cols-[1fr_1fr_1fr_auto]">
    <label class="text-xs font-semibold text-slate-500">Tanggal awal<input type="date" name="start_date" value="{{ $filters['start_date'] }}" required class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm font-normal text-slate-900"></label>
    <label class="text-xs font-semibold text-slate-500">Tanggal akhir<input type="date" name="end_date" value="{{ $filters['end_date'] }}" required class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm font-normal text-slate-900"></label>
    <label class="text-xs font-semibold text-slate-500">Cabang olahraga
        <select name="court_type" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm font-normal text-slate-900"><option value="">Semua cabang</option>@foreach (['futsal' => 'Futsal', 'badminton' => 'Badminton', 'padel' => 'Padel'] as $value => $label)<option value="{{ $value }}" @selected($filters['court_type'] === $value)>{{ $label }}</option>@endforeach</select>
    </label>
    <button class="self-end rounded-xl bg-pitch-900 px-4 py-2.5 text-sm font-bold text-white">Terapkan</button>
</form>

<section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
    <article class="rounded-2xl bg-pitch-950 p-5 text-white"><p class="text-sm text-white/60">Pendapatan terverifikasi</p><p class="mt-3 text-2xl font-black">Rp {{ number_format($metrics['verified_revenue'], 0, ',', '.') }}</p><p class="mt-2 text-xs text-white/45">Berdasarkan pembayaran pada periode</p></article>
    <article class="rounded-2xl border border-slate-200 bg-white p-5"><p class="text-sm text-slate-500">Pembayaran DP</p><p class="mt-3 text-2xl font-black">Rp {{ number_format($metrics['revenue_by_payment_type']['dp'], 0, ',', '.') }}</p><p class="mt-2 text-xs text-slate-400">Terverifikasi</p></article>
    <article class="rounded-2xl border border-slate-200 bg-white p-5"><p class="text-sm text-slate-500">Pelunasan</p><p class="mt-3 text-2xl font-black">Rp {{ number_format($metrics['revenue_by_payment_type']['settlement'], 0, ',', '.') }}</p><p class="mt-2 text-xs text-slate-400">Pembayaran sisa tagihan</p></article>
    <article class="rounded-2xl border border-slate-200 bg-white p-5"><p class="text-sm text-slate-500">Bayar penuh</p><p class="mt-3 text-2xl font-black">Rp {{ number_format($metrics['revenue_by_payment_type']['full'], 0, ',', '.') }}</p><p class="mt-2 text-xs text-slate-400">Lunas dalam satu transaksi</p></article>
    <article class="rounded-2xl border border-slate-200 bg-white p-5"><p class="text-sm text-slate-500">Member rutin aktif</p><p class="mt-3 text-2xl font-black">{{ $metrics['active_memberships'] }}</p><p class="mt-2 text-xs text-slate-400">Aktif pada akhir periode</p></article>
</section>

<div class="mt-6 grid gap-6 lg:grid-cols-2">
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="text-lg font-bold">Pendapatan per cabang</h2><p class="mt-1 text-sm text-slate-500">Seluruh jenis pembayaran yang telah diverifikasi</p>
        <div class="mt-6 space-y-5">
            @foreach (['futsal' => 'Futsal', 'badminton' => 'Badminton', 'padel' => 'Padel'] as $type => $label)
                @php $amount = $metrics['revenue_by_court_type'][$type]; $maximum = max($metrics['revenue_by_court_type']); $width = $maximum > 0 ? ($amount / $maximum) * 100 : 0; @endphp
                <div><div class="mb-2 flex justify-between text-sm"><span class="font-semibold">{{ $label }}</span><span>Rp {{ number_format($amount, 0, ',', '.') }}</span></div><div class="h-2.5 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-emerald-500" style="width: {{ $width }}%"></div></div></div>
            @endforeach
        </div>
    </section>
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="text-lg font-bold">Okupansi lapangan</h2><p class="mt-1 text-sm text-slate-500">Booking pending, confirmed, dan completed · lapangan aktif</p>
        @foreach (['day' => 'Siang · 06:00–17:00', 'night' => 'Malam · 17:00–23:00'] as $period => $label)
            <div class="mt-6">
                <div class="flex items-center justify-between"><div><p class="text-sm font-semibold">{{ $label }}</p><p class="mt-1 text-xs text-slate-500">{{ $metrics['occupancy'][$period]['booked_hours'] }} dari {{ $metrics['occupancy'][$period]['capacity_hours'] }} jam tersedia</p></div><span class="text-xl font-black">{{ number_format($metrics['occupancy'][$period]['percent'], 1) }}%</span></div>
                <div class="mt-3 h-2.5 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full {{ $period === 'day' ? 'bg-amber-400' : 'bg-indigo-500' }}" style="width: {{ min(100, $metrics['occupancy'][$period]['percent']) }}%"></div></div>
            </div>
        @endforeach
    </section>
</div>

<section class="mt-6 rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4"><div><h2 class="font-bold">Transaksi terverifikasi</h2><p class="mt-1 text-xs text-slate-500">{{ $transactions->total() }} transaksi pada periode yang dipilih</p></div><span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">CSV tersedia</span></div>
    <div class="overflow-x-auto">
        <table class="w-full min-w-[760px] text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-5 py-3">Waktu</th><th class="px-5 py-3">Kode booking</th><th class="px-5 py-3">Member</th><th class="px-5 py-3">Cabang</th><th class="px-5 py-3">Jenis</th><th class="px-5 py-3 text-right">Nominal</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($transactions as $payment)
                    <tr><td class="px-5 py-3">{{ $payment->paid_at?->locale('id')->translatedFormat('d M Y, H:i') }}</td><td class="px-5 py-3 font-mono text-xs">{{ $payment->booking->booking_code }}</td><td class="px-5 py-3">{{ $payment->booking->user->name }}</td><td class="px-5 py-3 capitalize">{{ $payment->booking->court->type }}</td><td class="px-5 py-3 capitalize">{{ $payment->payment_type }}</td><td class="px-5 py-3 text-right font-semibold">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</td></tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-10 text-center text-slate-500">Tidak ada transaksi terverifikasi pada rentang ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="no-print px-5 py-4">{{ $transactions->links() }}</div>
</section>
@endsection

@push('head')
<style>
    @media print {
        body { background: white !important; }
        aside, header, .no-print { display: none !important; }
        main, main > div { padding: 0 !important; margin: 0 !important; max-width: none !important; }
        article, section { break-inside: avoid; box-shadow: none !important; }
    }
</style>
@endpush
