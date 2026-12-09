<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0b1713">
    <title>{{ config('app.name', 'SportVenue Booking') }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        pitch: {
                            950: '#0b1713',
                            900: '#10221b',
                            800: '#183328',
                            500: '#a3e635',
                            400: '#bef264'
                        }
                    }
                }
            }
        };
    </script>
</head>
<body class="bg-pitch-950 font-sans text-white antialiased">
    <header class="border-b border-white/10">
        <nav class="mx-auto flex max-w-7xl items-center justify-between px-5 py-5 sm:px-8" aria-label="Navigasi utama">
            <a href="/" class="flex items-center gap-3" aria-label="SportVenue Booking, beranda">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-pitch-500 text-pitch-950">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"></circle>
                        <path d="m8.5 5.7 3.5 2 3.5-2M3.3 9.2l3.4 2.4-.1 4.1m14.1-6.5-3.4 2.4.1 4.1M8.2 20l.7-3.8 3.1-1.8 3.1 1.8.7 3.8"></path>
                    </svg>
                </span>
                <span>
                    <span class="block text-base font-bold tracking-tight">SportVenue</span>
                    <span class="block text-xs text-white/55">BOOKING</span>
                </span>
            </a>
            <div class="hidden items-center gap-8 text-sm text-white/70 md:flex">
                <a class="transition hover:text-pitch-400" href="#lapangan">Lapangan</a>
                <a class="transition hover:text-pitch-400" href="#keunggulan">Keunggulan</a>
                <a class="transition hover:text-pitch-400" href="#cara-pesan">Cara pesan</a>
            </div>
            @auth
                <a href="{{ route('dashboard') }}" class="rounded-full bg-pitch-500 px-5 py-2.5 text-sm font-bold text-pitch-950 transition hover:bg-pitch-400">Buka dashboard</a>
            @else
                <div class="flex items-center gap-2">
                    <a href="{{ route('login') }}" class="rounded-full border border-white/20 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-white/10">Masuk</a>
                    <a href="{{ route('register') }}" class="rounded-full bg-pitch-500 px-5 py-2.5 text-sm font-bold text-pitch-950 transition hover:bg-pitch-400">Daftar member</a>
                </div>
            @endauth
        </nav>
    </header>

    <main>
        <section class="relative isolate overflow-hidden">
            <div class="absolute inset-0 -z-10 bg-gradient-to-br from-pitch-800/60 via-pitch-950 to-pitch-950"></div>
            <div class="absolute -right-32 -top-32 -z-10 h-96 w-96 rounded-full bg-pitch-500/10 blur-3xl"></div>
            <div class="mx-auto grid max-w-7xl gap-12 px-5 py-20 sm:px-8 sm:py-28 lg:grid-cols-[1.1fr_0.9fr] lg:items-center">
                <div>
                    <p class="mb-6 inline-flex items-center gap-2 rounded-full border border-pitch-400/25 bg-pitch-400/10 px-4 py-2 text-sm font-medium text-pitch-400">
                        <span class="h-2 w-2 rounded-full bg-pitch-400"></span>
                        Waktunya main, tanpa ribet
                    </p>
                    <h1 class="max-w-3xl text-5xl font-black leading-[1.08] tracking-tight sm:text-6xl lg:text-7xl">
                        Lapangan pilihanmu,
                        <span class="text-pitch-400">tinggal booking.</span>
                    </h1>
                    <p class="mt-6 max-w-xl text-lg leading-8 text-white/65">
                        Temukan jadwal olahraga favorit, lihat pilihan lapangan, dan rencanakan permainanmu dengan lebih mudah.
                    </p>
                    <div class="mt-9 flex flex-wrap gap-4">
                        <a href="{{ auth()->check() ? route('schedule') : route('register') }}" class="rounded-full bg-pitch-500 px-6 py-3.5 font-bold text-pitch-950 transition hover:bg-pitch-400">
                            Temukan lapangan
                        </a>
                        <a href="#cara-pesan" class="rounded-full border border-white/15 px-6 py-3.5 font-semibold text-white transition hover:border-white/40">
                            Lihat cara pesan
                        </a>
                    </div>
                    <div class="mt-12 flex flex-wrap gap-x-8 gap-y-4 text-sm text-white/60">
                        <span class="flex items-center gap-2"><span class="text-pitch-400">✓</span> Pilih jadwal dengan praktis</span>
                        <span class="flex items-center gap-2"><span class="text-pitch-400">✓</span> Informasi harga yang jelas</span>
                    </div>
                </div>

                <div class="relative">
                    <div class="rounded-3xl border border-white/10 bg-white/[0.04] p-5 shadow-2xl shadow-black/30 sm:p-7">
                        <div class="mb-6 flex items-center justify-between">
                            <div>
                                <p class="text-sm text-white/55">Mulai dari olahraga favoritmu</p>
                                <h2 class="mt-1 text-xl font-bold">Pilih permainan</h2>
                            </div>
                            <span class="rounded-full bg-pitch-400/10 px-3 py-1.5 text-xs font-semibold text-pitch-400">3 kategori</span>
                        </div>
                        <div class="space-y-3">
                            <a href="#lapangan" class="group flex items-center gap-4 rounded-2xl border border-white/10 bg-pitch-900/80 p-4 transition hover:border-pitch-400/50">
                                <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-emerald-400/10 text-xl text-emerald-300">⚽</span>
                                <span class="flex-1"><span class="block font-semibold">Futsal</span><span class="mt-1 block text-sm text-white/50">Main bareng timmu</span></span>
                                <span class="text-white/35 transition group-hover:translate-x-1 group-hover:text-pitch-400">→</span>
                            </a>
                            <a href="#lapangan" class="group flex items-center gap-4 rounded-2xl border border-white/10 bg-pitch-900/80 p-4 transition hover:border-pitch-400/50">
                                <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-sky-400/10 text-xl text-sky-300">🏸</span>
                                <span class="flex-1"><span class="block font-semibold">Badminton</span><span class="mt-1 block text-sm text-white/50">Rally seru, kapan saja</span></span>
                                <span class="text-white/35 transition group-hover:translate-x-1 group-hover:text-pitch-400">→</span>
                            </a>
                            <a href="#lapangan" class="group flex items-center gap-4 rounded-2xl border border-white/10 bg-pitch-900/80 p-4 transition hover:border-pitch-400/50">
                                <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-orange-400/10 text-xl text-orange-300">🎾</span>
                                <span class="flex-1"><span class="block font-semibold">Padel</span><span class="mt-1 block text-sm text-white/50">Coba permainan baru</span></span>
                                <span class="text-white/35 transition group-hover:translate-x-1 group-hover:text-pitch-400">→</span>
                            </a>
                        </div>
                        <div class="mt-5 flex items-center gap-3 rounded-xl bg-pitch-500/10 px-4 py-3 text-sm text-pitch-400">
                            <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path>
                            </svg>
                            Pilih waktu yang paling pas untuk timmu.
                        </div>
                    </div>
                    <div class="absolute -bottom-5 -left-5 -z-10 h-32 w-32 rounded-full border border-pitch-400/15"></div>
                </div>
            </div>
        </section>

        <section id="lapangan" class="mx-auto max-w-7xl px-5 py-20 sm:px-8">
            <div class="flex flex-col justify-between gap-5 sm:flex-row sm:items-end">
                <div>
                    <p class="text-sm font-bold uppercase tracking-[0.2em] text-pitch-400">Temukan venue</p>
                    <h2 class="mt-3 text-3xl font-bold tracking-tight sm:text-4xl">Main sesuai gayamu</h2>
                </div>
                <p class="max-w-md leading-7 text-white/55">Pilih jenis olahraga untuk mulai menjelajahi pilihan lapangan yang tersedia.</p>
            </div>
            <div class="mt-10 grid gap-5 md:grid-cols-3">
                <article class="rounded-2xl border border-white/10 bg-pitch-900/60 p-6 transition hover:-translate-y-1 hover:border-emerald-300/40">
                    <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-400/10 text-2xl">⚽</div>
                    <h3 class="mt-6 text-xl font-bold">Lapangan Futsal</h3>
                    <p class="mt-2 leading-7 text-white/55">Kumpulkan tim, tentukan waktu, dan nikmati pertandingan seru bersama.</p>
                    <a href="#cara-pesan" class="mt-5 inline-flex items-center gap-2 text-sm font-semibold text-pitch-400">Jelajahi <span aria-hidden="true">→</span></a>
                </article>
                <article class="rounded-2xl border border-white/10 bg-pitch-900/60 p-6 transition hover:-translate-y-1 hover:border-sky-300/40">
                    <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-sky-400/10 text-2xl">🏸</div>
                    <h3 class="mt-6 text-xl font-bold">Lapangan Badminton</h3>
                    <p class="mt-2 leading-7 text-white/55">Atur jadwal latihan atau pertandingan santai dengan teman-temanmu.</p>
                    <a href="#cara-pesan" class="mt-5 inline-flex items-center gap-2 text-sm font-semibold text-pitch-400">Jelajahi <span aria-hidden="true">→</span></a>
                </article>
                <article class="rounded-2xl border border-white/10 bg-pitch-900/60 p-6 transition hover:-translate-y-1 hover:border-orange-300/40">
                    <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-orange-400/10 text-2xl">🎾</div>
                    <h3 class="mt-6 text-xl font-bold">Lapangan Padel</h3>
                    <p class="mt-2 leading-7 text-white/55">Rasakan pengalaman bermain padel dan ajak temanmu mencoba.</p>
                    <a href="#cara-pesan" class="mt-5 inline-flex items-center gap-2 text-sm font-semibold text-pitch-400">Jelajahi <span aria-hidden="true">→</span></a>
                </article>
            </div>
        </section>

        <section id="keunggulan" class="border-y border-white/10 bg-white/[0.025]">
            <div class="mx-auto grid max-w-7xl gap-10 px-5 py-16 sm:px-8 md:grid-cols-3">
                <div>
                    <p class="text-3xl font-black text-pitch-400">01</p>
                    <h2 class="mt-3 text-lg font-bold">Jadwal lebih terencana</h2>
                    <p class="mt-2 leading-7 text-white/55">Atur rencana bermain dengan informasi jadwal yang mudah dipahami.</p>
                </div>
                <div>
                    <p class="text-3xl font-black text-pitch-400">02</p>
                    <h2 class="mt-3 text-lg font-bold">Pilihan olahraga beragam</h2>
                    <p class="mt-2 leading-7 text-white/55">Futsal, badminton, atau padel—temukan permainan untuk semua tim.</p>
                </div>
                <div>
                    <p class="text-3xl font-black text-pitch-400">03</p>
                    <h2 class="mt-3 text-lg font-bold">Alur yang sederhana</h2>
                    <p class="mt-2 leading-7 text-white/55">Mulai dari memilih venue sampai mengatur waktu, semuanya lebih praktis.</p>
                </div>
            </div>
        </section>

        <section id="cara-pesan" class="mx-auto max-w-7xl px-5 py-20 text-center sm:px-8">
            <p class="text-sm font-bold uppercase tracking-[0.2em] text-pitch-400">Siap bermain?</p>
            <h2 class="mx-auto mt-4 max-w-2xl text-3xl font-bold tracking-tight sm:text-4xl">Rencanakan pertandingan berikutnya mulai dari sini.</h2>
            <p class="mx-auto mt-4 max-w-xl leading-7 text-white/55">Pilih jenis olahraga dan siapkan timmu. Kami bantu membuat pengalaman reservasi lebih nyaman.</p>
            <a href="#lapangan" class="mt-8 inline-flex rounded-full bg-pitch-500 px-6 py-3.5 font-bold text-pitch-950 transition hover:bg-pitch-400">Lihat pilihan lapangan</a>
        </section>
    </main>

    <footer class="border-t border-white/10">
        <div class="mx-auto flex max-w-7xl flex-col gap-3 px-5 py-7 text-sm text-white/45 sm:flex-row sm:items-center sm:justify-between sm:px-8">
            <p class="font-semibold text-white/75">SportVenue Booking</p>
            <p>Temukan lapangan. Atur jadwal. Mulai bermain.</p>
        </div>
    </footer>
</body>
</html>
