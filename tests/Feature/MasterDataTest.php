<?php

namespace Tests\Feature;

use App\Models\Anak;
use App\Models\Jadwal;
use App\Models\Pengemudi;
use App\Models\Sekolah;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    /**
     * Admin dapat melihat daftar siswa dan pratinjau kartu QR.
     */
    public function test_admin_dapat_melihat_daftar_siswa_dan_halaman_cetak_kartu_qr(): void
    {
        $admin = User::where('email', 'admin@jemputaman.test')->first();
        $anak = Anak::first();

        $response = $this->actingAs($admin)->get(route('admin.anak.index'));
        $response->assertStatus(200);
        $response->assertSee($anak->nama);

        $kartuResponse = $this->actingAs($admin)->get(route('admin.anak.kartu', $anak));
        $kartuResponse->assertStatus(200);
        $kartuResponse->assertSee($anak->kode_qr);
        $kartuResponse->assertSee('data:image/svg+xml;base64,', false);
        $kartuResponse->assertDontSee('api.qrserver.com');
    }

    /**
     * Admin dapat menambahkan siswa baru dengan kode QR unik.
     */
    public function test_admin_dapat_menambahkan_siswa_baru(): void
    {
        $admin = User::where('email', 'admin@jemputaman.test')->first();
        $ortu = User::where('role', 'orang_tua')->first();
        $sekolah = Sekolah::first();

        $response = $this->actingAs($admin)->post(route('admin.anak.store'), [
            'nama' => 'Santoso Pratama',
            'kelas' => '2B',
            'orang_tua_id' => $ortu->id,
            'sekolah_id' => $sekolah->id,
            'kode_qr' => 'QR-SANTOSO-999',
        ]);

        $response->assertRedirect(route('admin.anak.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('anak', [
            'nama' => 'Santoso Pratama',
            'kode_qr' => 'QR-SANTOSO-999',
        ]);
    }

    /**
     * Admin dapat mengubah data siswa.
     */
    public function test_admin_dapat_mengubah_data_siswa(): void
    {
        $admin = User::where('email', 'admin@jemputaman.test')->first();
        $anak = Anak::first();

        $response = $this->actingAs($admin)->put(route('admin.anak.update', $anak), [
            'nama' => 'Nama Siswa Terupdate',
            'kelas' => '6A',
            'orang_tua_id' => $anak->orang_tua_id,
            'sekolah_id' => $anak->sekolah_id,
            'kode_qr' => $anak->kode_qr,
        ]);

        $response->assertRedirect(route('admin.anak.index'));
        $this->assertDatabaseHas('anak', [
            'id' => $anak->id,
            'nama' => 'Nama Siswa Terupdate',
            'kelas' => '6A',
        ]);
    }

    /**
     * Admin dapat menghapus data siswa.
     */
    public function test_admin_dapat_menghapus_siswa(): void
    {
        $admin = User::where('email', 'admin@jemputaman.test')->first();
        $ortu = User::where('role', 'orang_tua')->first();
        $sekolah = Sekolah::first();

        $anak = Anak::create([
            'nama' => 'Siswa Dihapus',
            'kelas' => '1A',
            'orang_tua_id' => $ortu->id,
            'sekolah_id' => $sekolah->id,
            'kode_qr' => 'QR-DELETE-ME',
        ]);

        $response = $this->actingAs($admin)->delete(route('admin.anak.destroy', $anak));
        $response->assertRedirect(route('admin.anak.index'));

        $this->assertDatabaseMissing('anak', [
            'id' => $anak->id,
        ]);
    }

    /**
     * Admin dapat menambah pengemudi dan armada baru.
     */
    public function test_admin_dapat_menambah_pengemudi_dan_armada(): void
    {
        $admin = User::where('email', 'admin@jemputaman.test')->first();

        $response = $this->actingAs($admin)->post(route('admin.pengemudi.store'), [
            'name' => 'Driver Baru Santoso',
            'email' => 'driverbaru@jemputaman.test',
            'password' => 'password123',
            'no_hp' => '089999999999',
            'no_kendaraan' => 'AD 9999 ZZ',
            'jenis_kendaraan' => 'Suzuki APV Sekolah',
            'aktif' => '1',
        ]);

        $response->assertRedirect(route('admin.pengemudi.index'));
        $this->assertDatabaseHas('users', ['email' => 'driverbaru@jemputaman.test']);
        $this->assertDatabaseHas('pengemudi', ['no_kendaraan' => 'AD 9999 ZZ']);
    }

    /**
     * Admin dapat menambah jadwal rutin.
     */
    public function test_admin_dapat_menambah_jadwal_rutin(): void
    {
        $admin = User::where('email', 'admin@jemputaman.test')->first();
        $anak = Anak::first();
        $pengemudi = Pengemudi::first();
        $sekolah = Sekolah::first();

        $response = $this->actingAs($admin)->post(route('admin.jadwal.store'), [
            'anak_id' => $anak->id,
            'pengemudi_id' => $pengemudi->id,
            'sekolah_id' => $sekolah->id,
            'hari' => 'Senin - Kamis',
            'jam_jemput' => '14:00',
            'titik_jemput' => 'Lobi Selatan',
            'titik_tujuan' => 'Jl. Veteran No. 10',
            'aktif' => '1',
        ]);

        $response->assertRedirect(route('admin.jadwal.index'));
        $this->assertDatabaseHas('jadwal', [
            'anak_id' => $anak->id,
            'jam_jemput' => '14:00',
        ]);
    }

    /**
     * Non-admin ditolak mengakses rute CRUD admin (HTTP 403).
     */
    public function test_non_admin_ditolak_mengakses_crud_admin(): void
    {
        $ortu = User::where('email', 'ortu1@jemputaman.test')->first();
        $driver = User::where('email', 'driver1@jemputaman.test')->first();

        $this->actingAs($ortu)->get(route('admin.anak.create'))->assertStatus(403);
        $this->actingAs($ortu)->get(route('admin.pengemudi.index'))->assertStatus(403);
        $this->actingAs($driver)->get(route('admin.jadwal.create'))->assertStatus(403);
    }

    /**
     * Admin dapat menonaktifkan status pengemudi dan jadwal saat edit (aktif = 0).
     */
    public function test_admin_dapat_menonaktifkan_pengemudi_dan_jadwal_saat_edit(): void
    {
        $admin = User::where('email', 'admin@jemputaman.test')->first();
        $pengemudi = Pengemudi::first();
        $jadwal = Jadwal::first();

        $this->actingAs($admin)->put(route('admin.pengemudi.update', $pengemudi), [
            'name' => $pengemudi->user->name,
            'email' => $pengemudi->user->email,
            'no_hp' => $pengemudi->user->no_hp,
            'no_kendaraan' => $pengemudi->no_kendaraan,
            'jenis_kendaraan' => $pengemudi->jenis_kendaraan,
            'aktif' => '0',
        ])->assertRedirect(route('admin.pengemudi.index'));

        $this->assertFalse($pengemudi->fresh()->aktif);

        $this->actingAs($admin)->put(route('admin.jadwal.update', $jadwal), [
            'anak_id' => $jadwal->anak_id,
            'pengemudi_id' => $jadwal->pengemudi_id,
            'sekolah_id' => $jadwal->sekolah_id,
            'hari' => $jadwal->hari,
            'jam_jemput' => '13:30',
            'titik_jemput' => $jadwal->titik_jemput,
            'titik_tujuan' => $jadwal->titik_tujuan,
            'aktif' => '0',
        ])->assertRedirect(route('admin.jadwal.index'));

        $this->assertFalse($jadwal->fresh()->aktif);
    }

    /**
     * Siswa, pengemudi, atau jadwal yang masih memiliki relasi ditolak hapus dengan pesan aman (bukan 500).
     */
    public function test_data_master_yang_masih_dipakai_ditolak_hapus_dengan_pesan_error(): void
    {
        $admin = User::where('email', 'admin@jemputaman.test')->first();
        $anak = Anak::first();
        $pengemudi = Pengemudi::first();
        $jadwal = Jadwal::first();

        $this->actingAs($admin)->delete(route('admin.anak.destroy', $anak))
            ->assertRedirect(route('admin.anak.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('anak', ['id' => $anak->id]);

        $this->actingAs($admin)->delete(route('admin.pengemudi.destroy', $pengemudi))
            ->assertRedirect(route('admin.pengemudi.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('pengemudi', ['id' => $pengemudi->id]);

        $this->actingAs($admin)->delete(route('admin.jadwal.destroy', $jadwal))
            ->assertRedirect(route('admin.jadwal.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('jadwal', ['id' => $jadwal->id]);
    }

    /**
     * Validasi menolak orang_tua_id yang bukan berperan orang_tua dan jam_jemput yang tidak valid.
     */
    public function test_validasi_menolak_role_orang_tua_salah_dan_format_jam_invalid(): void
    {
        $admin = User::where('email', 'admin@jemputaman.test')->first();
        $sekolah = Sekolah::first();
        $anak = Anak::first();
        $pengemudi = Pengemudi::first();

        $this->actingAs($admin)->post(route('admin.anak.store'), [
            'nama' => 'Siswa Uji',
            'kelas' => '3B',
            'orang_tua_id' => $admin->id,
            'sekolah_id' => $sekolah->id,
            'kode_qr' => 'QR-INVALID-ORTU',
        ])->assertSessionHasErrors('orang_tua_id');

        $this->actingAs($admin)->post(route('admin.jadwal.store'), [
            'anak_id' => $anak->id,
            'pengemudi_id' => $pengemudi->id,
            'sekolah_id' => $sekolah->id,
            'hari' => 'Senin - Jumat',
            'jam_jemput' => 'siang',
            'titik_jemput' => 'Gerbang Utama',
            'titik_tujuan' => 'Jl. Mawar No. 1',
            'aktif' => '1',
        ])->assertSessionHasErrors('jam_jemput');
    }
}
