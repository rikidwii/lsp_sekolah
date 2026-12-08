<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\JadwalRequest;
use App\Models\JadwalAsesmen;
use App\Models\Pendaftaran;
use App\Models\PesertaJadwal;
use App\Models\SkemaSertifikasi;
use App\Models\TempatUji;
use App\Models\User;
use App\Services\JadwalAsesmenService;
use Carbon\CarbonPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class JadwalAsesmenController extends Controller
{
    public function index(Request $request): View
    {
        $tampilan = in_array($request->query('tampilan'), ['bulan', 'minggu', 'daftar'], true) ? $request->query('tampilan') : 'bulan';
        $ref = $this->tanggalRef($request->query('tanggal'));
        $fSkema = $request->integer('skema') ?: null;
        $fTuk = $request->integer('tuk') ?: null;

        [$mulai, $akhir] = match ($tampilan) {
            'minggu' => [$ref->copy()->startOfWeek(Carbon::MONDAY), $ref->copy()->endOfWeek(Carbon::SUNDAY)],
            'daftar' => [$ref->copy()->startOfMonth(), $ref->copy()->endOfMonth()],
            default => [$ref->copy()->startOfMonth()->startOfWeek(Carbon::MONDAY), $ref->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY)],
        };

        $items = JadwalAsesmen::with(['skema:id,kode_skema,nama_skema,kategori', 'asesor:id,name', 'pendamping:id,name', 'tempatUji:id,nama'])
            ->withCount('peserta')
            ->whereBetween('tanggal', [$mulai->toDateString(), $akhir->toDateString()])
            ->when($tampilan !== 'daftar', fn ($q) => $q->where('status', '!=', 'dibatalkan'))
            ->when($fSkema, fn ($q) => $q->where('skema_id', $fSkema))
            ->when($fTuk, fn ($q) => $q->where('tempat_uji_id', $fTuk))
            ->orderBy('tanggal')
            ->orderBy('jam_mulai')
            ->get();

        $hari = $tampilan === 'daftar'
            ? collect()
            : collect(CarbonPeriod::create($mulai->toDateString(), $akhir->toDateString()));

        [$prev, $next] = $tampilan === 'minggu'
            ? [$ref->copy()->subWeek(), $ref->copy()->addWeek()]
            : [$ref->copy()->startOfMonth()->subMonthNoOverflow(), $ref->copy()->startOfMonth()->addMonthNoOverflow()];

        $judul = $tampilan === 'minggu'
            ? $mulai->copy()->locale('id')->translatedFormat('j M').' – '.$akhir->copy()->locale('id')->translatedFormat('j M Y')
            : $ref->copy()->locale('id')->translatedFormat('F Y');

        return view('admin.jadwal.index', [
            'title' => 'Kelola Jadwal Asesmen',
            'tampilan' => $tampilan,
            'ref' => $ref,
            'fSkema' => $fSkema,
            'fTuk' => $fTuk,
            'items' => $items,
            'perHari' => $items->groupBy(fn ($j) => $j->tanggal->toDateString()),
            'hari' => $hari,
            'judul' => $judul,
            'prev' => $prev->toDateString(),
            'next' => $next->toDateString(),
            'stats' => $this->statistik(),
            'ringkasStatus' => JadwalAsesmen::query()->select('status', DB::raw('count(*) as total'))->groupBy('status')->pluck('total', 'status'),
            'skemaList' => SkemaSertifikasi::orderBy('nama_skema')->get(['id', 'nama_skema']),
            'tukList' => TempatUji::orderBy('nama')->get(['id', 'nama']),
            'kategoriList' => SkemaSertifikasi::KATEGORI,
        ]);
    }

    public function create(Request $request): View
    {
        $jadwal = new JadwalAsesmen([
            'kategori' => 'reguler', 'sesi' => 'pagi', 'jam_mulai' => '08:00', 'jam_selesai' => '12:00',
            'moda' => 'offline', 'kuota' => 20,
            'kirim_undangan' => true, 'terbitkan_surat_tugas' => true, 'tampilkan_banner' => true,
        ]);

        if ($request->filled('tanggal')) {
            $jadwal->tanggal = $this->tanggalRef($request->query('tanggal'));
        }

        return view('admin.jadwal.form', $this->dataForm($jadwal, 'create'));
    }

    public function store(JadwalRequest $request, JadwalAsesmenService $service): RedirectResponse
    {
        $jadwal = $service->simpan(new JadwalAsesmen, $request->jadwalData(), $request->pendaftaranIds(), $request->terbitkan(), $request->user()->id);

        return redirect()
            ->route('admin.jadwal.index', ['tanggal' => $jadwal->tanggal->toDateString()])
            ->with('success', $jadwal->status === 'terbit' ? 'Jadwal asesmen berhasil diterbitkan.' : 'Jadwal asesmen disimpan sebagai draf.');
    }

    public function edit(JadwalAsesmen $jadwal): View|RedirectResponse
    {
        if (! $jadwal->bisaDiubah()) {
            return redirect()->route('admin.jadwal.index')->with('error', 'Sesi yang sudah selesai atau dibatalkan tidak dapat diubah.');
        }

        return view('admin.jadwal.form', $this->dataForm($jadwal, 'edit'));
    }

    public function update(JadwalRequest $request, JadwalAsesmen $jadwal, JadwalAsesmenService $service): RedirectResponse
    {
        if (! $jadwal->bisaDiubah()) {
            return redirect()->route('admin.jadwal.index')->with('error', 'Sesi yang sudah selesai atau dibatalkan tidak dapat diubah.');
        }

        $service->simpan($jadwal, $request->jadwalData(), $request->pendaftaranIds(), $request->terbitkan(), $request->user()->id);

        return redirect()
            ->route('admin.jadwal.index', ['tanggal' => $jadwal->tanggal->toDateString()])
            ->with('success', $jadwal->status === 'terbit' ? 'Jadwal asesmen berhasil diperbarui.' : 'Draf jadwal asesmen berhasil disimpan.');
    }

    public function batal(JadwalAsesmen $jadwal, JadwalAsesmenService $service): RedirectResponse
    {
        if (! $jadwal->bisaDiubah()) {
            return redirect()->route('admin.jadwal.index')->with('error', 'Sesi ini sudah selesai atau sudah dibatalkan.');
        }

        $service->batalkan($jadwal);

        return redirect()
            ->route('admin.jadwal.index', ['tanggal' => $jadwal->tanggal->toDateString()])
            ->with('success', 'Sesi asesmen dibatalkan. Asesi yang terdaftar kembali ke antrean penjadwalan.');
    }

    private function tanggalRef(?string $nilai): Carbon
    {
        try {
            return $nilai ? Carbon::createFromFormat('Y-m-d', $nilai)->startOfDay() : today();
        } catch (\Throwable) {
            return today();
        }
    }

    private function statistik(): array
    {
        $aktif = fn () => JadwalAsesmen::where('status', '!=', 'dibatalkan');
        $bulanIni = $aktif()
            ->whereBetween('tanggal', [today()->startOfMonth()->toDateString(), today()->endOfMonth()->toDateString()])
            ->get(['id', 'skema_id', 'asesor_id', 'asesor_pendamping_id']);

        $bulanLalu = today()->subMonthNoOverflow();
        $jumlahLalu = $aktif()
            ->whereBetween('tanggal', [$bulanLalu->copy()->startOfMonth()->toDateString(), $bulanLalu->copy()->endOfMonth()->toDateString()])
            ->count();

        $mendatang = $aktif()->where('tanggal', '>=', today()->toDateString())->withCount('peserta')->get();
        $kuota = (int) $mendatang->sum('kuota');
        $asesi = (int) $mendatang->sum('peserta_count');

        $terdekat = JadwalAsesmen::with(['skema:id,kode_skema,nama_skema', 'tempatUji:id,nama'])
            ->where('status', 'terbit')
            ->where(function ($q) {
                $q->where('tanggal', '>', today()->toDateString())
                    ->orWhere(fn ($w) => $w->where('tanggal', today()->toDateString())->where('jam_selesai', '>=', now()->format('H:i:s')));
            })
            ->orderBy('tanggal')
            ->orderBy('jam_mulai')
            ->first();

        return [
            'sesi' => $bulanIni->count(),
            'selisih' => $bulanIni->count() - $jumlahLalu,
            'skema' => $bulanIni->pluck('skema_id')->unique()->count(),
            'asesor' => $bulanIni->pluck('asesor_id')->merge($bulanIni->pluck('asesor_pendamping_id'))->filter()->unique()->count(),
            'asesor_total' => User::where('role', 'asesor')->where('status', 'aktif')
                ->whereHas('asesorProfile', fn ($q) => $q->where('status_verifikasi', 'disetujui'))->count(),
            'asesi' => $asesi,
            'kuota' => $kuota,
            'persen' => $kuota > 0 ? (int) round($asesi / $kuota * 100) : 0,
            'terdekat' => $terdekat,
        ];
    }

    public function ekspor(Request $request): StreamedResponse
{
    $ref = $this->tanggalRef($request->query('tanggal'));
    $fSkema = $request->integer('skema') ?: null;
    $fTuk = $request->integer('tuk') ?: null;

    $items = JadwalAsesmen::with(['skema:id,kode_skema,nama_skema', 'asesor:id,name', 'pendamping:id,name', 'tempatUji:id,nama'])
        ->withCount('peserta')
        ->whereBetween('tanggal', [$ref->copy()->startOfMonth()->toDateString(), $ref->copy()->endOfMonth()->toDateString()])
        ->when($fSkema, fn ($q) => $q->where('skema_id', $fSkema))
        ->when($fTuk, fn ($q) => $q->where('tempat_uji_id', $fTuk))
        ->orderBy('tanggal')
        ->orderBy('jam_mulai')
        ->get();

    $status = ['draft' => 'Draf', 'terbit' => 'Terbit', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'];

    return response()->streamDownload(function () use ($items, $status) {
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // BOM supaya Excel membaca UTF-8
        $baris = fn (array $r) => fputcsv($out, $r, ';', '"', '');

        $baris(['Tanggal', 'Jam Mulai', 'Jam Selesai', 'Kode Skema', 'Skema', 'Kategori', 'Tempat Uji (TUK)',
                'Moda', 'Asesor Utama', 'Asesor Pendamping', 'Jumlah Asesi', 'Kuota', 'Status']);

        foreach ($items as $j) {
            $baris([
                $j->tanggal->format('d/m/Y'),
                substr($j->jam_mulai, 0, 5),
                substr($j->jam_selesai, 0, 5),
                $j->skema?->kode_skema,
                $j->skema?->nama_skema,
                JadwalAsesmen::KATEGORI[$j->kategori]['label'] ?? $j->kategori,
                $j->tempatUji?->nama ?? $j->lokasi,
                JadwalAsesmen::MODA[$j->moda] ?? $j->moda,
                $j->asesor?->name ?? '-',
                $j->pendamping?->name ?? '-',
                $j->peserta_count,
                $j->kuota,
                $status[$j->status_tampil] ?? $j->status_tampil,
            ]);
        }

        fclose($out);
    }, 'jadwal-asesmen-'.$ref->format('Y-m').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
}
    private function dataForm(JadwalAsesmen $jadwal, string $mode): array
    {
        $skema = SkemaSertifikasi::query()
            ->where(fn ($q) => $q->where('status', 'aktif')->when($jadwal->skema_id, fn ($w) => $w->orWhere('id', $jadwal->skema_id)))
            ->withCount('unitKompetensi')
            ->with('asesor:id')
            ->orderBy('nama_skema')
            ->get();

        $tuk = TempatUji::query()
            ->where(fn ($q) => $q->where('status', 'aktif')->when($jadwal->tempat_uji_id, fn ($w) => $w->orWhere('id', $jadwal->tempat_uji_id)))
            ->orderBy('nama')
            ->get();

        $diampu = DB::table('skema_asesor')->select('asesor_id', DB::raw('count(*) as total'))->groupBy('asesor_id')->pluck('total', 'asesor_id');

        $asesor = User::where('role', 'asesor')->where('status', 'aktif')
            ->whereHas('asesorProfile', fn ($q) => $q->where('status_verifikasi', 'disetujui'))
            ->with('asesorProfile.kompetensi')
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn ($u) => [$u->id => [
                'id' => $u->id,
                'name' => $u->name,
                'bnsp' => $u->asesorProfile?->no_registrasi_bnsp ?: '-',
                'bidang' => $u->asesorProfile?->kompetensi->first()?->nama_kompetensi ?: '-',
                'diampu' => (int) ($diampu[$u->id] ?? 0),
            ]]);

        // Beban asesor per bulan (tanpa sesi yang sedang diedit)
        $beban = [];
        JadwalAsesmen::where('status', '!=', 'dibatalkan')
            ->where('tanggal', '>=', now()->subMonths(2)->startOfMonth()->toDateString())
            ->when($jadwal->exists, fn ($q) => $q->where('id', '!=', $jadwal->id))
            ->get(['asesor_id', 'asesor_pendamping_id', 'tanggal'])
            ->each(function ($j) use (&$beban) {
                $bulan = $j->tanggal->format('Y-m');
                foreach (array_filter([$j->asesor_id, $j->asesor_pendamping_id]) as $id) {
                    $beban[$id][$bulan] = ($beban[$id][$bulan] ?? 0) + 1;
                }
            });

        $antrean = Pendaftaran::with(['asesi:id,name', 'asesi.asesiProfile'])
            ->where(function ($q) use ($jadwal) {
                $q->where(fn ($w) => $w->where('status', 'terverifikasi')->whereDoesntHave('pesertaJadwal'))
                    ->when($jadwal->exists, fn ($w) => $w->orWhereHas('pesertaJadwal', fn ($p) => $p->where('jadwal_id', $jadwal->id)));
            })
            ->orderBy('id')
            ->get()
            ->map(fn ($p) => [
                'id' => $p->id,
                'skema_id' => $p->skema_id,
                'nama' => $p->asesi->name,
                'nis' => $p->asesi->asesiProfile?->nis_nisn,
                'kelas' => $p->asesi->asesiProfile?->kelas_jurusan,
            ])
            ->values()
            ->all();

        $terpilih = $jadwal->exists
            ? PesertaJadwal::where('jadwal_id', $jadwal->id)->pluck('pendaftaran_id')->all()
            : [];

        return [
            'title' => $mode === 'edit' ? 'Edit Jadwal Asesmen' : 'Buat Jadwal Asesmen Baru',
            'mode' => $mode,
            'jadwal' => $jadwal,
            'skemaOpsi' => $skema,
            'tukOpsi' => $tuk,
            'data' => [
                'skema' => $skema->mapWithKeys(fn ($s) => [$s->id => [
                    'kode' => $s->kode_skema,
                    'unit' => $s->unit_kompetensi_count,
                    'asesor' => $s->asesor->pluck('id')->all(),
                ]])->all(),
                'asesor' => $asesor->all(),
                'beban' => $beban,
                'tuk' => $tuk->mapWithKeys(fn ($t) => [$t->id => ['kapasitas' => (int) $t->kapasitas, 'keterangan' => $t->keterangan]])->all(),
                'antrean' => $antrean,
                'selected' => array_map('intval', old('pendaftaran_ids', $terpilih)),
                'maksSesi' => JadwalAsesmen::MAKS_SESI_ASESOR_PER_BULAN,
                'sesi' => JadwalAsesmen::SESI,
                'urlSkema' => route('admin.skema.show', '__ID__'),
            ],
        ];
    }
}