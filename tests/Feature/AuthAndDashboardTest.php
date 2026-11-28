<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Buat user pengujian
        User::create([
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
     * Uji: Pengguna belum login dialihkan otomatis ke /login.
     */
    public function test_guest_is_redirected_to_login_when_accessing_dashboard_or_home(): void
    {
        $responseHome = $this->get('/');
        $responseHome->assertRedirect('/login');

        $responseDashboard = $this->get('/dashboard');
        $responseDashboard->assertRedirect('/login');

        $responseAnjab = $this->get('/anjab');
        $responseAnjab->assertRedirect('/login');
    }

    /**
     * Uji: Halaman login memuat elemen branding, Dharmayukti, logo MA, dan form lengkap.
     */
    public function test_login_page_renders_with_proper_branding_and_form(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee('SI ANJAB &amp; ABK', false);
        $response->assertSee('Ditjen Badilag', false);
        $response->assertSee('logo_ma.png');
        $response->assertSee('NIP / Email');
        $response->assertSee('Kata Sandi');
        $response->assertSee('Ingat saya');
        $response->assertSee('Masuk');
        $response->assertSee('Lupa kata sandi?');
        $response->assertSee('Daftar akun baru');
        $response->assertSee('Direktorat Jenderal Badan Peradilan Agama, Mahkamah Agung RI');
    }

    /**
     * Uji: Login berhasil menggunakan NIP.
     */
    public function test_user_can_login_with_nip(): void
    {
        $response = $this->post('/login', [
            'login' => '198501012010121001',
            'password' => 'password123',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    /**
     * Uji: Login berhasil menggunakan Email.
     */
    public function test_user_can_login_with_email(): void
    {
        $response = $this->post('/login', [
            'login' => 'fauzi@badilag.net',
            'password' => 'password123',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    /**
     * Uji: Login gagal memunculkan pesan kesalahan berbahasa Indonesia.
     */
    public function test_login_fails_with_invalid_credentials(): void
    {
        $response = $this->post('/login', [
            'login' => '198501012010121001',
            'password' => 'passwordsalah',
        ]);

        $response->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    /**
     * Uji: Pengguna yang sudah login dialihkan dari /login ke /dashboard.
     */
    public function test_authenticated_user_visiting_login_is_redirected_to_dashboard(): void
    {
        $user = User::first();

        $response = $this->actingAs($user)->get('/login');
        $response->assertRedirect('/dashboard');
    }

    /**
     * Uji: Halaman Dashboard memuat metrik, profil satker, dan logo MA pada sidebar.
     */
    public function test_dashboard_renders_for_authenticated_user(): void
    {
        $user = User::first();

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee($user->name);
        $response->assertSee($user->satuan_kerja);
        $response->assertSee('logo_ma.png');
        $response->assertSee('SI ANJAB &amp; ABK', false);
        $response->assertSee('Total Satuan Kerja');
        $response->assertSee('Tingkat Banding');
        $response->assertSee('Progres Dokumen Anjab');
    }

    /**
     * Uji: Pendaftaran akun baru (Register).
     */
    public function test_user_can_register_new_account(): void
    {
        $response = $this->post('/register', [
            'name' => 'Bambang Sudarsono, S.H.',
            'nip' => '199205102018021005',
            'satuan_kerja' => 'Pengadilan Agama Surabaya Kelas 1A',
            'jabatan' => 'Panitera Muda Hukum',
            'email' => 'bambang@pa-surabaya.go.id',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'nip' => '199205102018021005',
            'email' => 'bambang@pa-surabaya.go.id',
        ]);
    }

    /**
     * Uji: Logout mengeluarkan pengguna dan mengarahkan ke /login.
     */
    public function test_user_can_logout(): void
    {
        $user = User::first();

        $response = $this->actingAs($user)->post('/logout');

        $response->assertRedirect('/login');
        $this->assertGuest();
    }

    /**
     * Uji: Halaman modul ABK formulir dan perhitungannya dikosongkan sementara.
     */
    public function test_abk_module_page_renders_with_form_emptied(): void
    {
        $user = User::first();

        $response = $this->actingAs($user)->get('/abk');

        $response->assertStatus(200);
        $response->assertSee('Formulir Beban Kerja Dikosongkan');
        $response->assertDontSee('Total Beban Kerja Tahunan');
        $response->assertDontSee('102.500 Jam');
        $response->assertDontSee('Kebutuhan Formasi Ideal');
    }

    /**
     * Uji: Halaman rekapitulasi perhitungannya dikosongkan sementara.
     */
    public function test_rekapitulasi_page_renders_with_calculations_emptied(): void
    {
        $user = User::first();

        $response = $this->actingAs($user)->get('/rekapitulasi');

        $response->assertStatus(200);
        $response->assertSee('Laporan Rekapitulasi Dikosongkan');
        $response->assertDontSee('Defisit Kebutuhan');
        $response->assertDontSee('-2.440');
    }
}
