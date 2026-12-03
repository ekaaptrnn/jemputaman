<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#102E50">
    <title>Login - JemputAman</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="{{ asset('js/tailwind-theme.js') }}"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/jemputaman.css') }}">
    <style>
        .login-art { animation: rise .8s var(--ease) both; }
        .step { animation: rise .7s var(--ease) both; }
        .step:nth-child(1) { animation-delay: .35s; } .step:nth-child(2) { animation-delay: .5s; } .step:nth-child(3) { animation-delay: .65s; }
        .field { transition: border-color .2s, box-shadow .2s, background .2s; }
        .field:focus { outline: none; background: #fff; border-color: #4075AD; box-shadow: 0 0 0 4px rgba(64,117,173, .16); }
        .float-slow { animation: floaty 6s ease-in-out infinite; }
        @keyframes floaty { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-10px); } }
    </style>
</head>
<body class="min-h-screen antialiased">
<div class="min-h-screen grid lg:grid-cols-[1.1fr_1fr]">

    {{-- Panel kiri: identitas --}}
    <section class="hero !rounded-none relative hidden lg:flex flex-col justify-between p-12 login-art">
        <a href="{{ url('/') }}" class="flex items-center gap-3">
            <span class="brand-mark"><i class="fa-solid fa-van-shuttle"></i></span>
            <span class="font-display text-2xl font-bold">JemputAman</span>
        </a>

        <div>
            <span class="pill"><i class="fa-solid fa-shield-heart"></i> Antar-jemput yang terpantau</span>
            <h1 class="text-5xl font-bold leading-[1.08] mt-5">Anak sampai rumah,<br>orang tua <span class="text-sun-400">tenang.</span></h1>
            <p class="mt-4 text-white/70 max-w-md leading-relaxed">Sistem serah terima anak antar-jemput SD JemputAman Surakarta — dari gerbang sekolah sampai pintu rumah, semuanya tercatat dan bisa dipantau.</p>

            <svg viewBox="0 0 520 120" class="w-full max-w-lg mt-8 float-slow" fill="none" aria-hidden="true">
                <path id="rute-login" d="M8 90 C80 10, 150 120, 230 60 S380 10, 512 70" stroke="rgba(255,255,255,.35)" stroke-width="3" stroke-linecap="round" class="road-dash"/>
                <circle cx="8" cy="90" r="9" fill="#FDFCF4"/><circle cx="8" cy="90" r="4" fill="#4075AD"/>
                <path d="M512 70 m-9 0 a9 9 0 1 0 18 0 a9 9 0 1 0 -18 0" fill="#D3955E"/>
                <g><circle r="11" fill="#D3955E"/><circle r="5" fill="#102E50"/>
                    <animateMotion dur="7s" repeatCount="indefinite"><mpath href="#rute-login"/></animateMotion></g>
            </svg>
        </div>

        <ol class="grid grid-cols-3 gap-4 text-sm">
            <li class="step p-4 rounded-2xl bg-white/[.07] border border-white/10"><i class="fa-solid fa-qrcode text-sun-400 text-lg"></i><div class="font-bold mt-2">Scan QR</div><div class="text-white/60 text-xs mt-0.5">Serah terima di gerbang</div></li>
            <li class="step p-4 rounded-2xl bg-white/[.07] border border-white/10"><i class="fa-solid fa-location-crosshairs text-sun-400 text-lg"></i><div class="font-bold mt-2">Lacak Langsung</div><div class="text-white/60 text-xs mt-0.5">Posisi armada real-time</div></li>
            <li class="step p-4 rounded-2xl bg-white/[.07] border border-white/10"><i class="fa-solid fa-circle-check text-sun-400 text-lg"></i><div class="font-bold mt-2">Konfirmasi</div><div class="text-white/60 text-xs mt-0.5">Anak diterima dengan aman</div></li>
        </ol>
    </section>

    {{-- Panel kanan: form --}}
    <section class="flex items-center justify-center px-5 py-10 sm:px-10">
        <div class="w-full max-w-md" style="animation: rise .7s var(--ease) both">
            <div class="lg:hidden flex items-center gap-3 mb-8">
                <span class="brand-mark"><i class="fa-solid fa-van-shuttle"></i></span>
                <span class="font-display text-2xl font-bold text-slate-900">JemputAman</span>
            </div>

            <h2 class="font-display text-3xl font-bold text-slate-900">Selamat datang kembali</h2>
            <p class="text-sm text-slate-500 mt-1">Sistem Serah Terima Anak Antar-Jemput</p>

            @if ($errors->any())
                <div class="mt-5 p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-sm flex gap-2.5">
                    <i class="fa-solid fa-circle-exclamation mt-0.5"></i>
                    <div>@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
                </div>
            @endif

            <form action="{{ url('/login') }}" method="POST" class="mt-6 space-y-4">
                @csrf
                <div>
                    <label for="email" class="block text-sm font-semibold text-slate-700 mb-1.5">Email</label>
                    <div class="relative">
                        <i class="fa-regular fa-envelope absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                        <input type="email" name="email" id="email" value="{{ old('email') }}" required autofocus placeholder="nama@email.com"
                            class="field w-full pl-11 pr-4 py-3 text-sm bg-slate-50 border border-slate-200 rounded-2xl @error('email') border-rose-500 @enderror">
                    </div>
                    @error('email')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="password" class="block text-sm font-semibold text-slate-700 mb-1.5">Password</label>
                    <div class="relative">
                        <i class="fa-solid fa-lock absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                        <input type="password" name="password" id="password" required placeholder="••••••••"
                            class="field w-full pl-11 pr-12 py-3 text-sm bg-slate-50 border border-slate-200 rounded-2xl @error('password') border-rose-500 @enderror">
                        <button type="button" id="toggle-pw" class="absolute right-3 top-1/2 -translate-y-1/2 w-8 h-8 rounded-lg text-slate-400 hover:text-brand-600 hover:bg-slate-100 transition" aria-label="Tampilkan password">
                            <i class="fa-regular fa-eye"></i>
                        </button>
                    </div>
                    @error('password')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                </div>

                <button type="submit"
                    class="group w-full text-white font-bold py-3.5 px-4 rounded-2xl transition shadow-lg shadow-brand-700/30 hover:-translate-y-0.5 active:scale-[.98]"
                    style="background-image: linear-gradient(135deg, #4F86BE, #1C4774)">
                    Masuk <i class="fa-solid fa-arrow-right ml-1.5 text-xs transition group-hover:translate-x-1"></i>
                </button>
            </form>

            <details class="mt-7 rounded-2xl border border-slate-200 bg-white/70 overflow-hidden group">
                <summary class="cursor-pointer select-none px-4 py-3 text-xs font-bold text-slate-600 flex items-center justify-between">
                    <span><i class="fa-solid fa-flask mr-2 text-sun-600"></i>Akun Percobaan (Password: password)</span>
                    <i class="fa-solid fa-chevron-down text-[10px] text-slate-400 transition group-open:rotate-180"></i>
                </summary>
                <ul class="px-4 pb-4 pt-1 text-xs text-slate-600 space-y-1.5">
                    <li>Admin: <code class="px-1.5 py-0.5 rounded bg-slate-100 text-brand-800">admin@jemputaman.test</code></li>
                    <li>Orang Tua: <code class="px-1.5 py-0.5 rounded bg-slate-100 text-brand-800">ortu1@jemputaman.test</code></li>
                    <li>Pengemudi: <code class="px-1.5 py-0.5 rounded bg-slate-100 text-brand-800">driver1@jemputaman.test</code></li>
                    <li>Penerima: <code class="px-1.5 py-0.5 rounded bg-slate-100 text-brand-800">penerima1@jemputaman.test</code></li>
                </ul>
            </details>
        </div>
    </section>
</div>

<script>
    document.getElementById('toggle-pw').addEventListener('click', function () {
        var i = document.getElementById('password'), ikon = this.querySelector('i');
        var tampil = i.type === 'password';
        i.type = tampil ? 'text' : 'password';
        ikon.className = tampil ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye';
    });
</script>
</body>
</html>
