<?php

namespace Tests\Feature;

use App\Models\Jabatan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DataJabatanCrudTest extends TestCase
{
    use DatabaseTransactions;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'name' => 'Ahmad Fauzi, S.H., M.H.',
            'nip' => '198501012010121001',
            'satuan_kerja' => 'Direktorat Jenderal Badan Peradilan Agama',
            'jabatan' => 'Analis SDM Aparatur Ahli Muda',
            'telepon' => '081234567890',
            'email' => 'fauzi@badilag.net',
            'password' => Hash::make('password123'),
        ]);

        // Buat sample jabatan dengan field lengkap
        Jabatan::create([
            'division_id' => 'sekretariat',
            'division_name' => 'Sekretariat Direktorat Jenderal',
            'bagian_nama' => 'Bagian Perencanaan dan Keuangan',
            'sub_unit_nama' => 'Sub Bagian Perencanaan Program dan Penyusunan Anggaran',
            'jabatan' => 'Perencana Ahli Pertama',
            'kode_jabatan' => 'JAB-001',
            'unit_kerja' => 'Bagian Perencanaan dan Keuangan',
            'kategori' => 'Fungsional',
            'tahun' => 2026,
            'status' => 'aktif',
            'unit_path' => 'Sekretariat > Perencanaan > Renprog',
            'keterangan' => 'Sample test jabatan',
        ]);
    }

    /**
     * Uji: Tamu tidak dapat mengakses /data-jabatan tanpa login.
     */
    public function test_guest_is_redirected_from_data_jabatan(): void
    {
        $response = $this->get('/data-jabatan');
        $response->assertRedirect('/login');
    }

    /**
     * Uji: Pengguna terautentikasi dapat melihat halaman Data Jabatan dengan kolom:
     * Nama Jabatan, Kode Jabatan, Unit Kerja, Divisi, Kategori, Tahun, Status, Aksi.
     */
    public function test_authenticated_user_can_view_data_jabatan_page(): void
    {
        $response = $this->actingAs($this->user)->get('/data-jabatan');

        $response->assertStatus(200);
        $response->assertSee('Data Jabatan');
        $response->assertSee('Nama Jabatan');
        $response->assertSee('Kode Jabatan');
        $response->assertSee('Unit Kerja');
        $response->assertSee('Divisi');
        $response->assertSee('Kategori');
        $response->assertSee('Tahun');
        $response->assertSee('Status');
        $response->assertSee('Aksi');
        $response->assertSee('Perencana Ahli Pertama');
        $response->assertSee('JAB-001');
        $response->assertSee('Sekretariat Direktorat Jenderal');
        $response->assertSee('Fungsional');
        $response->assertSee('2026');
        $response->assertSee('Aktif');
        $response->assertDontSee('Total Jabatan');
        $response->assertDontSee('Pegawai Riil (B)');
    }

    /**
     * Uji: Pengguna dapat menambah jabatan baru dengan kolom baru termasuk Divisi (Create).
     */
    public function test_user_can_create_new_jabatan(): void
    {
        $response = $this->actingAs($this->user)->post('/data-jabatan', [
            'jabatan' => 'Pranata Komputer Ahli Muda',
            'kode_jabatan' => 'JAB-002',
            'unit_kerja' => 'Bagian Organisasi dan Tata Laksana',
            'divisi' => 'Sekretariat Direktorat Jenderal',
            'kategori' => 'Fungsional',
            'tahun' => 2026,
            'status' => 'aktif',
            'keterangan' => 'Pengujian tambah formasi',
        ]);

        $response->assertRedirect('/data-jabatan');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('jabatans', [
            'jabatan' => 'Pranata Komputer Ahli Muda',
            'kode_jabatan' => 'JAB-002',
            'unit_kerja' => 'Bagian Organisasi dan Tata Laksana',
            'division_name' => 'Sekretariat Direktorat Jenderal',
            'kategori' => 'Fungsional',
            'tahun' => 2026,
            'status' => 'aktif',
        ]);
    }

    /**
     * Uji: Pengguna dapat mengubah data jabatan (Update).
     */
    public function test_user_can_update_existing_jabatan(): void
    {
        $jabatan = Jabatan::first();

        $response = $this->actingAs($this->user)->put("/data-jabatan/{$jabatan->id}", [
            'jabatan' => 'Kepala Bagian Perencanaan',
            'kode_jabatan' => 'JAB-001-REV',
            'unit_kerja' => 'Sekretariat Ditjen Badilag',
            'divisi' => 'Direktorat Pembinaan Tenaga Teknis Peradilan Agama',
            'kategori' => 'Struktural',
            'tahun' => 2026,
            'status' => 'tidak_aktif',
            'keterangan' => 'Dinonaktifkan sementara',
        ]);

        $response->assertRedirect('/data-jabatan');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('jabatans', [
            'id' => $jabatan->id,
            'jabatan' => 'Kepala Bagian Perencanaan',
            'kode_jabatan' => 'JAB-001-REV',
            'unit_kerja' => 'Sekretariat Ditjen Badilag',
            'division_name' => 'Direktorat Pembinaan Tenaga Teknis Peradilan Agama',
            'kategori' => 'Struktural',
            'tahun' => 2026,
            'status' => 'tidak_aktif',
        ]);
    }

    /**
     * Uji: Filter status keaktifan berfungsi di halaman data jabatan.
     */
    public function test_user_can_filter_by_status(): void
    {
        Jabatan::create([
            'jabatan' => 'Pengadministrasi Umum Nonaktif',
            'kode_jabatan' => 'JAB-999',
            'unit_kerja' => 'Bagian Umum',
            'kategori' => 'Fungsional',
            'tahun' => 2026,
            'status' => 'tidak_aktif',
        ]);

        // Filter aktif
        $responseAktif = $this->actingAs($this->user)->get('/data-jabatan?status=aktif');
        $responseAktif->assertStatus(200);
        $responseAktif->assertSee('Perencana Ahli Pertama');
        $responseAktif->assertDontSee('Pengadministrasi Umum Nonaktif');

        // Filter tidak aktif
        $responseNonaktif = $this->actingAs($this->user)->get('/data-jabatan?status=tidak_aktif');
        $responseNonaktif->assertStatus(200);
        $responseNonaktif->assertSee('Pengadministrasi Umum Nonaktif');
        $responseNonaktif->assertDontSee('Perencana Ahli Pertama');
    }

    /**
     * Uji: Filter kategori (Struktural / Fungsional) berfungsi.
     */
    public function test_user_can_filter_by_kategori(): void
    {
        Jabatan::create([
            'jabatan' => 'Sekretaris Direktorat Jenderal',
            'kode_jabatan' => 'STR-001',
            'unit_kerja' => 'Pimpinan Ditjen',
            'kategori' => 'Struktural',
            'tahun' => 2026,
            'status' => 'aktif',
        ]);

        // Filter Struktural
        $responseStruktural = $this->actingAs($this->user)->get('/data-jabatan?kategori=Struktural');
        $responseStruktural->assertStatus(200);
        $responseStruktural->assertSee('Sekretaris Direktorat Jenderal');
        $responseStruktural->assertDontSee('Perencana Ahli Pertama');

        // Filter Fungsional
        $responseFungsional = $this->actingAs($this->user)->get('/data-jabatan?kategori=Fungsional');
        $responseFungsional->assertStatus(200);
        $responseFungsional->assertSee('Perencana Ahli Pertama');
        $responseFungsional->assertDontSee('Sekretaris Direktorat Jenderal');
    }

    /**
     * Uji: Filter divisi berfungsi.
     */
    public function test_user_can_filter_by_divisi(): void
    {
        Jabatan::create([
            'jabatan' => 'Panitera Pengganti Tingkat Banding',
            'kode_jabatan' => 'BING-001',
            'unit_kerja' => 'Subdit Mutasi Panitera',
            'division_name' => 'Direktorat Pembinaan Tenaga Teknis Peradilan Agama',
            'division_id' => 'binganis',
            'kategori' => 'Fungsional',
            'tahun' => 2026,
            'status' => 'aktif',
        ]);

        $response = $this->actingAs($this->user)->get('/data-jabatan?divisi=' . urlencode('Direktorat Pembinaan Tenaga Teknis Peradilan Agama'));
        $response->assertStatus(200);
        $response->assertSee('Panitera Pengganti Tingkat Banding');
        $response->assertDontSee('Perencana Ahli Pertama');
    }

    /**
     * Uji: Pengguna dapat menghapus jabatan (Delete).
     */
    public function test_user_can_delete_jabatan(): void
    {
        $jabatan = Jabatan::first();

        $response = $this->actingAs($this->user)->delete("/data-jabatan/{$jabatan->id}");

        $response->assertRedirect('/data-jabatan');
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('jabatans', [
            'id' => $jabatan->id,
        ]);
    }
}
