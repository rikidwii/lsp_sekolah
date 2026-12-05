<?php

namespace App\Http\Middleware;

use App\Models\LogAktivitas;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CatatAktivitasAdmin
{
    /** Nama route => kalimat aksi yang tampil di riwayat. */
    private const AKSI = [
        'admin.skema.store' => 'Menambahkan skema sertifikasi',
        'admin.skema.update' => 'Memperbarui skema sertifikasi',
        'admin.skema.destroy' => 'Menghapus skema sertifikasi',
        'admin.verifikasi.approve' => 'Menyetujui pendaftaran asesor',
        'admin.verifikasi.reject' => 'Menolak pendaftaran asesor',
        'admin.verifikasi.revisi' => 'Meminta revisi pendaftaran asesor',
        'admin.verifikasi.bulk' => 'Memproses verifikasi asesor secara massal',
        'admin.pengguna.status' => 'Mengubah status akun pengguna',
        'admin.pengguna.reset' => 'Mereset sandi pengguna',
        'admin.pengguna.destroy' => 'Menghapus akun pengguna',
        'admin.profil.update' => 'Memperbarui biodata profil administrator',
        'admin.profil.sandi' => 'Mengganti kata sandi akun',
        'admin.profil.foto' => 'Mengganti foto profil',
        'admin.profil.foto.hapus' => 'Menghapus foto profil',
        'admin.pengaturan.update' => 'Memperbarui pengaturan sistem',
        'admin.jadwal.store' => 'Membuat jadwal asesmen',
        'admin.jadwal.update' => 'Memperbarui jadwal asesmen',
        'admin.jadwal.batal' => 'Membatalkan jadwal asesmen',
        'admin.sertifikat.store' => 'Menambahkan sertifikat asesi',
        'admin.sertifikat.update' => 'Memperbarui sertifikat asesi',
        'admin.sertifikat.destroy' => 'Menghapus draf sertifikat',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->isMethodSafe() || ! $request->user()) {
            return $response;
        }

        $aksi = self::AKSI[$request->route()?->getName()] ?? null;
        $berhasil = in_array('success', $request->session()->get('_flash.new', []), true);

        if ($aksi && $berhasil) {
            LogAktivitas::create([
                'user_id' => $request->user()->id,
                'aksi' => $aksi,
                'deskripsi' => $this->detail($request),
                'created_at' => now(),
            ]);
        }

        return $response;
    }

    private function detail(Request $request): ?string
    {
        $model = collect($request->route()->parameters())->first(fn ($p) => $p instanceof Model);

        if ($model) {
            return $model->log_label ?? $model->nama_skema ?? $model->user?->name ?? $model->name ?? null;
        }

        if (is_array($request->input('ids'))) {
            return count($request->input('ids')).' pendaftaran dipilih ('.$request->input('aksi').')';
        }

        return null;
    }
}