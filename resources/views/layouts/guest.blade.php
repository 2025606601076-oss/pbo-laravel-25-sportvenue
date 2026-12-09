<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'SportVenue') · {{ config('app.name') }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { theme: { extend: { colors: { pitch: { 950: '#0b1713', 900: '#10221b', 500: '#a3e635' } } } } };
    </script>
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 antialiased">
    <header class="bg-pitch-950 text-white">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-5 py-4 sm:px-8">
            <a href="{{ route('home') }}" class="flex items-center gap-3"><span class="flex h-10 w-10 items-center justify-center rounded-xl bg-pitch-500 font-black text-pitch-950">S</span><span class="font-bold">SportVenue Booking</span></a>
            <a href="{{ route('home') }}" class="text-sm text-white/70 hover:text-white">Beranda</a>
        </div>
    </header>
    <main class="mx-auto max-w-7xl px-4 py-10 sm:px-8 sm:py-14">
        @if (session('success'))
            <div class="mx-auto mb-5 max-w-xl rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
        @endif
        @yield('content')
    </main>
</body>
</html>
