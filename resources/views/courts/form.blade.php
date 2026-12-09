@extends('layouts.app')

@section('title', $court->exists ? 'Edit Lapangan' : 'Tambah Lapangan')
@section('subtitle', 'Kelola data dan harga lapangan.')

@section('content')
@php
    $specification = $court->spec_attribute ?? [];
    $specValue = match ($court->type) {
        'futsal' => $specification['floor_type'] ?? '',
        'badminton' => $specification['carpet_grade'] ?? '',
        'padel' => isset($specification['is_indoor']) ? ($specification['is_indoor'] ? 'true' : 'false') : '',
        default => '',
    };
@endphp
<div class="mx-auto max-w-3xl">
    <div class="mb-6"><a href="{{ route('courts.index') }}" class="text-sm font-semibold text-emerald-700 hover:underline">← Kembali ke lapangan</a><h1 class="mt-3 text-3xl font-black">{{ $court->exists ? 'Edit Lapangan' : 'Tambah Lapangan' }}</h1></div>
    <form method="POST" action="{{ $court->exists ? route('courts.update', $court) : route('courts.store') }}" enctype="multipart/form-data" class="grid gap-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-2 sm:p-7">
        @csrf
        @if ($court->exists) @method('PUT') @endif
        <label class="text-sm font-semibold">Kode lapangan
            <input name="code" value="{{ old('code', $court->code) }}" required maxlength="20" class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal uppercase focus:border-emerald-600 focus:outline-none">
        </label>
        <label class="text-sm font-semibold">Nama lapangan
            <input name="name" value="{{ old('name', $court->name) }}" required maxlength="120" class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal focus:border-emerald-600 focus:outline-none">
        </label>
        <label class="text-sm font-semibold">Jenis olahraga
            <select id="court-type" name="type" required class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal focus:border-emerald-600 focus:outline-none">
                @foreach (['futsal' => 'Futsal', 'badminton' => 'Badminton', 'padel' => 'Padel'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('type', $court->type) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-sm font-semibold"><span id="spec-label">Spesifikasi</span>
            <select id="court-spec" name="spec_attribute" class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal focus:border-emerald-600 focus:outline-none"></select>
        </label>
        <label class="text-sm font-semibold">Tarif siang (Rp/jam)
            <input type="number" name="base_day_rate" min="0" step="1000" value="{{ old('base_day_rate', $court->base_day_rate) }}" required class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal focus:border-emerald-600 focus:outline-none">
        </label>
        <label class="text-sm font-semibold">Tarif malam (Rp/jam)
            <input type="number" name="base_night_rate" min="0" step="1000" value="{{ old('base_night_rate', $court->base_night_rate) }}" required class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal focus:border-emerald-600 focus:outline-none">
        </label>
        <label class="text-sm font-semibold sm:col-span-2">Deskripsi
            <textarea name="description" rows="3" maxlength="2000" class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal focus:border-emerald-600 focus:outline-none">{{ old('description', $court->description) }}</textarea>
        </label>
        <label class="text-sm font-semibold sm:col-span-2">Foto lapangan <span class="font-normal text-slate-400">(opsional, maks. 5 MB)</span>
            <input type="file" name="photo" accept="image/*" class="mt-2 block w-full rounded-xl border border-slate-300 px-4 py-3 text-sm font-normal">
        </label>
        <div class="flex gap-3 sm:col-span-2">
            <button class="rounded-xl bg-pitch-900 px-5 py-3 font-bold text-white hover:bg-pitch-800">Simpan lapangan</button>
            <a href="{{ route('courts.index') }}" class="rounded-xl border border-slate-200 px-5 py-3 font-semibold">Batal</a>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    const typeInput = document.getElementById('court-type');
    const specInput = document.getElementById('court-spec');
    const specLabel = document.getElementById('spec-label');
    const currentSpec = @json(old('spec_attribute', $specValue));
    const specOptions = {
        futsal: { label: 'Jenis lantai', options: [['vinyl', 'Vinyl'], ['sintetis', 'Sintetis'], ['interlock', 'Interlock']] },
        badminton: { label: 'Grade karpet', options: [['standard', 'Standard'], ['BWF', 'BWF']] },
        padel: { label: 'Tipe venue', options: [['false', 'Outdoor'], ['true', 'Indoor']] }
    };
    function updateSpecOptions() {
        const selected = specOptions[typeInput.value];
        specLabel.textContent = selected.label;
        specInput.replaceChildren(...selected.options.map(([value, label]) => {
            const option = document.createElement('option');
            option.value = value;
            option.textContent = label;
            option.selected = value === currentSpec;
            return option;
        }));
    }
    typeInput.addEventListener('change', updateSpecOptions);
    updateSpecOptions();
</script>
@endpush
