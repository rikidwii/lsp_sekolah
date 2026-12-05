<?php

use App\Http\Controllers\Admin\VerifikasiPendaftaranController;
use App\Http\Controllers\Asesi\SkemaController;
use App\Http\Controllers\Asesor\AsesiController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PlaceholderController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\SkemaSertifikasiController;
use App\Http\Controllers\Admin\PenggunaController;
use App\Http\Controllers\Admin\PengaturanController;
use App\Http\Controllers\Admin\ProfilController;
use App\Http\Controllers\Admin\JadwalAsesmenController;
use App\Http\Controllers\Admin\DashboardAdminController;
use App\Http\Controllers\Admin\LaporanController;
use App\Http\Controllers\Admin\SertifikatController;

Route::name('guest.')->group(function () {
    Route::get('/', fn () => view('guest.index'))->name('index');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');

    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register/asesi', [RegisterController::class, 'storeAsesi'])->name('register.asesi');
    Route::post('/register/asesor', [RegisterController::class, 'storeAsesor'])->name('register.asesor');
});

Route::get('/register/berhasil', [RegisterController::class, 'success'])->name('register.success');
Route::get('/register/menunggu-verifikasi', [RegisterController::class, 'pending'])->name('register.pending');

Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'redirectHome'])->name('dashboard');
    Route::get('/coming-soon', [PlaceholderController::class, 'show'])->name('placeholder');

           Route::middleware(['role:admin', 'audit'])->prefix('admin')->name('admin.')->group(function () {
                Route::get('/dashboard', DashboardAdminController::class)->name('dashboard');

        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/ekspor', [LaporanController::class, 'ekspor'])->name('laporan.ekspor');

        Route::get('/verifikasi-pendaftaran', [VerifikasiPendaftaranController::class, 'index'])->name('verifikasi.index');
        Route::post('/verifikasi-pendaftaran/massal', [VerifikasiPendaftaranController::class, 'bulk'])->name('verifikasi.bulk');
        Route::get('/verifikasi-pendaftaran/{asesorProfile}', [VerifikasiPendaftaranController::class, 'show'])->name('verifikasi.show');
        Route::patch('/verifikasi-pendaftaran/{asesorProfile}/approve', [VerifikasiPendaftaranController::class, 'approve'])->name('verifikasi.approve');
        Route::patch('/verifikasi-pendaftaran/{asesorProfile}/reject', [VerifikasiPendaftaranController::class, 'reject'])->name('verifikasi.reject');
        Route::patch('/verifikasi-pendaftaran/{asesorProfile}/revisi', [VerifikasiPendaftaranController::class, 'revisi'])->name('verifikasi.revisi');

        Route::get('/pengguna', [PenggunaController::class, 'index'])->name('pengguna.index');
        Route::patch('/pengguna/{user}/status', [PenggunaController::class, 'toggleStatus'])->name('pengguna.status');
        Route::patch('/pengguna/{user}/reset-sandi', [PenggunaController::class, 'resetSandi'])->name('pengguna.reset');
        Route::delete('/pengguna/{user}', [PenggunaController::class, 'destroy'])->name('pengguna.destroy');

        Route::get('/profil', [ProfilController::class, 'show'])->name('profil');
        Route::patch('/profil', [ProfilController::class, 'update'])->name('profil.update');
        Route::patch('/profil/sandi', [ProfilController::class, 'sandi'])->name('profil.sandi');
        Route::post('/profil/foto', [ProfilController::class, 'foto'])->name('profil.foto');
        Route::delete('/profil/foto', [ProfilController::class, 'hapusFoto'])->name('profil.foto.hapus');

        Route::get('/pengaturan', [PengaturanController::class, 'edit'])->name('pengaturan');
        Route::put('/pengaturan', [PengaturanController::class, 'update'])->name('pengaturan.update');
        Route::patch('/jadwal/{jadwal}/batal', [JadwalAsesmenController::class, 'batal'])->name('jadwal.batal');
        Route::resource('jadwal', JadwalAsesmenController::class)
            ->only(['index', 'create', 'store', 'edit', 'update'])
            ->parameters(['jadwal' => 'jadwal']);
            
        Route::get('/sertifikat/ekspor', [SertifikatController::class, 'ekspor'])->name('sertifikat.ekspor');
        Route::resource('sertifikat', SertifikatController::class)
            ->only(['index', 'create', 'store', 'edit', 'update', 'destroy'])
            ->parameters(['sertifikat' => 'sertifikat']);

        Route::resource('skema', SkemaSertifikasiController::class)
            ->only(['index', 'create', 'store', 'show', 'edit', 'update', 'destroy'])
            ->parameters(['skema' => 'skema']);
    });

    Route::middleware('role:asesor')->prefix('asesor')->name('asesor.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'asesor'])->name('dashboard');
        Route::get('/daftar-asesi', [AsesiController::class, 'index'])->name('asesi.index');
    });

    Route::middleware('role:asesi')->prefix('asesi')->name('asesi.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'asesi'])->name('dashboard');
        Route::get('/skema', [SkemaController::class, 'index'])->name('skema.index');
    });
});