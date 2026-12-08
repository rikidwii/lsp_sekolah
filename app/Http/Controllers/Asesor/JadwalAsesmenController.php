<?php

namespace App\Http\Controllers\Asesor;

use App\Http\Controllers\Controller;
use App\Models\JadwalAsesmen;
use App\Models\PesertaJadwal;
use App\Models\SkemaSertifikasi;
use App\Support\SimpleXlsx;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

class JadwalAsesmenController extends Controller
{
    private const PER_PAGE = 8;
    private const TZ = 'Asia/Jakarta';

    public function index(Request $request)
    {
        if ($request->filled('presensi')) {
            return $this->presensi((string) $request->query('presensi'));
        }

        $tampilan = $request->query('tampilan') === 'kalender' ? 'kalender' : 'daftar';
        $sekarang = CarbonImmutable::now(self::TZ);
        $hariIni  = $sekarang->startOfDay();
        $bulan    = $this->parseBulan($request->query('bulan'), $hariIni);

        $semuaSesi = $this->sesiBulan($bulan, $sekarang, $request->user()?->id);

        $data = [
            'tampilan'       => $tampilan,
            'hariIni'        => $hariIni,
            'bulan'          => $bulan,
            'bulanLabel'     => $bulan->locale('id')->translatedFormat('F Y'),
            'bulanSebelum'   => $bulan->subMonthNoOverflow()->format('Y-m'),
            'bulanSesudah'   => $bulan->addMonthNoOverflow()->format('Y-m'),
            'adalahBulanIni' => $bulan->isSameMonth($hariIni),
            'ringkasan'      => [
                'total_sesi'     => $semuaSesi->count(),
                'total_asesmen'  => $semuaSesi->where('status', '!=', 'selesai')->count(),
                'asesi_menunggu' => (int) $semuaSesi->sum('belum_dinilai'),
            ],
        ];

        if ($tampilan === 'kalender') {
            return view('asesor.jadwal.index', $data + $this->dataKalender($request, $bulan, $hariIni, $semuaSesi));
        }

        $disaring = $this->saring($semuaSesi, $request);
        $urut     = $this->urutkan($disaring);

        $terakhir = max(1, (int) ceil($urut->count() / self::PER_PAGE));
        $halaman  = min(max(1, (int) $request->query('page', 1)), $terakhir);

        $paginator = new LengthAwarePaginator(
            $urut->forPage($halaman, self::PER_PAGE)->values(),
            $urut->count(),
            self::PER_PAGE,
            $halaman,
            ['path' => $request->url(), 'query' => $request->except('page')]
        );

        $infoHari = $disaring->groupBy('tanggal_key')->map(fn (Collection $g) => [
            'sesi'    => $g->pluck('mulai')->unique()->count(),
            'asesmen' => $g->count(),
            'asesi'   => (int) $g->sum('jumlah_asesi'),
            'skema'   => $g->pluck('skema')->unique()->count(),
        ]);

        $asesorId = $request->user()?->id;

        return view('asesor.jadwal.index', $data + [
            'filter'      => [
                'q'      => (string) $request->query('q', ''),
                'skema'  => (string) $request->query('skema', ''),
                'status' => (string) $request->query('status', ''),
            ],
            'daftarSkema' => $asesorId
                ? SkemaSertifikasi::untukAsesor($asesorId)->orderBy('nama_skema')->pluck('nama_skema')->values()
                : collect(),
            'opsiStatus'  => [
                'berlangsung' => 'Sedang Berjalan',
                'terjadwal'   => 'Terjadwal',
                'selesai'     => 'Selesai',
            ],
            'paginator'   => $paginator,
            'kelompok'    => $paginator->getCollection()->groupBy('tanggal_key'),
            'infoHari'    => $infoHari,
        ]);
    }

    public function export(Request $request): Response
    {
        $sekarang = CarbonImmutable::now(self::TZ);
        $bulan    = $this->parseBulan($request->query('bulan'), $sekarang->startOfDay());

        $sesi = $this->urutkan(
            $this->saring($this->sesiBulan($bulan, $sekarang, $request->user()?->id), $request)
        );

        $rows = $sesi->map(fn (array $s) => [
            $s['tanggal']->locale('id')->translatedFormat('d F Y'),
            (string) $s['sesi_ke'],
            $s['mulai'] ? $s['mulai'] . ' WIB' : '-',
            $s['skema'],
            $s['kode'],
            $s['bidang'],
            (string) $s['jumlah_asesi'],
            $s['status_label'],
        ]);

        $xlsx = SimpleXlsx::build(
            ['Tanggal', 'Sesi', 'Waktu Mulai', 'Skema', 'Kode', 'Bidang Keahlian', 'Jumlah Asesi', 'Status'],
            $rows,
            'Jadwal Asesmen'
        );

        $namaFile = 'jadwal-asesmen-' . $bulan->format('Y-m') . '.xlsx';

        return response($xlsx, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $namaFile . '"',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    private function presensi(string $idSesi)
    {
        $sekarang = CarbonImmutable::now(self::TZ);
        $bulan = $sekarang->startOfMonth();

        if (preg_match('/_(\d{4}-\d{2}-\d{2})_/', $idSesi, $m)) {
            $bulan = CarbonImmutable::createFromFormat('!Y-m-d', $m[1], self::TZ)->startOfMonth();
        }

        $data = $this->sesiBulan($bulan, $sekarang, request()->user()?->id)->firstWhere('id', $idSesi);
        abort_if($data === null, 404);

        $namaFile = 'presensi-' . Str::slug($data['skema']) . '-' . $data['tanggal_key'] . '.csv';

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, ['DAFTAR HADIR (PRESENSI) ASESMEN']);
            fputcsv($out, ['Skema', $data['skema']]);
            fputcsv($out, ['Kode Skema', $data['kode']]);
            fputcsv($out, ['Bidang Keahlian', $data['bidang']]);
            fputcsv($out, ['Tanggal', $data['tanggal']->locale('id')->translatedFormat('l, j F Y')]);
            fputcsv($out, ['Waktu Mulai', $data['mulai'] . ' WIB']);
            fputcsv($out, []);
            fputcsv($out, ['No', 'Nama', 'NIS/NISN', 'Asal Sekolah', 'Tanda Tangan']);

            foreach ($data['peserta'] as $i => $p) {
                fputcsv($out, [$i + 1, $p['nama'], $p['nis'], $p['sekolah'], '']);
            }

            fclose($out);
        }, $namaFile, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function dataKalender(Request $request, CarbonImmutable $bulan, CarbonImmutable $hariIni, Collection $semuaSesi): array
    {
        $sesiPerTanggal = $semuaSesi->groupBy('tanggal_key');

        $awal  = $bulan->startOfMonth()->startOfWeek(CarbonInterface::MONDAY);
        $akhir = $bulan->endOfMonth()->endOfWeek(CarbonInterface::SUNDAY)->startOfDay();

        $minggu = [];
        for ($tgl = $awal; $tgl->lte($akhir); $tgl = $tgl->addDay()) {
            $minggu[(int) floor($awal->diffInDays($tgl) / 7)][] = [
                'tanggal'     => $tgl,
                'key'         => $tgl->toDateString(),
                'dalam_bulan' => $tgl->isSameMonth($bulan),
                'hari_ini'    => $tgl->isSameDay($hariIni),
                'minggu'      => $tgl->dayOfWeek === CarbonInterface::SUNDAY,
            ];
        }

        $kunci = $sesiPerTanggal->keys();
        $dipilih = (string) $request->query('tanggal', '');

        if (! $kunci->contains($dipilih)) {
            $dipilih = $kunci->contains($hariIni->toDateString())
                ? $hariIni->toDateString()
                : ($kunci->first(fn ($k) => $k >= $hariIni->toDateString()) ?? $kunci->last());
        }

        return [
            'minggu'          => array_values($minggu),
            'sesiPerTanggal'  => $sesiPerTanggal,
            'tanggalTerpilih' => $dipilih,
        ];
    }

    private function saring(Collection $sesi, Request $request): Collection
    {
        $q      = mb_strtolower(trim((string) $request->query('q', '')));
        $skema  = (string) $request->query('skema', '');
        $status = (string) $request->query('status', '');

        return $sesi->filter(function (array $s) use ($q, $skema, $status) {
            if ($skema !== '' && $s['skema'] !== $skema) {
                return false;
            }
            if ($status !== '' && $s['status'] !== $status) {
                return false;
            }
            if ($q !== '') {
                $jerami = mb_strtolower(implode(' ', [
                    $s['skema'],
                    $s['kode'],
                    $s['bidang'],
                    collect($s['peserta'])->pluck('nama')->implode(' '),
                ]));
                if (! str_contains($jerami, $q)) {
                    return false;
                }
            }
            return true;
        })->values();
    }

    private function urutkan(Collection $sesi): Collection
    {
        return $sesi->sortBy([
            ['grup', 'asc'],
            ['urut', 'asc'],
            ['mulai', 'asc'],
        ])->values();
    }

    private function sesiBulan(CarbonImmutable $bulan, CarbonImmutable $sekarang, ?int $asesorId): Collection
    {
        $hariIni = $sekarang->startOfDay();
        $startDate = $bulan->startOfMonth()->toDateString();
        $endDate = $bulan->endOfMonth()->toDateString();

        $jadwals = JadwalAsesmen::with([
            'skema',
            'pesertaJadwal.pendaftaran.asesi.asesiProfile',
            'pesertaJadwal.penilaian',
        ])
            ->whereBetween('tanggal', [$startDate, $endDate])
            ->where(function ($q) use ($asesorId) {
                if ($asesorId) {
                    $q->where('asesor_id', $asesorId)->orWhereNull('asesor_id');
                }
            })
            ->orderBy('tanggal')
            ->orderBy('jam_mulai')
            ->get();

        $hasil = collect();

        foreach ($jadwals as $jd) {
            $tgl = CarbonImmutable::parse($jd->tanggal->toDateString(), self::TZ);
            $mulai = substr((string) $jd->jam_mulai, 0, 5);
            $skema = $jd->skema;

            $peserta = $jd->pesertaJadwal->map(function (PesertaJadwal $pj) {
                $pendaftaran = $pj->pendaftaran;
                $asesi = $pendaftaran?->asesi;
                $profile = $asesi?->asesiProfile;
                $nama = $asesi?->name ?? 'Asesi';

                $dinilai = $pj->penilaian && in_array($pj->penilaian->status_kelulusan, ['kompeten', 'belum_kompeten'], true);
                $urlNilai = ($pendaftaran && Route::has('asesor.penilaian.show'))
                    ? route('asesor.penilaian.show', ['pendaftaran' => $pendaftaran->id])
                    : '#';

                return [
                    'nama'      => $nama,
                    'sekolah'   => $profile?->asal_sekolah ?: '-',
                    'nis'       => $profile?->nis_nisn ?: '-',
                    'inisial'   => Str::of($nama)->explode(' ')->filter()->take(2)
                        ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode(''),
                    'dinilai'   => $dinilai,
                    'url_nilai' => $urlNilai,
                ];
            })->values()->all();

            $jumlah = count($peserta);
            $sudahDinilai = count(array_filter($peserta, fn ($p) => $p['dinilai']));
            $semuaDinilai = $jumlah > 0 && $sudahDinilai === $jumlah;

            $mulaiAt = $tgl->setTimeFromTimeString($mulai);
            if ($tgl->lt($hariIni)) {
                $status = 'selesai';
            } elseif ($tgl->isSameDay($hariIni)) {
                $status = $mulaiAt->lte($sekarang) ? 'berlangsung' : 'terjadwal';
            } else {
                $status = 'terjadwal';
            }
            if ($status === 'berlangsung' && $semuaDinilai) {
                $status = 'selesai';
            }

            [$badge, $nada] = match ($status) {
                'selesai'     => [($semuaDinilai ? 'Selesai Dinilai' : 'Selesai') . " ({$jumlah} Asesi)", 'emerald'],
                'berlangsung' => ['Sedang Berjalan', 'emerald'],
                default       => ['Terjadwal', 'sky'],
            };

            $grup = $status === 'berlangsung' ? 0 : ($status === 'terjadwal' ? 1 : 2);
            $kode = $skema?->kode_skema ?? ('JDW-' . $jd->id);
            $id   = $kode . '_' . $tgl->toDateString() . '_' . str_replace(':', '', $mulai) . '_' . $jd->id;

            $s = [
                'id'            => $id,
                'tanggal'       => $tgl,
                'tanggal_key'   => $tgl->toDateString(),
                'mulai'         => $mulai,
                'skema'         => $skema?->nama_skema ?? 'Skema Sertifikasi',
                'kode'          => $kode,
                'bidang'        => $skema?->kategori ?? 'Kompetensi Keahlian',
                'tuk'           => $jd->lokasi ?? 'TUK / Lab',
                'tipe'          => 'uji',
                'jumlah_asesi'  => $jumlah,
                'peserta'       => $peserta,
                'asesi'         => $peserta,
                'sudah_dinilai' => $sudahDinilai,
                'belum_dinilai' => max(0, $jumlah - $sudahDinilai),
                'status'        => $status,
                'status_label'  => ['selesai' => 'Selesai', 'berlangsung' => 'Sedang Berjalan', 'terjadwal' => 'Terjadwal'][$status],
                'badge'         => $badge,
                'nada'          => $nada,
                'grup'          => $grup,
                'urut'          => $grup === 2 ? -$tgl->getTimestamp() : $tgl->getTimestamp(),
                'url_presensi'  => $this->urlPresensi($id),
            ];

            $s['aksi'] = $this->aksi($s);
            $hasil->push($s);
        }

        return $hasil
            ->groupBy('tanggal_key')
            ->sortKeys()
            ->flatMap(function (Collection $hari) {
                $waktu = $hari->pluck('mulai')->unique()->sort()->values()->all();

                return $hari->sortBy('mulai')->values()->map(fn (array $s) => $s + [
                    'sesi_ke'    => array_search($s['mulai'], $waktu, true) + 1,
                    'sesi_total' => count($waktu),
                ]);
            })
            ->values();
    }

    private function aksi(array $s): array
    {
        return [
            ['label' => 'Mulai Penilaian', 'gaya' => $s['status'] === 'berlangsung' ? 'primary' : 'muted', 'url' => null, 'modal' => true, 'blank' => false],
            ['label' => 'Cetak Presensi',  'gaya' => 'ghost', 'url' => $s['url_presensi'], 'modal' => false, 'blank' => false],
        ];
    }

    private function parseBulan(mixed $param, CarbonImmutable $hariIni): CarbonImmutable
    {
        if (is_string($param) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $param)) {
            return CarbonImmutable::createFromFormat('!Y-m', $param, self::TZ)->startOfMonth();
        }

        return $hariIni->startOfMonth();
    }

    private function urlPresensi(string $idSesi): string
    {
        return route('asesor.jadwal.index', ['presensi' => $idSesi]);
    }
}