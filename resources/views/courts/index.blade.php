@extends('layouts.app')

@section('title', 'Lapangan')
@section('subtitle', 'Daftar venue dan informasi tarif.')

@section('content')
<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div><p class="text-sm font-semibold text-emerald-700">Venue SportVenue</p><h1 class="mt-1 text-3xl font-black tracking-tight">Lapangan</h1></div>
    @if (in_array(auth()->user()->role, ['admin', 'staff'], true))
        <a href="{{ route('courts.create') }}" class="rounded-xl bg-pitch-900 px-4 py-3 text-sm font-bold text-white hover:bg-pitch-800">+ Tambah lapangan</a>
    @endif
</div>

<form method="GET" action="{{ route('courts.index') }}" class="mb-5 grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:grid-cols-[1fr_200px_auto]">
    <input name="q" value="{{ request('q') }}" placeholder="Cari nama atau kode lapangan" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-emerald-600 focus:outline-none">
    <select name="type" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-emerald-600 focus:outline-none">
        <option value="">Semua olahraga</option>
        @foreach (['futsal' => 'Futsal', 'badminton' => 'Badminton', 'padel' => 'Padel'] as $value => $label)
            <option value="{{ $value }}" @selected(request('type') === $value)>{{ $label }}</option>
        @endforeach
    </select>
    <div class="flex gap-2"><button class="rounded-xl bg-pitch-900 px-4 py-2.5 text-sm font-bold text-white">Filter</button><a href="{{ route('courts.index') }}" class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold">Reset</a></div>
</form>

<div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
    @forelse ($courts as $court)
        <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            @if ($court->photo_path)
                <img src="{{ asset('storage/'.$court->photo_path) }}" alt="Foto {{ $court->name }}" class="h-44 w-full object-cover">
            @else
                <div class="flex h-36 items-center justify-center bg-gradient-to-br from-pitch-900 to-emerald-700 text-5xl text-white/80">
                    {{ ['futsal' => '⚽', 'badminton' => '🏸', 'padel' => '🎾'][$court->type] }}
                </div>
            @endif
            <div class="p-5">
                <div class="flex items-start justify-between gap-3">
                    <div><p class="text-xs font-bold uppercase tracking-wider text-emerald-700">{{ ucfirst($court->type) }} · {{ $court->code }}</p><h2 class="mt-1 text-xl font-bold">{{ $court->name }}</h2></div>
                    <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $court->status === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800' }}">{{ $court->status === 'active' ? 'Aktif' : 'Maintenance' }}</span>
                </div>
                <p class="mt-3 min-h-10 text-sm leading-5 text-slate-500">{{ $court->description ?: 'Lapangan siap untuk sesi olahraga Anda.' }}</p>
                <div class="mt-4 grid grid-cols-2 gap-3 rounded-xl bg-slate-50 p-3 text-sm">
                    <div><p class="text-xs text-slate-500">Tarif siang</p><p class="mt-1 font-bold">Rp {{ number_format((float) $court->base_day_rate, 0, ',', '.') }}<span class="font-normal text-slate-500">/jam</span></p></div>
                    <div><p class="text-xs text-slate-500">Tarif malam</p><p class="mt-1 font-bold">Rp {{ number_format((float) $court->base_night_rate, 0, ',', '.') }}<span class="font-normal text-slate-500">/jam</span></p></div>
                </div>
                <div class="mt-4 flex items-center justify-between">
                    <span class="text-xs text-slate-400">{{ $court->bookings_count }} reservasi tercatat</span>
                    <div class="flex gap-2">
                        @if ($court->status === 'active')
                            <a href="{{ route('bookings.create', ['court_id' => $court->id]) }}" class="rounded-lg bg-emerald-50 px-3 py-2 text-xs font-bold text-emerald-800 hover:bg-emerald-100">Pesan</a>
                        @endif
                        @if (in_array(auth()->user()->role, ['admin', 'staff'], true))
                            <a href="{{ route('courts.edit', $court) }}" class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold hover:bg-slate-50">Edit</a>
                            <form method="POST" action="{{ route('courts.destroy', $court) }}" onsubmit="return confirm('Ubah status ketersediaan lapangan ini?')">
                                @csrf @method('DELETE')
                                <button class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold hover:bg-slate-50">{{ $court->status === 'active' ? 'Maintenance' : 'Aktifkan' }}</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </article>
    @empty
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-slate-500 md:col-span-2 xl:col-span-3">Tidak ada lapangan yang cocok dengan filter.</div>
    @endforelse
</div>
<div class="mt-6">{{ $courts->links() }}</div>
@endsection
