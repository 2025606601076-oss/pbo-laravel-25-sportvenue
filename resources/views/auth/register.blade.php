@extends('layouts.guest')

@section('title', 'Daftar')

@section('content')
<div class="mx-auto max-w-lg rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-9">
    <p class="text-sm font-bold uppercase tracking-[0.18em] text-emerald-700">Bergabung bersama kami</p>
    <h1 class="mt-2 text-3xl font-black tracking-tight">Buat akun member</h1>
    <p class="mt-2 text-sm text-slate-500">Akun yang didaftarkan di sini otomatis memiliki akses member.</p>

    @if ($errors->any())
        <div class="mt-5 rounded-xl bg-rose-50 p-3 text-sm text-rose-700" role="alert">
            @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('register.store') }}" class="mt-7 grid gap-5 sm:grid-cols-2">
        @csrf
        <label class="block text-sm font-semibold sm:col-span-2">Nama lengkap
            <input name="name" value="{{ old('name') }}" required maxlength="120" autocomplete="name" class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal focus:border-emerald-600 focus:outline-none">
        </label>
        <label class="block text-sm font-semibold sm:col-span-2">Email
            <input type="email" name="email" value="{{ old('email') }}" required autocomplete="email" class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal focus:border-emerald-600 focus:outline-none">
        </label>
        <label class="block text-sm font-semibold">Nomor telepon <span class="font-normal text-slate-400">(opsional)</span>
            <input name="phone" value="{{ old('phone') }}" autocomplete="tel" class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal focus:border-emerald-600 focus:outline-none">
        </label>
        <span class="hidden sm:block"></span>
        <label class="block text-sm font-semibold">Kata sandi
            <input type="password" name="password" required autocomplete="new-password" class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal focus:border-emerald-600 focus:outline-none">
        </label>
        <label class="block text-sm font-semibold">Ulangi kata sandi
            <input type="password" name="password_confirmation" required autocomplete="new-password" class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal focus:border-emerald-600 focus:outline-none">
        </label>
        <button class="rounded-xl bg-pitch-900 px-4 py-3 font-bold text-white hover:bg-pitch-800 sm:col-span-2">Daftar sekarang</button>
    </form>
    <p class="mt-6 text-center text-sm text-slate-500">Sudah memiliki akun? <a href="{{ route('login') }}" class="font-bold text-emerald-700 hover:underline">Masuk</a></p>
</div>
@endsection
