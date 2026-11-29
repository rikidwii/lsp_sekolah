<?php

namespace App\Http\Controllers\Asesor;

use App\Http\Controllers\Controller;
use App\Models\Pendaftaran;
use App\Models\SkemaSertifikasi;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AsesiController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $status = in_array($request->query('status'), ['menunggu', 'proses', 'selesai'], true)
            ? $request->query('status')
            : 'semua';
        $hasil = in_array($request->query('hasil'), ['kompeten', 'belum_kompeten'], true)
            ? $request->query('hasil')
            : null;
        $skemaF = trim((string) $request->query('skema', ''));
        $tanggalF = trim((string) $request->query('tanggal', ''));

        $baseQuery = Pendaftaran::with([
            'asesi.asesiProfile',
            'skema',
            'pesertaJadwal.jadwal',
            'pesertaJadwal.penilaian',
        ])->whereHas('asesi', fn ($u) => $u->where('role', 'asesi'));

        if ($q !== '') {
            $baseQuery->whereHas('asesi', function ($u) use ($q) {
                $u->where('name', 'like', "%{$q}%")
                    ->orWhereHas('asesiProfile', fn ($p) => $p->where('nis_nisn', 'like', "%{$q}%"));
            });
        }

        if ($skemaF !== '') {
            $baseQuery->whereHas('skema', fn ($s) => $s->where('nama_skema', $skemaF));
        }

        if ($tanggalF !== '') {
            $baseQuery->whereHas('pesertaJadwal.jadwal', fn ($j) => $j->whereDate('tanggal', $tanggalF));
        }

        $query = clone $baseQuery;

        if ($hasil) {
            $query->whereHas('pesertaJadwal.penilaian', fn ($pn) => $pn->where('status_kelulusan', $hasil));
        } elseif ($status === 'selesai') {
            $query->where(function ($w) {
                $w->where('status', 'selesai')
                    ->orWhereHas('pesertaJadwal.penilaian', fn ($pn) => $pn->whereIn('status_kelulusan', ['kompeten', 'belum_kompeten']));
            });
        } elseif ($status === 'proses') {
            $query->whereHas('pesertaJadwal.penilaian', fn ($pn) => $pn->where('status_kelulusan', 'proses'));
        } elseif ($status === 'menunggu') {
            $query->where('status', '!=', 'selesai')
                ->whereDoesntHave('pesertaJadwal.penilaian', fn ($pn) => $pn->whereIn('status_kelulusan', ['kompeten', 'belum_kompeten']));
        }

        $daftarAsesi = $query->orderByDesc('id')->paginate(10)->withQueryString()->through(function (Pendaftaran $p) {
            $asesi = $p->asesi;
            $profile = $asesi?->asesiProfile;
            $pj = $p->pesertaJadwal;
            $jadwal = $pj?->jadwal;
            $penilaian = $pj?->penilaian;

            $statusRow = 'menunggu';
            if ($penilaian?->status_kelulusan === 'kompeten') {
                $statusRow = 'kompeten';
            } elseif ($penilaian?->status_kelulusan === 'belum_kompeten') {
                $statusRow = 'belum_kompeten';
            } elseif ($penilaian?->status_kelulusan === 'proses') {
                $statusRow = 'proses';
            } elseif ($p->status === 'selesai') {
                $statusRow = 'kompeten';
            }

            $jam = ($jadwal?->jam_mulai && $jadwal?->jam_selesai)
                ? substr((string) $jadwal->jam_mulai, 0, 5) . ' - ' . substr((string) $jadwal->jam_selesai, 0, 5)
                : null;

            $urlDetail = route('asesor.penilaian.show', $p->id);

            return (object) [
                'id' => $p->id,
                'nama' => $asesi?->name ?? '-',
                'nis' => $profile?->nis_nisn ?? '-',
                'sekolah' => $profile?->asal_sekolah ?? '-',
                'foto' => $asesi?->foto_profil ? asset('storage/' . $asesi->foto_profil) : null,
                'skema' => $p->skema?->nama_skema,
                'tanggal' => $jadwal?->tanggal,
                'jam' => $jam,
                'ruang' => $jadwal?->lokasi,
                'status' => $statusRow,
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

        $skemaList = SkemaSertifikasi::orderBy('nama_skema')->pluck('nama_skema')->all();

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
        ]);
    }
}