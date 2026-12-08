<?php

namespace App\Http\Controllers\Asesor;

use App\Http\Controllers\Controller;
use App\Models\Pendaftaran;
use App\Models\SkemaSertifikasi;
use App\Support\SimpleXlsx;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class AsesiController extends Controller
{
    private const STATUS_LABEL = [
        'menunggu' => 'Menunggu',
        'proses' => 'Dalam Proses',
        'kompeten' => 'Kompeten',
        'belum_kompeten' => 'Belum Kompeten',
    ];

    public function index(Request $request): View
    {
        $f = $this->parseFilter($request);
        [$baseQuery, $query] = $this->filteredQueries($f);

        $daftarAsesi = $query->orderByDesc('id')->paginate(10)->withQueryString()->through(function (Pendaftaran $p) {
            $asesi = $p->asesi;
            $profile = $asesi?->asesiProfile;
            $pj = $p->pesertaJadwal;
            $jadwal = $pj?->jadwal;
            $urlDetail = route('asesor.penilaian.show', $p->id);

            return (object) [
                'id' => $p->id,
                'nama' => $asesi?->name ?? '-',
                'nis' => $profile?->nis_nisn ?: '-',
                'sekolah' => $profile?->asal_sekolah ?: '-',
                'foto' => $asesi?->foto_profil ? asset('storage/' . $asesi->foto_profil) : null,
                'skema' => $p->skema?->nama_skema,
                'tanggal' => $jadwal?->tanggal,
                'jam' => $this->formatJam($jadwal),
                'ruang' => $jadwal?->lokasi,
                'status' => $this->resolveStatus($p),
                'url_nilai' => $urlDetail,
                'url_lihat' => $urlDetail,
            ];
        });

        $allForCount = (clone $baseQuery)->get();
        $total = $allForCount->count();
        $selesaiCnt = $allForCount->filter(fn (Pendaftaran $p) => in_array($p->pesertaJadwal?->penilaian?->status_kelulusan, ['kompeten', 'belum_kompeten'], true) || $p->status === 'selesai')->count();
        $prosesCnt = $allForCount->filter(fn (Pendaftaran $p) => $p->pesertaJadwal?->penilaian?->status_kelulusan === 'proses')->count();
        $menungguCnt = max(0, $total - $selesaiCnt - $prosesCnt);
        $kompetenCnt = $allForCount->filter(fn (Pendaftaran $p) => $p->pesertaJadwal?->penilaian?->status_kelulusan === 'kompeten')->count();
        $belumKompetenCnt = $allForCount->filter(fn (Pendaftaran $p) => $p->pesertaJadwal?->penilaian?->status_kelulusan === 'belum_kompeten')->count();

        $asesorId = $request->user()?->id;
        $skemaList = $asesorId
            ? SkemaSertifikasi::untukAsesor($asesorId)
                ->orderBy('nama_skema')
                ->pluck('nama_skema')
                ->all()
            : [];

        return view('asesor.asesi.index', [
            'title' => 'Daftar Asesi',
            'daftarAsesi' => $daftarAsesi,
            'ringkasan' => [
                'total' => $total,
                'persen' => null,
                'periode' => null,
                'menunggu' => $menungguCnt,
                'proses' => $prosesCnt,
                'selesai' => $selesaiCnt,
                'kompeten' => $kompetenCnt,
                'belum_kompeten' => $belumKompetenCnt,
            ],
            'skemaList' => $skemaList,
            'urlEkspor' => route('asesor.asesi.export', $request->query()),
        ]);
    }

    public function export(Request $request): Response
    {
        $f = $this->parseFilter($request);
        [, $query] = $this->filteredQueries($f);

        $rows = $query->orderByDesc('id')->get()->map(function (Pendaftaran $p) {
            $asesi = $p->asesi;
            $profile = $asesi?->asesiProfile;
            $jadwal = $p->pesertaJadwal?->jadwal;
            $jam = $this->formatJam($jadwal);
            $status = $this->resolveStatus($p);

            return [
                $asesi?->name ?? '-',
                $profile?->nis_nisn ?: '-',
                $profile?->asal_sekolah ?: '-',
                $p->skema?->nama_skema ?? '-',
                $jadwal?->tanggal
                    ? Carbon::parse($jadwal->tanggal)->locale('id')->translatedFormat('d F Y')
                    : 'Belum dijadwalkan',
                $jam ? $jam . ' WIB' : '-',
                self::STATUS_LABEL[$status] ?? 'Belum Dinilai',
            ];
        });

        $xlsx = SimpleXlsx::build(
            ['Nama', 'NIS/NISN', 'Asal Sekolah', 'Skema Sertifikasi', 'Tanggal', 'Waktu', 'Status'],
            $rows,
            'Daftar Asesi'
        );

        $fileName = 'Daftar-Asesi-' . now()->format('Y-m-d') . '.xlsx';

        return response($xlsx, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /** @return array{q: string, status: string, hasil: ?string, skema: string, dari: string, sampai: string} */
    private function parseFilter(Request $request): array
    {
        $hasil = in_array($request->query('hasil'), ['kompeten', 'belum_kompeten'], true)
            ? $request->query('hasil')
            : null;
        $status = in_array($request->query('status'), ['menunggu', 'proses', 'selesai'], true)
            ? $request->query('status')
            : 'semua';

        if ($hasil) {
            $status = 'selesai';
        }

        $tglValid = fn ($v): string => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($v)) ? trim($v) : '';
        $dari = $tglValid($request->query('dari'));
        $sampai = $tglValid($request->query('sampai'));
        if ($dari !== '' && $sampai !== '' && $dari > $sampai) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        return [
            'q' => trim((string) $request->query('q', '')),
            'status' => $status,
            'hasil' => $hasil,
            'skema' => trim((string) $request->query('skema', '')),
            'dari' => $dari,
            'sampai' => $sampai,
        ];
    }

    /** @return array{0: Builder, 1: Builder} */
    private function filteredQueries(array $f): array
    {
        $baseQuery = Pendaftaran::with([
            'asesi.asesiProfile',
            'skema',
            'pesertaJadwal.jadwal',
            'pesertaJadwal.penilaian',
        ])->whereHas('asesi', fn ($u) => $u->where('role', 'asesi'));

        if ($f['q'] !== '') {
            $q = $f['q'];
            $baseQuery->whereHas('asesi', function ($u) use ($q) {
                $u->where('name', 'like', "%{$q}%")
                    ->orWhereHas('asesiProfile', fn ($p) => $p->where('nis_nisn', 'like', "%{$q}%"));
            });
        }

        if ($f['skema'] !== '') {
            $skemaF = $f['skema'];
            $baseQuery->whereHas('skema', fn ($s) => $s->where('nama_skema', $skemaF));
        }

        if ($f['dari'] !== '' || $f['sampai'] !== '') {
            $dari = $f['dari'];
            $sampai = $f['sampai'];
            $baseQuery->whereHas('pesertaJadwal.jadwal', function ($j) use ($dari, $sampai) {
                if ($dari !== '') {
                    $j->whereDate('tanggal', '>=', $dari);
                }
                if ($sampai !== '') {
                    $j->whereDate('tanggal', '<=', $sampai);
                }
            });
        }

        $query = clone $baseQuery;

        if ($f['hasil']) {
            $hasil = $f['hasil'];
            $query->whereHas('pesertaJadwal.penilaian', fn ($pn) => $pn->where('status_kelulusan', $hasil));
        } elseif ($f['status'] === 'selesai') {
            $query->where(function ($w) {
                $w->where('status', 'selesai')
                    ->orWhereHas('pesertaJadwal.penilaian', fn ($pn) => $pn->whereIn('status_kelulusan', ['kompeten', 'belum_kompeten']));
            });
        } elseif ($f['status'] === 'proses') {
            $query->whereHas('pesertaJadwal.penilaian', fn ($pn) => $pn->where('status_kelulusan', 'proses'));
        } elseif ($f['status'] === 'menunggu') {
            $query->where('status', '!=', 'selesai')
                ->whereDoesntHave('pesertaJadwal.penilaian', fn ($pn) => $pn->whereIn('status_kelulusan', ['kompeten', 'belum_kompeten']));
        }

        return [$baseQuery, $query];
    }

    private function resolveStatus(Pendaftaran $p): string
    {
        $kelulusan = $p->pesertaJadwal?->penilaian?->status_kelulusan;

        if (in_array($kelulusan, ['kompeten', 'belum_kompeten', 'proses'], true)) {
            return $kelulusan;
        }

        return $p->status === 'selesai' ? 'kompeten' : 'menunggu';
    }

    private function formatJam(?object $jadwal): ?string
    {
        if (! $jadwal?->jam_mulai || ! $jadwal?->jam_selesai) {
            return null;
        }

        return substr((string) $jadwal->jam_mulai, 0, 5) . ' - ' . substr((string) $jadwal->jam_selesai, 0, 5);
    }
}