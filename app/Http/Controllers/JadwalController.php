<?php

namespace App\Http\Controllers;

use App\Models\Anak;
use App\Models\Jadwal;
use App\Models\Pengemudi;
use App\Models\Sekolah;
use App\Services\GeneratorPenjemputanHarian;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class JadwalController extends Controller
{
    /**
     * Tampilkan daftar pola jadwal penjemputan rutin.
     */
    public function index(): View
    {
        $jadwalList = Jadwal::with(['anak.orangTua', 'pengemudi.user', 'sekolah'])->latest()->paginate(10);

        return view('admin.jadwal.index', compact('jadwalList'));
    }

    /**
     * Formulir tambah jadwal penjemputan.
     */
    public function create(): View
    {
        $anakList = Anak::orderBy('nama')->get();
        $pengemudiList = Pengemudi::with('user')->where('aktif', true)->get();
        $sekolahList = Sekolah::orderBy('nama')->get();

        return view('admin.jadwal.create', compact('anakList', 'pengemudiList', 'sekolahList'));
    }

    /**
     * Simpan jadwal penjemputan rutin.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->aturanValidasi());

        $validated['aktif'] = $request->boolean('aktif', true);

        Jadwal::create($validated);

        return redirect()->route('admin.jadwal.index')->with('success', 'Jadwal penjemputan rutin berhasil ditambahkan!');
    }

    /**
     * Formulir edit jadwal.
     */
    public function edit(Jadwal $jadwal): View
    {
        $anakList = Anak::orderBy('nama')->get();
        $pengemudiList = Pengemudi::with('user')->get();
        $sekolahList = Sekolah::orderBy('nama')->get();

        return view('admin.jadwal.edit', compact('jadwal', 'anakList', 'pengemudiList', 'sekolahList'));
    }

    /**
     * Perbarui jadwal.
     */
    public function update(Request $request, Jadwal $jadwal): RedirectResponse
    {
        $validated = $request->validate($this->aturanValidasi($jadwal));

        $validated['aktif'] = $request->boolean('aktif');

        $jadwal->update($validated);

        return redirect()->route('admin.jadwal.index')->with('success', 'Jadwal penjemputan berhasil diperbarui!');
    }

    /**
     * Hapus jadwal.
     */
    public function destroy(Jadwal $jadwal): RedirectResponse
    {
        if ($jadwal->penjemputan()->exists()) {
            return redirect()
                ->route('admin.jadwal.index')
                ->with('error', 'Jadwal tidak dapat dihapus karena sudah memiliki riwayat penjemputan. Nonaktifkan status jadwal saja.');
        }

        $jadwal->delete();

        return redirect()->route('admin.jadwal.index')->with('success', 'Jadwal penjemputan berhasil dihapus.');
    }

    /**
     * Buat catatan penjemputan hari ini dari jadwal rutin aktif (FR-05).
     */
    public function generateHarian(Request $request): RedirectResponse
    {
        $jumlah = GeneratorPenjemputanHarian::generateUntukTanggal(
            Carbon::today(),
            $request->user()->id,
            $request->boolean('semua_hari')
        );

        $pesan = $jumlah > 0
            ? "{$jumlah} penjemputan hari ini berhasil dibuat dari jadwal rutin."
            : 'Semua jadwal rutin aktif untuk hari ini sudah memiliki penjemputan.';

        return redirect()->back()->with('success', $pesan);
    }

    /**
     * Aturan validasi bersama untuk store & update jadwal.
     *
     * @return array<string, mixed>
     */
    private function aturanValidasi(?Jadwal $jadwal = null): array
    {
        $pengemudiRule = Rule::exists('pengemudi', 'id')->where(function ($query) use ($jadwal) {
            $query->where('aktif', true);
            if ($jadwal) {
                $query->orWhere('id', $jadwal->pengemudi_id);
            }
        });

        return [
            'anak_id' => ['required', 'exists:anak,id'],
            'pengemudi_id' => ['required', $pengemudiRule],
            'sekolah_id' => ['required', 'exists:sekolah,id'],
            'hari' => ['required', 'string', 'max:50'],
            'jam_jemput' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'],
            'titik_jemput' => ['required', 'string', 'max:255'],
            'titik_tujuan' => ['required', 'string', 'max:255'],
            'aktif' => ['boolean'],
        ];
    }
}
