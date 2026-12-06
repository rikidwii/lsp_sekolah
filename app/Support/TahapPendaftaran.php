<?php

namespace App\Support;

use App\Models\Pendaftaran;
use Illuminate\Support\Facades\Schema;

/**
 * Satu-satunya tempat aturan "pendaftaran ini sedang di tahap berapa".
 * Dipakai bersama oleh Dashboard dan halaman Daftar Skema supaya hasilnya selalu sama.
 *
 * Relasi yang sebaiknya sudah di-load (hindari N+1):
 *   pesertaJadwal.jadwal, pesertaJadwal.penilaian.sertifikat
 */
class TahapPendaftaran
{
    public const STEPS = ['Pendaftaran', 'Jadwal Asesmen', 'Uji Penilaian', 'Sertifikat'];

    public const PESAN = [
        'belum'             => 'Kamu belum mendaftar skema sertifikasi. Pilih skema untuk memulai.',
        'terdaftar'         => 'Pendaftaran berhasil! Kamu sudah terdaftar sebagai peserta skema. Menunggu penetapan jadwal asesmen.',
        'terjadwal'         => 'Pendaftaran berhasil! Asesmenmu dijadwalkan pada :tanggal pukul :jam WIB. Persiapkan dirimu dan hadir tepat waktu.',
        'jadwal_hari_ini'   => 'Jadwal asesmen hari ini, silakan menuju ke ruangan yang dijadwalkan.',
        'dinilai'           => 'Uji kompetensimu sedang dinilai oleh asesor.',
        'bk'                => 'Hasil asesmen: belum kompeten. Lihat detailnya di menu Hasil & Kelulusan.',
        'sertifikat'        => 'Kamu dinyatakan kompeten. Sertifikatmu sedang diproses oleh LSP.',
        'sertifikat_terbit' => 'Selamat, sertifikatmu sudah terbit! Lihat di menu Sertifikat Saya.',
        'selesai'           => 'Selamat, seluruh tahapan sertifikasi telah selesai.',
    ];

    public const STATUS_PROSES = [
        'belum'             => 'Belum Mendaftar',
        'terdaftar'         => 'Menunggu Jadwal',
        'terjadwal'         => 'Terjadwal',
        'jadwal_hari_ini'   => 'Asesmen Berlangsung',
        'dinilai'           => 'Sedang Dinilai',
        'bk'                => 'Belum Kompeten',
        'sertifikat'        => 'Sertifikat Diproses',
        'sertifikat_terbit' => 'Sertifikat Terbit',
        'selesai'           => 'Selesai',
    ];

    /**
     * @return array{0:int,1:string,2:bool}  [tahap 0-5, kunci pesan, tuntas?]
     *   0 belum daftar | 1 Pendaftaran | 2 Jadwal Asesmen (hanya hari pelaksanaan)
     *   3 Uji Penilaian | 4 Sertifikat | 5 selesai (sertifikat sudah dilihat asesi)
     * "tuntas" = progres ini boleh digantikan skema berikutnya di dashboard.
     */
    public static function evaluasi(?Pendaftaran $p): array
    {
        if (! $p) {
            return [0, 'belum', false];
        }

        $jadwal = $p->pesertaJadwal?->jadwal;
        $nilai  = $p->pesertaJadwal?->penilaian;

        if ($nilai && $nilai->status_kelulusan === 'kompeten') {
            $s = self::sertifikatTerbit($p);
            if (! $s) {
                return [4, 'sertifikat', false];
            }

            return self::sudahDilihat($s) ? [5, 'selesai', true] : [4, 'sertifikat_terbit', false];
        }
        if ($nilai && $nilai->status_kelulusan === 'belum_kompeten') {
            return [3, 'bk', true];
        }

        if (! $jadwal) {
            return [1, 'terdaftar', false];
        }
        if ($jadwal->tanggal->isToday()) {
            return [2, 'jadwal_hari_ini', false];
        }
        if ($jadwal->tanggal->isFuture()) {
            return [1, 'terjadwal', false];
        }

        return [3, 'dinilai', false];
    }

    public static function pesan(string $kunci, ?Pendaftaran $p = null): string
    {
        $teks = self::PESAN[$kunci] ?? '';
        if ($kunci === 'terjadwal' && $p?->pesertaJadwal?->jadwal) {
            $jd = $p->pesertaJadwal->jadwal;
            $teks = strtr($teks, [
                ':tanggal' => $jd->tanggal->locale('id')->translatedFormat('d F Y'),
                ':jam'     => substr((string) $jd->jam_mulai, 0, 5),
            ]);
        }

        return $teks;
    }

    /** Sertifikat yang SUDAH diterbitkan admin untuk pendaftaran ini (bukan yang dicabut), atau null. */
    public static function sertifikatTerbit(Pendaftaran $p)
    {
        $s = $p->pesertaJadwal?->penilaian?->sertifikat;

        return ($s && $s->status !== 'dicabut') ? $s : null;
    }

    /** "Dilihat" dibaca dari kolom sertifikat.dilihat_asesi_at. Bila kolomnya tidak ada, dianggap sudah dilihat. */
    public static function sudahDilihat($sertifikat): bool
    {
        static $punyaKolom = null;
        $punyaKolom ??= Schema::hasColumn('sertifikat', 'dilihat_asesi_at');

        return $punyaKolom ? $sertifikat->dilihat_asesi_at !== null : true;
    }
}