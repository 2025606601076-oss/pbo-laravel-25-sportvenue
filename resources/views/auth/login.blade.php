@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
<div class="mx-auto max-w-md rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-9">
    <p class="text-sm font-bold uppercase tracking-[0.18em] text-emerald-700">Selamat datang kembali</p>
    <h1 class="mt-2 text-3xl font-black tracking-tight">Masuk ke SportVenue</h1>
    <p class="mt-2 text-sm text-slate-500">Masuk untuk mengatur jadwal bermain dan reservasi Anda.</p>

    @if ($errors->any())
        <div class="mt-5 rounded-xl bg-rose-50 p-3 text-sm text-rose-700" role="alert">
            @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="mt-7 space-y-5">
        @csrf
        <label class="block text-sm font-semibold">Email
            <input type="email" name="email" value="{{ old('email') }}" required autocomplete="email" class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100">
        </label>
        <label class="block text-sm font-semibold">Kata sandi
            <input type="password" name="password" required autocomplete="current-password" class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100">
        </label>
        <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="remember" value="1" class="rounded border-slate-300"> Ingat saya</label>
        <button class="w-full rounded-xl bg-pitch-900 px-4 py-3 font-bold text-white hover:bg-pitch-800">Masuk</button>
    </form>
    <p class="mt-6 text-center text-sm text-slate-500">Belum punya akun? <a href="{{ route('register') }}" class="font-bold text-emerald-700 hover:underline">Daftar sebagai member</a></p>
    <p class="mt-3 text-center text-sm"><a href="{{ route('home') }}" class="text-slate-500 hover:text-slate-900">Kembali ke beranda</a></p>
</div>
@endsection
