<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;

class LaporanService
{
    /** Ambang kelulusan per skema yang ditampilkan pada laporan (persen). */
    public const AMBANG_KELULUSAN = 75;

    /** Tanggal acuan penilaian: tanggal penilaian, atau tanggal dibuat bila belum diisi. */
    public const TGL = 'COALESCE(p.tanggal_penilaian, DATE(p.created_at))';

    public const BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    public const BULAN_PANJANG = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    /** Tahun ajaran dimulai Juli: Juli 2026 sampai Juni 2027 = "2026/2027". */
    public static function taDari(Carbon $d): string
    {
        return $d->month >= 7 ? $d->year.'/'.($d->year + 1) : ($d->year - 1).'/'.$d->year;
    }

    public static function taSekarang(): string
    {
        return self::taDari(today());
    }

    /** Tahun ajaran yang punya data, terbaru dulu (minimal tahun ajaran berjalan). */
    public function daftarTa(): array
    {
        $min = DB::table('penilaian as p')->selectRaw('MIN('.self::TGL.') as d')->value('d');
        $awal = $min ? Carbon::parse($min) : today();

        $sekarang = (int) explode('/', self::taSekarang())[0];
        $paling = (int) explode('/', self::taDari($awal))[0];

        $daftar = [];
        for ($y = $sekarang; $y >= min($paling, $sekarang); $y--) {
            $daftar[] = $y.'/'.($y + 1);
        }

        return $daftar;
    }

    /** Membersihkan masukan filter dari query string dan menghitung rentang tanggalnya. */
    public function filter(array $in): array
    {
        $daftar = $this->daftarTa();

        $ta = $in['ta'] ?? null;
        $ta = is_string($ta) && in_array($ta, $daftar, true) ? $ta : $daftar[0];

        $gelombang = $in['gelombang'] ?? '';
        $gelombang = in_array($gelombang, ['ganjil', 'genap'], true) ? $gelombang : '';

        $skema = isset($in['skema']) && is_scalar($in['skema']) ? (int) $in['skema'] : 0;

        $status = $in['status'] ?? '';
        $status = in_array($status, ['kompeten', 'belum_kompeten'], true) ? $status : '';

        [$mulai, $akhir] = $this->rentang($ta, $gelombang);

        return [
            'ta' => $ta,
            'gelombang' => $gelombang,
            'skema' => $skema ?: null,
            'status' => $status,
            'mulai' => $mulai,
            'akhir' => $akhir,
        ];
    }

    public function ringkasan(array $f): array
    {
        $agg = $this->dasar($f)
            ->selectRaw("COUNT(*) as total,
                SUM(p.status_kelulusan = 'kompeten') as kompeten,
                SUM(p.status_kelulusan = 'belum_kompeten') as bk,
                AVG(p.skor_ujian_teori) as teori,
                AVG(p.skor_ujian_praktik) as praktik")
            ->first();

        $total = (int) $agg->total;
        $kompeten = (int) $agg->kompeten;
        $bk = (int) $agg->bk;

        $teori = $agg->teori !== null ? round((float) $agg->teori, 1) : null;
        $praktik = $agg->praktik !== null ? round((float) $agg->praktik, 1) : null;
        $nilai = array_filter([$teori, $praktik], fn ($v) => $v !== null);
        $rata = $nilai ? round(array_sum($nilai) / count($nilai), 1) : null;

         $sertifikat = DB::table('sertifikat')
            ->where('status', '!=', 'draf')
            ->whereIn('penilaian_id', $this->dasar($f)->select('p.id'))
            ->count();

        $perSkema = $this->perSkema($f);
        $bulan = $this->perBulan($f);

        $puncak = null;
        foreach ($bulan as $b) {
            if ($b['persen'] !== null && ($puncak === null || $b['persen'] > $puncak['persen'])) {
                $puncak = $b;
            }
        }

        return [
            'total' => $total,
            'kompeten' => $kompeten,
            'bk' => $bk,
            'persen_lulus' => $total ? round($kompeten / $total * 100, 1) : 0.0,
            'persen_bk' => $total ? round($bk / $total * 100, 1) : 0.0,
            'skema_bk' => $perSkema->where('bk', '>', 0)->count(),
            'teori' => $teori,
            'praktik' => $praktik,
            'rata' => $rata,
            'sertifikat' => $sertifikat,
            'persen_sertifikat' => $kompeten ? round($sertifikat / $kompeten * 100, 1) : 0.0,
            'total_lalu' => $this->dasar($this->sebelumnya($f))->count(),
            'bulan' => $bulan,
            'puncak' => $puncak ? [
                'label' => $puncak['panjang'],
                'persen' => $puncak['persen'],
            ] : null,
            'per_skema' => $perSkema,
        ];
    }

    /** Baris rekap untuk ekspor; dialirkan satu per satu agar hemat memori. */
    public function barisEkspor(array $f): LazyCollection
    {
        return $this->dasar($f)
            ->join('users as ua', 'ua.id', '=', 'pd.asesi_id')
            ->leftJoin('asesi_profiles as ap', 'ap.user_id', '=', 'ua.id')
            ->leftJoin('users as ur', 'ur.id', '=', 'p.asesor_id')
            ->leftJoin('sertifikat as sr', 'sr.penilaian_id', '=', 'p.id')
            ->selectRaw('ua.name as asesi, ap.nis_nisn, ap.asal_sekolah, ap.kelas_jurusan, s.nama_skema, s.kode_skema, '
                .self::TGL.' as tanggal, p.skor_ujian_teori, p.skor_ujian_praktik, p.status_kelulusan, ur.name as asesor, sr.nomor_sertifikat')
            ->orderBy('tanggal')
            ->orderBy('ua.name')
            ->cursor();
    }

    /** Hanya penilaian yang sudah diputuskan (kompeten / belum kompeten) pada periode terpilih. */
    private function dasar(array $f): Builder
    {
        return DB::table('penilaian as p')
            ->join('peserta_jadwal as pj', 'pj.id', '=', 'p.peserta_jadwal_id')
            ->join('pendaftaran as pd', 'pd.id', '=', 'pj.pendaftaran_id')
            ->join('skema_sertifikasi as s', 's.id', '=', 'pd.skema_id')
            ->whereIn('p.status_kelulusan', ['kompeten', 'belum_kompeten'])
            ->whereRaw(self::TGL.' BETWEEN ? AND ?', [$f['mulai']->toDateString(), $f['akhir']->toDateString()])
            ->when($f['skema'], fn (Builder $q, $id) => $q->where('pd.skema_id', $id))
            ->when($f['status'], fn (Builder $q, $s) => $q->where('p.status_kelulusan', $s));
    }

    private function perBulan(array $f): array
    {
        $baris = $this->dasar($f)
            ->selectRaw("DATE_FORMAT(".self::TGL.", '%Y-%m') as bln, COUNT(*) as total, SUM(p.status_kelulusan = 'kompeten') as kompeten")
            ->groupBy('bln')
            ->get()
            ->keyBy('bln');

        $hasil = [];
        for ($d = $f['mulai']->copy()->startOfMonth(); $d->lte($f['akhir']); $d->addMonthNoOverflow()) {
            $row = $baris->get($d->format('Y-m'));
            $total = (int) ($row->total ?? 0);
            $kompeten = (int) ($row->kompeten ?? 0);

            $hasil[] = [
                'label' => self::BULAN[$d->month - 1],
                'panjang' => self::BULAN_PANJANG[$d->month - 1].' '.$d->year,
                'total' => $total,
                'kompeten' => $kompeten,
                'persen' => $total ? round($kompeten / $total * 100, 1) : null,
            ];
        }

        return $hasil;
    }

    private function perSkema(array $f)
    {
        return $this->dasar($f)
            ->selectRaw("s.id, s.kode_skema, s.nama_skema, COUNT(*) as total, SUM(p.status_kelulusan = 'kompeten') as kompeten")
            ->groupBy('s.id', 's.kode_skema', 's.nama_skema')
            ->get()
            ->map(function ($r) {
                $total = (int) $r->total;
                $kompeten = (int) $r->kompeten;

                return [
                    'id' => (int) $r->id,
                    'singkatan' => self::singkatan((string) $r->kode_skema),
                    'nama' => $r->nama_skema,
                    'total' => $total,
                    'kompeten' => $kompeten,
                    'bk' => $total - $kompeten,
                    'persen' => $total ? round($kompeten / $total * 100, 1) : 0.0,
                ];
            })
            ->sortByDesc('persen')
            ->values();
    }

    private static function singkatan(string $kode): string
    {
        $bagian = explode('-', $kode);
        $dipakai = count($bagian) >= 3 ? $bagian[1] : $bagian[0];

        return mb_strtoupper(mb_substr($dipakai, 0, 6));
    }

    private function sebelumnya(array $f): array
    {
        [$a, $b] = array_map('intval', explode('/', $f['ta']));
        $ta = ($a - 1).'/'.($b - 1);
        [$mulai, $akhir] = $this->rentang($ta, $f['gelombang']);

        return array_merge($f, ['ta' => $ta, 'mulai' => $mulai, 'akhir' => $akhir]);
    }

    private function rentang(string $ta, string $gelombang): array
    {
        [$a, $b] = array_map('intval', explode('/', $ta));

        return match ($gelombang) {
            'ganjil' => [Carbon::create($a, 7, 1)->startOfDay(), Carbon::create($a, 12, 31)->startOfDay()],
            'genap' => [Carbon::create($b, 1, 1)->startOfDay(), Carbon::create($b, 6, 30)->startOfDay()],
            default => [Carbon::create($a, 7, 1)->startOfDay(), Carbon::create($b, 6, 30)->startOfDay()],
        };
    }
}