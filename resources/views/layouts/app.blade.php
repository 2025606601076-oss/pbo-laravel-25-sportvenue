<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0b1713">
    <title>@yield('title', 'SportVenue') · {{ config('app.name') }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        pitch: { 950: '#0b1713', 900: '#10221b', 800: '#183328', 500: '#a3e635', 400: '#bef264' }
                    }
                }
            }
        };
    </script>
    @stack('head')
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <div class="min-h-screen lg:flex">
        <aside class="bg-pitch-950 text-white lg:flex lg:w-64 lg:flex-col">
            <div class="flex items-center justify-between px-5 py-5 lg:px-6">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-pitch-500 text-xl font-black text-pitch-950">S</span>
                    <span><span class="block font-bold">SportVenue</span><span class="text-xs text-white/50">BOOKING</span></span>
                </a>
                <span class="rounded-full bg-white/10 px-2.5 py-1 text-xs capitalize text-white/70 lg:hidden">{{ auth()->user()->role }}</span>
            </div>
            <nav class="flex gap-1 overflow-x-auto px-3 pb-3 text-sm lg:flex-1 lg:flex-col lg:overflow-visible lg:px-4 lg:py-4" aria-label="Navigasi aplikasi">
                <a href="{{ route('dashboard') }}" class="whitespace-nowrap rounded-xl px-3 py-2.5 text-white/75 hover:bg-white/10 hover:text-white">Dashboard</a>
                <a href="{{ route('schedule') }}" class="whitespace-nowrap rounded-xl px-3 py-2.5 text-white/75 hover:bg-white/10 hover:text-white">Jadwal Lapangan</a>
                <a href="{{ route('courts.index') }}" class="whitespace-nowrap rounded-xl px-3 py-2.5 text-white/75 hover:bg-white/10 hover:text-white">Lapangan</a>
                <a href="{{ route('bookings.index') }}" class="whitespace-nowrap rounded-xl px-3 py-2.5 text-white/75 hover:bg-white/10 hover:text-white">Reservasi</a>
                <a href="{{ route('memberships.index') }}" class="whitespace-nowrap rounded-xl px-3 py-2.5 text-white/75 hover:bg-white/10 hover:text-white">Member Rutin</a>
                <a href="{{ route('payments.index') }}" class="whitespace-nowrap rounded-xl px-3 py-2.5 text-white/75 hover:bg-white/10 hover:text-white">Pembayaran</a>
                @if (in_array(auth()->user()->role, ['admin', 'staff'], true))
                    <a href="{{ route('reports.index') }}" class="whitespace-nowrap rounded-xl px-3 py-2.5 text-white/75 hover:bg-white/10 hover:text-white">Laporan</a>
                @endif
            </nav>
            <div class="hidden border-t border-white/10 p-4 lg:block">
                <p class="truncate text-sm font-semibold">{{ auth()->user()->name }}</p>
                <p class="mt-1 text-xs capitalize text-white/50">{{ auth()->user()->role }}</p>
                <form method="POST" action="{{ route('logout') }}" class="mt-4">
                    @csrf
                    <button class="w-full rounded-xl border border-white/15 px-3 py-2 text-left text-sm text-white/75 hover:bg-white/10">Keluar</button>
                </form>
            </div>
        </aside>

        <main class="min-w-0 flex-1">
            <header class="flex items-center justify-between border-b border-slate-200 bg-white px-5 py-4 sm:px-8">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-emerald-700">SportVenue Booking</p>
                    <p class="mt-1 text-sm text-slate-500">@yield('subtitle', 'Kelola jadwal dan reservasi dengan mudah.')</p>
                </div>
                <div class="flex items-center gap-3">
                    <span class="hidden text-right sm:block"><span class="block text-sm font-semibold">{{ auth()->user()->name }}</span><span class="text-xs capitalize text-slate-500">{{ auth()->user()->role }}</span></span>
                    <form method="POST" action="{{ route('logout') }}" class="lg:hidden">
                        @csrf
                        <button class="rounded-lg border border-slate-200 px-3 py-2 text-sm">Keluar</button>
                    </form>
                </div>
            </header>

            <div class="mx-auto max-w-7xl px-4 py-6 sm:px-8 sm:py-8">
                @if (session('success'))
                    <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('success') }}</div>
                @endif
                @if ($errors->any())
                    <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                        <p class="font-semibold">Periksa kembali data Anda:</p>
                        <ul class="mt-1 list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                @endif
                @yield('content')
            </div>
        </main>
    </div>
    @stack('scripts')
</body>
</html>
