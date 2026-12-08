<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kartu Penjemputan — {{ $anak->nama }} ({{ $anak->kode_qr }})</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="{{ asset('js/tailwind-theme.js') }}"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/jemputaman.css') }}">
    <style>
        .id-card { animation: rise .7s var(--ease) both; transition: transform .4s var(--ease), box-shadow .4s; }
        .id-card:hover { transform: translateY(-4px) rotate(-.4deg); box-shadow: 0 40px 60px -30px rgba(11,25,69, .5); }
        .id-head {
            background:
                radial-gradient(240px 140px at 100% 0%, rgba(251,191,36, .42), transparent 70%),
                linear-gradient(130deg, #1E40AF, #14296B);
        }
        .id-stripe { height: 8px; background: repeating-linear-gradient(135deg, #FBBF24 0 14px, #14296B 14px 28px); }
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; padding: 0 !important; }
            .id-card { box-shadow: none !important; border: 1px solid #CBD5E1 !important; page-break-inside: avoid; transform: none !important; animation: none !important; }
            .id-head, .id-stripe { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body class="min-h-screen py-10 px-4 flex flex-col items-center justify-center antialiased">

    <div class="w-full max-w-sm mb-6 flex justify-between items-center no-print">
        <a href="{{ route('admin.anak.index') }}" class="inline-flex items-center gap-1.5 text-sm text-slate-600 hover:text-slate-900 transition font-semibold">
            <i class="fa-solid fa-arrow-left text-xs"></i><span>Kembali</span>
        </a>
        <button onclick="window.print()" class="inline-flex items-center gap-2 px-4 py-2.5 text-white rounded-xl text-sm font-bold shadow-lg shadow-brand-700/25 transition hover:-translate-y-0.5 active:scale-95" style="background-image: linear-gradient(135deg, #3B82F6, #1D4ED8)">
            <i class="fa-solid fa-print"></i><span>Cetak Kartu</span>
        </button>
    </div>

    <div class="id-card bg-white w-full max-w-sm rounded-[28px] shadow-2xl border border-slate-200 overflow-hidden">
        <div class="w-full pt-3 pb-2 flex justify-center bg-slate-50">
            <div class="w-14 h-3 bg-slate-300/80 rounded-full shadow-inner"></div>
        </div>

        <div class="id-head p-6 text-white text-center">
            <div class="w-11 h-11 mx-auto mb-2 rounded-2xl bg-gradient-to-br from-sun-300 to-sun-500 text-pine-950 flex items-center justify-center text-lg">
                <i class="fa-solid fa-van-shuttle"></i>
            </div>
            <h2 class="text-[11px] font-bold tracking-[.2em] uppercase text-sun-300">Kartu Resmi Antar-Jemput</h2>
            <h1 class="font-display text-xl font-bold mt-1">{{ $anak->sekolah->nama ?? 'SD JEMPUTAMAN SURAKARTA' }}</h1>
            <p class="text-[11px] text-white/60 mt-0.5">{{ $anak->sekolah->alamat ?? 'Kota Surakarta' }}</p>
        </div>
        <div class="id-stripe"></div>

        <div class="p-6 text-center space-y-4">
            <div class="w-20 h-20 mx-auto rounded-full bg-gradient-to-br from-brand-50 to-brand-100 border-4 border-white ring-2 ring-sun-400 flex items-center justify-center text-brand-700 text-3xl shadow-md">
                <i class="fa-solid fa-user-graduate"></i>
            </div>

            <div>
                <h3 class="font-display text-2xl font-bold text-slate-900 leading-tight">{{ $anak->nama }}</h3>
                <span class="inline-block mt-1.5 px-3.5 py-1 bg-brand-50 text-brand-700 text-xs font-extrabold rounded-full border border-brand-100">Kelas {{ $anak->kelas }}</span>
            </div>

            <div class="bg-white p-4 rounded-3xl border-2 border-dashed border-slate-300 inline-block">
                <img src="data:image/svg+xml;base64,{{ base64_encode($qrSvg) }}"
                    alt="Kode QR Siswa {{ $anak->kode_qr }}" class="w-40 h-40 mx-auto rounded-lg">
                <div class="mt-2 font-mono text-xs font-bold text-slate-700 tracking-widest">{{ $anak->kode_qr }}</div>
            </div>

            <div class="text-left text-xs space-y-1.5 bg-slate-50 border border-slate-200 p-3.5 rounded-2xl">
                <div class="flex justify-between gap-3"><span class="text-slate-500">Wali Murid:</span><span class="font-bold text-slate-800 text-right">{{ $anak->orangTua->name ?? '-' }}</span></div>
                <div class="flex justify-between gap-3"><span class="text-slate-500">Kontak Darurat:</span><span class="font-bold text-slate-800 text-right">{{ $anak->orangTua->no_hp ?? '-' }}</span></div>
            </div>

            <p class="text-[10px] text-slate-400 italic leading-relaxed">
                *Wajib dikalungkan / dibawa saat jam kepulangan sekolah untuk dipindai oleh driver armada.
            </p>
        </div>
        <div class="id-stripe"></div>
    </div>
</body>
</html>
