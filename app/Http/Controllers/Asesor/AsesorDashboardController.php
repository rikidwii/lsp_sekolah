<?php

namespace App\Http\Controllers\Asesor;

use App\Http\Controllers\Controller;
use App\Models\JadwalAsesmen;
use App\Models\Penilaian;
use App\Models\PesertaJadwal;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AsesorDashboardController extends Controller
{
    public function index(Request $request)
    {
        Carbon::setLocale('id');
        $tz = 'Asia/Jakarta';
        $now = Carbon::now($tz);
        $todayStr = $now->toDateString();

        $user = $request->user();
        $profile = $user?->asesorProfile;

        $namaAsesor = $user?->name ?? 'Asesor LSP';
        $noReg = $profile?->no_registrasi_bnsp ?: 'Belum Terdaftar';
        $bidang = $profile?->instansi_asal ?: 'Lembaga Sertifikasi Profesi Sekolah';

        $asesiAktif = User::where('role', 'asesi')->count();

        $jadwalAsesorQuery = JadwalAsesmen::with(['skema', 'pesertaJadwal.penilaian', 'pesertaJadwal.pendaftaran'])
            ->where(function ($q) use ($user) {
                if ($user) {
                    $q->where('asesor_id', $user->id)->orWhereNull('asesor_id');
                }
            });

        $jadwalHariIniRows = (clone $jadwalAsesorQuery)
            ->whereDate('tanggal', $todayStr)
            ->orderBy('jam_mulai')
            ->get();

        $jadwalHariIniCount = $jadwalHariIniRows->count();
        $sesiPagi = $jadwalHariIniRows->filter(fn ($j) => substr((string) $j->jam_mulai, 0, 5) < '12:00')->count();
        $sesiSiang = max(0, $jadwalHariIniCount - $sesiPagi);

        $pesertaJadwalIds = PesertaJadwal::whereHas('jadwal', function ($q) use ($user) {
            if ($user) {
                $q->where('asesor_id', $user->id)->orWhereNull('asesor_id');
            }
        })->pluck('id');

        $penilaianRows = Penilaian::whereIn('peserta_jadwal_id', $pesertaJadwalIds)->get();
        $penilaianSelesai = $penilaianRows->whereIn('status_kelulusan', ['kompeten', 'belum_kompeten'])->count();
        $totalPesertaTerjadwal = $pesertaJadwalIds->count();
        $belumDinilai = max(0, $totalPesertaTerjadwal - $penilaianSelesai);

        $ringkasan = [
            'asesi_aktif' => $asesiAktif,
            'kenaikan_asesi' => 'Data aktif sistem LSP',
            'jadwal_hari_ini' => $jadwalHariIniCount,
            'rincian_jadwal' => "{$sesiPagi} Sesi Pagi • {$sesiSiang} Sesi Siang",
            'penilaian_selesai' => $penilaianSelesai,
            'catatan_selesai' => 'Tersinkronisasi database',
            'belum_dinilai' => $belumDinilai,
            'catatan_belum' => $belumDinilai > 0 ? 'Perlu tindakan penilaian' : 'Semua peserta telah dinilai',
        ];

        $tahunTersedia = ['2024', '2025', '2026'];
        $tahunAktif = in_array((string) $request->query('tahun', $now->format('Y')), $tahunTersedia, true)
            ? (string) $request->query('tahun', $now->format('Y'))
            : '2026';

        $labelBulan = [
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $statistikTahunan = [];
        foreach ($tahunTersedia as $th) {
            $bulanList = [];
            foreach ($labelBulan as $blnNum => $blnLabel) {
                $pBulan = Penilaian::whereIn('peserta_jadwal_id', $pesertaJadwalIds)
                    ->whereYear('tanggal_penilaian', (int) $th)
                    ->whereMonth('tanggal_penilaian', $blnNum)
                    ->get();

                $totalBln = $pBulan->whereIn('status_kelulusan', ['kompeten', 'belum_kompeten'])->count();
                $kompetenBln = $pBulan->where('status_kelulusan', 'kompeten')->count();

                $bulanList[] = [
                    'label' => $blnLabel,
                    'total' => $totalBln,
                    'kompeten' => $kompetenBln,
                ];
            }

            $idxAktif = $th === $now->format('Y')
                ? max(0, min(7, (int) $now->format('n') - 5))
                : 5;

            $itemAktif = $bulanList[$idxAktif] ?? ['label' => 'Okt', 'total' => 0, 'kompeten' => 0];
            $kelulusanBln = $itemAktif['total'] > 0
                ? round(($itemAktif['kompeten'] / $itemAktif['total']) * 100, 1) . '%'
                : '0%';

            $statistikTahunan[$th] = [
                'bulan_aktif_label' => ($itemAktif['label'] ?? 'Periode') . ' (Asesmen Berjalan)',
                'bulan_aktif_index' => $idxAktif,
                'tooltip_bulan' => ($itemAktif['label'] ?? 'Periode') . ' ' . $th,
                'tooltip_total' => $itemAktif['total'],
                'tooltip_kelulusan' => $kelulusanBln,
                'bulan' => $bulanList,
            ];
        }

        $jadwalTerdekat = (clone $jadwalAsesorQuery)
            ->whereDate('tanggal', '>=', $todayStr)
            ->orderBy('tanggal')
            ->orderBy('jam_mulai')
            ->limit(3)
            ->get()
            ->map(function (JadwalAsesmen $jd) use ($todayStr, $tz) {
                $tgl = Carbon::parse($jd->tanggal, $tz);
                $isToday = $jd->tanggal?->toDateString() === $todayStr;
                $lokasiText = (string) ($jd->lokasi ?? 'TUK / Lab');
                $isOnline = str_contains(mb_strtolower($lokasiText), 'meet')
                    || str_contains(mb_strtolower($lokasiText), 'zoom')
                    || str_contains(mb_strtolower($lokasiText), 'daring')
                    || str_contains(mb_strtolower($lokasiText), 'online');

                $jumlahPeserta = $jd->pesertaJadwal->count();

                return [
                    'tanggal' => $tgl->format('d'),
                    'bulan' => mb_strtoupper($tgl->locale('id')->translatedFormat('M')),
                    'skema' => $jd->skema?->nama_skema ?? 'Skema Sertifikasi',
                    'badge' => $isToday ? 'Siap Diuji' : 'Terjadwal',
                    'badge_type' => $isToday ? 'success' : 'warning',
                    'waktu' => substr((string) $jd->jam_mulai, 0, 5) . ' - ' . substr((string) $jd->jam_selesai, 0, 5) . ' WIB',
                    'lokasi' => $lokasiText,
                    'metode' => $isOnline ? 'online' : 'offline',
                    'jumlah_asesi' => $jumlahPeserta > 0 ? $jumlahPeserta : (int) ($jd->kuota ?? 0),
                ];
            })
            ->values()
            ->all();

        $kompetenTotal = $penilaianRows->where('status_kelulusan', 'kompeten')->count();
        $belumKompetenTotal = $penilaianRows->where('status_kelulusan', 'belum_kompeten')->count();
        $sedangProsesTotal = $belumDinilai;
        $totalGabungan = $kompetenTotal + $sedangProsesTotal + $belumKompetenTotal;
        $persenLulus = $totalGabungan > 0 ? (int) round(($kompetenTotal / $totalGabungan) * 100) : 0;

        $statusKelulusan = [
            'persentase' => $persenLulus,
            'label_tengah' => 'Lulus',
            'kompeten' => $kompetenTotal,
            'sedang_proses' => $sedangProsesTotal,
            'belum_kompeten' => $belumKompetenTotal,
        ];

        return view('asesor.dashboard.index', [
            'title' => 'Dashboard Asesor',
            'namaAsesor' => $namaAsesor,
            'noReg' => $noReg,
            'bidang' => $bidang,
            'tanggalHeader' => $now->locale('id')->translatedFormat('l, j M Y'),
            'ringkasan' => $ringkasan,
            'tahunTersedia' => $tahunTersedia,
            'tahunAktif' => $tahunAktif,
            'statistikTahunan' => $statistikTahunan,
            'jadwalTerdekat' => $jadwalTerdekat,
            'statusKelulusan' => $statusKelulusan,
        ]);
    }
}