<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AsesorProfile;
use App\Models\LogAktivitas;
use App\Models\SkemaSertifikasi;
use App\Models\User;
use App\Services\LaporanService;
use App\Support\GrafikGaris;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardAdminController extends Controller
{
    public function __invoke(Request $request): View
    {
        $awalBulan = today()->startOfMonth();

        // ---------- Kartu ringkasan ----------
        $asesi = User::where('role', 'asesi');
        $asesiBaru = (clone $asesi)->where('created_at', '>=', $awalBulan)->count();
        $asesiLalu = (clone $asesi)
            ->whereBetween('created_at', [$awalBulan->copy()->subMonthNoOverflow(), $awalBulan->copy()->subSecond()])
            ->count();

        $asesorDisetujui = fn () => User::where('role', 'asesor')
            ->whereHas('asesorProfile', fn ($q) => $q->where('status_verifikasi', 'disetujui'));

        $kartu = [
            'asesi' => [
                'total' => (clone $asesi)->count(),
                'aktif' => (clone $asesi)->where('status', 'aktif')->count(),
                'tumbuh' => $this->pertumbuhan($asesiBaru, $asesiLalu),
            ],
            'asesor' => [
                'total' => $asesorDisetujui()->count(),
                'menguji' => $asesorDisetujui()->where('status', 'aktif')
                    ->whereIn('id', DB::table('skema_asesor')->select('asesor_id'))->count(),
                'baru' => AsesorProfile::where('status_verifikasi', 'disetujui')
                    ->where('diverifikasi_pada', '>=', $awalBulan)->count(),
            ],
            'skema' => [
                'total' => SkemaSertifikasi::count(),
                'aktif' => SkemaSertifikasi::where('status', 'aktif')->count(),
                'unit' => DB::table('unit_kompetensi')->count(),
            ],
            'sertifikat' => [
                'total' => DB::table('sertifikat')->where('status', '!=', 'draf')->count(),
                'aktif' => DB::table('sertifikat')->where('status', 'aktif')->count(),
                'tahun_ini' => DB::table('sertifikat')->whereYear('tanggal_terbit', today()->year)->count(),
            ],
        ];

        // ---------- Status kelulusan (seluruh periode) ----------
        $s = DB::table('penilaian')
            ->selectRaw("SUM(status_kelulusan = 'kompeten') as k, SUM(status_kelulusan = 'belum_kompeten') as bk,
                SUM(status_kelulusan = 'proses') as pr, AVG(skor_ujian_praktik) as praktik")
            ->first();

        $kelulusan = [
            'kompeten' => (int) $s->k,
            'bk' => (int) $s->bk,
            'proses' => (int) $s->pr,
            'praktik' => $s->praktik !== null ? round((float) $s->praktik, 1) : null,
        ];
        $kelulusan['total'] = $kelulusan['kompeten'] + $kelulusan['bk'] + $kelulusan['proses'];

        // ---------- Menunggu verifikasi & log aktivitas ----------
        $menunggu = AsesorProfile::where('status_verifikasi', 'menunggu');

        return view('admin.dashboard.index', [
            'title' => 'Dashboard',
            'hariIni' => now()->locale('id')->translatedFormat('l, j M Y'),
            'kartu' => $kartu,
            'kelulusan' => $kelulusan,
            'grafik' => $this->grafik($request),
            'menungguTotal' => (clone $menunggu)->count(),
            'menunggu' => (clone $menunggu)->with(['user:id,name,email', 'kompetensi'])->latest('id')->limit(4)->get(),
            'logs' => LogAktivitas::with('user:id,name')->latest('id')->limit(4)->get(),
        ]);
    }

    private function grafik(Request $request): array
    {
        $tahunList = $this->daftarTahun();
        $tahun = (int) $request->query('tahun');
        $tahun = in_array($tahun, $tahunList, true) ? $tahun : today()->year;
        $mode = $request->query('grafik') === 'kelulusan' ? 'kelulusan' : 'pendaftaran';

        $tgl = LaporanService::TGL;
        $dinilai = fn () => DB::table('penilaian as p')->whereIn('p.status_kelulusan', ['kompeten', 'belum_kompeten']);

        $daftar = $this->bulanan(DB::table('pendaftaran'), 'tanggal_daftar', $tahun);
        $terjadwal = $this->bulanan(
            DB::table('peserta_jadwal as pj')->join('jadwal_asesmen as j', 'j.id', '=', 'pj.jadwal_id')->where('j.status', '!=', 'dibatalkan'),
            'j.tanggal',
            $tahun
        );
        $nilai = $this->bulanan($dinilai(), $tgl, $tahun);
        $kompeten = $this->bulanan($dinilai()->where('p.status_kelulusan', 'kompeten'), $tgl, $tahun);

        [$namaA, $a, $namaB, $b] = $mode === 'pendaftaran'
            ? ['Pendaftaran Masuk', $daftar, 'Peserta Terjadwal Uji', $terjadwal]
            : ['Peserta Dinilai', $nilai, 'Dinyatakan Kompeten', $kompeten];

        $bulan = [];
        foreach (range(0, 11) as $i) {
            $bulan[] = [
                'label' => LaporanService::BULAN_PANJANG[$i].' '.$tahun,
                'a' => $a[$i],
                'b' => $b[$i],
                'rate' => $nilai[$i] > 0 ? round($kompeten[$i] / $nilai[$i] * 100, 1) : null,
            ];
        }

        $geometri = GrafikGaris::bangun(LaporanService::BULAN, [
            ['nama' => $namaA, 'nilai' => $a],
            ['nama' => $namaB, 'nilai' => $b],
        ]);

        return [
            'tahun' => $tahun,
            'tahunList' => $tahunList,
            'mode' => $mode,
            'namaA' => $namaA,
            'namaB' => $namaB,
            'g' => $geometri,
            'bulan' => $bulan,
            'puncak' => max($a) > 0 ? array_search(max($a), $a, true) : null,
            'kosong' => max($a) === 0 && max($b) === 0,
            'yoy' => $this->pertumbuhanTahunan($tahun),
        ];
    }

    /** @return int[] jumlah per bulan (Januari..Desember) untuk tahun tertentu */
    private function bulanan(Builder $query, string $kolomTanggal, int $tahun): array
    {
        $baris = $query
            ->whereRaw("YEAR($kolomTanggal) = ?", [$tahun])
            ->selectRaw("MONTH($kolomTanggal) as bln, COUNT(*) as total")
            ->groupBy('bln')
            ->pluck('total', 'bln');

        return array_map(fn ($m) => (int) ($baris[$m] ?? 0), range(1, 12));
    }

    private function daftarTahun(): array
    {
        $a = DB::table('pendaftaran')->min('tanggal_daftar');
        $b = DB::table('penilaian as p')->selectRaw('MIN('.LaporanService::TGL.') as d')->value('d');

        $paling = collect([$a, $b])->filter()->map(fn ($d) => Carbon::parse($d)->year)->push(today()->year)->min();

        return range(today()->year, $paling);
    }

    /** Perbandingan jumlah pendaftaran dengan periode yang sama tahun sebelumnya. */
    private function pertumbuhanTahunan(int $tahun): ?array
    {
        $sampai = $tahun === today()->year ? today() : Carbon::create($tahun, 12, 31)->startOfDay();

        $skrg = DB::table('pendaftaran')
            ->whereBetween('tanggal_daftar', [$tahun.'-01-01', $sampai->toDateString()])->count();
        $lalu = DB::table('pendaftaran')
            ->whereBetween('tanggal_daftar', [($tahun - 1).'-01-01', $sampai->copy()->subYear()->toDateString()])->count();

        if ($lalu > 0) {
            $pct = round(($skrg - $lalu) / $lalu * 100, 1);

            return [
                'teks' => 'Rasio Pertumbuhan Registrasi: '.($pct >= 0 ? '+' : '').number_format($pct, 1, ',', '.').'% YoY',
                'naik' => $pct >= 0,
            ];
        }

        return $skrg > 0
            ? ['teks' => $skrg.' pendaftaran pada '.$tahun.' (belum ada pembanding tahun lalu)', 'naik' => true]
            : null;
    }

    private function pertumbuhan(int $skrg, int $lalu): array
    {
        if ($lalu > 0) {
            $pct = round(($skrg - $lalu) / $lalu * 100, 1);

            return ['teks' => ($pct >= 0 ? '+' : '').number_format($pct, 1, ',', '.').'% dari bulan lalu', 'naik' => $pct >= 0];
        }

        return $skrg > 0
            ? ['teks' => '+'.$skrg.' akun baru bulan ini', 'naik' => true]
            : ['teks' => 'Belum ada akun baru bulan ini', 'naik' => null];
    }
}