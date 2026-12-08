<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SertifikatRequest;
use App\Models\LogAktivitas;
use App\Models\Sertifikat;
use App\Models\SkemaSertifikasi;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SertifikatController extends Controller
{
    /** Tanggal acuan: tanggal terbit; bila belum terbit, tanggal kelulusan (penilaian). */
    private const TGL = 'COALESCE(sr.tanggal_terbit, p.tanggal_penilaian, DATE(p.created_at))';

    private const PER_HALAMAN = 5;

    private const LABEL = [
        'terbit' => 'Tercetak & Terbit',
        'menunggu' => 'Menunggu Cetak',
        'draf' => 'Draf Tersimpan',
        'dicabut' => 'Dicabut',
        'kedaluwarsa' => 'Kedaluwarsa',
    ];

    public function index(Request $request): View
    {
        $f = $this->filter($request);
        $hari = today()->toDateString();

        // Jumlah per tab mengikuti pencarian, skema, dan tanggal (bukan tab yang sedang dibuka).
        $hitung = $this->dasar($f)
            ->selectRaw("COUNT(*) as semua,
                SUM(sr.id IS NULL OR sr.status = 'draf') as menunggu,
                SUM(sr.status = 'aktif' AND (sr.tanggal_kadaluarsa IS NULL OR sr.tanggal_kadaluarsa >= ?)) as terbit,
                SUM(sr.status IN ('kadaluarsa', 'dicabut') OR (sr.status = 'aktif' AND sr.tanggal_kadaluarsa < ?)) as arsip", [$hari, $hari])
            ->first();

        $baris = $this->daftar($f, $hari)
            ->paginate(self::PER_HALAMAN)
            ->withQueryString()
            ->through(fn ($r) => $this->olah($r, $hari));

        return view('admin.sertifikat.index', [
            'title' => 'Kelola Sertifikat',
            'f' => $f,
            'baris' => $baris,
            'hitung' => [
                'semua' => (int) $hitung->semua,
                'terbit' => (int) $hitung->terbit,
                'menunggu' => (int) $hitung->menunggu,
                'arsip' => (int) $hitung->arsip,
            ],
            'kartu' => $this->kartu(),
            'skemaList' => SkemaSertifikasi::orderBy('nama_skema')->get(['id', 'nama_skema']),
        ]);
    }

    public function ekspor(Request $request): StreamedResponse
    {
        $f = $this->filter($request);
        $hari = today()->toDateString();

        LogAktivitas::create([
            'user_id' => $request->user()->id,
            'aksi' => 'Mengekspor daftar sertifikat (CSV)',
            'deskripsi' => 'Tab '.$f['tab'].($f['dari'] || $f['sampai'] ? ', tanggal '.($f['dari'] ?: '…').' s.d. '.($f['sampai'] ?: '…') : ''),
            'created_at' => now(),
        ]);

        return response()->streamDownload(function () use ($f, $hari) {
            $out = fopen('php://output', 'w');
            $tulis = fn (array $baris) => fputcsv($out, $baris, ';', '"', '\\');

            fwrite($out, "\xEF\xBB\xBF");   // BOM agar Excel membaca UTF-8
            fwrite($out, "sep=;\r\n");      // agar Excel memakai titik koma sebagai pemisah

           $tulis(['No', 'Nama Asesi', 'NIS/NISN', 'Asal Sekolah', 'Skema', 'Kode Skema', 'Status', 'Tanggal Terbit', 'Berlaku Hingga', 'Nomor Sertifikat']);

                $no = 0;
                foreach ($this->daftar($f, $hari)->cursor() as $r) {
                    $tulis(array_map([$this, 'aman'], [
                        ++$no,
                        $r->asesi,
                        $r->nis_nisn,
                        $r->asal_sekolah,
                        $r->nama_skema,
                        $r->kode_skema,
                        self::LABEL[$this->olah($r, $hari)['status']],
                        $r->tanggal_terbit,
                        $r->tanggal_kadaluarsa,
                        $r->nomor_sertifikat,
                    ]));
                }

                fclose($out);
        }, 'sertifikat-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function create(Request $request): View
    {
        return view('admin.sertifikat.form', $this->dataForm(new Sertifikat, 'create', (int) $request->query('penilaian') ?: null));
    }

    public function store(SertifikatRequest $request): RedirectResponse
    {
        $penilaianId = (int) $request->input('penilaian_id');

        $pen = DB::table('penilaian as p')
            ->join('peserta_jadwal as pj', 'pj.id', '=', 'p.peserta_jadwal_id')
            ->join('pendaftaran as pd', 'pd.id', '=', 'pj.pendaftaran_id')
            ->where('p.id', $penilaianId)
            ->first(['pd.asesi_id', 'pd.skema_id']);

        $sertifikat = new Sertifikat([
            'penilaian_id' => $penilaianId,
            'asesi_id' => $pen->asesi_id,
            'skema_id' => $pen->skema_id,
        ]);

        [$fileLama, $statusLama] = DB::transaction(fn () => $this->simpan($sertifikat, $request));

        if ($fileLama) {
            Storage::disk('public')->delete($fileLama);
        }

        return redirect()->route('admin.sertifikat.index')->with('success', $this->pesan($sertifikat, $statusLama));
    }

    public function edit(Sertifikat $sertifikat): View
    {
        return view('admin.sertifikat.form', $this->dataForm($sertifikat, 'edit'));
    }

    public function update(SertifikatRequest $request, Sertifikat $sertifikat): RedirectResponse
    {
        [$fileLama, $statusLama] = DB::transaction(fn () => $this->simpan($sertifikat, $request));

        if ($fileLama) {
            Storage::disk('public')->delete($fileLama);
        }

        return redirect()->route('admin.sertifikat.index')->with('success', $this->pesan($sertifikat, $statusLama));
    }

    public function destroy(Sertifikat $sertifikat): RedirectResponse
    {
        if ($sertifikat->status !== 'draf') {
            return back()->with('error', 'Hanya draf sertifikat yang dapat dihapus. Sertifikat yang sudah terbit dicabut lewat halaman edit.');
        }

        $file = $sertifikat->file_path;
        $sertifikat->delete();

        if ($file) {
            Storage::disk('public')->delete($file);
        }

        return redirect()->route('admin.sertifikat.index')->with('success', 'Draf sertifikat dihapus.');
    }

    // ------------------------------------------------------------------ simpan

    /** @return array{0: ?string, 1: ?string} berkas lama yang harus dihapus, dan status sebelumnya */
    private function simpan(Sertifikat $s, SertifikatRequest $r): array
    {
        $statusLama = $s->exists ? $s->status : null;
        $fileLama = null;

        $s->nomor_sertifikat = $r->filled('nomor_sertifikat') ? trim((string) $r->input('nomor_sertifikat')) : null;
        $s->tanggal_terbit = $r->input('tanggal_terbit') ?: null;
        $s->tanggal_kadaluarsa = $r->input('tanggal_kadaluarsa') ?: null;

        if ($r->hasFile('berkas')) {
            $f = $r->file('berkas');
            $ukuran = (int) ceil($f->getSize() / 1024);
            $checksum = hash_file('sha256', $f->getRealPath());

            $fileLama = $s->file_path;
            $s->file_path = $f->store('sertifikat', 'public');
            $s->file_nama = mb_substr($f->getClientOriginalName(), 0, 255);
            $s->file_ukuran_kb = $ukuran;
            $s->file_checksum = $checksum;
        }

        $dicabut = $statusLama !== null && $statusLama !== 'draf' && $r->input('status') === 'dicabut';
        $s->status = $dicabut ? 'dicabut' : ($r->publikasi() ? 'aktif' : 'draf');

        if ($s->status === 'aktif' && in_array($statusLama, [null, 'draf'], true)) {
            $s->diterbitkan_oleh = $r->user()->id;
        }

        $s->save();
        $this->kabari($s, $statusLama);

        return [$fileLama, $statusLama];
    }

    private function kabari(Sertifikat $s, ?string $lama): void
    {
        $skema = DB::table('skema_sertifikasi')->where('id', $s->skema_id)->value('nama_skema');

        $kirim = fn (string $judul, string $pesan, string $jenis) => DB::table('notifikasi')->insert([
            'user_id' => $s->asesi_id,
            'judul' => $judul,
            'pesan' => $pesan,
            'jenis' => $jenis,
            'is_read' => false,
            'created_at' => now(),
        ]);

        if ($s->status === 'aktif' && in_array($lama, [null, 'draf'], true)) {
            $kirim('Sertifikat Kompetensi Terbit', "Sertifikat kompetensi {$skema} Anda telah terbit. Anda dapat melihatnya di menu Sertifikat Saya.", 'success');
        } elseif ($s->status === 'dicabut' && $lama !== 'dicabut') {
            $kirim('Sertifikat Dicabut', "Sertifikat kompetensi {$skema} Anda dicabut oleh admin LSP. Hubungi admin LSP untuk informasi lebih lanjut.", 'error');
        }
    }

    private function pesan(Sertifikat $s, ?string $lama): string
    {
        return match (true) {
            $s->status === 'draf' => 'Draf sertifikat disimpan.',
            $s->status === 'dicabut' => 'Sertifikat dicabut.',
            in_array($lama, [null, 'draf'], true) => 'Sertifikat diterbitkan dan langsung tampil di portal asesi.',
            default => 'Sertifikat berhasil diperbarui.',
        };
    }

    // ------------------------------------------------------------------ data form

    private function dataForm(Sertifikat $s, string $mode, ?int $pilih = null): array
    {
        $berkas = null;

        if ($s->exists && $s->file_path) {
            $berkas = [
                'url' => asset('storage/'.$s->file_path),
                'nama' => $s->file_nama ?: basename($s->file_path),
                'ukuran' => $s->file_ukuran_kb,
                'checksum' => $s->file_checksum,
                'ext' => strtolower(pathinfo($s->file_path, PATHINFO_EXTENSION)),
            ];
        }

        return [
            'title' => $mode === 'edit' ? 'Edit Sertifikat' : 'Tambah Sertifikat',
            'mode' => $mode,
            'sertifikat' => $s,
            'kandidat' => $this->kandidat($mode === 'edit' ? (int) $s->penilaian_id : null),
            'pilih' => $mode === 'edit' ? (int) $s->penilaian_id : $pilih,
            'berkas' => $berkas,
        ];
    }

    /** Asesi kompeten yang belum punya sertifikat (atau satu penilaian tertentu saat edit). */
    private function kandidat(?int $khusus): array
    {
        $skor = fn ($v) => $v === null ? '-' : number_format((float) $v, 1, ',', '.');
        $tgl = fn ($v) => $v ? Carbon::parse($v)->locale('id')->translatedFormat('d F Y') : '-';

        return DB::table('penilaian as p')
            ->join('peserta_jadwal as pj', 'pj.id', '=', 'p.peserta_jadwal_id')
            ->join('jadwal_asesmen as j', 'j.id', '=', 'pj.jadwal_id')
            ->join('pendaftaran as pd', 'pd.id', '=', 'pj.pendaftaran_id')
            ->join('users as ua', 'ua.id', '=', 'pd.asesi_id')
            ->leftJoin('asesi_profiles as ap', 'ap.user_id', '=', 'ua.id')
            ->join('skema_sertifikasi as s', 's.id', '=', 'pd.skema_id')
            ->leftJoin('sertifikat as sr', 'sr.penilaian_id', '=', 'p.id')
            ->where('p.status_kelulusan', 'kompeten')
            ->when($khusus, fn (Builder $q, $id) => $q->where('p.id', $id), fn (Builder $q) => $q->whereNull('sr.id'))
            ->orderBy('ua.name')
            ->get([
                'p.id', 'ua.name as nama', 'ap.nis_nisn', 'ap.kelas_jurusan', 'ap.asal_sekolah',
                's.nama_skema', 's.kode_skema', 's.jenis_skema',
                'p.skor_ujian_teori', 'p.skor_ujian_praktik', 'p.tanggal_penilaian', 'j.tanggal as tanggal_jadwal',
            ])
            ->map(fn ($r) => [
                'id' => (int) $r->id,
                'nama' => $r->nama,
                'nis' => $r->nis_nisn,
                'kelas' => $r->kelas_jurusan,
                'sekolah' => $r->asal_sekolah,
                'skema' => $r->nama_skema,
                'kode' => $r->kode_skema,
                'jenis' => $r->jenis_skema === 'kkni' ? 'KKNI' : ucfirst((string) $r->jenis_skema),
                'teori' => $skor($r->skor_ujian_teori),
                'praktik' => $skor($r->skor_ujian_praktik),
                'pelaksanaan' => $tgl($r->tanggal_jadwal),
                'kelulusan' => $tgl($r->tanggal_penilaian),
            ])
            ->values()
            ->all();
    }

    // ------------------------------------------------------------------ daftar

    private function filter(Request $r): array
    {
        $teks = fn (string $k) => is_string($r->query($k)) ? trim($r->query($k)) : '';

        $skema = $r->query('skema');
        $dari = $this->tanggal($r->query('dari'));
        $sampai = $this->tanggal($r->query('sampai'));

        if ($dari && $sampai && $dari > $sampai) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        return [
            'q' => mb_substr($teks('q'), 0, 100),
            'skema' => is_scalar($skema) ? ((int) $skema ?: null) : null,
            'dari' => $dari,
            'sampai' => $sampai,
            'tab' => in_array($teks('tab'), ['terbit', 'menunggu', 'arsip'], true) ? $teks('tab') : 'semua',
            'urut' => $teks('urut') === 'nama' ? 'nama' : 'terbaru',
        ];
    }

    private function tanggal(mixed $v): ?string
    {
        if (! is_string($v) || ! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m)) {
            return null;
        }

        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $v : null;
    }

    /** Setiap asesi yang dinyatakan kompeten adalah satu baris, dengan atau tanpa sertifikat. */
    private function dasar(array $f): Builder
    {
        return DB::table('penilaian as p')
            ->join('peserta_jadwal as pj', 'pj.id', '=', 'p.peserta_jadwal_id')
            ->join('pendaftaran as pd', 'pd.id', '=', 'pj.pendaftaran_id')
            ->join('users as ua', 'ua.id', '=', 'pd.asesi_id')
            ->leftJoin('asesi_profiles as ap', 'ap.user_id', '=', 'ua.id')
            ->join('skema_sertifikasi as s', 's.id', '=', 'pd.skema_id')
            ->leftJoin('sertifikat as sr', 'sr.penilaian_id', '=', 'p.id')
            ->where('p.status_kelulusan', 'kompeten')
            ->when($f['q'] !== '', function (Builder $q) use ($f) {
                $like = '%'.addcslashes($f['q'], '%_\\').'%';

                $q->where(fn (Builder $w) => $w
                    ->where('ua.name', 'like', $like)
                    ->orWhere('ap.nis_nisn', 'like', $like)
                    ->orWhere('sr.nomor_sertifikat', 'like', $like)
                    ->orWhere('s.nama_skema', 'like', $like));
            })
            ->when($f['skema'], fn (Builder $q, $id) => $q->where('pd.skema_id', $id))
            ->when($f['dari'], fn (Builder $q, $d) => $q->whereRaw(self::TGL.' >= ?', [$d]))
            ->when($f['sampai'], fn (Builder $q, $d) => $q->whereRaw(self::TGL.' <= ?', [$d]));
    }

    private function tab(Builder $q, string $tab, string $hari): Builder
    {
        return match ($tab) {
            'menunggu' => $q->where(fn (Builder $w) => $w->whereNull('sr.id')->orWhere('sr.status', 'draf')),
            'terbit' => $q->where('sr.status', 'aktif')
                ->where(fn (Builder $w) => $w->whereNull('sr.tanggal_kadaluarsa')->orWhere('sr.tanggal_kadaluarsa', '>=', $hari)),
            'arsip' => $q->where(fn (Builder $w) => $w
                ->whereIn('sr.status', ['kadaluarsa', 'dicabut'])
                ->orWhere(fn (Builder $x) => $x->where('sr.status', 'aktif')->where('sr.tanggal_kadaluarsa', '<', $hari))),
            default => $q,
        };
    }

    private function daftar(array $f, string $hari): Builder
    {
        return $this->tab($this->dasar($f), $f['tab'], $hari)
            ->selectRaw(self::TGL.' as tgl')
            ->addSelect([
                'p.id as penilaian_id', 'ua.name as asesi', 'ap.nis_nisn', 'ap.asal_sekolah',
                's.nama_skema', 's.kode_skema', 's.jenis_skema',
                'sr.id as sertifikat_id', 'sr.nomor_sertifikat', 'sr.tanggal_terbit', 'sr.tanggal_kadaluarsa',
                'sr.status as status_sr', 'sr.file_path',
            ])
            ->when(
                $f['urut'] === 'nama',
                fn (Builder $q) => $q->orderBy('ua.name')->orderByDesc('p.id'),
                fn (Builder $q) => $q->orderByDesc('tgl')->orderByDesc('p.id')
            );
    }

    private function olah(object $r, string $hari): array
    {
        $status = match (true) {
            $r->sertifikat_id === null => 'menunggu',
            $r->status_sr === 'draf' => 'draf',
            $r->status_sr === 'dicabut' => 'dicabut',
            $r->status_sr === 'kadaluarsa',
            $r->status_sr === 'aktif' && $r->tanggal_kadaluarsa !== null && $r->tanggal_kadaluarsa < $hari => 'kedaluwarsa',
            default => 'terbit',
        };

        $fmt = fn ($v) => $v ? Carbon::parse($v)->locale('id')->translatedFormat('d M Y') : null;

        return [
            'penilaian_id' => (int) $r->penilaian_id,
            'sertifikat_id' => $r->sertifikat_id ? (int) $r->sertifikat_id : null,
            'asesi' => $r->asesi,
            'nis' => $r->nis_nisn,
            'sekolah' => $r->asal_sekolah,
            'skema' => $r->nama_skema,
            'kode' => $r->kode_skema,
            'jenis' => $r->jenis_skema === 'kkni' ? 'KKNI' : ucfirst((string) $r->jenis_skema),
            'nomor' => $r->nomor_sertifikat,
            'terbit' => $fmt($r->tanggal_terbit),
            'berlaku' => $fmt($r->tanggal_kadaluarsa),
            'status' => $status,
            'url_berkas' => $r->file_path ? asset('storage/'.$r->file_path) : null,
        ];
    }

    private function kartu(): array
    {
        $hari = today();
        $tahun = $hari->year;

        $terbit = fn (string $dari, string $sampai) => DB::table('sertifikat')
            ->where('status', '!=', 'draf')
            ->whereBetween('tanggal_terbit', [$dari, $sampai])
            ->count();

        $skrg = $terbit($tahun.'-01-01', $hari->toDateString());
        $lalu = $terbit(($tahun - 1).'-01-01', $hari->copy()->subYear()->toDateString());

        $antrean = DB::table('penilaian as p')
            ->leftJoin('sertifikat as sr', 'sr.penilaian_id', '=', 'p.id')
            ->where('p.status_kelulusan', 'kompeten')
            ->where(fn (Builder $q) => $q->whereNull('sr.id')->orWhere('sr.status', 'draf'))
            ->count();

        $k = DB::table('penilaian as p')
            ->join('peserta_jadwal as pj', 'pj.id', '=', 'p.peserta_jadwal_id')
            ->join('pendaftaran as pd', 'pd.id', '=', 'pj.pendaftaran_id')
            ->whereIn('p.status_kelulusan', ['kompeten', 'belum_kompeten'])
            ->selectRaw("COUNT(*) as total, SUM(p.status_kelulusan = 'kompeten') as kompeten, COUNT(DISTINCT pd.skema_id) as skema")
            ->first();

        $pct = $lalu > 0 ? round(($skrg - $lalu) / $lalu * 100, 1) : null;

        return [
            'tahun' => $tahun,
            'terbit' => $skrg,
            'tumbuh' => $pct,
            'antrean' => $antrean,
            'persen' => (int) $k->total > 0 ? round((int) $k->kompeten / (int) $k->total * 100) : 0,
            'skema' => (int) $k->skema,
        ];
    }

    /** Mencegah CSV injection: sel yang diawali = + - @ dibaca Excel sebagai rumus. */
    private function aman(mixed $v): mixed
    {
        return is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v;
    }
}