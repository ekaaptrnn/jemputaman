<?php

namespace App\Http\Controllers;

use App\Models\Anak;
use App\Models\Sekolah;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Import data siswa dari file CSV (khusus admin).
 *
 * Kolom CSV:
 *   nama*, kelas*, email_orang_tua*   -> wajib
 *   kode_qr                           -> opsional (kosong = dibuatkan otomatis)
 *   nama_orang_tua, no_hp_orang_tua   -> dipakai hanya jika akun orang tua baru harus dibuat
 *
 * Aturan: semua-atau-tidak-sama-sekali. Jika ada satu baris yang salah, tidak ada data yang masuk
 * dan daftar kesalahan (lengkap dengan nomor baris) ditampilkan.
 */
class AnakImportController extends Controller
{
    private const MAKS_BARIS = 1000;

    private const KOLOM = ['nama', 'kelas', 'email_orang_tua', 'kode_qr', 'nama_orang_tua', 'no_hp_orang_tua'];

    private const KOLOM_WAJIB = ['nama', 'kelas', 'email_orang_tua'];

    /** Nama kolom alternatif yang juga dikenali. */
    private const ALIAS = [
        'nama_siswa' => 'nama',
        'nama_anak' => 'nama',
        'email_ortu' => 'email_orang_tua',
        'email_wali' => 'email_orang_tua',
        'nama_ortu' => 'nama_orang_tua',
        'nama_wali' => 'nama_orang_tua',
        'no_hp_ortu' => 'no_hp_orang_tua',
        'hp_orang_tua' => 'no_hp_orang_tua',
        'no_hp' => 'no_hp_orang_tua',
        'kode' => 'kode_qr',
    ];

    public function form(): View
    {
        return view('admin.anak.import', ['maksBaris' => self::MAKS_BARIS]);
    }

    public function template(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM supaya Excel membaca UTF-8
            fputcsv($out, self::KOLOM, ',', '"', '');
            fputcsv($out, ['Muhammad Rayyan Santoso', '3A', 'budi.santoso@email.com', '', 'Budi Santoso', '081234567890'], ',', '"', '');
            fputcsv($out, ['Aisyah Putri Santoso', '1B', 'budi.santoso@email.com', '', '', ''], ',', '"', '');
            fclose($out);
        }, 'template_import_siswa.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:2048', 'extensions:csv,txt'],
            'buat_akun_ortu' => ['nullable', 'boolean'],
            'password_default' => ['nullable', 'required_if:buat_akun_ortu,1', 'string', 'min:8', 'max:100'],
        ], [
            'file.required' => 'Pilih file CSV terlebih dahulu.',
            'file.extensions' => 'File harus berformat .csv.',
            'file.max' => 'Ukuran file maksimal 2 MB.',
            'password_default.required_if' => 'Isi password awal untuk akun orang tua baru.',
            'password_default.min' => 'Password awal minimal 8 karakter.',
        ]);

        $sekolah = Sekolah::orderBy('id')->first();
        if (! $sekolah) {
            return back()->with('error', 'Profil sekolah belum diisi. Lengkapi dulu di menu Profil Sekolah.');
        }

        [$baris, $galatFile] = $this->bacaCsv($request->file('file')->getRealPath());
        if ($galatFile) {
            return back()->with('import_errors', [$galatFile]);
        }

        $buatAkun = $request->boolean('buat_akun_ortu');
        $hasil = $this->validasiBaris($baris, $buatAkun);

        if ($hasil['galat']) {
            return back()->with('import_errors', $hasil['galat']);
        }

        if (! $hasil['siap']) {
            return back()->with('error', 'Tidak ada siswa baru untuk diimpor (semua baris sudah terdaftar).');
        }

        $akunBaru = 0;
        DB::transaction(function () use ($hasil, $request, $sekolah, &$akunBaru) {
            $ortuId = [];
            foreach ($hasil['akun_baru'] as $email => $data) {
                $ortuId[$email] = User::create([
                    'name' => $data['nama'],
                    'email' => $email,
                    'password' => $request->input('password_default'),
                    'role' => 'orang_tua',
                    'no_hp' => $data['no_hp'],
                ])->id;
                $akunBaru++;
            }

            foreach ($hasil['siap'] as $siswa) {
                Anak::create([
                    'orang_tua_id' => $siswa['orang_tua_id'] ?? $ortuId[$siswa['email']],
                    'sekolah_id' => $sekolah->id,
                    'nama' => $siswa['nama'],
                    'kelas' => $siswa['kelas'],
                    'kode_qr' => $siswa['kode_qr'],
                ]);
            }
        });

        $pesan = count($hasil['siap']) . ' siswa berhasil diimpor';
        if ($akunBaru > 0) {
            $pesan .= ", {$akunBaru} akun orang tua baru dibuat";
        }
        if ($hasil['dilewati'] > 0) {
            $pesan .= ", {$hasil['dilewati']} baris dilewati karena sudah terdaftar";
        }

        return redirect()->route('admin.anak.index')->with('success', $pesan . '.');
    }

    /**
     * Baca CSV -> [daftar baris ber-key nomor baris, pesan galat file (atau null)].
     * Mendukung pemisah koma atau titik koma (Excel Indonesia) dan BOM UTF-8.
     */
    private function bacaCsv(string $path): array
    {
        $handle = fopen($path, 'r');
        if (! $handle) {
            return [[], 'File tidak dapat dibaca.'];
        }

        $barisPertama = fgets($handle);
        if ($barisPertama === false || trim($barisPertama) === '') {
            fclose($handle);

            return [[], 'File CSV kosong.'];
        }
        $barisPertama = $this->keUtf8(preg_replace('/^\xEF\xBB\xBF/', '', $barisPertama));
        $pemisah = substr_count($barisPertama, ';') > substr_count($barisPertama, ',') ? ';' : ',';
        rewind($handle);
        if (fread($handle, 3) !== "\xEF\xBB\xBF") {
            rewind($handle); // tidak ada BOM
        }

        $nomor = 0;
        $header = null;
        $baris = [];

        while (($cells = fgetcsv($handle, 0, $pemisah, '"', '')) !== false) {
            $nomor++;
            $cells = array_map(fn ($c) => trim($this->keUtf8((string) $c)), $cells);
            if ($header === null) {
                $header = array_map(function ($h) {
                    $h = Str::of($h)->lower()->replace([' ', '-'], '_')->toString();

                    return self::ALIAS[$h] ?? $h;
                }, $cells);

                $hilang = array_diff(self::KOLOM_WAJIB, $header);
                if ($hilang) {
                    fclose($handle);

                    return [[], 'Kolom wajib tidak ditemukan: ' . implode(', ', $hilang) . '. Unduh template CSV untuk format yang benar.'];
                }

                continue;
            }

            if (count(array_filter($cells, fn ($c) => $c !== '')) === 0) {
                continue; // baris kosong
            }

            $cells = array_pad(array_slice($cells, 0, count($header)), count($header), '');
            $baris[$nomor] = array_combine($header, $cells);

            if (count($baris) > self::MAKS_BARIS) {
                fclose($handle);

                return [[], 'Maksimal ' . self::MAKS_BARIS . ' baris data per impor. Pecah file menjadi beberapa bagian.'];
            }
        }
        fclose($handle);

        if (! $baris) {
            return [[], 'File hanya berisi header, belum ada data siswa.'];
        }

        return [$baris, null];
    }

    /**
     * Validasi semua baris tanpa menyimpan apa pun.
     *
     * @return array{galat: string[], siap: array, akun_baru: array, dilewati: int}
     */
    private function validasiBaris(array $baris, bool $buatAkun): array
    {
        $galat = [];
        $siap = [];
        $akunBaru = [];
        $dilewati = 0;
        $kodeDipakai = [];
        $kunciSiswa = [];
        $ortuCache = [];

        foreach ($baris as $no => $row) {
            $row = array_merge(array_fill_keys(self::KOLOM, ''), $row); // kolom opsional boleh tidak ada di file
            $v = Validator::make($row, [
                'nama' => ['required', 'string', 'max:255'],
                'kelas' => ['required', 'string', 'max:50'],
                'email_orang_tua' => ['required', 'email', 'max:255'],
                'kode_qr' => ['nullable', 'string', 'max:100'],
                'nama_orang_tua' => ['nullable', 'string', 'max:255'],
                'no_hp_orang_tua' => ['nullable', 'string', 'max:30'],
            ], [], [
                'nama' => 'nama siswa',
                'kelas' => 'kelas',
                'email_orang_tua' => 'email orang tua',
                'kode_qr' => 'kode QR',
            ]);

            if ($v->fails()) {
                foreach ($v->errors()->all() as $pesan) {
                    $galat[] = "Baris {$no}: {$pesan}";
                }

                continue;
            }

            $email = Str::lower($row['email_orang_tua']);

            // --- orang tua: pakai akun yang ada, atau siapkan akun baru
            if (! array_key_exists($email, $ortuCache)) {
                $ortuCache[$email] = User::whereRaw('LOWER(email) = ?', [$email])->first();
            }
            $ortu = $ortuCache[$email];

            if ($ortu && $ortu->role !== 'orang_tua') {
                $galat[] = "Baris {$no}: email {$email} sudah dipakai akun dengan peran lain ({$ortu->role}).";

                continue;
            }
            if (! $ortu) {
                if (! $buatAkun) {
                    $galat[] = "Baris {$no}: akun orang tua dengan email {$email} belum ada. Daftarkan dulu, atau centang \"Buat akun orang tua otomatis\".";

                    continue;
                }
                if (! isset($akunBaru[$email])) {
                    if ($row['nama_orang_tua'] === '') {
                        $galat[] = "Baris {$no}: nama_orang_tua wajib diisi untuk membuat akun baru ({$email}).";

                        continue;
                    }
                    $akunBaru[$email] = ['nama' => $row['nama_orang_tua'], 'no_hp' => $row['no_hp_orang_tua'] ?: null];
                }
            }

            // --- siswa kembar (nama + kelas + orang tua yang sama) dilewati
            $kunci = Str::lower($row['nama']) . '|' . Str::lower($row['kelas']) . '|' . $email;
            $sudahAda = isset($kunciSiswa[$kunci]) || ($ortu && Anak::where('orang_tua_id', $ortu->id)
                ->whereRaw('LOWER(nama) = ?', [Str::lower($row['nama'])])
                ->whereRaw('LOWER(kelas) = ?', [Str::lower($row['kelas'])])
                ->exists());
            if ($sudahAda) {
                $dilewati++;

                continue;
            }
            $kunciSiswa[$kunci] = true;

            // --- kode QR: pakai yang diberikan (harus unik) atau buat otomatis
            $kode = $row['kode_qr'];
            if ($kode !== '') {
                if (isset($kodeDipakai[$kode]) || Anak::where('kode_qr', $kode)->exists()) {
                    $galat[] = "Baris {$no}: kode QR {$kode} sudah dipakai.";

                    continue;
                }
            } else {
                do {
                    $kode = 'QR-' . Str::upper(Str::random(8));
                } while (isset($kodeDipakai[$kode]) || Anak::where('kode_qr', $kode)->exists());
            }
            $kodeDipakai[$kode] = true;

            $siap[] = [
                'nama' => $row['nama'],
                'kelas' => $row['kelas'],
                'kode_qr' => $kode,
                'email' => $email,
                'orang_tua_id' => $ortu?->id,
            ];
        }

        return ['galat' => $galat, 'siap' => $siap, 'akun_baru' => $akunBaru, 'dilewati' => $dilewati];
    }

    /** CSV dari Excel kadang berenkode Windows-1252; ubah ke UTF-8 bila perlu. */
    private function keUtf8(string $teks): string
    {
        return mb_check_encoding($teks, 'UTF-8') ? $teks : mb_convert_encoding($teks, 'UTF-8', 'Windows-1252');
    }
}
