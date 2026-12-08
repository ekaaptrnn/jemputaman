@php
    $user = auth()->user();
    $jumlahNotifBaru = $user ? $user->notifikasi()->whereNull('dibaca_at')->count() : 0;

    // Menu sidebar per peran: [route, ikon, label, pola route aktif]
    $menu = [['dashboard', 'fa-chart-pie', 'Dashboard', 'dashboard']];
    $grup = null;
    if ($user && $user->isAdmin()) {
        $grup = 'Master Data';
        $menu[] = ['admin.anak.index', 'fa-children', 'Data Siswa & QR', 'admin.anak.*'];
        $menu[] = ['admin.pengemudi.index', 'fa-id-card', 'Driver & Armada', 'admin.pengemudi.*'];
        $menu[] = ['admin.jadwal.index', 'fa-calendar-days', 'Jadwal Rutin', 'admin.jadwal.*'];
        $menu[] = ['admin.sekolah.edit', 'fa-school', 'Profil Sekolah', 'admin.sekolah.*'];
    } elseif ($user && $user->isGuru()) {
        $grup = 'Piket Sekolah';
        $menu[] = ['admin.anak.index', 'fa-children', 'Daftar Siswa Jemputan', 'admin.anak.*'];
    } elseif ($user && $user->isPengemudi()) {
        $grup = 'Tugas Driver';
        $menu[] = ['driver.penjemputan.index', 'fa-route', 'Jemputan Hari Ini', 'driver.*'];
    }

    $namaPeran = $user ? str_replace('_', ' ', $user->role) : '';
    $inisial = $user ? collect(preg_split('/\s+/', trim($user->name)))->take(2)->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))->implode('') : '';
    $jam = (int) now()->format('G');
    $sapaan = $jam < 11 ? 'Selamat pagi' : ($jam < 15 ? 'Selamat siang' : ($jam < 18 ? 'Selamat sore' : 'Selamat malam'));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#102E50">
    <title>{{ $title ?? 'JemputAman — Sistem Antar-Jemput Sekolah' }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script src="{{ asset('js/tailwind-theme.js') }}"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/jemputaman.css') }}">
</head>
<body class="min-h-screen antialiased">
<div class="app-shell">

    {{-- ============ SIDEBAR ============ --}}
    <aside id="sidebar" class="sidebar no-print" aria-label="Navigasi utama">
        <div class="px-5 pt-6 pb-4">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
                <span class="brand-mark"><i class="fa-solid fa-van-shuttle"></i></span>
                <span>
                    <span class="font-display block text-xl font-bold leading-none text-white">JemputAman</span>
                    <span class="block text-[11px] text-white/50 mt-1">SD JemputAman Surakarta</span>
                </span>
            </a>
        </div>

        <nav class="flex-1 overflow-y-auto px-3 pb-4">
            <div class="nav-label">Menu Utama</div>
            @foreach($menu as $i => [$rute, $ikon, $label, $pola])
                @if($i === 1 && $grup)
                    <div class="nav-label">{{ $grup }}</div>
                @endif
                <a href="{{ route($rute) }}" class="nav-link {{ request()->routeIs($pola) ? 'is-active' : '' }}">
                    <i class="fa-solid {{ $ikon }}"></i><span>{{ $label }}</span>
                </a>
            @endforeach
            @auth
                <a href="{{ route('notifikasi.index') }}" class="nav-link {{ request()->routeIs('notifikasi.*') ? 'is-active' : '' }}">
                    <i class="fa-regular fa-bell"></i><span>Notifikasi</span>
                    @if($jumlahNotifBaru > 0)
                        <span class="ml-auto min-w-[1.4rem] h-[1.4rem] px-1.5 rounded-full bg-sun-500 text-pine-900 text-[11px] font-extrabold flex items-center justify-center">{{ $jumlahNotifBaru > 99 ? '99+' : $jumlahNotifBaru }}</span>
                    @endif
                </a>
            @endauth
        </nav>

        {{-- Hiasan jalur armada --}}
        <svg class="px-4 -mb-1 opacity-80" viewBox="0 0 240 44" fill="none" aria-hidden="true">
            <path id="jalur-sidebar" d="M4 32 C44 4, 84 44, 124 22 S200 4, 236 24" stroke="rgba(255,255,255,.35)" stroke-width="2" stroke-linecap="round" class="road-dash"/>
            <circle r="5" fill="#D3955E"><animateMotion dur="8s" repeatCount="indefinite"><mpath href="#jalur-sidebar"/></animateMotion></circle>
        </svg>

        @auth
            <div class="m-3 mt-1 p-3 rounded-2xl bg-white/[.06] border border-white/10">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 shrink-0 rounded-xl bg-gradient-to-br from-sun-400 to-sun-600 text-pine-900 font-extrabold flex items-center justify-center">{{ $inisial }}</div>
                    <div class="min-w-0">
                        <div class="text-sm font-bold text-white truncate">{{ $user->name }}</div>
                        <div class="text-[10.5px] font-bold uppercase tracking-wider text-sun-400">{{ $namaPeran }}</div>
                    </div>
                </div>
                <form action="{{ route('logout') }}" method="POST" class="mt-3">
                    @csrf
                    <button type="submit" title="Keluar dari Aplikasi" class="w-full inline-flex items-center justify-center gap-2 px-3 py-2 rounded-xl text-xs font-bold text-white/80 bg-white/[.07] hover:bg-rose-500/90 hover:text-white transition">
                        <i class="fa-solid fa-arrow-right-from-bracket"></i><span>Logout</span>
                    </button>
                </form>
            </div>
        @endauth
    </aside>
    <div id="scrim" class="scrim no-print"></div>

    {{-- ============ KOLOM KONTEN ============ --}}
    <div class="content-col">
        <header class="topbar no-print">
            <button id="btn-menu" type="button" class="icon-btn lg:hidden" aria-label="Buka menu"><i class="fa-solid fa-bars"></i></button>

            <div class="min-w-0 flex-1">
                @auth
                    <div class="text-sm font-bold text-slate-800 truncate">{{ $sapaan }}, {{ \Illuminate\Support\Str::of($user->name)->explode(' ')->first() }} <span class="inline-block origin-bottom-right hover:animate-pulse">👋</span></div>
                @endauth
                <div class="text-xs text-slate-500 truncate">{{ now()->translatedFormat('l, d F Y') }}</div>
            </div>

            @auth
                {{-- Lonceng notifikasi + badge jumlah yang belum dibaca --}}
                <a href="{{ route('notifikasi.index') }}" title="Notifikasi" class="icon-btn bell-ring">
                    <i class="fa-regular fa-bell text-lg"></i>
                    @if($jumlahNotifBaru > 0)
                        <span data-notif-badge class="absolute -top-1 -right-1 min-w-[1.25rem] h-5 px-1 rounded-full bg-rose-600 text-white text-[10px] font-bold flex items-center justify-center ring-2 ring-slate-50">{{ $jumlahNotifBaru > 99 ? '99+' : $jumlahNotifBaru }}</span>
                    @endif
                </a>
            @endauth
        </header>

        <div class="px-4 sm:px-8 py-6 w-full max-w-6xl mx-auto flex-1">
            <main class="space-y-5">
                @if (session('success'))
                    <div class="flash p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 flex items-start gap-3 shadow-sm">
                        <i class="fa-solid fa-circle-check text-emerald-600 mt-0.5"></i>
                        <div class="text-sm font-semibold">{{ session('success') }}</div>
                    </div>
                @endif
                @if (session('error'))
                    <div class="flash p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 flex items-start gap-3 shadow-sm">
                        <i class="fa-solid fa-circle-exclamation text-rose-600 mt-0.5"></i>
                        <div class="text-sm font-semibold">{{ session('error') }}</div>
                    </div>
                @endif
                @if ($errors->any())
                    <div class="flash p-4 rounded-2xl bg-sun-100/70 border border-sun-300 text-sun-700 shadow-sm">
                        <div class="flex items-center gap-2 font-bold text-sm mb-1">
                            <i class="fa-solid fa-triangle-exclamation text-sun-600"></i>
                            <span>Terdapat beberapa kesalahan input:</span>
                        </div>
                        <ul class="list-disc list-inside text-xs space-y-0.5 ml-4">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{ $slot }}
            </main>
        </div>

        <footer class="py-5 no-print">
            <div class="max-w-6xl mx-auto px-4 text-center text-xs text-slate-500">
                JemputAman &copy; 2026 · SD JemputAman Surakarta · Proyek Kelompok Praktikum RPL
            </div>
        </footer>
    </div>
</div>

<script>
    (function () {
        // Drawer sidebar untuk layar kecil
        var sb = document.getElementById('sidebar'), sc = document.getElementById('scrim'), bt = document.getElementById('btn-menu');
        function toggle(buka) { sb.classList.toggle('open', buka); sc.classList.toggle('open', buka); }
        if (bt) bt.addEventListener('click', function () { toggle(!sb.classList.contains('open')); });
        sc.addEventListener('click', function () { toggle(false); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') toggle(false); });

        // Angka statistik berhitung naik saat halaman dibuka
        var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        document.querySelectorAll('[data-countup]').forEach(function (el) {
            var akhir = parseInt(el.textContent, 10);
            if (isNaN(akhir) || reduce || akhir === 0) return;
            var mulai = performance.now(), durasi = 900;
            (function langkah(t) {
                var p = Math.min(1, (t - mulai) / durasi);
                el.textContent = Math.round(akhir * (1 - Math.pow(1 - p, 3)));
                if (p < 1) requestAnimationFrame(langkah);
            })(mulai);
        });
    })();
</script>
</body>
</html>
