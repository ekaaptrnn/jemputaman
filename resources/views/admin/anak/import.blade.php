<x-layout title="Import Siswa dari CSV — JemputAman">
    <div>
        <a href="{{ route('admin.anak.index') }}" class="inline-flex items-center space-x-1.5 text-sm text-slate-500 hover:text-slate-800 transition mb-2">
            <i class="fa-solid fa-arrow-left text-xs"></i>
            <span>Kembali ke Daftar Siswa</span>
        </a>
        <h1 class="text-3xl text-slate-900">Import Siswa dari CSV</h1>
        <p class="text-sm text-slate-500 mt-1">Tambahkan banyak siswa sekaligus dari file Excel/CSV. Kode QR dibuat otomatis.</p>
    </div>

    {{-- Daftar kesalahan per baris (jika ada) --}}
    @if(session('import_errors'))
        @php $galat = session('import_errors'); @endphp
        <div class="flash p-5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 shadow-sm">
            <div class="flex items-center gap-2 font-bold text-sm">
                <i class="fa-solid fa-circle-xmark text-rose-600"></i>
                <span>Import dibatalkan — {{ count($galat) }} masalah ditemukan. Belum ada data yang tersimpan.</span>
            </div>
            <ul class="mt-3 space-y-1 text-xs max-h-64 overflow-y-auto pr-2">
                @foreach(array_slice($galat, 0, 50) as $g)
                    <li class="flex gap-2"><i class="fa-solid fa-angle-right mt-0.5 text-rose-400"></i><span>{{ $g }}</span></li>
                @endforeach
            </ul>
            @if(count($galat) > 50)
                <p class="mt-2 text-xs text-rose-700">…dan {{ count($galat) - 50 }} masalah lainnya.</p>
            @endif
            <p class="mt-3 text-xs text-rose-700">Perbaiki file CSV sesuai nomor baris di atas (baris 1 = header), lalu unggah ulang.</p>
        </div>
    @endif

    <div class="grid lg:grid-cols-5 gap-5">
        {{-- Form unggah --}}
        <div class="lg:col-span-3 bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            <form action="{{ route('admin.anak.import.store') }}" method="POST" enctype="multipart/form-data" class="space-y-5" id="form-import">
                @csrf

                <label for="file" id="dropzone" class="block cursor-pointer rounded-2xl border-2 border-dashed border-slate-300 bg-slate-50 hover:border-brand-500 hover:bg-brand-50/50 transition p-8 text-center">
                    <div class="w-14 h-14 mx-auto rounded-2xl bg-gradient-to-br from-brand-500 to-brand-700 text-white flex items-center justify-center text-2xl shadow-lg shadow-brand-700/25">
                        <i class="fa-solid fa-file-csv"></i>
                    </div>
                    <div id="nama-file" class="mt-3 text-sm font-bold text-slate-800">Klik untuk memilih file, atau seret ke sini</div>
                    <div class="text-xs text-slate-500 mt-1">Format .csv · maksimal 2 MB · {{ $maksBaris }} baris</div>
                    <input type="file" name="file" id="file" accept=".csv,.txt,text/csv" required class="sr-only">
                </label>

                <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                    <label class="flex items-start gap-3 cursor-pointer">
                        <input type="checkbox" name="buat_akun_ortu" id="buat_akun_ortu" value="1" {{ old('buat_akun_ortu') ? 'checked' : '' }}
                            class="mt-1 w-4 h-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                        <span>
                            <span class="block text-sm font-bold text-slate-800">Buat akun orang tua otomatis</span>
                            <span class="block text-xs text-slate-500 mt-0.5">Jika email orang tua di CSV belum terdaftar, akunnya dibuatkan (butuh kolom <code class="font-mono">nama_orang_tua</code>).</span>
                        </span>
                    </label>
                    <div id="kotak-password" class="mt-3 {{ old('buat_akun_ortu') ? '' : 'hidden' }}">
                        <label for="password_default" class="block text-xs font-semibold text-slate-700 mb-1">Password awal untuk akun baru</label>
                        <input type="text" name="password_default" id="password_default" value="{{ old('password_default') }}" minlength="8" placeholder="Minimal 8 karakter"
                            class="w-full px-4 py-2.5 text-sm bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500">
                        <p class="text-[11px] text-slate-500 mt-1">Bagikan password ini ke orang tua dan minta segera diganti.</p>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2 border-t border-slate-100">
                    <a href="{{ route('admin.anak.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-sm font-semibold transition">Batal</a>
                    <button type="submit" id="btn-submit" class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-brand-600 text-white text-sm font-semibold">
                        <i class="fa-solid fa-cloud-arrow-up text-xs"></i><span>Impor Sekarang</span>
                    </button>
                </div>
            </form>
        </div>

        {{-- Panduan format --}}
        <div class="lg:col-span-2 space-y-4">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
                <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2"><i class="fa-solid fa-table-list text-brand-600"></i>Format kolom</h2>
                <table class="w-full text-xs mt-3">
                    <tbody class="divide-y divide-slate-100">
                        <tr><td class="py-2 font-mono font-bold text-brand-700">nama</td><td class="py-2 text-slate-600">Nama siswa <span class="text-rose-500">*wajib</span></td></tr>
                        <tr><td class="py-2 font-mono font-bold text-brand-700">kelas</td><td class="py-2 text-slate-600">Contoh: 3A <span class="text-rose-500">*wajib</span></td></tr>
                        <tr><td class="py-2 font-mono font-bold text-brand-700">email_orang_tua</td><td class="py-2 text-slate-600">Email akun wali murid <span class="text-rose-500">*wajib</span></td></tr>
                        <tr><td class="py-2 font-mono font-bold text-slate-500">kode_qr</td><td class="py-2 text-slate-600">Opsional. Kosong = dibuat otomatis</td></tr>
                        <tr><td class="py-2 font-mono font-bold text-slate-500">nama_orang_tua</td><td class="py-2 text-slate-600">Hanya untuk akun baru</td></tr>
                        <tr><td class="py-2 font-mono font-bold text-slate-500">no_hp_orang_tua</td><td class="py-2 text-slate-600">Hanya untuk akun baru</td></tr>
                    </tbody>
                </table>
                <a href="{{ route('admin.anak.import.template') }}" class="mt-4 w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-sun-100 hover:bg-sun-300/60 text-sun-700 text-sm font-bold transition">
                    <i class="fa-solid fa-download text-xs"></i>Unduh Template CSV
                </a>
            </div>
            <div class="rounded-2xl border border-brand-100 bg-brand-50/70 p-5 text-xs text-brand-900 leading-relaxed">
                <div class="font-bold mb-1.5"><i class="fa-solid fa-lightbulb text-sun-600 mr-1.5"></i>Tips</div>
                <ul class="list-disc list-inside space-y-1">
                    <li>Dari Excel: <em>Save As → CSV (Comma/Semicolon delimited)</em>.</li>
                    <li>Siswa yang sama (nama, kelas, orang tua) otomatis dilewati.</li>
                    <li>Satu baris salah = seluruh impor dibatalkan, jadi data tidak setengah-setengah.</li>
                </ul>
            </div>
        </div>
    </div>

    <script>
        (function () {
            var file = document.getElementById('file'), nama = document.getElementById('nama-file'), dz = document.getElementById('dropzone');
            file.addEventListener('change', function () { if (file.files[0]) nama.textContent = file.files[0].name; });
            ['dragover', 'dragenter'].forEach(function (e) { dz.addEventListener(e, function (ev) { ev.preventDefault(); dz.classList.add('border-brand-500', 'bg-brand-50'); }); });
            ['dragleave', 'drop'].forEach(function (e) { dz.addEventListener(e, function () { dz.classList.remove('border-brand-500', 'bg-brand-50'); }); });
            dz.addEventListener('drop', function (ev) { ev.preventDefault(); if (ev.dataTransfer.files.length) { file.files = ev.dataTransfer.files; file.dispatchEvent(new Event('change')); } });

            var cek = document.getElementById('buat_akun_ortu'), kotak = document.getElementById('kotak-password'), pw = document.getElementById('password_default');
            cek.addEventListener('change', function () { kotak.classList.toggle('hidden', !cek.checked); pw.required = cek.checked; });
            pw.required = cek.checked;

            document.getElementById('form-import').addEventListener('submit', function () {
                var b = document.getElementById('btn-submit'); b.disabled = true; b.querySelector('span').textContent = 'Memproses…';
            });
        })();
    </script>
</x-layout>
