@extends('layouts.app')

@section('title', 'Member Rutin')
@section('subtitle', 'Paket berlangganan, jadwal rutin, dan kuota member.')

@section('content')
<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div><p class="text-sm font-semibold text-emerald-700">Program loyalitas</p><h1 class="mt-1 text-3xl font-black tracking-tight">Member Rutin</h1></div>
    @if (in_array(auth()->user()->role, ['admin', 'staff'], true))
        <a href="{{ route('memberships.create') }}" class="rounded-xl bg-pitch-900 px-4 py-3 text-sm font-bold text-white hover:bg-pitch-800">+ Daftarkan paket</a>
    @endif
</div>
<form method="GET" action="{{ route('memberships.index') }}" class="mb-5 grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:grid-cols-[1fr_200px_auto]">
    <input name="q" value="{{ request('q') }}" placeholder="Cari nama atau email member" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
    <select name="status" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
        <option value="">Semua status</option>
        @foreach (['active' => 'Aktif', 'expired' => 'Kedaluwarsa', 'suspended' => 'Ditangguhkan'] as $value => $label)
            <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
        @endforeach
    </select>
    <div class="flex gap-2"><button class="rounded-xl bg-pitch-900 px-4 py-2.5 text-sm font-bold text-white">Filter</button><a href="{{ route('memberships.index') }}" class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm">Reset</a></div>
</form>
<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="overflow-x-auto">
        <table class="w-full min-w-[800px] text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-5 py-4">Member</th><th class="px-5 py-4">Paket</th><th class="px-5 py-4">Jadwal rutin</th><th class="px-5 py-4">Kuota</th><th class="px-5 py-4">Masa aktif</th><th class="px-5 py-4">Status</th><th class="px-5 py-4"></th></tr></thead>
            <tbody class="divide-y divide-slate-100">
            @forelse ($memberships as $membership)
                <tr>
                    <td class="px-5 py-4"><p class="font-semibold">{{ $membership->user->name }}</p><p class="mt-1 text-xs text-slate-500">{{ $membership->user->email }}</p></td>
                    <td class="px-5 py-4"><span class="font-semibold">{{ $membership->plan_name }}</span><span class="mt-1 block text-xs text-emerald-700">{{ number_format((float) $membership->discount_percent, 0) }}% diskon</span></td>
                    <td class="px-5 py-4">{{ $membership->routine_day }}<span class="mt-1 block text-xs text-slate-500">{{ sprintf('%02d:00 · %d jam', $membership->routine_start_hour, $membership->routine_duration_hours) }}</span></td>
                    <td class="px-5 py-4"><span class="font-semibold">{{ $membership->used_hours }} / {{ $membership->monthly_quota_hours }} jam</span><div class="mt-2 h-1.5 w-28 overflow-hidden rounded-full bg-slate-100"><div class="h-full bg-emerald-500" style="width: {{ min(100, ($membership->used_hours / max(1, $membership->monthly_quota_hours)) * 100) }}%"></div></div></td>
                    <td class="px-5 py-4 text-xs">{{ $membership->start_date->locale('id')->translatedFormat('d M Y') }}<span class="block text-slate-500">{{ $membership->end_date?->locale('id')->translatedFormat('d M Y') ?? 'Tanpa batas akhir' }}</span></td>
                    <td class="px-5 py-4"><span class="rounded-full px-2.5 py-1 text-xs capitalize {{ $membership->status === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">{{ $membership->status }}</span></td>
                    <td class="px-5 py-4 text-right">
                        @if (in_array(auth()->user()->role, ['admin', 'staff'], true))
                            <div class="flex justify-end gap-2"><a href="{{ route('memberships.edit', $membership) }}" class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold">Kelola</a>
                                @if ($membership->status === 'active')
                                    <form method="POST" action="{{ route('memberships.destroy', $membership) }}" onsubmit="return confirm('Tangguhkan paket member ini?')">@csrf @method('DELETE')<button class="rounded-lg border border-rose-200 px-3 py-2 text-xs font-semibold text-rose-700">Tangguhkan</button></form>
                                @endif
                            </div>
                        @else
                            <span class="text-xs text-slate-400">Paket Anda</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-5 py-12 text-center text-slate-500">Belum ada paket member yang cocok.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-5">{{ $memberships->links() }}</div>
@endsection
