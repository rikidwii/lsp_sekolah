<?php

namespace App\Http\Controllers\Asesi;

use App\Http\Controllers\Controller;
use App\Models\Pendaftaran;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JadwalController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        // Pendaftaran milik asesi (kecuali dibatalkan) beserta jadwal yang ditetapkan admin.
        $daftar = Pendaftaran::with([
                'skema',
                'pesertaJadwal.jadwal.asesor',
                'pesertaJadwal.penilaian',
            ])
            ->where('asesi_id', $user->id)
            ->where('status', '!=', 'dibatalkan')
            ->get();

        $jadwal = $daftar
            // hanya yang punya jadwal, belum ada keputusan asesor (kompeten / belum kompeten), dan hari ini atau setelahnya
            ->filter(function ($p) {
                $jd    = $p->pesertaJadwal?->jadwal;
                $nilai = $p->pesertaJadwal?->penilaian;

                return $jd
                    && ! in_array($nilai?->status_kelulusan, ['kompeten', 'belum_kompeten'], true)
                    && $jd->tanggal->gte(today());
            })
            ->sortBy(fn ($p) => $p->pesertaJadwal->jadwal->tanggal->format('Y-m-d') . ' ' . $p->pesertaJadwal->jadwal->jam_mulai)
            ->values()
            ->map(function ($p) use ($user) {
                $jd      = $p->pesertaJadwal->jadwal;
                $hariIni = $jd->tanggal->isToday();

                return (object) [
                    'tanggal'       => $jd->tanggal,                                   // Carbon
                    'waktu_mulai'   => substr((string) $jd->jam_mulai, 0, 5),         // "08:00" (hanya jam mulai)
                    'jenis'         => ['klaster' => 'Klaster', 'okupasi' => 'Okupasi', 'kkni' => 'KKNI'][strtolower((string) ($p->skema->jenis_skema ?? 'klaster'))] ?? 'Klaster',                   // Klaster | Okupasi | KKNI
                    'judul'         => $p->skema->nama_skema,
                    'bidang'        => $p->skema->kategori,
                    'asesor'        => $jd->asesor?->name ?? 'Akan ditetapkan',
                    // Tabel jadwal_asesmen belum punya kolom catatan, jadi dipakai pengingat standar.
                    'catatan'       => $hariIni
                        ? 'Wajib hadir 30 menit sebelum sesi dimulai'
                        : 'Bawa kartu registrasi dan kartu pelajar.',
                    'catatan_tone'  => $hariIni ? 'warning' : 'info',
                    'no_registrasi' => $p->kode_pendaftaran,                           // untuk Kartu Registrasi PNG
                    'nama_asesi'    => $user->name,
                ];
            });

        return view('asesi.jadwal.index', [
            'title'  => 'Jadwal Asesmen',
            'jadwal' => $jadwal,
        ]);
    }
}