<?php

namespace App\Http\Controllers\Asesi;

use App\Http\Controllers\Controller;
use App\Models\Pendaftaran;
use App\Support\TahapPendaftaran;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class HasilController extends Controller
{
    private const PASS = 75;            // ambang batas kelulusan
    private const BOBOT_TEORI = 0.3;    // skor akhir = teori 30% + praktik 70%
    private const BOBOT_PRAKTIK = 0.7;

    public function index(Request $request): View
    {
        $hasil = $this->data($request);
        $lulus = $hasil->where('status', 'K');

        return view('asesi.hasil.index', [
            'title' => 'Hasil & Kelulusan',
            'hasil' => $hasil,
            'stat'  => [
                'total'      => $hasil->count(),
                'lulus'      => $lulus->count(),
                'belum'      => $hasil->count() - $lulus->count(),
                'persen'     => $hasil->count() ? round($lulus->count() / $hasil->count() * 100, 1) : 0,
                'rata'       => $hasil->count() ? round($hasil->avg('skor'), 1) : 0,
                'sertifikat' => $lulus->whereNotNull('no_sertifikat')->count(),   // sertifikat sudah terbit
                'menunggu'   => $lulus->whereNull('no_sertifikat')->count(),      // kompeten, sertifikat belum terbit
            ],
            'jurusan' => $hasil->pluck('jurusan')->unique()->values(),
        ]);
    }

    public function show(Request $request, int $id): View
    {
        $h = $this->data($request)->firstWhere('id', $id);
        abort_if(! $h, 404);

        return view('asesi.hasil.show', ['title' => 'Hasil & Kelulusan', 'h' => $h, 'pass' => self::PASS]);
    }

    /** Unduh Transkrip Nilai (PDF), template: resources/views/asesi/skema/transkrip.blade.php */
    public function transkrip(Request $request, int $id)
    {
        $h = $this->data($request)->firstWhere('id', $id);
        abort_if(! $h, 404);

        $user = $request->user();

        $hasil = [
            'asesi' => [
                'nama'  => $user->name,
                'nis'   => $user->asesiProfile?->nis_nisn ?? '-',
                'kelas' => $user->asesiProfile?->kelas_jurusan ?? '-',
            ],
            'skema' => [
                'nama' => $h->nama, 'kode' => $h->kode, 'jenis' => $h->jenis, 'no_registrasi' => $h->no_registrasi,
            ],
            'asesor'  => $h->asesor,
            'tanggal' => $h->tanggal_uji->copy()->locale('id')->translatedFormat('d F Y'),
            'teori'   => ['skor' => $h->teori,   'passing' => self::PASS],
            'praktik' => ['skor' => $h->praktik, 'passing' => self::PASS],
            'rekomendasi' => $h->status,
            'units' => $h->units->map(fn ($u) => [
                'kode' => $u->kode, 'judul' => $u->judul, 'standar' => 'Standar SKKNI',
                'kuk'  => [[
                    'no' => $u->no . '.1', 'judul' => $u->judul, 'kriteria' => $u->kriteria,
                    'hasil' => $u->hasil, 'catatan' => $u->catatan, 'bukti' => $u->bukti,
                ]],
            ])->all(),
        ];

        $file = 'Transkrip-' . $h->kode . '.pdf';

        if (class_exists(Pdf::class)) {
            return Pdf::loadView('asesi.skema.transkrip', ['hasil' => $hasil])->setPaper('a4')->download($file);
        }

        return view('asesi.skema.transkrip', ['hasil' => $hasil]);
    }

    /**
     * Semua pendaftaran milik asesi yang sudah diputuskan asesor (kompeten / belum kompeten),
     * dipetakan ke objek yang dipakai view. id = id pendaftaran.
     */
    private function data(Request $request): Collection
    {
        $user = $request->user();

        $daftar = Pendaftaran::with([
                'skema.unit',
                'pesertaJadwal.jadwal',
                'pesertaJadwal.penilaian.asesor',
                'pesertaJadwal.penilaian.sertifikat',
                'pesertaJadwal.penilaian.detailUnit',
            ])
            ->where('asesi_id', $user->id)
            ->whereHas('pesertaJadwal.penilaian', fn ($q) => $q->whereIn('status_kelulusan', ['kompeten', 'belum_kompeten']))
            ->get();

        $lv = function (int $v) {
            [$label, $tone] = match (true) {
                $v >= 90        => ['Tercapai Sempurna', 'green'],
                $v >= 80        => ['Tercapai', 'green'],
                $v >= self::PASS => ['Tercapai Batas Minimal', 'amber'],
                default         => ['Belum Memenuhi Ambang Kelulusan (Min. ' . self::PASS . ')', 'red'],
            };

            return (object) compact('label', 'tone');
        };

        $rows = $daftar->map(function ($p) use ($lv) {
            $nilai  = $p->pesertaJadwal->penilaian;
            $jadwal = $p->pesertaJadwal->jadwal;
            $ok     = $nilai->status_kelulusan === 'kompeten';
            $tipe   = ['klaster' => 'Klaster', 'okupasi' => 'Okupasi', 'kkni' => 'KKNI'][strtolower((string) ($p->skema->jenis_skema ?? 'klaster'))] ?? 'Klaster';
            $teori  = (float) $nilai->skor_ujian_teori;
            $praktik = (float) $nilai->skor_ujian_praktik;
            $sert   = $ok ? TahapPendaftaran::sertifikatTerbit($p) : null;
            $asesor = $nilai->asesor?->name ?? '-';

            // Rincian K/BK per unit dari detail_penilaian_unit (diisi asesor).
            // Unit yang belum diisi asesor mengikuti keputusan akhir (kompeten = K, belum kompeten = BK).
            $detail = $nilai->detailUnit->keyBy('unit_kompetensi_id');
            $units = $p->skema->unit->values()->map(function ($u, $i) use ($detail, $ok) {
                $d = $detail->get($u->id);
                $hasilUnit = $d?->hasil
                    ? ($d->hasil === 'kompeten' ? 'K' : 'BK')
                    : ($ok ? 'K' : 'BK');

                return (object) [
                    'no' => $i + 1, 'kode' => $u->kode_unit, 'judul' => $u->judul_unit,
                    'kriteria' => $u->standar_rujukan, 'hasil' => $hasilUnit,
                    'catatan' => $d?->catatan, 'bukti' => $d?->bukti_file ? basename($d->bukti_file) : null,
                ];
            });

            return [
                'id'            => $p->id,
                'status'        => $ok ? 'K' : 'BK',
                'terkini'       => false,
                'level'         => strtoupper($tipe),
                'jenis'         => $tipe,
                'kode'          => $p->skema->kode_skema,
                'nama'          => $p->skema->nama_skema,
                'jurusan'       => $p->skema->kategori ?: 'Umum',
                'tanggal_uji'   => ($nilai->tanggal_penilaian ?? $jadwal?->tanggal ?? $p->tanggal_daftar)->copy(),
                'tuk'           => $jadwal?->lokasi ?? '-',
                'asesor'        => $asesor,
                'asesor_reg'    => null,
                'pleno'         => null,
                'catatan'       => $nilai->catatan_asesor ?: 'Tidak ada catatan dari asesor.',
                'teori'         => $teori,
                'praktik'       => $praktik,
                'ket_teori'     => null,
                'ket_praktik'   => null,
                'no_registrasi' => $p->kode_pendaftaran,
                'no_sertifikat' => $sert?->nomor_sertifikat,
                'aktif_sampai'  => $sert?->tanggal_kadaluarsa?->locale('id')->translatedFormat('F Y'),
                'url_sertifikat' => ($sert && $sert->file_path) ? route('asesi.skema.sertifikat', ['kode' => $p->skema->kode_skema]) : null,
                'url_ulang'     => $ok ? null : route('asesi.skema.daftar'),   // skema ini tidak bisa diulang; hanya bisa daftar skema lain
                'units'         => $units,
                'skor'          => round($teori * self::BOBOT_TEORI + $praktik * self::BOBOT_PRAKTIK, 1),
                'teori_info'    => $lv((int) round($teori)),
                'praktik_info'  => $lv((int) round($praktik)),
                'unit_k'        => $units->where('hasil', 'K')->count(),
                'unit_bk'       => $units->where('hasil', 'BK')->count(),
                'inisial'       => collect(preg_split('/[\s.,]+/', preg_replace('/^(Dr|Dra|Ir|Drs|Bpk|Ibu)\.?\s*/i', '', $asesor)))
                                    ->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode(''),
            ];
        })->sortByDesc(fn ($r) => $r['tanggal_uji']->format('Y-m-d') . str_pad((string) $r['id'], 10, '0', STR_PAD_LEFT))->values();

        // yang paling baru ditandai "Terkini"
        return $rows->map(fn ($r, $i) => (object) array_merge($r, ['terkini' => $i === 0]))->values();
    }
}