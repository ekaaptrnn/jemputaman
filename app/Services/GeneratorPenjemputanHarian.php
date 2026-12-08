<?php

namespace App\Services;

use App\Models\Jadwal;
use App\Models\Penjemputan;
use App\Models\RiwayatStatus;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * FR-05 — Generator catatan penjemputan harian otomatis dari pola jadwal rutin aktif.
 */
class GeneratorPenjemputanHarian
{
    /** @var array<string, int> */
    private const PETA_HARI = [
        'senin' => 1,
        'selasa' => 2,
        'rabu' => 3,
        'kamis' => 4,
        'jumat' => 5,
        'sabtu' => 6,
        'minggu' => 7,
        'ahad' => 7,
    ];

    /**
     * Buat penjemputan untuk seluruh jadwal aktif yang berlaku pada tanggal tertentu.
     * Idempoten: jadwal yang sudah punya penjemputan pada tanggal tersebut dilewati.
     */
    public static function generateUntukTanggal(?Carbon $tanggal = null, ?int $olehUserId = null, bool $abaikanHari = false): int
    {
        $tanggal = ($tanggal ?? Carbon::today())->copy()->startOfDay();
        $olehUserId ??= User::where('role', 'admin')->value('id') ?? User::value('id');

        $daftarJadwal = Jadwal::query()
            ->where('aktif', true)
            ->whereHas('pengemudi', fn ($q) => $q->where('aktif', true))
            ->orderBy('jam_jemput')
            ->orderBy('id')
            ->get();

        $dibuat = 0;

        DB::transaction(function () use ($daftarJadwal, $tanggal, $olehUserId, $abaikanHari, &$dibuat) {
            $prefix = 'JA-'.$tanggal->format('Ymd').'-';
            $urutan = self::urutanBerikutnya($prefix);

            foreach ($daftarJadwal as $jadwal) {
                if (! $abaikanHari && ! self::berlakuPadaHari($jadwal->hari, $tanggal)) {
                    continue;
                }

                $sudahAda = Penjemputan::where('jadwal_id', $jadwal->id)
                    ->whereDate('tanggal', $tanggal)
                    ->exists();

                if ($sudahAda) {
                    continue;
                }

                $kode = $prefix.str_pad((string) $urutan, 3, '0', STR_PAD_LEFT);
                $urutan++;

                $penjemputan = Penjemputan::create([
                    'kode_perjalanan' => $kode,
                    'jadwal_id' => $jadwal->id,
                    'anak_id' => $jadwal->anak_id,
                    'pengemudi_id' => $jadwal->pengemudi_id,
                    'tanggal' => $tanggal->toDateString(),
                    'status' => Penjemputan::STATUS_DIJADWALKAN,
                    'catatan' => 'Jadwal harian dibuat otomatis dari pola jadwal rutin.',
                ]);

                if ($olehUserId) {
                    RiwayatStatus::create([
                        'penjemputan_id' => $penjemputan->id,
                        'diubah_oleh' => $olehUserId,
                        'status' => Penjemputan::STATUS_DIJADWALKAN,
                        'waktu' => now(),
                        'catatan' => 'Penjemputan harian dibuat otomatis dari jadwal rutin.',
                    ]);
                }

                $dibuat++;
            }
        });

        return $dibuat;
    }

    /**
     * Tentukan apakah pola hari (mis. "Senin - Jumat", "Senin, Rabu") berlaku pada tanggal target.
     */
    public static function berlakuPadaHari(string $polaHari, Carbon $tanggal): bool
    {
        $teks = strtolower(trim($polaHari));
        if ($teks === '' || str_contains($teks, 'setiap') || str_contains($teks, 'semua') || str_contains($teks, 'harian')) {
            return true;
        }

        $hariTarget = $tanggal->dayOfWeekIso; // 1 = Senin .. 7 = Minggu

        // Cek rentang seperti "Senin - Jumat" atau "Senin s/d Sabtu"
        if (preg_match('/\b(senin|selasa|rabu|kamis|jumat|sabtu|minggu|ahad)\b\s*(?:-|–|—|s\/d|sd|sampai)\s*\b(senin|selasa|rabu|kamis|jumat|sabtu|minggu|ahad)\b/', $teks, $m)) {
            $awal = self::PETA_HARI[$m[1]];
            $akhir = self::PETA_HARI[$m[2]];

            return $awal <= $akhir
                ? ($hariTarget >= $awal && $hariTarget <= $akhir)
                : ($hariTarget >= $awal || $hariTarget <= $akhir);
        }

        // Cek daftar hari spesifik seperti "Senin, Rabu, Jumat"
        if (preg_match_all('/\b(senin|selasa|rabu|kamis|jumat|sabtu|minggu|ahad)\b/', $teks, $semua)) {
            $hariCocok = array_map(fn (string $nama) => self::PETA_HARI[$nama], $semua[1]);

            return in_array($hariTarget, $hariCocok, true);
        }

        // Fallback untuk teks bebas di luar nama hari standar
        return true;
    }

    private static function urutanBerikutnya(string $prefix): int
    {
        $kodeTerbaru = Penjemputan::where('kode_perjalanan', 'like', $prefix.'%')
            ->pluck('kode_perjalanan');

        $maks = 0;
        foreach ($kodeTerbaru as $kode) {
            $angka = (int) substr($kode, strlen($prefix));
            if ($angka > $maks) {
                $maks = $angka;
            }
        }

        return $maks + 1;
    }
}
