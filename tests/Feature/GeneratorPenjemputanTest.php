<?php

namespace Tests\Feature;

use App\Models\Anak;
use App\Models\Jadwal;
use App\Models\Pengemudi;
use App\Models\Penjemputan;
use App\Models\User;
use App\Services\GeneratorPenjemputanHarian;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GeneratorPenjemputanTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_admin_dapat_generate_penjemputan_harian_secara_idempoten(): void
    {
        // Selasa, 8 Desember 2026
        Carbon::setTestNow(Carbon::parse('2026-12-08 07:00:00', 'Asia/Jakarta'));

        $admin = User::factory()->admin()->create();
        $driverAktif = Pengemudi::factory()->create(['aktif' => true]);
        $driverNonaktif = Pengemudi::factory()->create(['aktif' => false]);

        $anak1 = Anak::factory()->create();
        $anak2 = Anak::factory()->create();
        $anak3 = Anak::factory()->create();
        $anak4 = Anak::factory()->create();

        // Jadwal valid: aktif, driver aktif, hari Senin - Jumat
        $jadwalValid = Jadwal::factory()->create([
            'anak_id' => $anak1->id,
            'pengemudi_id' => $driverAktif->id,
            'sekolah_id' => $anak1->sekolah_id,
            'hari' => 'Senin - Jumat',
            'aktif' => true,
        ]);

        // Jadwal tidak aktif: harus dilewati
        Jadwal::factory()->create([
            'anak_id' => $anak2->id,
            'pengemudi_id' => $driverAktif->id,
            'sekolah_id' => $anak2->sekolah_id,
            'hari' => 'Senin - Jumat',
            'aktif' => false,
        ]);

        // Driver tidak aktif: harus dilewati
        Jadwal::factory()->create([
            'anak_id' => $anak3->id,
            'pengemudi_id' => $driverNonaktif->id,
            'sekolah_id' => $anak3->sekolah_id,
            'hari' => 'Senin - Jumat',
            'aktif' => true,
        ]);

        // Hari tidak cocok (Minggu saja pada hari Selasa): harus dilewati
        Jadwal::factory()->create([
            'anak_id' => $anak4->id,
            'pengemudi_id' => $driverAktif->id,
            'sekolah_id' => $anak4->sekolah_id,
            'hari' => 'Minggu',
            'aktif' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.penjemputan.generate'))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseCount('penjemputan', 1);
        $this->assertDatabaseHas('penjemputan', [
            'jadwal_id' => $jadwalValid->id,
            'kode_perjalanan' => 'JA-20261208-001',
            'status' => Penjemputan::STATUS_DIJADWALKAN,
        ]);
        $this->assertDatabaseHas('riwayat_status', [
            'diubah_oleh' => $admin->id,
            'status' => Penjemputan::STATUS_DIJADWALKAN,
        ]);

        // Pemanggilan kedua tidak membuat duplikat
        $this->actingAs($admin)
            ->post(route('admin.penjemputan.generate'))
            ->assertRedirect();

        $this->assertDatabaseCount('penjemputan', 1);
    }

    public function test_non_admin_ditolak_mengakses_generate_penjemputan(): void
    {
        $guru = User::factory()->guru()->create();
        $ortu = User::factory()->orangTua()->create();
        $driver = User::factory()->pengemudi()->create();

        $this->actingAs($guru)->post(route('admin.penjemputan.generate'))->assertForbidden();
        $this->actingAs($ortu)->post(route('admin.penjemputan.generate'))->assertForbidden();
        $this->actingAs($driver)->post(route('admin.penjemputan.generate'))->assertForbidden();
    }

    public function test_command_artisan_jemputan_generate_berhasil(): void
    {
        User::factory()->admin()->create();
        $driver = Pengemudi::factory()->create(['aktif' => true]);
        $anak = Anak::factory()->create();

        Jadwal::factory()->create([
            'anak_id' => $anak->id,
            'pengemudi_id' => $driver->id,
            'sekolah_id' => $anak->sekolah_id,
            'hari' => 'Senin, Rabu, Jumat',
            'aktif' => true,
        ]);

        // Rabu, 9 Desember 2026
        $this->artisan('jemputan:generate', ['--tanggal' => '2026-12-09'])
            ->assertExitCode(0);

        $this->assertDatabaseHas('penjemputan', [
            'kode_perjalanan' => 'JA-20261209-001',
            'status' => Penjemputan::STATUS_DIJADWALKAN,
        ]);
    }

    public function test_pencocokan_pola_hari_indonesia(): void
    {
        $senin = Carbon::parse('2026-12-07');
        $sabtu = Carbon::parse('2026-12-12');
        $minggu = Carbon::parse('2026-12-13');

        $this->assertTrue(GeneratorPenjemputanHarian::berlakuPadaHari('Senin - Jumat', $senin));
        $this->assertFalse(GeneratorPenjemputanHarian::berlakuPadaHari('Senin - Jumat', $sabtu));
        $this->assertTrue(GeneratorPenjemputanHarian::berlakuPadaHari('Setiap Hari', $minggu));
        $this->assertTrue(GeneratorPenjemputanHarian::berlakuPadaHari('Senin, Rabu', $senin));
        $this->assertFalse(GeneratorPenjemputanHarian::berlakuPadaHari('Senin, Rabu', $sabtu));
    }

    public function test_seeder_membuat_file_foto_bukti_placeholder_yang_dapat_diakses(): void
    {
        Storage::fake('local');
        $this->seed();

        $p = Penjemputan::whereNotNull('foto_serah_sekolah')->firstOrFail();
        $admin = User::where('role', 'admin')->firstOrFail();

        Storage::disk('local')->assertExists($p->foto_serah_sekolah);

        $this->actingAs($admin)
            ->get(route('penjemputan.foto', [$p, 'serah']))
            ->assertOk();
    }
}
