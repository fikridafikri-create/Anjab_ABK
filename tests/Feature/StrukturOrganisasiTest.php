<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StrukturOrganisasiTest extends TestCase
{
    use RefreshDatabase;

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
    }

    /**
     * Uji: Pengguna belum login dialihkan ke /login ketika akses struktur organisasi.
     */
    public function test_guest_is_redirected_to_login(): void
    {
        $resStruktur = $this->get('/struktur-organisasi');
        $resStruktur->assertRedirect('/login');

        $resSatker = $this->get('/satker');
        $resSatker->assertRedirect('/login');
    }

    /**
     * Uji: Halaman struktur organisasi dapat diakses oleh user login dan memuat data dari Excel.
     */
    public function test_authenticated_user_can_access_struktur_organisasi(): void
    {
        $response = $this->actingAs($this->user)->get('/struktur-organisasi');

        $response->assertStatus(200);
        $response->assertSee('Struktur Organisasi &amp; Peta Jabatan', false);
        $response->assertSee('Direktur Jenderal Badan Peradilan Agama');
        $response->assertSee('Sekretariat Direktorat Jenderal');
        $response->assertSee('Dit. Pembinaan Tenaga Teknis (Binganis)');
        $response->assertSee('Dit. Pembinaan Administrasi (BinAdmin)');
        $response->assertSee('Dit. Pranata &amp; Tata Laksana (Pratalak)', false);
        $response->assertSee('1 Agustus 2026');
        $response->assertSee('Pencarian Jabatan &amp; Pemetaan Struktur', false);
        $response->assertDontSee('Riil (B)');
        $response->assertDontSee('ABK (K)');
    }

    /**
     * Uji: URL /satker menampilkan halaman struktur organisasi.
     */
    public function test_satker_url_renders_struktur_organisasi(): void
    {
        $response = $this->actingAs($this->user)->get('/satker');

        $response->assertStatus(200);
        $response->assertSee('Struktur Organisasi &amp; Peta Jabatan', false);
        $response->assertSee('Bagan Struktur Organisasi Ditjen Badilag');
    }

    /**
     * Uji: Mengganti divisi aktif via query param divisi=binganis.
     */
    public function test_can_switch_division_via_query_param(): void
    {
        $response = $this->actingAs($this->user)->get('/struktur-organisasi?divisi=binganis');

        $response->assertStatus(200);
        $response->assertSee('Dit. Pembinaan Tenaga Teknis (Binganis)');
    }
}

