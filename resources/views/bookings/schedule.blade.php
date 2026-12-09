@extends('layouts.app')

@section('title', 'Jadwal Lapangan')
@section('subtitle', $dateLabel)

@section('content')
<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div><p class="text-sm font-semibold text-emerald-700">Ketersediaan per jam</p><h1 class="mt-1 text-3xl font-black tracking-tight">Jadwal Lapangan</h1><p class="mt-2 text-sm text-slate-500">{{ $dateLabel }}</p></div>
    <a href="{{ route('bookings.create') }}" class="rounded-xl bg-pitch-900 px-4 py-3 text-sm font-bold text-white hover:bg-pitch-800">Pesan slot</a>
</div>
<form method="GET" action="{{ route('schedule') }}" class="mb-5 flex flex-wrap gap-3 rounded-2xl border border-slate-200 bg-white p-4">
    <input type="date" name="date" value="{{ $grid['date'] }}" required class="rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
    <select name="type" class="rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
        <option value="">Semua olahraga</option>
        @foreach (['futsal' => 'Futsal', 'badminton' => 'Badminton', 'padel' => 'Padel'] as $value => $label)
            <option value="{{ $value }}" @selected($type === $value)>{{ $label }}</option>
        @endforeach
    </select>
    <button class="rounded-xl bg-pitch-900 px-4 py-2.5 text-sm font-bold text-white">Tampilkan</button>
    <div class="ml-auto flex flex-wrap items-center gap-3 text-xs text-slate-500">
        <span class="flex items-center gap-1.5"><i class="h-2.5 w-2.5 rounded-full bg-emerald-500"></i>Tersedia siang</span>
        <span class="flex items-center gap-1.5"><i class="h-2.5 w-2.5 rounded-full bg-indigo-500"></i>Tersedia malam</span>
        <span class="flex items-center gap-1.5"><i class="h-2.5 w-2.5 rounded-full bg-slate-400"></i>Terbooking / maintenance</span>
    </div>
</form>
<div class="space-y-4">
    @forelse ($grid['courts'] as $court)
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-4">
                <div><h2 class="font-bold">{{ $court['name'] }} <span class="font-mono text-xs text-slate-400">{{ $court['code'] }}</span></h2><p class="mt-1 text-xs capitalize text-slate-500">{{ $court['type'] }}</p></div>
                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $court['status'] === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800' }}">{{ $court['status'] === 'active' ? 'Aktif' : 'Maintenance' }}</span>
            </div>
            <div class="overflow-x-auto">
                <div class="grid min-w-[900px] grid-cols-[90px_repeat(17,minmax(45px,1fr))] gap-1 p-3">
                    <div class="px-1 py-2 text-xs font-semibold text-slate-400">Mulai</div>
                    @foreach ($grid['slots'] as $hour)
                        <div class="py-2 text-center text-[11px] font-semibold text-slate-500">{{ sprintf('%02d', $hour) }}</div>
                    @endforeach
                    <div class="flex items-center px-1 text-xs text-slate-500">Ketersediaan</div>
                    @foreach ($court['slots'] as $slot)
                        @php
                            $booked = ! $slot['available'] && $court['status'] === 'active';
                            $maintenance = $court['status'] !== 'active';
                            $night = $slot['start_hour'] >= 17;
                            $slotStatus = $booked ? 'Terbooking' : ($maintenance ? 'Maintenance' : ($night ? 'Tersedia malam' : 'Tersedia siang'));
                        @endphp
                        <div aria-label="{{ sprintf('%02d:00–%02d:00', $slot['start_hour'], $slot['end_hour']) }} · {{ $slotStatus }}" title="{{ sprintf('%02d:00–%02d:00', $slot['start_hour'], $slot['end_hour']) }} · {{ $slotStatus }}" class="flex h-9 items-center justify-center rounded-md text-[9px] font-bold text-white {{ $booked || $maintenance ? 'bg-slate-400' : ($night ? 'bg-indigo-500' : 'bg-emerald-500') }}">
                            <span aria-hidden="true">{{ $booked || $maintenance ? '×' : '✓' }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @empty
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-slate-500">Belum ada lapangan untuk filter ini.</div>
    @endforelse
</div>
<p class="mt-4 text-xs text-slate-500">Setiap kolom mewakili satu jam penuh. Malam dimulai pukul 17:00.</p>
@endsection
