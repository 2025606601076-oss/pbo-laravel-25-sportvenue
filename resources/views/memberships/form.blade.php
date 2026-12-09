@extends('layouts.app')

@section('title', $membership->exists ? 'Kelola Member' : 'Daftarkan Member')
@section('subtitle', 'Atur paket, jadwal rutin, dan kuota.')

@section('content')
<div class="mx-auto max-w-3xl">
    <div class="mb-6"><a href="{{ route('memberships.index') }}" class="text-sm font-semibold text-emerald-700 hover:underline">← Kembali ke member</a><h1 class="mt-3 text-3xl font-black">{{ $membership->exists ? 'Kelola Paket Member' : 'Daftarkan Paket Member' }}</h1></div>
    <form method="POST" action="{{ $membership->exists ? route('memberships.update', $membership) : route('memberships.store') }}" class="grid gap-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-2 sm:p-7">
        @csrf
        @if ($membership->exists)
            @method('PUT')
            <div class="rounded-xl bg-slate-50 p-4 sm:col-span-2"><p class="text-xs text-slate-500">Member</p><p class="mt-1 font-bold">{{ $membership->user->name }} · {{ $membership->plan_name }}</p></div>
            <label class="text-sm font-semibold">Status
                <select name="status" required class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal">
                    @foreach (['active' => 'Aktif', 'expired' => 'Kedaluwarsa', 'suspended' => 'Ditangguhkan'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('status', $membership->status) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm font-semibold">Diskon (%)<input type="number" name="discount_percent" min="0" max="100" step="0.01" value="{{ old('discount_percent', $membership->discount_percent) }}" required class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal"></label>
            <label class="text-sm font-semibold">Kuota bulanan (jam)<input type="number" name="monthly_quota_hours" min="1" max="744" value="{{ old('monthly_quota_hours', $membership->monthly_quota_hours) }}" required class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal"></label>
            <label class="text-sm font-semibold">Jam terpakai<input type="number" name="used_hours" min="0" value="{{ old('used_hours', $membership->used_hours) }}" required class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal"></label>
            <label class="text-sm font-semibold">Tanggal akhir paket<input type="date" name="end_date" value="{{ old('end_date', $membership->end_date?->format('Y-m-d')) }}" class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal"></label>
        @else
            <label class="text-sm font-semibold sm:col-span-2">Member
                <select name="user_id" required class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal"><option value="">Pilih member</option>@foreach ($members as $member)<option value="{{ $member->id }}" @selected(old('user_id') == $member->id)>{{ $member->name }} · {{ $member->email }}</option>@endforeach</select>
            </label>
            <label class="text-sm font-semibold">Paket
                <select id="plan-name" name="plan_name" required class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal">
                    @foreach (['Silver' => 'Silver', 'Gold' => 'Gold', 'Platinum' => 'Platinum'] as $value => $label)<option value="{{ $value }}" @selected(old('plan_name') === $value)>{{ $label }}</option>@endforeach
                </select>
            </label>
            <label class="text-sm font-semibold">Lapangan spesifik <span class="font-normal text-slate-400">(opsional)</span>
                <select name="court_id" class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal"><option value="">Semua lapangan</option>@foreach ($courts as $court)<option value="{{ $court->id }}" @selected(old('court_id') == $court->id)>{{ $court->name }} · {{ ucfirst($court->type) }}</option>@endforeach</select>
            </label>
            <label class="text-sm font-semibold">Diskon (%)<input id="discount-percent" type="number" name="discount_percent" min="0" max="100" step="0.01" value="{{ old('discount_percent', 5) }}" required class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal"></label>
            <label class="text-sm font-semibold">Kuota bulanan (jam)<input id="monthly-quota" type="number" name="monthly_quota_hours" min="1" max="744" value="{{ old('monthly_quota_hours', 8) }}" required class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal"></label>
            <label class="text-sm font-semibold">Hari rutin
                <select name="routine_day" required class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal">@foreach (['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'] as $day)<option value="{{ $day }}" @selected(old('routine_day') === $day)>{{ $day }}</option>@endforeach</select>
            </label>
            <label class="text-sm font-semibold">Jam mulai<input type="number" name="routine_start_hour" min="6" max="22" value="{{ old('routine_start_hour', 18) }}" required class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal"></label>
            <label class="text-sm font-semibold">Durasi rutin (jam)<input type="number" name="routine_duration_hours" min="1" max="17" value="{{ old('routine_duration_hours', 2) }}" required class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal"></label>
            <label class="text-sm font-semibold">Tanggal mulai<input type="date" name="start_date" value="{{ old('start_date', now()->toDateString()) }}" required class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal"></label>
            <label class="text-sm font-semibold">Tanggal akhir <span class="font-normal text-slate-400">(opsional)</span><input type="date" name="end_date" value="{{ old('end_date') }}" class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal"></label>
        @endif
        <div class="flex gap-3 sm:col-span-2"><button class="rounded-xl bg-pitch-900 px-5 py-3 font-bold text-white">Simpan paket</button><a href="{{ route('memberships.index') }}" class="rounded-xl border border-slate-200 px-5 py-3 font-semibold">Batal</a></div>
    </form>
</div>
@endsection

@if (! $membership->exists)
    @push('scripts')
    <script>
        const planInput = document.getElementById('plan-name');
        const discountInput = document.getElementById('discount-percent');
        const quotaInput = document.getElementById('monthly-quota');
        const defaults = { Silver: [5, 8], Gold: [10, 16], Platinum: [15, 32] };
        planInput.addEventListener('change', () => {
            [discountInput.value, quotaInput.value] = defaults[planInput.value];
        });
    </script>
    @endpush
@endif
