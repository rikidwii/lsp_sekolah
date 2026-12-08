<?php

use Illuminate\Support\Facades\Route;

// Controllers umum
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PlaceholderController;

// Authentication
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;

// Admin Controllers
use App\Http\Controllers\Admin\VerifikasiPendaftaranController;
use App\Http\Controllers\Admin\SkemaSertifikasiController;
use App\Http\Controllers\Admin\PenggunaController;
use App\Http\Controllers\Admin\PengaturanController;
use App\Http\Controllers\Admin\ProfilController;
use App\Http\Controllers\Admin\JadwalAsesmenController;
use App\Http\Controllers\Admin\DashboardAdminController;
use App\Http\Controllers\Admin\LaporanController;
use App\Http\Controllers\Admin\SertifikatController as AdminSertifikatController;

// Asesi Controllers
use App\Http\Controllers\Asesi\SkemaController;
use App\Http\Controllers\Asesi\AsesiDashboardController;
use App\Http\Controllers\Asesi\JadwalController;
use App\Http\Controllers\Asesi\HasilController;
use App\Http\Controllers\Asesi\SertifikatController as AsesiSertifikatController;
use App\Http\Controllers\Asesi\ProfilController as AsesiProfilController;

// Asesor Controllers
use App\Http\Controllers\Asesor\AsesiController;
use App\Http\Controllers\Asesor\AsesorDashboardController;
use App\Http\Controllers\Asesor\JadwalAsesmenController as AsesorJadwalAsesmenController;
use App\Http\Controllers\Asesor\PenilaianController;
use App\Http\Controllers\Asesor\RiwayatPenilaianController;
use App\Http\Controllers\Asesor\ProfilAsesorController;


// ========================================
// GUEST
// ========================================

Route::name('guest.')->group(function () {
    Route::get('/', fn () => view('guest.index'))
        ->name('index');
});


// ========================================
// AUTHENTICATION
// ========================================

Route::middleware('guest')->group(function () {

    Route::get('/login', [LoginController::class, 'create'])
        ->name('login');

    Route::post('/login', [LoginController::class, 'store'])
        ->name('login.store');

    Route::get('/register', [RegisterController::class, 'create'])
        ->name('register');

    Route::post('/register/asesi', [RegisterController::class, 'storeAsesi'])
        ->name('register.asesi');

    Route::post('/register/asesor', [RegisterController::class, 'storeAsesor'])
        ->name('register.asesor');
});

Route::get('/register/berhasil', [RegisterController::class, 'success'])
    ->name('register.success');

Route::get('/register/menunggu-verifikasi', [RegisterController::class, 'pending'])
    ->name('register.pending');

Route::post('/logout', [LoginController::class, 'destroy'])
    ->name('logout');


// ========================================
// AUTHENTICATED USERS
// ========================================

Route::middleware('auth')->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'redirectHome'])
        ->name('dashboard');

    Route::get('/coming-soon', [PlaceholderController::class, 'show'])
        ->name('placeholder');


    // ========================================
    // ADMIN
    // ========================================

    Route::middleware(['role:admin', 'audit'])
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {

            Route::get('/dashboard', DashboardAdminController::class)
                ->name('dashboard');

            // Laporan
            Route::get('/laporan', [LaporanController::class, 'index'])
                ->name('laporan.index');

            Route::get('/laporan/ekspor', [LaporanController::class, 'ekspor'])
                ->name('laporan.ekspor');

            Route::get('/laporan/pdf', [LaporanController::class, 'pdf'])
                ->name('laporan.pdf');

            // Verifikasi pendaftaran
            Route::get('/verifikasi-pendaftaran', [VerifikasiPendaftaranController::class, 'index'])
                ->name('verifikasi.index');

            Route::post('/verifikasi-pendaftaran/massal', [VerifikasiPendaftaranController::class, 'bulk'])
                ->name('verifikasi.bulk');

            Route::get('/verifikasi-pendaftaran/{asesorProfile}', [VerifikasiPendaftaranController::class, 'show'])
                ->name('verifikasi.show');

            Route::patch('/verifikasi-pendaftaran/{asesorProfile}/approve', [VerifikasiPendaftaranController::class, 'approve'])
                ->name('verifikasi.approve');

            Route::patch('/verifikasi-pendaftaran/{asesorProfile}/reject', [VerifikasiPendaftaranController::class, 'reject'])
                ->name('verifikasi.reject');

            Route::patch('/verifikasi-pendaftaran/{asesorProfile}/revisi', [VerifikasiPendaftaranController::class, 'revisi'])
                ->name('verifikasi.revisi');


            // Pengguna
            Route::get('/pengguna', [PenggunaController::class, 'index'])
                ->name('pengguna.index');
            Route::get('pengguna/export', [PenggunaController::class, 'export'])->name('pengguna.export');

            Route::patch('/pengguna/{user}/status', [PenggunaController::class, 'toggleStatus'])
                ->name('pengguna.status');

            Route::patch('/pengguna/{user}/reset-sandi', [PenggunaController::class, 'resetSandi'])
                ->name('pengguna.reset');

            Route::delete('/pengguna/{user}', [PenggunaController::class, 'destroy'])
                ->name('pengguna.destroy');


            // Profil Admin
            Route::get('/profil', [ProfilController::class, 'show'])
                ->name('profil');

            Route::patch('/profil', [ProfilController::class, 'update'])
                ->name('profil.update');

            Route::patch('/profil/sandi', [ProfilController::class, 'sandi'])
                ->name('profil.sandi');

            Route::post('/profil/foto', [ProfilController::class, 'foto'])
                ->name('profil.foto');

            Route::delete('/profil/foto', [ProfilController::class, 'hapusFoto'])
                ->name('profil.foto.hapus');


            // Pengaturan
            Route::get('/pengaturan', [PengaturanController::class, 'edit'])
                ->name('pengaturan');

            Route::put('/pengaturan', [PengaturanController::class, 'update'])
                ->name('pengaturan.update');


            /// Jadwal Asesmen Admin
            Route::patch('/jadwal/{jadwal}/batal', [JadwalAsesmenController::class, 'batal'])
                ->name('jadwal.batal');

            Route::get('/jadwal/ekspor', [JadwalAsesmenController::class, 'ekspor'])
                ->name('jadwal.ekspor');

            Route::resource('jadwal', JadwalAsesmenController::class)
                ->only(['index', 'edit', 'update'])
                ->parameters(['jadwal' => 'jadwal']);


            // Sertifikat Admin
            Route::get('/sertifikat/ekspor', [AdminSertifikatController::class, 'ekspor'])
                ->name('sertifikat.ekspor');

            Route::resource('sertifikat', AdminSertifikatController::class)
                ->only(['index', 'create', 'store', 'edit', 'update', 'destroy'])
                ->parameters(['sertifikat' => 'sertifikat']);


            // Skema Sertifikasi
            Route::resource('skema', SkemaSertifikasiController::class)
                ->only(['index', 'create', 'store', 'show', 'edit', 'update', 'destroy'])
                ->parameters(['skema' => 'skema']);
        });


    // ========================================
    // ASESOR
    // ========================================

    Route::middleware('role:asesor')
        ->prefix('asesor')
        ->name('asesor.')
        ->group(function () {

            // Dashboard Asesor
            Route::get('/dashboard', [AsesorDashboardController::class, 'index'])
                ->name('dashboard.index');

            // Dashboard alternatif dari integrasi
            Route::get('/dashboard/integrasi', [DashboardController::class, 'asesor'])
                ->name('dashboard.integrasi');


            // Daftar Asesi
            Route::get('/daftar-asesi', [AsesiController::class, 'index'])
                ->name('asesi.index');


            // Jadwal Asesmen
            Route::get('/jadwal', [AsesorJadwalAsesmenController::class, 'index'])
                ->name('jadwal.index');

            Route::get('/jadwal/export', [AsesorJadwalAsesmenController::class, 'export'])
                ->name('jadwal.export');


            // Penilaian Asesi
            Route::get('/daftar-asesi/{pendaftaran}/nilai', [PenilaianController::class, 'show'])
                ->name('penilaian.show');

            Route::post('/daftar-asesi/{pendaftaran}/nilai', [PenilaianController::class, 'store'])
                ->name('penilaian.store');

            Route::delete('/daftar-asesi/penilaian/bukti/{detailId}', [PenilaianController::class, 'destroyBukti'])
                ->name('penilaian.bukti.destroy');


            // Riwayat Penilaian
            Route::get('/riwayat-penilaian', [RiwayatPenilaianController::class, 'index'])
                ->name('riwayat.index');

            Route::get('/riwayat-penilaian/export', [RiwayatPenilaianController::class, 'export'])
                ->name('riwayat.export');

            Route::get('/riwayat-penilaian/{penilaian}/unduh', [RiwayatPenilaianController::class, 'unduh'])
                ->name('riwayat.unduh');


            // Profil Asesor
            Route::get('/profil', [ProfilAsesorController::class, 'index'])
                ->name('profil.index');

            Route::put('/profil', [ProfilAsesorController::class, 'update'])
                ->name('profil.update');

            Route::put('/profil/password', [ProfilAsesorController::class, 'updatePassword'])
                ->name('profil.password');

            Route::delete('/profil/foto', [ProfilAsesorController::class, 'destroyFoto'])
                ->name('profil.foto.destroy');

            Route::post('/profil/sinkron-bnsp', [ProfilAsesorController::class, 'syncBnsp'])
                ->name('profil.sync');

            Route::post('/profil/kompetensi', [ProfilAsesorController::class, 'storeKompetensi'])
                ->name('profil.kompetensi.store');

            Route::delete('/profil/kompetensi/{kompetensi}', [ProfilAsesorController::class, 'destroyKompetensi'])
                ->name('profil.kompetensi.destroy');
        });


    // ========================================
    // ASESI
    // ========================================

    Route::middleware('role:asesi')
        ->prefix('asesi')
        ->name('asesi.')
        ->group(function () {

            // Dashboard
            Route::get('/dashboard', [AsesiDashboardController::class, 'index'])
                ->name('dashboard');

            Route::post('/notifikasi/baca', [AsesiDashboardController::class, 'bacaSemua'])
                ->name('notifikasi.baca');


            // Skema Sertifikasi
            Route::get('/skema', [SkemaController::class, 'index'])
                ->name('skema.index');

            Route::get('/skema/daftar', [SkemaController::class, 'daftar'])
                ->name('skema.daftar');

            Route::post('/skema/daftar', [SkemaController::class, 'store'])
                ->name('skema.daftar.store');

            Route::get('/skema/detail/{skema}', [SkemaController::class, 'detail'])
                ->name('skema.detail');

            Route::get('/skema/{kode}/transkrip', [SkemaController::class, 'transkrip'])
                ->name('skema.transkrip');

            Route::get('/skema/{kode}/sertifikat', [SkemaController::class, 'sertifikat'])
                ->name('skema.sertifikat');


            // Jadwal
            Route::get('/jadwal', [JadwalController::class, 'index'])
                ->name('jadwal.index');


            // Hasil Asesmen
            Route::get('/hasil', [HasilController::class, 'index'])
                ->name('hasil.index');

            Route::get('/hasil/{id}', [HasilController::class, 'show'])
                ->name('hasil.show');

            Route::get('/hasil/{id}/transkrip', [HasilController::class, 'transkrip'])
                ->name('hasil.transkrip');


            // Sertifikat Asesi
            Route::get('/sertifikat', [AsesiSertifikatController::class, 'index'])
                ->name('sertifikat.index');

            Route::get('/sertifikat/{sertifikat}/lihat', [AsesiSertifikatController::class, 'lihat'])
                ->name('sertifikat.lihat');

            Route::get('/sertifikat/{sertifikat}/unduh', [AsesiSertifikatController::class, 'unduh'])
                ->name('sertifikat.unduh');


            // Profil Asesi
            Route::get('/profil', [AsesiProfilController::class, 'index'])
                ->name('profil.index');

            Route::put('/profil', [AsesiProfilController::class, 'update'])
                ->name('profil.update');

            Route::put('/profil/password', [AsesiProfilController::class, 'updatePassword'])
                ->name('profil.password');

            Route::delete('/profil/foto', [AsesiProfilController::class, 'destroyFoto'])
                ->name('profil.foto.destroy');

            Route::post('/profil/sinkron-dapodik', [AsesiProfilController::class, 'syncDapodik'])
                ->name('profil.sync');
        });
});
