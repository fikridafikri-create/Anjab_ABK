<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\JabatanController;
use App\Http\Controllers\PegawaiController;
use App\Http\Controllers\UraianTugasController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - SI ANJAB & ABK Ditjen Badilag MA-RI
|--------------------------------------------------------------------------
| Sesuai ketentuan:
| 1. Sistem hanya memiliki 1 role (pengguna umum). Tidak ada pembatasan menu.
| 2. Semua pengguna login memiliki akses penuh ke seluruh fitur.
| 3. Alur utama: Halaman Login -> Dashboard.
| 4. Jika belum login lalu buka halaman lain, arahkan otomatis ke Login.
|    Setelah login berhasil, arahkan ke Dashboard.
*/

// Rute Entry Point: Klik domain selalu masuk ke Halaman Login terlebih dahulu
Route::get('/', function () {
    return redirect()->route('login');
});

// Rute Login & Logout (Dapat diakses langsung saat membuka domain)
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login']);

// Rute Pengunjung (Guest)
Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);

    Route::get('/forgot-password', [AuthController::class, 'showForgotPasswordForm'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->name('password.email');
});

// Rute Pengguna Terautentikasi (Auth)
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    
    // Fitur Anjab & ABK (Akses penuh untuk seluruh pengguna)
    Route::get('/struktur-organisasi', [DashboardController::class, 'strukturOrganisasi'])->name('struktur-organisasi');
    Route::get('/satker', [DashboardController::class, 'strukturOrganisasi'])->name('satker.index');
    
    // Modul Data Pegawai (Menu Utama - Berdasarkan Bezetting Riil Ditjen Badilag)
    Route::get('/data-pegawai', [PegawaiController::class, 'index'])->name('pegawai.index');
    Route::get('/data-pegawai/export', [PegawaiController::class, 'export'])->name('pegawai.export');
    Route::post('/data-pegawai', [PegawaiController::class, 'store'])->name('pegawai.store');
    Route::put('/data-pegawai/{pegawai}', [PegawaiController::class, 'update'])->name('pegawai.update');
    Route::delete('/data-pegawai/{pegawai}', [PegawaiController::class, 'destroy'])->name('pegawai.destroy');

    // Modul Data Jabatan (CRUD)
    Route::get('/data-jabatan', [JabatanController::class, 'index'])->name('jabatan.index');
    Route::post('/data-jabatan', [JabatanController::class, 'store'])->name('jabatan.store');
    Route::put('/data-jabatan/{jabatan}', [JabatanController::class, 'update'])->name('jabatan.update');
    Route::delete('/data-jabatan/{jabatan}', [JabatanController::class, 'destroy'])->name('jabatan.destroy');

    // Modul Analisis Jabatan (Anjab) & Uraian Tugas
    Route::get('/uraian-tugas', function () {
        return redirect()->route('anjab.index');
    })->name('uraian-tugas.index');
    Route::get('/uraian-tugas/{jabatan}/pratinjau', [UraianTugasController::class, 'pratinjau'])->name('uraian-tugas.pratinjau');
    Route::get('/uraian-tugas/{jabatan}/hierarki', [UraianTugasController::class, 'hierarki'])->name('uraian-tugas.hierarki');
    Route::get('/uraian-tugas/{jabatan}/edit', [UraianTugasController::class, 'edit'])->name('uraian-tugas.edit');
    Route::put('/uraian-tugas/{jabatan}', [UraianTugasController::class, 'update'])->name('uraian-tugas.update');
    Route::post('/uraian-tugas/{jabatan}', [UraianTugasController::class, 'update']);
    Route::delete('/uraian-tugas/{jabatan}', [UraianTugasController::class, 'destroy'])->name('uraian-tugas.destroy');

    Route::get('/anjab', [DashboardController::class, 'anjab'])->name('anjab.index');
    Route::get('/abk', [DashboardController::class, 'abk'])->name('abk.index');
    Route::post('/abk/{jabatan}/bezetting', [DashboardController::class, 'updateBezetting'])->name('abk.bezetting.update');
    Route::post('/abk/{jabatan}/beban-kerja', [DashboardController::class, 'updateBebanKerja'])->name('abk.beban-kerja.update');
    Route::get('/abk/{jabatan}/form-c', [DashboardController::class, 'formC'])->name('abk.form-c');
    Route::get('/satker', [DashboardController::class, 'satker'])->name('satker.index');
    Route::get('/rekapitulasi', [DashboardController::class, 'rekapitulasi'])->name('rekapitulasi.index');
    Route::get('/profil', [DashboardController::class, 'profil'])->name('profil');

    // Logout
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});
