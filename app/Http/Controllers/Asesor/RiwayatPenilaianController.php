<?php

namespace App\Http\Controllers\Asesor;

use App\Http\Controllers\Controller;
use App\Models\Penilaian;
use App\Models\SkemaSertifikasi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RiwayatPenilaianController extends Controller
{
    /** Daftar skema (id) yang menjadi tugas asesor yang login. */
    private function skemaIdsAsesor(): array
    {
        $uid = Auth::id() ?? 0;

        $dariJadwal = DB::table('jadwal_asesmen')->where('asesor_id', $uid)->pluck('skema_id');
        $dariNilai = DB::table('penilaian')
            ->join('peserta_jadwal', 'peserta_jadwal.id', '=', 'penilaian.peserta_jadwal_id')
            ->join('pendaftaran', 'pendaftaran.id', '=', 'peserta_jadwal.pendaftaran_id')
            ->where('penilaian.asesor_id', $uid)
            ->pluck('pendaftaran.skema_id');

        return $dariJadwal->merge($dariNilai)->filter()->unique()->values()->all();
    }

    /** Bungkus agar Excel tidak memotong NIS/NISN panjang atau menampilkan ### pada tanggal. */
    private function teks(?string $v): string
    {
        $v = (string) $v;

        return $v === '' || $v === '-' ? '-' : '="' . str_replace('"', '""', $v) . '"';
    }

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $dari = trim((string) $request->query('dari', ''));
        $sampai = trim((string) $request->query('sampai', ''));
        $skemaF = trim((string) $request->query('skema', ''));
        $status = in_array($request->query('status'), ['semua', 'kompeten', 'belum_kompeten'], true)
            ? $request->query('status')
            : 'semua';
        $sort = in_array($request->query('sort'), ['terbaru', 'terlama', 'nama_asc'], true)
            ? $request->query('sort')
            : 'terbaru';

        $baseQuery = Penilaian::with([
            'pesertaJadwal.pendaftaran.asesi.asesiProfile',
            'pesertaJadwal.pendaftaran.skema',
            'pesertaJadwal.jadwal',
            'detailUnit.unitKompetensi',
        ])->whereIn('status_kelulusan', ['kompeten', 'belum_kompeten'])
            ->where('asesor_id', Auth::id() ?? 0);

        if ($q !== '') {
            $baseQuery->whereHas('pesertaJadwal.pendaftaran.asesi', function ($u) use ($q) {
                $u->where('name', 'like', "%{$q}%")
                    ->orWhereHas('asesiProfile', fn ($p) => $p->where('nis_nisn', 'like', "%{$q}%"));
            });
        }

        if ($skemaF !== '') {
            $baseQuery->whereHas('pesertaJadwal.pendaftaran.skema', fn ($s) => $s->where('nama_skema', $skemaF));
        }

        if ($dari !== '') {
            $baseQuery->whereDate('tanggal_penilaian', '>=', $dari);
        }

        if ($sampai !== '') {
            $baseQuery->whereDate('tanggal_penilaian', '<=', $sampai);
        }

        $allFiltered = (clone $baseQuery)->get();
        $totalDinilai = $allFiltered->count();
        $kompetenCount = $allFiltered->where('status_kelulusan', 'kompeten')->count();
        $belumKompetenCount = $allFiltered->where('status_kelulusan', 'belum_kompeten')->count();
        $kompetenPersen = $totalDinilai > 0 ? round(($kompetenCount / $totalDinilai) * 100, 1) : 0;

        $listQuery = clone $baseQuery;
        if ($status !== 'semua') {
            $listQuery->where('status_kelulusan', $status);
        }

        if ($sort === 'terlama') {
            $listQuery->orderBy('tanggal_penilaian')->orderBy('id');
        } elseif ($sort === 'nama_asc') {
            $listQuery->orderBy(
                DB::table('users')
                    ->select('name')
                    ->join('pendaftaran', 'pendaftaran.asesi_id', '=', 'users.id')
                    ->join('peserta_jadwal', 'peserta_jadwal.pendaftaran_id', '=', 'pendaftaran.id')
                    ->whereColumn('peserta_jadwal.id', 'penilaian.peserta_jadwal_id')
                    ->limit(1)
            );
        } else {
            $listQuery->orderByDesc('tanggal_penilaian')->orderByDesc('id');
        }

        $sertifikatMap = DB::table('sertifikat')
            ->whereIn('penilaian_id', $listQuery->pluck('id'))
            ->get()
            ->keyBy('penilaian_id');

        $riwayat = $listQuery->paginate(6)->withQueryString()->through(function (Penilaian $pn) use ($sertifikatMap) {
            $pj = $pn->pesertaJadwal;
            $pendaftaran = $pj?->pendaftaran;
            $asesi = $pendaftaran?->asesi;
            $profile = $asesi?->asesiProfile;
            $skema = $pendaftaran?->skema;
            $jadwal = $pj?->jadwal;

            $nama = $asesi?->name ?? 'Asesi';
            $inisial = collect(preg_split('/\s+/', trim($nama)))
                ->take(2)
                ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
                ->join('');

            $tgl = $pn->tanggal_penilaian
                ? Carbon::parse($pn->tanggal_penilaian)->locale('id')->translatedFormat('d M Y')
                : ($jadwal?->tanggal ? Carbon::parse($jadwal->tanggal)->locale('id')->translatedFormat('d M Y') : '-');

            $waktu = ($jadwal?->jam_mulai && $jadwal?->jam_selesai)
                ? substr((string) $jadwal->jam_mulai, 0, 5) . ' - ' . substr((string) $jadwal->jam_selesai, 0, 5) . ' WIB'
                : '-';

            $sertifikat = $sertifikatMap->get($pn->id);

            return (object) [
                'id' => $pn->id,
                'pendaftaran_id' => $pendaftaran?->id,
                'nama' => $nama,
                'inisial' => $inisial,
                'nis' => $profile?->nis_nisn ?: '-',
                'kelas_sekolah' => collect([$profile?->asal_sekolah, $profile?->kelas_jurusan])->filter()->implode(' • ') ?: '-',
                'skema' => $skema?->nama_skema ?? 'Skema Sertifikasi',
                'tanggal' => $tgl,
                'waktu' => $waktu,
                'hasil' => $pn->status_kelulusan,
                'skor_teori' => $pn->skor_ujian_teori,
                'skor_praktik' => $pn->skor_ujian_praktik,
                'url_detail' => $pendaftaran?->id ? route('asesor.penilaian.show', $pendaftaran->id) : '#',
                'url_unduh' => route('asesor.riwayat.unduh', $pn->id),
                'punya_sertifikat' => ! is_null($sertifikat?->file_path),
            ];
        });

        $skemaList = SkemaSertifikasi::whereIn('id', $this->skemaIdsAsesor())->orderBy('nama_skema')->pluck('nama_skema')->all();

        return view('asesor.riwayat.index', [
            'title' => 'Riwayat Penilaian',
            'riwayat' => $riwayat,
            'skemaList' => $skemaList,
            'ringkasan' => [
                'total' => $totalDinilai,
                'kompeten' => $kompetenCount,
                'belum_kompeten' => $belumKompetenCount,
                'persen_kompeten' => $kompetenPersen,
            ],
            'filter' => [
                'q' => $q,
                'dari' => $dari,
                'sampai' => $sampai,
                'skema' => $skemaF,
                'status' => $status,
                'sort' => $sort,
            ],
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $q = trim((string) $request->query('q', ''));
        $dari = trim((string) $request->query('dari', ''));
        $sampai = trim((string) $request->query('sampai', ''));
        $skemaF = trim((string) $request->query('skema', ''));
        $status = in_array($request->query('status'), ['semua', 'kompeten', 'belum_kompeten'], true)
            ? $request->query('status')
            : 'semua';

        $rows = Penilaian::with([
            'pesertaJadwal.pendaftaran.asesi.asesiProfile',
            'pesertaJadwal.pendaftaran.skema',
            'pesertaJadwal.jadwal',
        ])
            ->whereIn('status_kelulusan', ['kompeten', 'belum_kompeten'])
            ->where('asesor_id', Auth::id() ?? 0)
            ->when($status !== 'semua', fn ($query) => $query->where('status_kelulusan', $status))
            ->when($q !== '', function ($query) use ($q) {
                $query->whereHas('pesertaJadwal.pendaftaran.asesi', function ($u) use ($q) {
                    $u->where('name', 'like', "%{$q}%")
                        ->orWhereHas('asesiProfile', fn ($p) => $p->where('nis_nisn', 'like', "%{$q}%"));
                });
            })
            ->when($skemaF !== '', fn ($query) => $query->whereHas('pesertaJadwal.pendaftaran.skema', fn ($s) => $s->where('nama_skema', $skemaF)))
            ->when($dari !== '', fn ($query) => $query->whereDate('tanggal_penilaian', '>=', $dari))
            ->when($sampai !== '', fn ($query) => $query->whereDate('tanggal_penilaian', '<=', $sampai))
            ->orderByDesc('tanggal_penilaian')
            ->get();

        $fileName = 'riwayat-penilaian-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($out, [
                'Nama Asesi',
                'NIS / NISN',
                'Asal Sekolah / Kelas',
                'Skema Sertifikasi',
                'Tanggal Penilaian',
                'Skor Teori',
                'Skor Praktik',
                'Hasil Keputusan',
            ]);

            foreach ($rows as $pn) {
                $pendaftaran = $pn->pesertaJadwal?->pendaftaran;
                $asesi = $pendaftaran?->asesi;
                $profile = $asesi?->asesiProfile;
                fputcsv($out, [
                    $asesi?->name ?? '-',
                    $this->teks($profile?->nis_nisn),
                    collect([$profile?->asal_sekolah, $profile?->kelas_jurusan])->filter()->implode(' - ') ?: '-',
                    $pendaftaran?->skema?->nama_skema ?? '-',
                    $this->teks($pn->tanggal_penilaian ? Carbon::parse($pn->tanggal_penilaian)->format('d/m/Y') : '-'),
                    $pn->skor_ujian_teori ?? '-',
                    $pn->skor_ujian_praktik ?? '-',
                    $pn->status_kelulusan === 'kompeten' ? 'Kompeten' : 'Belum Kompeten',
                ]);
            }

            fclose($out);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function unduh(int $penilaianId)
    {
        $penilaian = Penilaian::with([
            'pesertaJadwal.pendaftaran.asesi.asesiProfile',
            'pesertaJadwal.pendaftaran.skema',
            'detailUnit.unitKompetensi',
        ])->findOrFail($penilaianId);

        $sertifikat = DB::table('sertifikat')->where('penilaian_id', $penilaian->id)->first();
        if ($sertifikat && $sertifikat->file_path && Storage::disk('public')->exists($sertifikat->file_path)) {
    return response()->download(Storage::disk('public')->path($sertifikat->file_path));
}

        $asesi = $penilaian->pesertaJadwal?->pendaftaran?->asesi;
        $skema = $penilaian->pesertaJadwal?->pendaftaran?->skema;
        $keputusan = $penilaian->status_kelulusan === 'kompeten' ? 'KOMPETEN (K)' : 'BELUM KOMPETEN (BK)';
        $tanggal = $penilaian->tanggal_penilaian ? Carbon::parse($penilaian->tanggal_penilaian)->format('d-m-Y') : '-';

        $lines = [
            'BERITA ACARA / RINGKASAN HASIL ASESMEN KOMPETENSI',
            '====================================================',
            'Nama Asesi       : ' . ($asesi?->name ?? '-'),
            'Skema Sertifikasi: ' . ($skema?->nama_skema ?? '-'),
            'Tanggal Penilaian : ' . $tanggal,
            'Skor Ujian Teori : ' . ($penilaian->skor_ujian_teori ?? '-'),
            'Skor Ujian Praktik: ' . ($penilaian->skor_ujian_praktik ?? '-'),
            'Keputusan Akhir  : ' . $keputusan,
            'Catatan Asesor   : ' . ($penilaian->catatan_asesor ?: '-'),
            '',
            'Rincian Unit Kompetensi:',
        ];

        foreach ($penilaian->detailUnit as $det) {
            $kode = $det->unitKompetensi?->kode_unit ?? '-';
            $judul = $det->unitKompetensi?->judul_unit ?? '-';
            $hasilUnit = $det->hasil === 'kompeten' ? 'K' : ($det->hasil === 'belum_kompeten' ? 'BK' : '-');
            $lines[] = "- [{$hasilUnit}] {$kode} - {$judul}" . ($det->catatan ? " (Catatan: {$det->catatan})" : '');
        }

        $content = implode("\r\n", $lines) . "\r\n";
        $filename = 'berita-acara-penilaian-' . $penilaian->id . '.txt';

        return response($content, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }
}