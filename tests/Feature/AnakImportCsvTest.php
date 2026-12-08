<?php

namespace Tests\Feature;

use App\Models\Anak;
use App\Models\Sekolah;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/** Import data siswa dari CSV (admin). */
class AnakImportCsvTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Sekolah $sekolah;
    private User $ortu;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->sekolah = Sekolah::factory()->create();
        $this->ortu = User::factory()->orangTua()->create(['email' => 'budi@email.test']);
    }

    private function csv(string $isi, string $nama = 'siswa.csv'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($nama, $isi);
    }

    private function impor(string $isi, array $tambahan = [])
    {
        return $this->actingAs($this->admin)
            ->from(route('admin.anak.import'))
            ->post(route('admin.anak.import.store'), array_merge(['file' => $this->csv($isi)], $tambahan));
    }

    public function test_hanya_admin_boleh_membuka_halaman_import(): void
    {
        $this->actingAs($this->admin)->get(route('admin.anak.import'))->assertOk()->assertSee('Import Siswa dari CSV');

        $this->actingAs(User::factory()->guru()->create())->get(route('admin.anak.import'))->assertForbidden();
        $this->actingAs(User::factory()->orangTua()->create())->get(route('admin.anak.import'))->assertForbidden();
    }

    public function test_template_csv_bisa_diunduh(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.anak.import.template'))
            ->assertOk()
            ->assertDownload('template_import_siswa.csv');
    }

    public function test_impor_berhasil_dengan_orang_tua_yang_sudah_ada(): void
    {
        $isi = "nama,kelas,email_orang_tua,kode_qr\nRayyan Santoso,3A,budi@email.test,\nAisyah Santoso,1B,budi@email.test,QR-MANUAL01\n";

        $this->impor($isi)->assertRedirect(route('admin.anak.index'))->assertSessionHas('success');

        $this->assertDatabaseCount('anak', 2);
        $this->assertDatabaseHas('anak', ['nama' => 'Rayyan Santoso', 'kelas' => '3A', 'orang_tua_id' => $this->ortu->id, 'sekolah_id' => $this->sekolah->id]);
        $this->assertDatabaseHas('anak', ['nama' => 'Aisyah Santoso', 'kode_qr' => 'QR-MANUAL01']);

        $otomatis = Anak::where('nama', 'Rayyan Santoso')->first();
        $this->assertStringStartsWith('QR-', $otomatis->kode_qr);
    }

    public function test_pemisah_titik_koma_dan_bom_didukung(): void
    {
        $isi = "\xEF\xBB\xBFnama;kelas;email_orang_tua\nSiti Aminah;2C;budi@email.test\n";

        $this->impor($isi)->assertRedirect(route('admin.anak.index'));

        $this->assertDatabaseHas('anak', ['nama' => 'Siti Aminah', 'kelas' => '2C']);
    }

    public function test_akun_orang_tua_dibuat_otomatis_bila_diminta(): void
    {
        $isi = "nama,kelas,email_orang_tua,nama_orang_tua,no_hp_orang_tua\nDimas Pratama,4B,baru@email.test,Pak Pratama,0812345\n";

        $this->impor($isi, ['buat_akun_ortu' => '1', 'password_default' => 'rahasia123'])
            ->assertRedirect(route('admin.anak.index'));

        $baru = User::where('email', 'baru@email.test')->first();
        $this->assertNotNull($baru);
        $this->assertSame('orang_tua', $baru->role);
        $this->assertSame('0812345', $baru->no_hp);
        $this->assertDatabaseHas('anak', ['nama' => 'Dimas Pratama', 'orang_tua_id' => $baru->id]);
    }

    public function test_ditolak_jika_orang_tua_belum_terdaftar_dan_tanpa_opsi_buat_akun(): void
    {
        $this->impor("nama,kelas,email_orang_tua\nDimas,4B,tidakada@email.test\n")
            ->assertRedirect(route('admin.anak.import'))
            ->assertSessionHas('import_errors');

        $this->assertDatabaseCount('anak', 0);
    }

    public function test_satu_baris_salah_membatalkan_seluruh_impor(): void
    {
        $isi = "nama,kelas,email_orang_tua\nSiswa Benar,1A,budi@email.test\nSiswa Salah,2A,bukan-email\n";

        $this->impor($isi)->assertSessionHas('import_errors', fn ($g) => str_contains($g[0], 'Baris 3'));

        $this->assertDatabaseCount('anak', 0);
    }

    public function test_kode_qr_ganda_ditolak(): void
    {
        $isi = "nama,kelas,email_orang_tua,kode_qr\nA,1A,budi@email.test,QR-SAMA\nB,1B,budi@email.test,QR-SAMA\n";

        $this->impor($isi)->assertSessionHas('import_errors');
        $this->assertDatabaseCount('anak', 0);

        Anak::factory()->create(['kode_qr' => 'QR-ADA']);
        $this->impor("nama,kelas,email_orang_tua,kode_qr\nC,1A,budi@email.test,QR-ADA\n")->assertSessionHas('import_errors');
    }

    public function test_siswa_yang_sudah_terdaftar_dilewati(): void
    {
        Anak::factory()->create(['nama' => 'Rayyan Santoso', 'kelas' => '3A', 'orang_tua_id' => $this->ortu->id, 'sekolah_id' => $this->sekolah->id]);

        $isi = "nama,kelas,email_orang_tua\nrayyan santoso,3a,budi@email.test\nSiswa Baru,1A,budi@email.test\n";

        $this->impor($isi)->assertRedirect(route('admin.anak.index'));

        $this->assertDatabaseCount('anak', 2); // 1 lama + 1 baru
    }

    public function test_kolom_wajib_hilang_ditolak(): void
    {
        $this->impor("nama,kelas\nA,1A\n")->assertSessionHas('import_errors');
        $this->assertDatabaseCount('anak', 0);
    }

    public function test_password_awal_wajib_jika_buat_akun_dicentang(): void
    {
        $this->impor("nama,kelas,email_orang_tua,nama_orang_tua\nA,1A,baru@email.test,Pak A\n", ['buat_akun_ortu' => '1'])
            ->assertSessionHasErrors('password_default');
    }
}
